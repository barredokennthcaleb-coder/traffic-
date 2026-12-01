<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Shared guard for the auth/admin/officer filters.
 *
 * A session is not enough on its own: the account may have been suspended
 * or deleted after the user signed in, or it may not be a Gmail account.
 * Checking the database on every protected request makes those changes
 * take effect immediately.
 */
trait ChecksAccountStatus
{
    protected function accountStatusRedirect(): ?RedirectResponse
    {
        $session = session();
        $userId  = $session->get('id');

        if (! $userId) {
            $session->destroy();

            return redirect()->to('/login')->with('error', 'Please sign in again.');
        }

        try {
            $user = (new UserModel())->select('id, email, status, role')->find($userId);
        } catch (\Throwable $e) {
            // A temporary DB outage must not sign the user out. Keep the
            // existing session and let the request continue; the next
            // request will re-check the account once the DB is back.
            log_message('error', 'Account status check failed: {message}', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        if (! $user) {
            $session->destroy();

            return redirect()->to('/login')->with('error', 'Your account could not be found. Please contact the administrator.');
        }

        $email = strtolower(trim((string) ($user['email'] ?? '')));
        if (! str_ends_with($email, '@gmail.com')) {
            $session->destroy();

            return redirect()->to('/login')->with('error', 'Only Gmail accounts can access this system. Please contact the administrator.');
        }

        $status = strtolower(trim((string) ($user['status'] ?? 'active')));
        if ($status === '') {
            $status = 'active';
        }

        if ($status !== 'active') {
            $session->destroy();

            return redirect()->to('/login')->with('error', 'Your account is not active. Please contact the administrator.');
        }

        // Pick up role changes made by an administrator without forcing the
        // user to sign out and back in.
        if ($session->get('role') !== $user['role']) {
            $session->set('role', $user['role']);
        }

        return null;
    }
}
