<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Server-side Google OAuth configuration.
 *
 * The client secret is read from the environment only. Never put it in a
 * view, JavaScript file, or committed config value.
 */
class Google extends BaseConfig
{
    public string $clientId = '';
    public string $clientSecret = '';

    /**
     * Must exactly match an "Authorized redirect URI" on the Google Cloud
     * OAuth client. Set GOOGLE_REDIRECT_URI in .env. When empty, the app
     * falls back to site_url('auth/google/callback').
     */
    public string $redirectUri = '';

    /**
     * System-wide switch. Even with valid credentials, setting this to false
     * hides the button and rejects the OAuth endpoints.
     */
    public bool $loginEnabled = true;

    public function __construct()
    {
        parent::__construct();

        // Accept the conventional uppercase names shown in the setup guide,
        // while still allowing CodeIgniter's google.clientId style in .env.
        $clientId = env('GOOGLE_CLIENT_ID');
        if (is_string($clientId) && trim($clientId) !== '') {
            $this->clientId = trim($clientId);
        }

        $clientSecret = env('GOOGLE_CLIENT_SECRET');
        if (is_string($clientSecret) && trim($clientSecret) !== '') {
            $this->clientSecret = trim($clientSecret);
        }

        $redirectUri = env('GOOGLE_REDIRECT_URI');
        if (is_string($redirectUri) && trim($redirectUri) !== '') {
            $this->redirectUri = trim($redirectUri);
        }

        $enabled = env('GOOGLE_LOGIN_ENABLED');
        if ($enabled !== null && $enabled !== '') {
            $this->loginEnabled = filter_var($enabled, FILTER_VALIDATE_BOOL);
        }
    }
}
