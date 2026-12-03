<?php

namespace App\Libraries;

use App\Models\UserModel;

/**
 * The authorization decision for a verified Google identity.
 *
 * Google proves who the person is. This class decides whether an existing
 * user row may be signed in by matching the verified Google email against
 * the email saved in User Management. It never creates a user, never assigns
 * a role, and never bypasses the account status check.
 */
class GoogleAccountAuthorizer
{
    private UserModel $users;

    public function __construct(?UserModel $users = null)
    {
        $this->users = $users ?? new UserModel();
    }

    /**
     * @param array<string, mixed> $claims Verified Google ID-token claims
     *
     * @return array<string, mixed> Fresh users-table row
     *
     * @throws GoogleAuthRejected
     */
    public function authorize(array $claims): array
    {
        $email = GoogleEmail::normalize((string) ($claims['email'] ?? ''));

        if ($email === '' || ! $this->emailIsVerified($claims)) {
            throw new GoogleAuthRejected(
                'GOOGLE_LOGIN_FAILED',
                'Google authentication failed. Please try again.'
            );
        }

        if (! GoogleEmail::isGoogleMailbox($email)) {
            throw new GoogleAuthRejected(
                'GOOGLE_LOGIN_REJECTED_UNKNOWN_USER',
                'This Google account is not registered. Please contact the administrator.'
            );
        }

        $user = $this->findUserByEmail($email);

        if (! $user) {
            throw new GoogleAuthRejected(
                'GOOGLE_LOGIN_REJECTED_UNKNOWN_USER',
                'This Google account is not registered. Please contact the administrator.'
            );
        }

        // The app's account policy is Gmail-only. A legacy non-Gmail row must
        // not gain access through Google when password sign-in refuses it.
        if (! GoogleEmail::isGmailAddress((string) ($user['email'] ?? ''))) {
            throw new GoogleAuthRejected(
                'GOOGLE_LOGIN_REJECTED_UNKNOWN_USER',
                'This Google account is not registered. Please contact the administrator.',
                $user
            );
        }

        $status = strtolower(trim((string) ($user['status'] ?? 'active')));
        if ($status === '') {
            $status = 'active';
        }

        if ($status !== 'active') {
            $message = $status === 'pending'
                ? 'Your account is still pending approval.'
                : 'Your account is currently disabled.';

            throw new GoogleAuthRejected(
                'GOOGLE_LOGIN_REJECTED_DISABLED_ACCOUNT',
                $message,
                $user
            );
        }

        return $this->freshUser((int) $user['id']) ?? $user;
    }

    private function emailIsVerified(array $claims): bool
    {
        $verified = $claims['email_verified'] ?? false;

        return in_array($verified, [true, 1, '1', 'true'], true);
    }

    /**
     * Exact address first, then the Gmail canonical mailbox. The fallback
     * handles Google returning a dot/plus variant of the stored address.
     */
    private function findUserByEmail(string $email): ?array
    {
        $exact = $this->users->where('email', $email)->first();

        if ($exact) {
            return $exact;
        }

        $canonical = GoogleEmail::canonical($email);

        if (! str_ends_with($canonical, '@gmail.com')) {
            return null;
        }

        $candidates = $this->users
            ->groupStart()
                ->like('email', '@gmail.com')
                ->orLike('email', '@googlemail.com')
            ->groupEnd()
            ->findAll();

        $matches = [];

        foreach ($candidates as $candidate) {
            if (GoogleEmail::sameMailbox((string) ($candidate['email'] ?? ''), $email)) {
                $matches[] = $candidate;
            }
        }

        // Never guess between two legacy rows that share one Gmail mailbox:
        // an ambiguous match is treated as not found rather than signing in
        // the wrong account.
        return count($matches) === 1 ? $matches[0] : null;
    }

    private function freshUser(int $userId): ?array
    {
        $user = $this->users->find($userId);

        return is_array($user) ? $user : null;
    }
}
