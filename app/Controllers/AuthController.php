<?php

namespace App\Controllers;

use App\Libraries\EmailDeliveryService;
use App\Libraries\GoogleAuth;
use App\Libraries\RecoveryCodeService;
use App\Libraries\RecoveryRequestLimiter;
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

        $recoveryConfig = config('Recovery');
        $showStatus     = (bool) $recoveryConfig->showRequestStatus;
        $pending        = null;

        if ($showStatus) {
            $pending = session()->get('recovery_pending_request');
            $pending = is_array($pending) ? $this->refreshPendingRequest($pending) : null;

            if ($pending === null) {
                session()->remove('recovery_pending_request');
            }
        } else {
            // Keep the safe default deterministic: no detailed status is
            // rendered or retained unless the operator explicitly opts in.
            session()->remove('recovery_pending_request');
        }

        $last = session()->get('recovery_last_submission');

        return view('auth/forgot_password', [
            'supportContact'         => (new SupportContactService())->resolve(),
            'recoveryPending'        => $showStatus && is_array($pending) ? $pending : null,
            'recoveryLastSubmission' => is_array($last) ? $last : null,
            'recoveryRetryAt'        => (int) (session()->getFlashdata('recovery_retry_at') ?? 0),
            'recoveryStatusTtl'      => (int) $recoveryConfig->statusTtlSeconds,
            'showRecoveryStatus'     => $showStatus,
        ]);
    }

    /**
     * Ask the administrator for a recovery code.
     *
     * This endpoint deliberately never issues or emails a code. It only
     * creates a pending request after the administrator can verify the
     * requester. Unknown addresses still receive the same generic response so
     * the form cannot be used to discover which accounts exist.
     *
     * Order matters: the uniform per-network budget is charged for every valid
     * submission, but the tighter email/pair buckets are only charged after
     * the account lookup and the already-pending check. A typo or a duplicate
     * click therefore never burns the real account's budget.
     */
    public function requestRecoveryCode()
    {
        $config     = config('Recovery');
        $showStatus = (bool) $config->showRequestStatus;

        $genericMessage = 'If that Gmail address belongs to an active account, it will be reviewed by an administrator. '
            . 'A one-time code will be emailed to the account\'s registered Gmail only after the request is verified.';
        $duplicateMessage = 'Your request was received. If a request for this address is already awaiting review, '
            . 'it was not duplicated, so the administrator queue is unchanged.';

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $ip    = (string) $this->request->getIPAddress();

        $this->rememberRecoveryEmail($email);

        // A malformed address is the one case where the visitor gets a
        // specific error: it cannot disclose whether an account exists.
        if ($email === '' || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'Enter a valid email address, for example name@gmail.com.');
        }

        // Safe to show again on the next page load: this is the browser's own
        // submission, not a hint about whether the account exists.
        session()->set('recovery_last_submission', [
            'email' => $email,
            'at'    => time(),
        ]);

        $limiter = new RecoveryRequestLimiter($config);
        $service = new RecoveryCodeService();

        // One generous budget is charged for every valid submission, whether
        // or not it matches an account. That makes the throttle warning safe:
        // it never distinguishes a registered address from an unknown one.
        $submission = $limiter->probe($ip);

        if (! $submission['allowed']) {
            return $this->recoveryWaitResponse($submission, $email, $ip);
        }

        // Only active Gmail accounts are eligible. Unknown addresses still get
        // the generic response and never reach the account-specific buckets.
        $user = null;

        if (str_ends_with($email, '@gmail.com')) {
            $user = (new UserModel())
                ->where('email', $email)
                ->where('status', 'active')
                ->first();
        }

        if (! $user) {
            return redirect()->to(base_url('forgot-password'))->with('success', $genericMessage);
        }

        // A waiting request must not be duplicated and must not consume the
        // tight email/IP buckets. This is the case that used to lock people
        // out after three harmless repeat submissions.
        $service->expireStaleRequests();
        $pending = $service->findPendingForUser((int) $user['id']);

        if ($pending) {
            if ($showStatus) {
                // Only show a detailed status when this browser already owns
                // the pending request. Storing a request discovered by
                // guessing an address would confirm that the account exists.
                $sessionPending = session()->get('recovery_pending_request');
                $ownsRequest    = is_array($sessionPending)
                    && (int) ($sessionPending['request_id'] ?? 0) === (int) ($pending['id'] ?? 0)
                    && strtolower(trim((string) ($sessionPending['email'] ?? ''))) === $email;

                if ($ownsRequest) {
                    $this->rememberPendingRequest($email, $pending);
                }
            }

            log_message('info', 'Recovery request for user {id} is already pending; duplicate not created.', [
                'id' => (int) $user['id'],
            ]);

            return redirect()->to(base_url('forgot-password'))->with('success', $duplicateMessage);
        }

        $decision = $limiter->evaluate($email, $ip);

        if (! $decision['allowed']) {
            // Do not show an account-specific retry warning here: that would
            // confirm the address is registered. The uniform per-network
            // budget above is the only limit allowed to produce a visible
            // warning. The request is simply not created.
            log_message('info', 'Recovery request for user {id} was held by an account limit ({reason}); generic response returned.', [
                'id'     => (int) $user['id'],
                'reason' => (string) ($decision['reason'] ?? 'unknown'),
            ]);

            return redirect()->to(base_url('forgot-password'))->with('success', $genericMessage);
        }

        try {
            $result = $service->requestCode(
                $user,
                $ip,
                (string) $this->request->getUserAgent()->getAgentString()
            );
        } catch (\Throwable $e) {
            log_message('error', 'Password reset request could not be created from IP {ip}: {message}', [
                'ip'      => $ip,
                'message' => $e->getMessage(),
            ]);

            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'We could not save your request right now. Please try again.');
        }

        if (! $result['ok']) {
            log_message('error', 'Password reset request was rejected for user {id}: {message}', [
                'id'      => (int) $user['id'],
                'message' => (string) ($result['message'] ?? 'unknown error'),
            ]);

            return redirect()->to(base_url('forgot-password'))
                ->with('error', 'We could not save your request right now. Please try again.');
        }

        if ($result['created']) {
            if ($showStatus) {
                $pending = $service->findPendingForUser((int) $user['id']);

                if ($pending) {
                    $this->rememberPendingRequest($email, $pending);
                }
            }

            return redirect()->to(base_url('forgot-password'))->with('success', $genericMessage);
        }

        // A simultaneous submission won the duplicate-key race. Treat it as
        // the same harmless, quota-free response.
        return redirect()->to(base_url('forgot-password'))->with('success', $duplicateMessage);
    }

    /**
     * Turn a limiter decision into a clear, safe response with a retry time.
     * The message never names the account, so it cannot be used to enumerate
     * registered addresses.
     *
     * @param array{allowed:bool, reason:string, retry_after:int, retry_at:int, message:string} $decision
     */
    private function recoveryWaitResponse(array $decision, string $email, string $ip)
    {
        $seconds = max(1, (int) ($decision['retry_after'] ?? 1));
        $reason  = (string) ($decision['reason'] ?? '');
        $wait    = app_recovery_wait_label($seconds);

        $message = $reason === RecoveryRequestLimiter::SCOPE_COOLDOWN
            ? 'Please wait ' . $wait . ' before requesting another code for this address.'
            : 'Too many recovery requests were sent recently. Please try again in ' . $wait . '.';

        session()->setFlashdata('recovery_retry_at', time() + $seconds);

        log_message('warning', 'Recovery request throttled ({reason}) from IP {ip} for {email}.', [
            'reason'  => $reason,
            'ip'      => $ip,
            'email'   => app_recovery_mask_email($email),
        ]);

        return redirect()->to(base_url('forgot-password'))->with('warning', $message);
    }

    /**
     * @param array<string, mixed> $pending
     */
    private function rememberPendingRequest(string $email, array $pending): void
    {
        session()->set('recovery_pending_request', [
            'email'        => strtolower(trim((string) ($pending['email'] ?? $email))),
            'request_id'   => (int) ($pending['id'] ?? 0),
            'requested_at' => (string) ($pending['requested_at'] ?? ''),
            'expires_at'   => (string) ($pending['expires_at'] ?? ''),
        ]);
    }

    /**
     * Refresh the browser's own request from the database so the page can
     * show "approved", "declined", "expired" or "completed" instead of a
     * forever-pending notice. Only the request id stored in this session is
     * queried, and the email must still match, so this never discloses another
     * visitor's request.
     *
     * @param array<string, mixed> $pending
     *
     * @return array<string, mixed>|null
     */
    private function refreshPendingRequest(array $pending): ?array
    {
        $requestId = (int) ($pending['request_id'] ?? 0);
        $email     = strtolower(trim((string) ($pending['email'] ?? '')));

        if ($requestId <= 0 || $email === '') {
            return null;
        }

        try {
            $row = db_connect()->table('password_reset_requests')
                ->select('id, email, status, requested_at, expires_at, code_expires_at, code_sent_at, delivery_status, approved_at, completed_at')
                ->where('id', $requestId)
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
            // A transient database problem must not blank the page; keep the
            // session copy rather than claiming the request is gone.
            log_message('error', 'Could not refresh recovery request {request}: {message}', [
                'request' => $requestId,
                'message' => $e->getMessage(),
            ]);

            return $pending;
        }

        if (! $row) {
            return null;
        }

        if (strtolower(trim((string) ($row['email'] ?? ''))) !== $email) {
            return null;
        }

        return array_merge($pending, $row);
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

            $this->rememberRecoveryEmail($email);
            return redirect()->back()->with('error', 'Too many recovery attempts. Please wait a few minutes and try again.');
        }

        if ($email === '' || $recoveryCode === '' || $new === '' || $confirm === '') {
            $this->rememberRecoveryEmail($email);
            return redirect()->back()->with('error', 'Please fill in all fields.');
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

        // Codes now expire. Older rows have no explicit expiry, so the service
        // applies a bounded lifetime from their creation time. The expiry check
        // only runs after the hash matches; this means the friendlier "expired"
        // message cannot be used to probe for account existence.
        $codeExpired = false;
        if ($usedCode) {
            $codeExpiresAt = RecoveryCodeService::effectiveCodeExpiry($user);
            // A matching hash with no usable timestamp is treated as expired:
            // an undated credential must never become an eternal password
            // bypass. Every code generated by this app writes both timestamps.
            $codeExpired = $codeExpiresAt === null
                || strtotime($codeExpiresAt) === false
                || strtotime($codeExpiresAt) < time();

            if ($codeExpired) {
                $usedCode = false;

                // Remove the dead credential so it cannot linger in the
                // database. The expiry message below is only shown after the
                // submitted code actually matched this account's hash.
                $model->update((int) $user['id'], [
                    'recovery_code_hash'       => null,
                    'recovery_code_set_at'     => null,
                    'recovery_code_expires_at' => null,
                ]);
            }
        }

        if ($user && $codeExpired) {
            $this->rememberRecoveryEmail($email);
            return redirect()->back()->with(
                'error',
                'That recovery code has expired. Request a fresh code from the administrator.'
            );
        }

        // A code-based reset is only valid for an account that is still active
        // and still uses its registered Gmail address. The master key remains
        // the deliberate break-glass path for an administrator.
        $codeAccountEligible = $user
            && strtolower(trim((string) ($user['status'] ?? ''))) === 'active'
            && str_ends_with(strtolower(trim((string) ($user['email'] ?? ''))), '@gmail.com');

        // The same message goes out whenever the details do not line up, so
        // the page never reveals whether the email exists, the account state,
        // or whether the code was simply wrong.
        if (! $user || (! $usedMaster && (! $usedCode || ! $codeAccountEligible))) {
            $this->rememberRecoveryEmail($email);
            return redirect()->back()->with(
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

        if (strlen($new) < 10) {
            $this->rememberRecoveryEmail($email);
            return redirect()->back()->with('error', 'The new password must be at least 10 characters long.');
        }

        if ($new !== $confirm) {
            $this->rememberRecoveryEmail($email);
            return redirect()->back()->with('error', 'The new passwords do not match.');
        }

        if (password_verify($new, (string) $user['password'])) {
            $this->rememberRecoveryEmail($email);
            return redirect()->back()->with('error', 'Please choose a password different from your current one.');
        }

        // Everything checked out: the account owner gets a fresh password and
        // any outstanding recovery code is burned so it can never be replayed.
        // This also applies when the break-glass master key is used: changing
        // the password invalidates every pending recovery credential and any
        // legacy backup password that an administrator may have set earlier.
        $update = [
            'password'                 => $new,
            'auth_version'             => max(1, (int) ($user['auth_version'] ?? 1)) + 1,
            'backup_password_hash'     => null,
            'backup_password_set_at'   => null,
            'recovery_code_hash'       => null,
            'recovery_code_set_at'     => null,
            'recovery_code_expires_at' => null,
        ];

        if (! $model->update($user['id'], $update)) {
            return redirect()->back()->with('error', 'The password could not be saved. Please try again.');
        }

        // Close the matching admin request so the request page and the
        // notification feed reflect that the reset actually finished.
        (new RecoveryCodeService())->markCompletedForUser((int) $user['id']);

        // A password change must invalidate every durable sign-in. The
        // auth_version bump above catches sessions that are still open.
        RememberMe::revoke((int) $user['id']);

        $throttler->remove($throttleKey);
        $ipAddress = (string) $this->request->getIPAddress();
        log_message('info', 'Account recovery: password reset for user {id} from IP {ip}.', [
            'id' => $user['id'],
            'ip' => $ipAddress,
        ]);

        // Send a confirmation to the registered Gmail address. A delivery
        // failure must never undo or block the password reset.
        try {
            (new EmailDeliveryService())->sendPasswordChanged($user, date('Y-m-d H:i:s'), $ipAddress);
        } catch (\Throwable $e) {
            log_message('error', 'Password changed confirmation could not be sent for user {id}: {message}', [
                'id'      => (int) $user['id'],
                'message' => $e->getMessage(),
            ]);
        }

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

        // The recovery is finished; do not show a stale "awaiting review"
        // card if this browser returns to the forgot-password page.
        session()->remove('recovery_pending_request');
        session()->remove('recovery_last_submission');
        session()->remove('recovery_retry_at');

        return redirect()->to(base_url('login'))->with(
            'success',
            'Your password has been reset. Sign in with your new password.'
        );
    }

    /**
     * Preserve only the email field on a recovery error. Using withInput()
     * here would flash the submitted new password and confirmation into the
     * session, which is exactly what this flow must never do.
     */
    private function rememberRecoveryEmail(string $email): void
    {
        session()->setFlashdata('_ci_old_input', [
            'get'  => [],
            'post' => ['email' => $email],
        ]);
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
