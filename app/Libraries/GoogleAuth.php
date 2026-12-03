<?php

namespace App\Libraries;

use Config\Google as GoogleConfig;

/**
 * Server-side Google OAuth 2.0 / OpenID Connect helper.
 *
 * The primary browser flow uses Google Identity Services: the browser receives
 * a signed ID token and posts it to the server, which verifies it locally
 * against Google's published signing keys (signature, issuer, audience,
 * expiry, nonce, and email_verified) before any user row is consulted. The
 * original redirect flow is kept as a fallback for installs that have a client
 * secret. The browser never receives the client secret.
 */
class GoogleAuth
{
    private const AUTH_ENDPOINT  = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    private const JWKS_ENDPOINT  = 'https://www.googleapis.com/oauth2/v3/certs';
    private const JWKS_CACHE_KEY = 'google_jwks_v1';
    private const ISSUERS        = ['https://accounts.google.com', 'accounts.google.com'];

    private GoogleConfig $config;

    public function __construct(?GoogleConfig $config = null)
    {
        $this->config = $config ?? config('Google');
    }

    /**
     * Full server-side redirect flow. This still requires a client secret.
     */
    public function isConfigured(): bool
    {
        return $this->isClientConfigured()
            && trim($this->config->clientSecret) !== ''
            && $this->redirectUri() !== '';
    }

    /**
     * Google Identity Services only needs the public client id. The browser
     * receives a signed ID token, and the server verifies it against Google's
     * JWKS before any user row is consulted.
     */
    public function isClientConfigured(): bool
    {
        return $this->config->loginEnabled && $this->clientId() !== '';
    }

    /**
     * Sign-in is available when the public client id is usable. The redirect
     * flow additionally requires a secret; see isOAuthConfigured().
     */
    public function isAvailable(): bool
    {
        return $this->isClientConfigured();
    }

    public function isOAuthConfigured(): bool
    {
        return $this->isConfigured();
    }

    public function clientId(): string
    {
        return trim($this->config->clientId);
    }

    public function redirectUri(): string
    {
        $configured = trim($this->config->redirectUri);

        if ($configured !== '') {
            return $configured;
        }

        return site_url('auth/google/callback');
    }

    /**
     * Build the consent-screen URL. State, PKCE (S256), and a nonce are all
     * single-use values that the callback checks against the session.
     */
    public function authorizationUrl(
        string $state,
        string $codeVerifier,
        string $nonce,
        ?string $loginHint = null
    ): string {
        $params = [
            'client_id'             => $this->config->clientId,
            'redirect_uri'          => $this->redirectUri(),
            'response_type'         => 'code',
            'scope'                 => 'openid email profile',
            'state'                 => $state,
            'nonce'                 => $nonce,
            'code_challenge'        => $this->base64UrlEncode(hash('sha256', $codeVerifier, true)),
            'code_challenge_method' => 'S256',
            'prompt'                => 'select_account',
            'access_type'           => 'online',
            'include_granted_scopes' => 'true',
        ];

        $loginHint = trim((string) $loginHint);
        if ($loginHint !== '') {
            $params['login_hint'] = $loginHint;
        }

        return self::AUTH_ENDPOINT . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Exchange a one-time authorization code for tokens, server-side.
     *
     * @return array{access_token?: string, id_token: string, expires_in?: int, token_type?: string}
     *
     * @throws GoogleAuthException
     */
    public function exchangeCode(string $code, string $codeVerifier): array
    {
        $response = $this->httpRequest('POST', self::TOKEN_ENDPOINT, [
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'client_id'     => $this->config->clientId,
            'client_secret' => $this->config->clientSecret,
            'redirect_uri'  => $this->redirectUri(),
            'code_verifier' => $codeVerifier,
        ]);

        $data = json_decode($response['body'], true);

        if ($response['status'] !== 200 || ! is_array($data) || empty($data['id_token'])) {
            $error = is_array($data) ? (string) ($data['error'] ?? 'unknown') : 'invalid_response';

            throw new GoogleAuthException('Google token exchange failed (' . $error . ').');
        }

        return $data;
    }

    /**
     * Verify a Google ID token and return its claims.
     *
     * @param array{keys: list<array<string, mixed>>}|null $jwks Test seam / pre-fetched keys
     *
     * @throws GoogleAuthException
     */
    public function verifyIdToken(string $idToken, ?array $jwks = null, ?string $expectedNonce = null): array
    {
        $parts = explode('.', $idToken);

        if (count($parts) !== 3) {
            throw new GoogleAuthException('Malformed Google ID token.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header  = json_decode($this->base64UrlDecode($encodedHeader), true);
        $payload = json_decode($this->base64UrlDecode($encodedPayload), true);
        $signature = $this->base64UrlDecode($encodedSignature);

        if (! is_array($header) || ! is_array($payload)) {
            throw new GoogleAuthException('Malformed Google ID token.');
        }

        if (($header['alg'] ?? '') !== 'RS256') {
            throw new GoogleAuthException('Unexpected Google ID token algorithm.');
        }

        $kid = (string) ($header['kid'] ?? '');
        if ($kid === '') {
            throw new GoogleAuthException('Google ID token has no key id.');
        }

        $key = $this->findSigningKey($kid, $jwks);

        if ($key === null) {
            throw new GoogleAuthException('Google signing key was not found.');
        }

        $publicKey = openssl_pkey_get_public($this->jwkToPem($key));

        if ($publicKey === false) {
            throw new GoogleAuthException('Google signing key could not be loaded.');
        }

        $verified = openssl_verify(
            $encodedHeader . '.' . $encodedPayload,
            $signature,
            $publicKey,
            OPENSSL_ALGO_SHA256
        );

        if ($verified !== 1) {
            throw new GoogleAuthException('Google ID token signature is invalid.');
        }

        $this->assertClaims($payload, $expectedNonce);

        return $payload;
    }

    /**
     * Locate the key id in the supplied JWKS, refreshing the cache once when
     * Google has rotated its keys.
     */
    private function findSigningKey(string $kid, ?array $jwks): ?array
    {
        $sets = [];

        if ($jwks !== null) {
            $sets[] = $jwks;
        } else {
            $sets[] = $this->fetchJwks();
        }

        foreach ($sets as $set) {
            foreach (($set['keys'] ?? []) as $key) {
                if (is_array($key) && (string) ($key['kid'] ?? '') === $kid) {
                    return $key;
                }
            }
        }

        if ($jwks === null) {
            // The cached set may predate a rotation. Force one refresh.
            foreach (($this->fetchJwks(true)['keys'] ?? []) as $key) {
                if (is_array($key) && (string) ($key['kid'] ?? '') === $kid) {
                    return $key;
                }
            }
        }

        return null;
    }

    private function fetchJwks(bool $force = false): array
    {
        $cache = service('cache');

        if (! $force) {
            $cached = $cache->get(self::JWKS_CACHE_KEY);

            if (is_array($cached) && ! empty($cached['keys'])) {
                return $cached;
            }
        }

        $response = $this->httpRequest('GET', self::JWKS_ENDPOINT);
        $data     = json_decode($response['body'], true);

        if ($response['status'] !== 200 || ! is_array($data) || empty($data['keys'])) {
            throw new GoogleAuthException('Google signing keys are unavailable.');
        }

        $cache->save(self::JWKS_CACHE_KEY, $data, HOUR);

        return $data;
    }

    /**
     * @throws GoogleAuthException
     */
    private function assertClaims(array $payload, ?string $expectedNonce): void
    {
        $now    = time();
        $leeway = 60;

        if (! isset($payload['exp']) || (int) $payload['exp'] < $now - $leeway) {
            throw new GoogleAuthException('Google ID token has expired.');
        }

        if (isset($payload['iat']) && (int) $payload['iat'] > $now + $leeway) {
            throw new GoogleAuthException('Google ID token was issued in the future.');
        }

        if (isset($payload['nbf']) && (int) $payload['nbf'] > $now + $leeway) {
            throw new GoogleAuthException('Google ID token is not valid yet.');
        }

        if (! in_array((string) ($payload['iss'] ?? ''), self::ISSUERS, true)) {
            throw new GoogleAuthException('Google ID token issuer is invalid.');
        }

        $audience = $payload['aud'] ?? null;
        $audienceOk = is_array($audience)
            ? in_array($this->config->clientId, $audience, true)
            : hash_equals($this->config->clientId, (string) $audience);

        if (! $audienceOk) {
            throw new GoogleAuthException('Google ID token audience is invalid.');
        }

        if (is_array($audience)
            && isset($payload['azp'])
            && ! hash_equals($this->config->clientId, (string) $payload['azp'])
        ) {
            throw new GoogleAuthException('Google ID token authorized party is invalid.');
        }

        $emailVerified = $payload['email_verified'] ?? false;
        if (! in_array($emailVerified, [true, 1, '1', 'true'], true)) {
            throw new GoogleAuthException('Google account email is not verified.');
        }

        if (trim((string) ($payload['sub'] ?? '')) === '') {
            throw new GoogleAuthException('Google ID token has no subject.');
        }

        if (trim((string) ($payload['email'] ?? '')) === '') {
            throw new GoogleAuthException('Google ID token has no email.');
        }

        if ($expectedNonce !== null && ! hash_equals($expectedNonce, (string) ($payload['nonce'] ?? ''))) {
            throw new GoogleAuthException('Google ID token nonce is invalid.');
        }
    }

    /**
     * @return array{status: int, body: string}
     *
     * @throws GoogleAuthException
     */
    private function httpRequest(string $method, string $url, ?array $form = null): array
    {
        if (! function_exists('curl_init')) {
            throw new GoogleAuthException('The cURL extension is required for Google sign-in.');
        }

        $ch = curl_init($url);

        if ($ch === false) {
            throw new GoogleAuthException('Could not initialize the Google request.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'TrafficSystem/1.0',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ];

        if ($method === 'POST') {
            $options[CURLOPT_POST]       = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($form ?? [], '', '&');
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/x-www-form-urlencoded';
        }

        curl_setopt_array($ch, $options);

        $body   = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);

        curl_close($ch);

        if ($body === false) {
            throw new GoogleAuthException('Could not reach Google: ' . $error);
        }

        return ['status' => $status, 'body' => (string) $body];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /**
     * @throws GoogleAuthException
     */
    private function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;

        if ($remainder !== 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        if ($decoded === false) {
            throw new GoogleAuthException('Malformed Google ID token encoding.');
        }

        return $decoded;
    }

    /**
     * Convert a Google RSA JWK into a PEM public key.
     */
    private function jwkToPem(array $jwk): string
    {
        if (($jwk['kty'] ?? '') !== 'RSA' || empty($jwk['n']) || empty($jwk['e'])) {
            throw new GoogleAuthException('Unsupported Google signing key.');
        }

        $modulus  = $this->derInteger($this->base64UrlDecode((string) $jwk['n']));
        $exponent = $this->derInteger($this->base64UrlDecode((string) $jwk['e']));

        $rsaKey = $this->derSequence($modulus . $exponent);
        $bitString = $this->derBitString($rsaKey);

        // AlgorithmIdentifier: rsaEncryption (1.2.840.113549.1.1.1) + NULL
        $algorithm = $this->derSequence(hex2bin('06092a864886f70d010101') . hex2bin('0500'));

        $publicKey = $this->derSequence($algorithm . $bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($publicKey), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    private function derSequence(string $payload): string
    {
        return "\x30" . $this->derLength(strlen($payload)) . $payload;
    }

    private function derInteger(string $value): string
    {
        $value = ltrim($value, "\0");

        if ($value === '' || ord($value[0]) > 0x7f) {
            $value = "\0" . $value;
        }

        return "\x02" . $this->derLength(strlen($value)) . $value;
    }

    private function derBitString(string $value): string
    {
        return "\x03" . $this->derLength(strlen($value) + 1) . "\0" . $value;
    }

    private function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\0");

        return chr(0x80 | strlen($bytes)) . $bytes;
    }
}
