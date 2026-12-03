<?php

use App\Libraries\GoogleAuth;
use App\Libraries\GoogleAuthException;
use App\Libraries\GoogleEmail;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Google as GoogleConfig;

/**
 * @internal
 */
final class GoogleAuthTest extends CIUnitTestCase
{
    private static string $privateKeyPem = '';
    private static array $jwks = [];
    private static string $otherPrivateKeyPem = '';
    private static string $projectRoot = '';

    private GoogleConfig $config;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // PHP's OpenSSL extension drops a .rnd seed file in the process's
        // original working directory. Remember it so the file can be removed
        // after this class instead of being left in the project root.
        self::$projectRoot = (string) getcwd();

        $opensslConfig = 'C:/xampp/php/extras/openssl/openssl.cnf';
        $options = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        if (is_file($opensslConfig)) {
            $options['config'] = $opensslConfig;
        }

        $key = openssl_pkey_new($options);
        if ($key === false) {
            self::markTestSkipped('OpenSSL could not create a test RSA key.');
        }

        openssl_pkey_export($key, self::$privateKeyPem, null, $options);
        $details = openssl_pkey_get_details($key);

        self::$jwks = [
            'keys' => [[
                'kty' => 'RSA',
                'alg' => 'RS256',
                'use' => 'sig',
                'kid' => 'test-kid',
                'n'   => self::base64UrlEncode($details['rsa']['n']),
                'e'   => self::base64UrlEncode($details['rsa']['e']),
            ]],
        ];

        $otherKey = openssl_pkey_new($options);
        if ($otherKey !== false) {
            openssl_pkey_export($otherKey, self::$otherPrivateKeyPem, null, $options);
        }
    }

    public static function tearDownAfterClass(): void
    {
        $seedFile = self::$projectRoot . DIRECTORY_SEPARATOR . '.rnd';

        if (self::$projectRoot !== '' && is_file($seedFile)) {
            @unlink($seedFile);
        }

        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->config = new GoogleConfig();
        $this->config->clientId      = 'test-client-id.apps.googleusercontent.com';
        $this->config->clientSecret  = 'test-client-secret';
        $this->config->redirectUri   = 'http://example.com/auth/google/callback';
        $this->config->loginEnabled  = true;
    }

    public function testAcceptsAValidGoogleIdToken(): void
    {
        $claims = $this->auth()->verifyIdToken(
            $this->token(),
            self::$jwks,
            'test-nonce'
        );

        $this->assertSame('1234567890', $claims['sub']);
        $this->assertSame('juan@gmail.com', $claims['email']);
        $this->assertTrue($claims['email_verified']);
    }

    public function testRejectsATokenForAnotherAudience(): void
    {
        $this->expectException(GoogleAuthException::class);

        $this->auth()->verifyIdToken(
            $this->token(['aud' => 'someone-else.apps.googleusercontent.com']),
            self::$jwks,
            'test-nonce'
        );
    }

    public function testRejectsAnUnverifiedEmail(): void
    {
        $this->expectException(GoogleAuthException::class);

        $this->auth()->verifyIdToken(
            $this->token(['email_verified' => false]),
            self::$jwks,
            'test-nonce'
        );
    }

    public function testRejectsAnExpiredToken(): void
    {
        $this->expectException(GoogleAuthException::class);

        $this->auth()->verifyIdToken(
            $this->token(['exp' => time() - 3600]),
            self::$jwks,
            'test-nonce'
        );
    }

    public function testRejectsATamperedPayload(): void
    {
        $parts = explode('.', $this->token());
        $payload = json_decode(self::base64UrlDecode($parts[1]), true);
        $payload['email'] = 'attacker@gmail.com';
        $parts[1] = self::base64UrlEncode(json_encode($payload));

        $this->expectException(GoogleAuthException::class);

        $this->auth()->verifyIdToken(implode('.', $parts), self::$jwks, 'test-nonce');
    }

    public function testRejectsATokenSignedByAnotherKey(): void
    {
        if (self::$otherPrivateKeyPem === '') {
            $this->markTestSkipped('A second test key could not be generated.');
        }

        $this->expectException(GoogleAuthException::class);

        $this->auth()->verifyIdToken(
            $this->token([], self::$otherPrivateKeyPem),
            self::$jwks,
            'test-nonce'
        );
    }

    public function testRejectsAMismatchedNonce(): void
    {
        $this->expectException(GoogleAuthException::class);

        $this->auth()->verifyIdToken($this->token(), self::$jwks, 'a-different-nonce');
    }

    public function testRejectsAnUnexpectedIssuer(): void
    {
        $this->expectException(GoogleAuthException::class);

        $this->auth()->verifyIdToken(
            $this->token(['iss' => 'https://evil.example.com']),
            self::$jwks,
            'test-nonce'
        );
    }

    public function testBuildsAnAuthorizationUrlWithPkceStateAndNonce(): void
    {
        $url = $this->auth()->authorizationUrl(
            'state-value',
            'verifier-value',
            'nonce-value',
            'juan@gmail.com'
        );

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);
        $this->assertStringContainsString('client_id=' . rawurlencode($this->config->clientId), $url);
        $this->assertStringContainsString('redirect_uri=' . rawurlencode($this->config->redirectUri), $url);
        $this->assertStringContainsString('response_type=code', $url);
        $this->assertStringContainsString('scope=openid%20email%20profile', $url);
        $this->assertStringContainsString('state=state-value', $url);
        $this->assertStringContainsString('nonce=nonce-value', $url);
        $this->assertStringContainsString('code_challenge_method=S256', $url);
        $this->assertStringContainsString('login_hint=juan%40gmail.com', $url);
    }

    public function testRequiresAllThreeCredentialsBeforeReportingConfigured(): void
    {
        $this->assertTrue($this->auth()->isConfigured());

        $this->config->clientSecret = '';
        $this->assertFalse($this->auth()->isConfigured());
    }

    public function testClientIdAloneEnablesGoogleIdentityServices(): void
    {
        $this->assertTrue($this->auth()->isAvailable());
        $this->assertTrue($this->auth()->isClientConfigured());
        $this->assertSame($this->config->clientId, $this->auth()->clientId());

        $this->config->clientSecret = '';

        $this->assertTrue($this->auth()->isAvailable());
        $this->assertFalse($this->auth()->isOAuthConfigured());

        $this->config->loginEnabled = false;

        $this->assertFalse($this->auth()->isAvailable());
    }

    public function testDisabledSwitchOverridesValidCredentials(): void
    {
        $this->config->loginEnabled = false;

        $this->assertFalse($this->auth()->isConfigured());
    }

    public function testGmailAliasesResolveToTheSameMailbox(): void
    {
        $this->assertSame('juandelacruz@gmail.com', GoogleEmail::canonical('Juan.Dela.Cruz@gmail.com'));
        $this->assertSame('juandela@gmail.com', GoogleEmail::canonical('juan.dela+cruz@googlemail.com'));
        $this->assertTrue(GoogleEmail::sameMailbox('juan.delacruz@gmail.com', 'juandelacruz+tag@gmail.com'));
        $this->assertFalse(GoogleEmail::sameMailbox('juan@gmail.com', 'maria@gmail.com'));
        $this->assertSame('user@example.com', GoogleEmail::canonical('User@Example.com'));
    }

    private function auth(): GoogleAuth
    {
        return new GoogleAuth($this->config);
    }

    private function token(array $overrides = [], ?string $privateKeyPem = null): string
    {
        $now = time();

        $claims = array_merge([
            'iss'            => 'https://accounts.google.com',
            'aud'            => $this->config->clientId,
            'sub'            => '1234567890',
            'email'          => 'juan@gmail.com',
            'email_verified' => true,
            'iat'            => $now,
            'exp'            => $now + 300,
            'nonce'          => 'test-nonce',
        ], $overrides);

        $header = ['alg' => 'RS256', 'kid' => 'test-kid', 'typ' => 'JWT'];

        $segments = [
            self::base64UrlEncode(json_encode($header)),
            self::base64UrlEncode(json_encode($claims)),
        ];

        $signingInput = implode('.', $segments);
        $key = $privateKeyPem ?? self::$privateKeyPem;

        openssl_sign($signingInput, $signature, $key, OPENSSL_ALGO_SHA256);

        return $signingInput . '.' . self::base64UrlEncode($signature);
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder !== 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($value, '-_', '+/'), true);
    }
}
