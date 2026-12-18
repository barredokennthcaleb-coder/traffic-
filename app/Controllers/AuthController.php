<?php

namespace App\Controllers;

use App\Libraries\GoogleAuth;
use App\Libraries\RememberMe;
use App\Libraries\SupportContactService;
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
            'supportContact' => (new SupportContactService())->resolve(),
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
        // be used to brute-force a password. Ten attempts per five minutes
        // leaves room for honest typos, and a successful sign-in clears the
        // counter below.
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

    public function csrfToken()
    {
        return $this->response->setJSON(['token' => csrf_hash()]);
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

}
