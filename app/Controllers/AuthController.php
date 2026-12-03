<?php

namespace App\Controllers;

use App\Libraries\GoogleAuth;
use App\Libraries\RememberMe;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function login()
    {
        if (session()->get('isLoggedIn')) {
            return $this->redirectByRole((string) session()->get('role'));
        }

        $google = new GoogleAuth();
        $googleEnabled = $google->isAvailable();
        $googleClientId = $googleEnabled ? $google->clientId() : '';
        $googleNonce = '';

        if ($googleEnabled) {
            $googleNonce = bin2hex(random_bytes(16));
            session()->set('google_gis_nonce', $googleNonce);
        } else {
            session()->remove('google_gis_nonce');
        }

        return view('auth/login', [
            'googleEnabled'  => $googleEnabled,
            'googleClientId' => $googleClientId,
            'googleNonce'    => $googleNonce,
        ]);
    }

    public function loginPost()
    {
        $session = session();
        $model = new UserModel();

        $email = strtolower(trim((string) $this->request->getVar('email')));
        $password = $this->request->getVar('password');

        if (empty($email) || empty($password)) {
            $session->setFlashdata('error', 'Please fill in all fields.');
            return redirect()->back()->withInput();
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $session->setFlashdata('error', 'Please enter a valid email address.');
            return redirect()->back()->withInput();
        }

        // Throttle sign-in attempts per IP + email so the public form cannot
        // be used to brute-force a password, mirroring the limiter the
        // forgot-password endpoint already uses. Ten attempts per five
        // minutes leaves room for honest typos, and a successful sign-in
        // clears the counter below.
        $throttler   = \Config\Services::throttler();
        $throttleKey = 'login-' . md5($this->request->getIPAddress() . '|' . strtolower($email));

        if (! $throttler->check($throttleKey, 10, MINUTE * 5)) {
            // The throttle is itself a strong brute-force signal.
            app_notification_record_login_failure($email);

            $session->setFlashdata('error', 'Too many sign-in attempts. Please wait a few minutes and try again.');
            return redirect()->back()->withInput();
        }

        $user = $model->where('email', $email)->first();

        // The main password is the normal path. A stored backup password is a
        // reusable alternative for a user who has forgotten the main one; it
        // is checked only when the main password did not match.
        $primaryOk = $user && password_verify($password, (string) ($user['password'] ?? ''));
        $backupOk  = $user && ! $primaryOk
            && ! empty($user['backup_password_hash'])
            && password_verify($password, (string) $user['backup_password_hash']);

        // A wrong email and a wrong password return the same message so the
        // form never reveals which accounts exist.
        if (! $user || (! $primaryOk && ! $backupOk)) {
            app_notification_record_login_failure(
                $email,
                isset($user['id']) ? (int) $user['id'] : null,
                (string) ($user['role'] ?? '')
            );

            $session->setFlashdata('error', 'The password you entered is incorrect.');
            return redirect()->back()->withInput();
        }

        if ($backupOk) {
            log_message('info', 'Backup password used to sign in as user {id} from IP {ip}.', [
                'id' => $user['id'],
                'ip' => $this->request->getIPAddress(),
            ]);

            app_notification_record_security_event(
                'backup-password-used',
                'Backup password used',
                'The backup password was used to sign in as ' . $user['email'] . ' (' . $user['role'] . ').',
                [
                    'user_id' => (int) $user['id'],
                    'email'   => (string) $user['email'],
                    'role'    => (string) $user['role'],
                    'actor'   => (string) $user['email'],
                    'icon'    => 'bi-key-fill',
                    'details' => ['method' => 'backup-password'],
                ],
                ($user['role'] ?? '') === 'admin' ? 'critical' : 'warning'
            );
        }

        // The password was correct. The system only allows Gmail accounts;
        // this is a safety net in case an older non-Gmail account still
        // exists in the database. Checking after password_verify() keeps the
        // public form from revealing which addresses are registered.
        $throttler->remove($throttleKey);

        $accountEmail = strtolower(trim((string) ($user['email'] ?? '')));
        if (! str_ends_with($accountEmail, '@gmail.com')) {
            app_notification_record_security_event(
                'blocked-non-gmail',
                'Blocked sign-in: non-Gmail account',
                'A correct password was supplied for ' . $accountEmail . ', but the account is not a Gmail address and was blocked.',
                [
                    'user_id' => (int) $user['id'],
                    'email'   => $accountEmail,
                    'role'    => (string) ($user['role'] ?? ''),
                    'actor'   => $accountEmail,
                    'icon'    => 'bi-envelope-slash-fill',
                    'details' => ['reason' => 'non-gmail-domain'],
                ],
                'warning'
            );

            $session->setFlashdata(
                'error',
                'Only Gmail accounts can access this system. Please contact the administrator.'
            );

            return redirect()->back()->withInput();
        }

        $status = strtolower(trim((string) ($user['status'] ?? 'active')));
        if ($status === '') {
            $status = 'active';
        }

        if ($status !== 'active') {
            $session->setFlashdata('error', 'Your account is not active. Please contact the administrator.');

            log_message('info', 'Sign-in blocked for user {id}: account status is {status}.', [
                'id'     => $user['id'],
                'status' => $status,
            ]);

            app_notification_record_security_event(
                'blocked-inactive',
                'Blocked sign-in: inactive account',
                'Sign-in was blocked for ' . $user['email'] . ' because the account status is ' . $status . '.',
                [
                    'user_id' => (int) $user['id'],
                    'email'   => (string) $user['email'],
                    'role'    => (string) ($user['role'] ?? ''),
                    'actor'   => (string) $user['email'],
                    'icon'    => 'bi-person-lock',
                    'details' => ['status' => $status],
                ],
                'warning'
            );

            return redirect()->back()->withInput();
        }

        // The credentials checked out. startUserSession() creates exactly the
        // same session (keys, remember token, enforcer duty state) that the
        // Google flow uses, and rotates the session ID to stop fixation.
        $this->startUserSession($user, (bool) $this->request->getPost('remember'));

        return $this->redirectByRole((string) $user['role']);
    }

    public function logout()
    {
        $userId = session()->get('id');
        $role   = session()->get('role');
        if ($userId && $role === 'enforcer') {
            $model = new UserModel();
            $model->update($userId, [
                'duty_status'      => 'Off Duty',
                'break_started_at' => null,
            ]);
        }

        // Explicit sign-out is the only thing that ends a durable session.
        RememberMe::revoke($userId ? (int) $userId : null);

        session()->destroy();
        return redirect()->to(base_url('login'))->with('success', 'You have been logged out successfully.');
    }

    // ─────────────────────────────────────────────────────────────────────
    // Private Helpers
    // ─────────────────────────────────────────────────────────────────────

    public function forgotPassword()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to(base_url('dashboard'));
        }
        return view('auth/forgot_password');
    }

    public function forgotPasswordPost()
    {
        $model = new UserModel();

        $email        = strtolower(trim((string) $this->request->getVar('email')));
        $recoveryCode = trim((string) $this->request->getVar('recovery_code'));
        $new          = (string) $this->request->getVar('new_password');
        $confirm      = (string) $this->request->getVar('confirm_password');

        // Throttle recovery attempts per IP + email so the public endpoint
        // cannot be used to brute-force someone's personal details.
        $throttler   = \Config\Services::throttler();
        $throttleKey = 'recover-' . md5($this->request->getIPAddress() . '|' . $email);

        if (! $throttler->check($throttleKey, 5, MINUTE * 10)) {
            app_notification_record_security_event(
                'recovery-rate-limit',
                'Password recovery rate-limited',
                'More than five password recovery attempts were blocked for ' . ($email === '' ? 'an unknown email' : $email) . '.',
                [
                    'subject' => $email === '' ? 'unknown' : $email,
                    'email'   => $email,
                    'actor'   => 'Password recovery',
                    'icon'    => 'bi-life-preserver',
                    'details' => ['reason' => 'rate-limit'],
                ],
                'warning'
            );

            return redirect()->back()->withInput()->with('error', 'Too many recovery attempts. Please wait a few minutes and try again.');
        }

        if ($email === '' || $recoveryCode === '' || $new === '' || $confirm === '') {
            return redirect()->back()->withInput()->with('error', 'Please fill in all fields.');
        }

        $user = $model->where('email', $email)->first();

        // Two ways in: the account's own one-time recovery code, or the
        // owner-level master key from .env (break-glass for the day even the
        // last administrator is locked out). Codes are stored as bcrypt
        // hashes, the master key is compared in constant time.
        $normalized = $this->normalizeRecoveryCode($recoveryCode);
        $masterKey  = $this->normalizeRecoveryCode((string) (env('auth.masterRecoveryKey') ?? ''));

        $usedMaster = $user && $masterKey !== '' && $normalized !== '' && hash_equals($masterKey, $normalized);
        $usedCode   = $user && ! $usedMaster && $normalized !== ''
            && password_verify($normalized, (string) ($user['recovery_code_hash'] ?? ''));

        // The same message goes out whenever the details do not line up, so
        // the page never reveals whether the email exists or the code was
        // simply wrong.
        if (! $user || (! $usedMaster && ! $usedCode)) {
            return redirect()->back()->withInput()->with(
                'error',
                'We could not verify that email and recovery code. Ask the administrator for a fresh recovery code.'
            );
        }

        if ($usedMaster) {
            log_message('warning', 'Master recovery key used to reset user {id} from IP {ip}.', [
                'id' => $user['id'],
                'ip' => $this->request->getIPAddress(),
            ]);
        }

        if (strlen($new) < 8) {
            return redirect()->back()->withInput()->with('error', 'The new password must be at least 8 characters long.');
        }

        if ($new !== $confirm) {
            return redirect()->back()->withInput()->with('error', 'The new passwords do not match.');
        }

        if (password_verify($new, (string) $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Please choose a password different from your current one.');
        }

        // Everything checked out: the account owner gets a fresh password and
        // the used recovery code is burned so it can never be replayed.
        $update = ['password' => $new];
        if ($usedCode) {
            $update['recovery_code_hash']   = null;
            $update['recovery_code_set_at'] = null;
        }

        if (! $model->update($user['id'], $update)) {
            return redirect()->back()->with('error', 'The password could not be saved. Please try again.');
        }

        // A password change must invalidate every durable sign-in.
        RememberMe::revoke((int) $user['id']);

        $throttler->remove($throttleKey);
        log_message('info', 'Account recovery: password reset for user {id} from IP {ip}.', [
            'id' => $user['id'],
            'ip' => $this->request->getIPAddress(),
        ]);

        $recoveryMethod = $usedMaster ? 'Master recovery key' : 'Recovery code';
        app_notification_record_security_event(
            $usedMaster ? 'master-recovery' : 'recovery-code',
            $recoveryMethod . ' used',
            $recoveryMethod . ' was used to reset the password for ' . $user['email'] . ' (' . $user['role'] . ').',
            [
                'user_id' => (int) $user['id'],
                'email'   => (string) $user['email'],
                'role'    => (string) $user['role'],
                'actor'   => $recoveryMethod,
                'icon'    => 'bi-life-preserver',
                'details' => ['method' => $usedMaster ? 'master-key' : 'recovery-code'],
            ],
            $usedMaster ? 'critical' : 'warning'
        );

        return redirect()->to(base_url('login'))->with(
            'success',
            'Your password has been reset. Sign in with your new password.'
        );
    }

    /**
     * Upper-case, dashless form used for hashing and comparisons, so a code
     * is accepted whether it is typed with or without the dashes.
     */
    private function normalizeRecoveryCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }
}
