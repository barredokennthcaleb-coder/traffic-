<?php

namespace App\Controllers;

use App\Libraries\GoogleAccountAuthorizer;
use App\Libraries\GoogleAudit;
use App\Libraries\GoogleAuth;
use App\Libraries\GoogleAuthException;
use App\Libraries\GoogleAuthRejected;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Google Sign-In for existing users only.
 *
 * GET  /auth/google            -> start the OAuth redirect (fallback flow)
 * GET  /auth/google/callback   -> verify Google's response, match the email in
 *                                 User Management, and sign in
 * POST /auth/google/credential -> verify a Google Identity Services ID token
 *                                 from the browser button and sign in
 */
class GoogleAuthController extends BaseController
{
    private const STATE_TTL = 600;

    public function start()
    {
        return $this->beginOAuth();
    }

    public function callback()
    {
        // Re-check the switch on the way back too: disabling Google while a
        // consent screen is open must stop that flow from completing.
        $google = new GoogleAuth();

        if (! $google->isOAuthConfigured()) {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google sign-in is not available. Please use your password.',
                [],
                'disabled'
            );
        }

        $session = session();
        $pending = $session->get('google_oauth');
        $session->remove('google_oauth');

        if (! is_array($pending) || empty($pending['state']) || empty($pending['verifier']) || empty($pending['nonce'])) {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please try again.',
                [],
                'missing_state'
            );
        }

        if (time() - (int) ($pending['created'] ?? 0) > self::STATE_TTL) {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please try again.',
                [],
                'expired_state'
            );
        }

        $state = (string) ($this->request->getGet('state') ?? '');
        if ($state === '' || ! hash_equals((string) $pending['state'], $state)) {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please try again.',
                [],
                'state_mismatch'
            );
        }

        $googleError = (string) ($this->request->getGet('error') ?? '');
        if ($googleError !== '') {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                $googleError === 'access_denied'
                    ? 'Google sign-in was cancelled.'
                    : 'Google authentication failed. Please try again.',
                [],
                'google_' . preg_replace('/[^a-z0-9_]/i', '', $googleError)
            );
        }

        $code = (string) ($this->request->getGet('code') ?? '');
        if ($code === '') {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please try again.',
                [],
                'missing_code'
            );
        }

        $throttler   = \Config\Services::throttler();
        $throttleKey = 'google-callback-' . md5($this->request->getIPAddress());

        if (! $throttler->check($throttleKey, 20, MINUTE * 5)) {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Too many Google sign-in attempts. Please wait a few minutes and try again.',
                [],
                'rate_limited'
            );
        }

        try {
            $tokens = $google->exchangeCode($code, (string) $pending['verifier']);
            $claims = $google->verifyIdToken(
                (string) $tokens['id_token'],
                null,
                (string) $pending['nonce']
            );

            $user = (new GoogleAccountAuthorizer())->authorize($claims);
        } catch (GoogleAuthRejected $e) {
            return $this->fail(
                $e->event,
                $e->userMessage,
                [
                    'user_id' => $e->user['id'] ?? null,
                    'email'   => $claims['email'] ?? null,
                ]
            );
        } catch (GoogleAuthException $e) {
            log_message('warning', 'Google authentication failed: {message}', [
                'message' => $e->getMessage(),
            ]);

            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please try again.',
                [],
                'verification_failed'
            );
        } catch (\Throwable $e) {
            log_message('error', 'Google authentication error: {message}', [
                'message' => $e->getMessage(),
            ]);

            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please try again.',
                [],
                'internal_error'
            );
        }

        $this->startUserSession($user, true);

        GoogleAudit::record('GOOGLE_LOGIN_SUCCESS', [
            'user_id'    => $user['id'],
            'email'      => $user['email'] ?? null,
            'ip'         => $this->request->getIPAddress(),
            'user_agent' => $this->request->getUserAgent()->getAgentString(),
        ]);

        return $this->redirectByRole((string) $user['role']);
    }

    /**
     * Verify a Google Identity Services credential. This flow does not use a
     * client secret: the browser receives a signed ID token, and the server
     * verifies its signature, issuer, audience, expiry, nonce, and verified
     * email before matching the address in User Management.
     */
    public function credential()
    {
        $google = new GoogleAuth();

        if (! $google->isAvailable()) {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google sign-in is not available. Please use your password.',
                [],
                'disabled'
            );
        }

        $throttler   = \Config\Services::throttler();
        $throttleKey = 'google-credential-' . md5($this->request->getIPAddress());

        if (! $throttler->check($throttleKey, 20, MINUTE * 5)) {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Too many Google sign-in attempts. Please wait a few minutes and try again.',
                [],
                'rate_limited'
            );
        }

        $credential = trim((string) ($this->request->getPost('credential') ?? ''));

        $pendingNonce = session()->get('google_gis_nonce');
        session()->remove('google_gis_nonce');

        if ($credential === '' || ! is_string($pendingNonce) || $pendingNonce === '') {
            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please refresh the page and try again.',
                [],
                'missing_credential'
            );
        }

        $claims = [];

        try {
            $claims = $google->verifyIdToken($credential, null, $pendingNonce);
            $user   = (new GoogleAccountAuthorizer())->authorize($claims);
        } catch (GoogleAuthRejected $e) {
            return $this->fail(
                $e->event,
                $e->userMessage,
                [
                    'user_id' => $e->user['id'] ?? null,
                    'email'   => $claims['email'] ?? null,
                ]
            );
        } catch (GoogleAuthException $e) {
            log_message('warning', 'Google credential verification failed: {message}', [
                'message' => $e->getMessage(),
            ]);

            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please try again.',
                [],
                'verification_failed'
            );
        } catch (\Throwable $e) {
            log_message('error', 'Google authentication error: {message}', [
                'message' => $e->getMessage(),
            ]);

            return $this->fail(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please try again.',
                [],
                'internal_error'
            );
        }

        $this->startUserSession($user, true);

        GoogleAudit::record('GOOGLE_LOGIN_SUCCESS', [
            'user_id'    => $user['id'],
            'email'      => $user['email'] ?? null,
            'ip'         => $this->request->getIPAddress(),
            'user_agent' => $this->request->getUserAgent()->getAgentString(),
        ]);

        $redirect = $this->redirectByRole((string) $user['role'])->getHeaderLine('Location');
        if ($redirect === '') {
            $redirect = base_url('login');
        }

        return $this->response->setJSON([
            'success'  => true,
            'redirect' => $redirect,
        ]);
    }

    /**
     * Create the single-use state/PKCE/nonce and send the browser to Google.
     */
    private function beginOAuth(): ResponseInterface
    {
        $google = new GoogleAuth();

        if (! $google->isOAuthConfigured()) {
            return redirect()->to(base_url('login'))
                ->with('error', 'Google sign-in is not available. Please use your password.');
        }

        $throttler   = \Config\Services::throttler();
        $throttleKey = 'google-start-' . md5($this->request->getIPAddress());

        if (! $throttler->check($throttleKey, 20, MINUTE * 5)) {
            return redirect()->to(base_url('login'))
                ->with('error', 'Too many Google sign-in attempts. Please wait a few minutes and try again.');
        }

        $state    = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(32));
        $nonce    = bin2hex(random_bytes(16));

        session()->set('google_oauth', [
            'state'    => $state,
            'verifier' => $verifier,
            'nonce'    => $nonce,
            'created'  => time(),
        ]);

        return redirect()->to($google->authorizationUrl($state, $verifier, $nonce));
    }

    /**
     * Return a clean error to the browser. API/AJAX callers get JSON 403;
     * normal browser navigation goes back to the login page with a flash.
     */
    private function fail(string $event, string $message, array $context = [], ?string $detail = null): ResponseInterface
    {
        GoogleAudit::record($event, array_merge([
            'ip'         => $this->request->getIPAddress(),
            'user_agent' => $this->request->getUserAgent()->getAgentString(),
            'detail'     => $detail,
        ], $context));

        $email = strtolower(trim((string) ($context['email'] ?? '')));
        $securityEvents = [
            'GOOGLE_LOGIN_REJECTED_UNKNOWN_USER' => [
                'type'  => 'google-unknown-user',
                'title' => 'Unregistered Google sign-in',
                'text'  => 'Google sign-in was rejected for ' . ($email === '' ? 'an unregistered account' : $email) . '.',
                'icon'  => 'bi-google',
            ],
            'GOOGLE_LOGIN_REJECTED_DISABLED_ACCOUNT' => [
                'type'  => 'google-inactive-account',
                'title' => 'Blocked Google sign-in: inactive account',
                'text'  => 'Google sign-in was blocked for ' . ($email === '' ? 'an inactive account' : $email) . ' because the account is not active.',
                'icon'  => 'bi-person-lock',
            ],
        ];

        if (isset($securityEvents[$event])) {
            $security = $securityEvents[$event];
            app_notification_record_security_event(
                $security['type'],
                $security['title'],
                $security['text'],
                [
                    'user_id' => isset($context['user_id']) ? (int) $context['user_id'] : null,
                    'email'   => $email,
                    'actor'   => $email === '' ? 'Google sign-in' : $email,
                    'icon'    => $security['icon'],
                    'details' => ['event' => $event, 'detail' => $detail],
                ],
                'warning'
            );
        } elseif ($detail === 'rate_limited') {
            app_notification_record_security_event(
                'google-rate-limit',
                'Google sign-in rate-limited',
                'More than twenty Google sign-in attempts were blocked from ' . $this->request->getIPAddress() . '.',
                [
                    'subject' => 'google-rate-limit',
                    'actor'   => 'Google sign-in',
                    'icon'    => 'bi-shield-lock-fill',
                    'details' => ['event' => $event, 'detail' => $detail],
                ],
                'warning'
            );
        }

        if ($this->request->isAJAX() || str_contains(strtolower($this->request->getHeaderLine('Accept')), 'application/json')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => $message,
            ]);
        }

        return redirect()->to(base_url('login'))->with('error', $message);
    }
}
