<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/**
 * Password recovery request + one-time code workflow.
 *
 * Security model:
 *  - A public request never issues a code. It only creates a pending record
 *    and alerts the administrators.
 *  - An administrator must confirm that the requester's identity was verified
 *    before a code is issued.
 *  - The code is emailed only to the Gmail address already stored on the
 *    account, never to an address supplied by the requester.
 *  - Delivery is mandatory. No code is generated until the sender is
 *    configured, and a failed send invalidates the code and returns the
 *    request to the pending queue. The plaintext is never handed over.
 *  - Only the bcrypt hash and an expiry are stored.
 *  - Codes and requests both expire, and a used code is burned.
 */
class RecoveryCodeService
{
    public const REQUEST_TTL_HOURS       = 24;
    public const CODE_TTL_MINUTES        = 60;
    public const SETUP_CODE_TTL_HOURS    = 24;
    public const LEGACY_CODE_TTL_HOURS   = 24;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Mark pending requests past their deadline as expired and release the
     * one-pending-request-per-user key.
     */
    public function expireStaleRequests(): int
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('password_reset_requests')
            ->where('status', 'pending')
            ->where('expires_at <=', $now)
            ->update([
                'status'     => 'expired',
                'active_key' => null,
                'updated_at' => $now,
            ]);

        return $this->db->affectedRows();
    }

    /**
     * Latest unexpired pending request for an account. The controller uses
     * this before charging any rate limit, so re-submitting while a request is
     * already waiting costs nothing and never creates a duplicate alert.
     *
     * @return array<string, mixed>|null
     */
    public function findPendingForUser(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $row = $this->db->table('password_reset_requests')
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Create a pending request for a verified user account. The caller is
     * responsible for checking that the account exists, is active and is a
     * Gmail account; the routine re-checks the basic shape as a safety net.
     *
     * @return array{ok:bool, created:bool, duplicate:bool, request_id:int, message:string}
     */
    public function requestCode(array $user, string $ip = '', string $userAgent = ''): array
    {
        $userId = (int) ($user['id'] ?? 0);
        $email  = strtolower(trim((string) ($user['email'] ?? '')));
        $status = strtolower(trim((string) ($user['status'] ?? '')));

        if ($userId <= 0 || $email === '' || $status !== 'active' || ! str_ends_with($email, '@gmail.com')) {
            return $this->failure('That account is not eligible for Gmail delivery.');
        }

        $this->expireStaleRequests();

        $existing = $this->findPendingForUser($userId);

        if ($existing) {
            return [
                'ok'         => true,
                'created'    => false,
                'duplicate'  => true,
                'request_id' => (int) $existing['id'],
                'message'    => 'A request is already waiting for administrator review.',
            ];
        }

        $now       = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . self::REQUEST_TTL_HOURS . ' hours'));

        $this->db->transBegin();

        try {
            $this->db->table('password_reset_requests')->insert([
                'user_id'       => $userId,
                'email'         => $email,
                'source'        => 'self_service',
                'status'        => 'pending',
                'active_key'    => 'user-' . $userId,
                'requested_at'  => $now,
                'expires_at'    => $expiresAt,
                'requested_ip'  => $this->shorten($ip, 45),
                'user_agent'    => $this->shorten($userAgent, 255),
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            $requestId = (int) $this->db->insertID();
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            // A simultaneous submission may have won the unique active_key
            // race. Treat that as the same duplicate response, not an error.
            if ($this->isDuplicateKey($e)) {
                $existing = $this->findPendingForUser($userId);

                if ($existing) {
                    return [
                        'ok'         => true,
                        'created'    => false,
                        'duplicate'  => true,
                        'request_id' => (int) $existing['id'],
                        'message'    => 'A request is already waiting for administrator review.',
                    ];
                }
            }

            log_message('error', 'Password reset request could not be saved for user {id}: {message}', [
                'id'      => $userId,
                'message' => $e->getMessage(),
            ]);

            return $this->failure('The request could not be saved. Please try again.');
        }

        try {
            $this->notifyRequestCreated($requestId, $user, $now);
        } catch (Throwable $e) {
            // The request is already safely stored. A notification problem must
            // not turn a successful submission into a public error page.
            log_message('error', 'Password reset request {request} was saved but its notification failed: {message}', [
                'request' => $requestId,
                'message' => $e->getMessage(),
            ]);
        }

        log_message('info', 'Password reset request {request} created for user {id} from IP {ip}.', [
            'request' => $requestId,
            'id'      => $userId,
            'ip'      => $ip,
        ]);

        return [
            'ok'         => true,
            'created'    => true,
            'duplicate'  => false,
            'request_id' => $requestId,
            'message'    => 'The administrator has been notified.',
        ];
    }

    /**
     * Administrator approval. Atomically claims the pending request, writes a
     * fresh one-time code, and emails it to the registered Gmail address.
     *
     * The code is issued only when the mail server accepts the email. A
     * delivery failure invalidates the code and returns the request to the
     * pending queue so the administrator can fix the sender and retry.
     *
     * @return array{ok:bool, message:string, request_id?:int, user?:array, code?:string|null, email_sent?:bool, email_masked?:string, email_error?:string, expires_at?:string, expires_at_display?:string}
     */
    public function approveRequest(int $requestId, int $adminId, string $adminName): array
    {
        $this->expireStaleRequests();

        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            $request = $this->db->query(
                'SELECT * FROM password_reset_requests WHERE id = ? FOR UPDATE',
                [$requestId]
            )->getRowArray();

            if (! $request) {
                $this->db->transRollback();

                return $this->failure('That password reset request no longer exists.');
            }

            if ((string) $request['status'] !== 'pending') {
                $this->db->transRollback();

                return $this->failure(match ((string) $request['status']) {
                    'approved' => 'This request has already been approved.',
                    'declined' => 'This request was already declined.',
                    'expired'  => 'This request has expired. Ask the user to submit a new request.',
                    'completed' => 'This request was already completed.',
                    default    => 'This request is no longer pending.',
                });
            }

            // A pending request with a missing or malformed deadline must be
            // treated as expired, never as an eternal authorization.
            $requestExpiresAt = strtotime((string) ($request['expires_at'] ?? ''));

            if ($requestExpiresAt === false || $requestExpiresAt < time()) {
                $this->db->table('password_reset_requests')->where('id', $requestId)->update([
                    'status'     => 'expired',
                    'active_key' => null,
                    'updated_at' => $now,
                ]);
                $this->db->transCommit();
                $this->notifyRequestResolved($requestId, 'expired', $adminName, false);

                return $this->failure('This request has expired. Ask the user to submit a new request.');
            }

            $user = $this->db->query(
                'SELECT * FROM users WHERE id = ? FOR UPDATE',
                [(int) $request['user_id']]
            )->getRowArray();

            if (! $user) {
                $this->db->table('password_reset_requests')->where('id', $requestId)->update([
                    'status'      => 'declined',
                    'active_key'  => null,
                    'verified_by' => $adminId,
                    'verified_at' => $now,
                    'updated_at'  => $now,
                ]);
                $this->db->transCommit();
                $this->notifyRequestResolved($requestId, 'declined', $adminName, false);

                return $this->failure('The account for this request no longer exists.');
            }

            $userEmail = strtolower(trim((string) ($user['email'] ?? '')));
            $status    = strtolower(trim((string) ($user['status'] ?? '')));

            if ($status !== 'active' || ! str_ends_with($userEmail, '@gmail.com')) {
                $this->db->table('password_reset_requests')->where('id', $requestId)->update([
                    'status'      => 'declined',
                    'active_key'  => null,
                    'verified_by' => $adminId,
                    'verified_at' => $now,
                    'updated_at'  => $now,
                ]);
                $this->db->transCommit();
                $this->notifyRequestResolved($requestId, 'declined', $adminName, false);

                return $this->failure('The account is not active or is not a Gmail account, so a code was not issued.');
            }

            $delivery = $this->deliveryPreflight();

            if (! $delivery['ok']) {
                $this->db->transRollback();

                return $delivery;
            }

            $code          = self::generateCode();
            $codeExpiresAt = date('Y-m-d H:i:s', time() + self::CODE_TTL_MINUTES * 60);

            $this->db->table('users')->where('id', (int) $user['id'])->update([
                'recovery_code_hash'       => password_hash(self::normalizeCode($code), PASSWORD_DEFAULT),
                'recovery_code_set_at'     => $now,
                'recovery_code_expires_at' => $codeExpiresAt,
                'updated_at'               => $now,
            ]);

            $this->db->table('password_reset_requests')->where('id', $requestId)->update([
                'email'            => $userEmail,
                'status'           => 'approved',
                'active_key'       => null,
                'verified_by'      => $adminId,
                'verified_at'      => $now,
                'approved_at'      => $now,
                'code_expires_at'  => $codeExpiresAt,
                'updated_at'       => $now,
            ]);

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'Password reset request {request} could not be approved: {message}', [
                'request' => $requestId,
                'message' => $e->getMessage(),
            ]);

            return $this->failure('The request could not be approved. Please try again.');
        }

        $safeUser = $this->safeUser($user);
        $mail     = $this->sendCodeEmail($safeUser, $code, $codeExpiresAt, $adminName);

        if (! $mail['ok']) {
            $this->rollbackIssuedCode($requestId, (int) $user['id'], (string) ($mail['message'] ?? 'The recovery email could not be sent.'));
            $this->notifyRequestResolved($requestId, 'delivery-failed', $adminName, false);

            log_message('warning', 'Recovery code for user {user} was invalidated because request {request} could not be emailed.', [
                'user'    => (int) $user['id'],
                'request' => $requestId,
            ]);

            return $this->failure('The recovery code email could not be sent, so no code was issued. The request is back in the pending queue; fix the mail settings and approve it again.');
        }

        $this->recordDelivery($requestId, true, '');
        $this->notifyRequestResolved($requestId, 'approved', $adminName, true);

        log_message('info', 'Recovery code issued for user {user} by admin {admin} (request {request}), email sent.', [
            'user'    => (int) $user['id'],
            'admin'   => $adminId,
            'request' => $requestId,
        ]);

        return [
            'ok'                => true,
            'message'           => 'The recovery code was emailed to ' . self::maskEmail($userEmail) . '.',
            'request_id'        => $requestId,
            'user'              => $safeUser,
            // The plaintext code never leaves the mail transport.
            'code'              => null,
            'email_sent'        => true,
            'email_masked'      => self::maskEmail($userEmail),
            'email_error'       => '',
            'expires_at'        => $codeExpiresAt,
            'expires_at_display' => self::displayTime($codeExpiresAt),
        ];
    }

    /**
     * Administrator-initiated code for a walk-in user whose identity has
     * already been verified. Creates (or resolves) an audit request record so
     * every issued code still has a request trail.
     *
     * Delivery is mandatory: when the email is rejected, the code is
     * invalidated and the request returns to the pending queue.
     *
     * @return array{ok:bool, message:string, request_id?:int, user?:array, code?:string|null, email_sent?:bool, email_masked?:string, email_error?:string, expires_at?:string, expires_at_display?:string, had_pending?:bool}
     */
    public function generateDirect(int $userId, int $adminId, string $adminName): array
    {
        $this->expireStaleRequests();

        $now          = date('Y-m-d H:i:s');
        $hadPending   = false;
        $requestId    = 0;
        $code         = '';
        $codeExpiresAt = '';
        $safeUser     = [];
        $userEmail    = '';

        $this->db->transBegin();

        try {
            $user = $this->db->query(
                'SELECT * FROM users WHERE id = ? FOR UPDATE',
                [$userId]
            )->getRowArray();

            if (! $user) {
                $this->db->transRollback();

                return $this->failure('User not found.');
            }

            $userEmail = strtolower(trim((string) ($user['email'] ?? '')));
            $status    = strtolower(trim((string) ($user['status'] ?? '')));

            if ($status !== 'active') {
                $this->db->transRollback();

                return $this->failure('The account is not active, so a recovery code was not issued.');
            }

            if (! str_ends_with($userEmail, '@gmail.com')) {
                $this->db->transRollback();

                return $this->failure('Only Gmail accounts can receive a recovery code.');
            }

            $delivery = $this->deliveryPreflight();

            if (! $delivery['ok']) {
                $this->db->transRollback();

                return $delivery;
            }

            $pending = $this->db->query(
                'SELECT * FROM password_reset_requests WHERE user_id = ? AND status = ? FOR UPDATE',
                [$userId, 'pending']
            )->getRowArray();

            $hadPending = (bool) $pending;
            $code       = self::generateCode();
            $codeExpiresAt = date('Y-m-d H:i:s', time() + self::CODE_TTL_MINUTES * 60);

            $this->db->table('users')->where('id', $userId)->update([
                'recovery_code_hash'       => password_hash(self::normalizeCode($code), PASSWORD_DEFAULT),
                'recovery_code_set_at'     => $now,
                'recovery_code_expires_at' => $codeExpiresAt,
                'updated_at'               => $now,
            ]);

            if ($pending) {
                $requestId = (int) $pending['id'];

                $this->db->table('password_reset_requests')->where('id', $requestId)->update([
                    'email'           => $userEmail,
                    'status'          => 'approved',
                    'active_key'      => null,
                    'verified_by'     => $adminId,
                    'verified_at'     => $now,
                    'approved_at'     => $now,
                    'code_expires_at' => $codeExpiresAt,
                    'updated_at'      => $now,
                ]);
            } else {
                $this->db->table('password_reset_requests')->insert([
                    'user_id'         => $userId,
                    'email'           => $userEmail,
                    'source'          => 'admin',
                    'status'          => 'approved',
                    'active_key'      => null,
                    'requested_at'    => $now,
                    'expires_at'      => date('Y-m-d H:i:s', strtotime('+' . self::REQUEST_TTL_HOURS . ' hours')),
                    'verified_by'     => $adminId,
                    'verified_at'     => $now,
                    'approved_at'     => $now,
                    'code_expires_at' => $codeExpiresAt,
                    'requested_ip'    => $this->shorten($this->requestIp(), 45),
                    'user_agent'      => $this->shorten($this->userAgent(), 255),
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $requestId = (int) $this->db->insertID();
            }

            $this->db->transCommit();
            $safeUser = $this->safeUser($user);
        } catch (Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'Direct recovery code could not be generated for user {id}: {message}', [
                'id'      => $userId,
                'message' => $e->getMessage(),
            ]);

            return $this->failure('The recovery code could not be generated. Please try again.');
        }

        $mail = $this->sendCodeEmail($safeUser, $code, $codeExpiresAt, $adminName);

        if (! $mail['ok']) {
            $this->rollbackIssuedCode($requestId, $userId, (string) ($mail['message'] ?? 'The recovery email could not be sent.'));
            $this->notifyRequestResolved($requestId, 'delivery-failed', $adminName, false);

            log_message('warning', 'Direct recovery code for user {user} was invalidated because request {request} could not be emailed.', [
                'user'    => $userId,
                'request' => $requestId,
            ]);

            return $this->failure('The recovery code email could not be sent, so no code was issued. The request is in the pending queue; fix the mail settings and approve it again.');
        }

        $this->recordDelivery($requestId, true, '');

        if ($hadPending) {
            $this->notifyRequestResolved($requestId, 'approved', $adminName, true);
        }

        log_message('info', 'Direct recovery code issued for user {user} by admin {admin} (request {request}), email sent.', [
            'user'    => $userId,
            'admin'   => $adminId,
            'request' => $requestId,
        ]);

        return [
            'ok'                => true,
            'message'           => 'The recovery code was emailed to ' . self::maskEmail($userEmail) . '.',
            'request_id'        => $requestId,
            'user'              => $safeUser,
            // The plaintext code never leaves the mail transport.
            'code'              => null,
            'email_sent'        => true,
            'email_masked'      => self::maskEmail($userEmail),
            'email_error'       => '',
            'expires_at'        => $codeExpiresAt,
            'expires_at_display' => self::displayTime($codeExpiresAt),
            'had_pending'       => $hadPending,
        ];
    }

    /**
     * Decline a pending request. Declining never generates or changes a code.
     */
    public function declineRequest(int $requestId, int $adminId, string $adminName): array
    {
        $this->expireStaleRequests();

        $now = date('Y-m-d H:i:s');

        $this->db->table('password_reset_requests')
            ->where('id', $requestId)
            ->where('status', 'pending')
            ->update([
                'status'      => 'declined',
                'active_key'  => null,
                'verified_by' => $adminId,
                'verified_at' => $now,
                'updated_at'  => $now,
            ]);

        if ($this->db->affectedRows() < 1) {
            $row = $this->db->table('password_reset_requests')->select('status')->where('id', $requestId)->get(1)->getRowArray();

            return $this->failure(match ((string) ($row['status'] ?? '')) {
                'expired'  => 'This request has already expired.',
                'approved' => 'This request was already approved.',
                'declined' => 'This request was already declined.',
                'completed' => 'This request was already completed.',
                default    => 'This request is no longer pending.',
            });
        }

        $this->notifyRequestResolved($requestId, 'declined', $adminName, false);

        log_message('info', 'Password reset request {request} was declined by admin {admin}.', [
            'request' => $requestId,
            'admin'   => $adminId,
        ]);

        return ['ok' => true, 'message' => 'The password reset request was declined.'];
    }

    /**
     * Close the latest approved request for a user after their password was
     * actually changed. This keeps the admin inbox accurate.
     */
    public function markCompletedForUser(int $userId): void
    {
        try {
            $row = $this->db->table('password_reset_requests')
                ->select('id')
                ->where('user_id', $userId)
                ->where('status', 'approved')
                ->orderBy('approved_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();

            if (! $row) {
                return;
            }

            $now = date('Y-m-d H:i:s');

            $this->db->table('password_reset_requests')
                ->where('id', (int) $row['id'])
                ->update([
                    'status'       => 'completed',
                    'completed_at' => $now,
                    'updated_at'   => $now,
                ]);

            $this->notifyRequestResolved((int) $row['id'], 'completed', 'System', true);
        } catch (Throwable $e) {
            log_message('error', 'Could not mark password reset request completed for user {id}: {message}', [
                'id'      => $userId,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Current mail transport status for the admin UI. Never exposes credentials.
     *
     * @return array{configured:bool, message:string}
     */
    public function mailStatus(): array
    {
        try {
            $status = (new EmailDeliveryService())->status();

            return [
                'configured' => (bool) ($status['configured'] ?? false),
                'message'    => (string) ($status['message'] ?? 'Password recovery email is not configured.'),
            ];
        } catch (Throwable $e) {
            log_message('error', 'Recovery email status could not be read: {class}', [
                'class' => $e::class,
            ]);

            return [
                'configured' => false,
                'message'    => 'Password recovery email is not configured. Open the Password Recovery Email page to add the sender.',
            ];
        }
    }

    /**
     * Send the one-time code to the account's registered Gmail address.
     *
     * @return array{ok:bool, reason:string, message:string}
     */
    public function sendCodeEmail(array $user, string $code, string $expiresAt, string $adminName): array
    {
        try {
            return (new EmailDeliveryService())->sendRecoveryCode($user, $code, $expiresAt, $adminName);
        } catch (Throwable $e) {
            log_message('error', 'Recovery code email failed for user {id}: {class}', [
                'id'    => (int) ($user['id'] ?? 0),
                'class' => $e::class,
            ]);

            return $this->mailFailure('send-failed', 'The recovery email could not be prepared or sent.');
        }
    }

    /**
     * Expiry that applies to a stored code. New rows carry an explicit value;
     * older rows fall back to a bounded lifetime from their creation time.
     */
    public static function effectiveCodeExpiry(array $user): ?string
    {
        $expires = trim((string) ($user['recovery_code_expires_at'] ?? ''));
        if ($expires !== '' && strtotime($expires) !== false) {
            return $expires;
        }

        $setAt = trim((string) ($user['recovery_code_set_at'] ?? ''));
        if ($setAt !== '' && strtotime($setAt) !== false) {
            return date('Y-m-d H:i:s', strtotime($setAt) + self::LEGACY_CODE_TTL_HOURS * 3600);
        }

        return null;
    }

    /**
     * Turn an email address into a display-safe form such as ma***@gmail.com.
     */
    public static function maskEmail(string $email): string
    {
        $email = trim($email);
        if ($email === '' || ! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $length = strlen($local);
        $keep   = min(2, max(1, $length));

        return substr($local, 0, $keep)
            . str_repeat('*', max(3, $length - $keep))
            . '@' . $domain;
    }

    /**
     * Codes are stored and compared in a dashless upper-case form, so the
     * user may type them with or without the visual dashes.
     */
    public static function normalizeCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    /**
     * 12 hex characters in three readable groups = 48 bits of entropy.
     * The public endpoint is rate-limited on top of that.
     */
    public static function generateCode(): string
    {
        return strtoupper(implode('-', str_split(bin2hex(random_bytes(6)), 4)));
    }

    public static function displayTime(string $datetime): string
    {
        $timestamp = strtotime($datetime);

        return $timestamp === false
            ? $datetime
            : date('M j, Y g:i A T', $timestamp);
    }

    /**
     * Recovery is email-only: refuse to issue a code when the sender is not
     * configured. A configured sender can still reject a message at send
     * time, in which case the code is rolled back after the attempt.
     *
     * @return array{ok:bool, message:string}
     */
    private function deliveryPreflight(): array
    {
        try {
            $status = (new EmailDeliveryService())->status();
        } catch (Throwable $e) {
            log_message('error', 'Recovery email status could not be checked: {class}', [
                'class' => $e::class,
            ]);

            return $this->failure('The recovery email status could not be checked. Fix the mail settings and try again.');
        }

        if (! ($status['configured'] ?? false)) {
            return $this->failure('Password recovery email is not configured, so no code was issued. Configure and test the sender first.');
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * Invalidate a code whose email was rejected and put the request back in
     * the pending queue. No plaintext code is returned to any caller.
     */
    private function rollbackIssuedCode(int $requestId, int $userId, string $reason): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            $this->db->table('users')->where('id', $userId)->update([
                'recovery_code_hash'       => null,
                'recovery_code_set_at'     => null,
                'recovery_code_expires_at' => null,
                'updated_at'               => $now,
            ]);

            // A new request could have been submitted while the email was in
            // flight. Do not fight it for the unique active_key; the newer
            // pending request remains the one the administrator will approve.
            $otherPending = $this->db->table('password_reset_requests')
                ->where('user_id', $userId)
                ->where('status', 'pending')
                ->where('id !=', $requestId)
                ->countAllResults() > 0;

            $this->db->table('password_reset_requests')->where('id', $requestId)->update([
                'status'          => 'pending',
                'active_key'      => $otherPending ? null : 'user-' . $userId,
                'verified_by'     => null,
                'verified_at'     => null,
                'approved_at'     => null,
                'code_expires_at' => null,
                'code_sent_at'    => null,
                'delivery_status' => 'failed',
                'updated_at'      => $now,
            ]);

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            log_message('error', 'Could not invalidate recovery code for request {request} after delivery failed: {message}', [
                'request' => $requestId,
                'message' => $e->getMessage(),
            ]);
        }

        log_message('error', 'Recovery code email was not delivered for request {request}; code invalidated and request returned to pending. Reason: {reason}', [
            'request' => $requestId,
            'reason'  => $reason,
        ]);
    }

    private function recordDelivery(int $requestId, bool $sent, string $reason): void
    {
        if ($requestId <= 0) {
            return;
        }

        try {
            $this->db->table('password_reset_requests')->where('id', $requestId)->update([
                'code_sent_at'    => $sent ? date('Y-m-d H:i:s') : null,
                'delivery_status' => $sent ? 'emailed' : 'failed',
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Could not record recovery code delivery for request {request}: {message}', [
                'request' => $requestId,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function notifyRequestCreated(int $requestId, array $user, string $requestedAt): void
    {
        $display = $this->displayName($user);
        $email   = (string) ($user['email'] ?? '');

        // Tell the in-app record whether email delivery is actually usable.
        // Without this an administrator sees a request but has no way to know
        // why no alert email ever arrived.
        $mailStatus = ['configured' => false, 'message' => ''];

        try {
            $mailStatus = (new EmailDeliveryService())->status();
        } catch (Throwable $e) {
            log_message('error', 'Recovery email status could not be read for request {request}: {message}', [
                'request' => $requestId,
                'message' => $e->getMessage(),
            ]);
        }

        $message = $display . ' (' . $email . ') requested a password reset at ' . self::displayTime($requestedAt)
            . '. Verify the requester\'s identity, then approve to email a one-time code.';

        if (! ($mailStatus['configured'] ?? false)) {
            $message .= ' Admin email alerts are not configured, so this queue is the only alert.';
        }

        app_notification_event([
            'key'        => 'password-reset-request.' . $requestId,
            'category'   => 'security',
            'type'       => 'password-reset-request',
            'severity'   => 'warning',
            'title'      => 'Password reset request',
            'message'    => $message,
            'url'        => base_url('password-reset-requests') . '#request-' . $requestId,
            'icon'       => 'bi-shield-lock',
            'actor'      => $email,
            'details'    => [
                'request_id'   => $requestId,
                'user_id'      => (int) ($user['id'] ?? 0),
                'email'        => $email,
                'requested_at' => $requestedAt,
                'email_configured' => (bool) ($mailStatus['configured'] ?? false),
            ],
        ]);

        $this->notifyAdminsByEmail($requestId, $user, $requestedAt, $mailStatus);
    }

    /**
     * Email every active administrator so a request does not sit unseen
     * because one administrator is away. In-app notifications remain the
     * durable record; this is only a faster nudge.
     *
     * @param array{configured?:bool, message?:string} $mailStatus
     */
    private function notifyAdminsByEmail(int $requestId, array $user, string $requestedAt, array $mailStatus): void
    {
        // The public request already succeeded. Balancing the queue remains
        // the administrator's job until email is configured.
        if (! ($mailStatus['configured'] ?? false)) {
            return;
        }

        try {
            $admins = $this->db->table('users')
                ->select('id, username, email, firstname, lastname')
                ->where('role', 'admin')
                ->where('status', 'active')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            if ($admins === []) {
                return;
            }

            $mailer    = new EmailDeliveryService();
            $reviewUrl = base_url('password-reset-requests') . '#request-' . $requestId;

            foreach ($admins as $admin) {
                $result = $mailer->sendAdminPasswordRequestAlert(
                    $admin,
                    $user,
                    $requestId,
                    $requestedAt,
                    $reviewUrl
                );

                if (! $result['ok']) {
                    log_message('error', 'Reset-request alert could not be emailed to administrator {id} for request {request}: {message}', [
                        'id'      => (int) ($admin['id'] ?? 0),
                        'request' => $requestId,
                        'message' => (string) ($result['message'] ?? 'unknown delivery error'),
                    ]);
                }
            }
        } catch (Throwable $e) {
            log_message('error', 'Reset-request administrator alerts failed for request {request}: {message}', [
                'request' => $requestId,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function notifyRequestResolved(int $requestId, string $status, string $adminName, bool $emailSent): void
    {
        try {
            $request = $this->db->table('password_reset_requests')
                ->where('id', $requestId)
                ->get(1)
                ->getRowArray();

            if (! $request) {
                return;
            }

            $email = (string) ($request['email'] ?? '');
            $name  = trim((string) ($request['email'] ?? 'the account'));
            $masked = self::maskEmail($email);

            $title = match ($status) {
                'approved'        => $emailSent ? 'Password reset approved' : 'Password reset approved - email failed',
                'delivery-failed' => 'Password reset email failed',
                'declined'        => 'Password reset declined',
                'expired'         => 'Password reset request expired',
                'completed'       => 'Password reset completed',
                default           => 'Password reset request updated',
            };

            $message = match ($status) {
                'approved' => $emailSent
                    ? $adminName . ' approved the password reset request for ' . $name . '. A one-time code was emailed to ' . $masked . '.'
                    : $adminName . ' approved the password reset request for ' . $name . ', but the code email could not be sent. No code was issued.',
                'delivery-failed' => $adminName . ' approved the password reset request for ' . $name . ', but the code email could not be sent. No code was issued and the request is back in the pending queue.',
                'declined' => $adminName . ' declined the password reset request for ' . $name . '.',
                'expired'  => 'The password reset request for ' . $name . ' expired before it was approved.',
                'completed' => 'The password for ' . $name . ' was changed. The recovery request is complete.',
                default    => 'The password reset request for ' . $name . ' was updated.',
            };

            $severity = ($status === 'delivery-failed' || ($status === 'approved' && ! $emailSent)) ? 'critical' : 'info';
            $icon     = match ($status) {
                'approved'        => $emailSent ? 'bi-shield-check' : 'bi-envelope-exclamation',
                'delivery-failed' => 'bi-envelope-exclamation',
                'declined'        => 'bi-shield-x',
                'expired'         => 'bi-hourglass-bottom',
                'completed'       => 'bi-check2-circle',
                default           => 'bi-shield-lock',
            };

            app_notification_event([
                'key'         => 'password-reset-request.' . $requestId,
                'category'    => 'security',
                'type'        => 'password-reset-request',
                'severity'    => $severity,
                'title'       => $title,
                'message'     => $message,
                'url'         => base_url('password-reset-requests') . '#request-' . $requestId,
                'icon'        => $icon,
                'actor'       => $adminName,
                'occurrences' => 1,
                'details'     => [
                    'request_id'  => $requestId,
                    'status'      => $status,
                    'email_sent'  => $emailSent,
                    'email'       => $email,
                ],
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Could not update password request notification {request}: {message}', [
                'request' => $requestId,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function displayName(array $user): string
    {
        // The recovery flow must work even when the optional name-suffix
        // helper is not deployed. Prefer the shared helper when present.
        $full = function_exists('user_full_name')
            ? user_full_name($user)
            : trim(implode(' ', array_filter([
                trim((string) ($user['firstname'] ?? '')),
                trim((string) ($user['lastname'] ?? '')),
            ], static fn (string $part): bool => $part !== '')));

        if ($full !== '') {
            return $full;
        }

        $username = trim((string) ($user['username'] ?? ''));

        return $username !== '' ? $username : 'An account owner';
    }

    private function safeUser(array $user): array
    {
        return [
            'id'        => (int) ($user['id'] ?? 0),
            'username'  => (string) ($user['username'] ?? ''),
            'email'     => (string) ($user['email'] ?? ''),
            'firstname' => (string) ($user['firstname'] ?? ''),
            'lastname'  => (string) ($user['lastname'] ?? ''),
            'role'      => (string) ($user['role'] ?? ''),
            'status'    => (string) ($user['status'] ?? ''),
        ];
    }

    private function requestIp(): string
    {
        try {
            return (string) service('request')->getIPAddress();
        } catch (Throwable $e) {
            return '';
        }
    }

    private function userAgent(): string
    {
        try {
            return (string) service('request')->getUserAgent()->getAgentString();
        } catch (Throwable $e) {
            return '';
        }
    }

    private function shorten(string $value, int $length): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }

    /**
     * @return array{ok:bool, reason:string, message:string}
     */
    private function mailFailure(string $reason, string $message): array
    {
        return ['ok' => false, 'reason' => $reason, 'message' => $message];
    }

    /**
     * @return array{ok:false, created:false, duplicate:false, request_id:0, message:string}
     */
    private function failure(string $message): array
    {
        return [
            'ok'         => false,
            'created'    => false,
            'duplicate'  => false,
            'request_id' => 0,
            'message'    => $message,
        ];
    }

    private function isDuplicateKey(Throwable $e): bool
    {
        if ((int) $e->getCode() === 1062) {
            return true;
        }

        $message = strtolower($e->getMessage());

        return str_contains($message, 'duplicate entry')
            || str_contains($message, 'unique constraint')
            || str_contains($message, 'duplicate key');
    }
}
