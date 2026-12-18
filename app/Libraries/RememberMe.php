<?php

namespace App\Libraries;

use App\Models\RememberTokenModel;
use App\Models\UserModel;

/**
 * Durable sign-ins.
 *
 * The PHP session file can be blanked when several tabs poll the server at
 * once. A signed-in user would then be bounced to /login even though they
 * never signed out. A separate, HttpOnly cookie holds a random token whose
 * hash is stored in the database; the RestoreSession filter quietly rebuilds
 * the session from it on the next request. Only an explicit logout (or a
 * password change) revokes the token.
 */
class RememberMe
{
    public const COOKIE_NAME = 'ci_remember';
    public const LONG_TTL    = 2592000; // 30 days when "Keep me signed in" is checked
    public const SHORT_TTL   = 28800;   // otherwise, match the session lifetime

    /**
     * Issue a fresh token after a successful sign-in.
     */
    public static function issue(int $userId, bool $longLived = true): void
    {
        $token = bin2hex(random_bytes(32));
        $ttl   = $longLived ? self::LONG_TTL : self::SHORT_TTL;

        try {
            (new RememberTokenModel())->insert([
                'user_id'    => $userId,
                'token_hash' => self::hash($token),
                'expires_at' => date('Y-m-d H:i:s', time() + $ttl),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'RememberMe: could not store token: {message}', [
                'message' => $e->getMessage(),
            ]);

            return;
        }

        self::writeCookie($token, $ttl);
    }

    /**
     * Rebuild the session from the remember cookie. Returns true when the
     * visitor was restored (or the cookie is unavailable), so a transient DB
     * problem never signs anyone out on the spot.
     */
    public static function restore(): bool
    {
        $token = $_COOKIE[self::COOKIE_NAME] ?? null;

        if (! is_string($token) || preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            return true;
        }

        try {
            $record = (new RememberTokenModel())
                ->where('token_hash', self::hash($token))
                ->where('expires_at >', date('Y-m-d H:i:s'))
                ->first();
        } catch (\Throwable $e) {
            log_message('error', 'RememberMe: token lookup failed: {message}', [
                'message' => $e->getMessage(),
            ]);

            return true;
        }

        if (! $record) {
            self::clearCookie();

            return false;
        }

        try {
            $user = (new UserModel())->find($record['user_id']);
        } catch (\Throwable $e) {
            return true;
        }

        if (! $user) {
            self::clearCookie();

            return false;
        }

        $email  = strtolower(trim((string) ($user['email'] ?? '')));
        $status = strtolower(trim((string) ($user['status'] ?? 'active')));
        if ($status === '') {
            $status = 'active';
        }

        if (! str_ends_with($email, '@gmail.com') || $status !== 'active') {
            self::clearCookie();

            return false;
        }

        self::hydrateSession($user);

        return true;
    }

    /**
     * Populate the session from a user row. Shared by login and restore so
     * both paths expose exactly the same keys to the views and helpers.
     */
    public static function hydrateSession(array $user): void
    {
        $nameParts = array_filter([
            (string) ($user['firstname'] ?? ''),
            user_middle_initial((string) ($user['middle_initial'] ?? '')),
            (string) ($user['lastname'] ?? ''),
            (string) ($user['name_suffix'] ?? ''),
        ], static fn ($part) => trim($part) !== '');

        $fullName = trim(preg_replace('/\s+/', ' ', implode(' ', $nameParts)));

        session()->set([
            'id'             => $user['id'],
            'username'       => $user['username'],
            'email'          => $user['email'],
            'role'           => $user['role'],
            'profile_image'  => $user['profile_image'] ?? null,
            'firstname'      => (string) ($user['firstname'] ?? ''),
            'middle_initial' => (string) ($user['middle_initial'] ?? ''),
            'lastname'       => (string) ($user['lastname'] ?? ''),
            'name_suffix'    => (string) ($user['name_suffix'] ?? ''),
            'full_name'      => $fullName,
            'license_number' => (string) ($user['license_number'] ?? ''),
            'auth_version'   => max(1, (int) ($user['auth_version'] ?? 1)),
            'isLoggedIn'     => true,
        ]);
    }

    /**
     * Revoke every persistent session for this user and drop the cookie.
     * Called only from explicit logout and password changes.
     */
    public static function revoke(?int $userId = null): void
    {
        if ($userId !== null) {
            try {
                (new RememberTokenModel())->where('user_id', $userId)->delete();
            } catch (\Throwable $e) {
                log_message('error', 'RememberMe: could not revoke tokens: {message}', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        self::clearCookie();
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function writeCookie(string $token, int $ttl): void
    {
        setcookie(self::COOKIE_NAME, $token, [
            'expires'  => time() + $ttl,
            'path'     => '/',
            'secure'   => self::isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function clearCookie(): void
    {
        if (! isset($_COOKIE[self::COOKIE_NAME])) {
            return;
        }

        setcookie(self::COOKIE_NAME, '', [
            'expires'  => 1,
            'path'     => '/',
            'secure'   => self::isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        unset($_COOKIE[self::COOKIE_NAME]);
    }

    private static function isSecure(): bool
    {
        return (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }
}
