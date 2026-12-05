<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Services;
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
 *  - Only the bcrypt hash and an expiry are stored. The plaintext code is
 *    returned to the controller once, and is shown to the administrator only
 *    when email delivery fails (manual handover fallback).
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

        $existing = $this->db->table('password_reset_requests')
            ->select('id')
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->get(1)
            ->getRowArray();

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
                $existing = $this->db->table('password_reset_requests')
                    ->select('id')
                    ->where('user_id', $userId)
                    ->where('status', 'pending')
                    ->get(1)
                    ->getRowArray();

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
     * The returned `code` is only safe to display when `email_sent` is false.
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

        $this->recordDelivery($requestId, $mail['ok'], $mail['reason'] ?? '');
        $this->notifyRequestResolved($requestId, 'approved', $adminName, $mail['ok']);

        log_message('info', 'Recovery code issued for user {user} by admin {admin} (request {request}), email {email}.', [
            'user'    => (int) $user['id'],
            'admin'   => $adminId,
            'request' => $requestId,
            'email'   => $mail['ok'] ? 'sent' : 'failed',
        ]);

        return [
            'ok'                => true,
            'message'           => $mail['ok']
                ? 'The recovery code was emailed to ' . self::maskEmail($userEmail) . '.'
                : 'The code was generated, but email delivery failed. Show it once to the verified owner.',
            'request_id'        => $requestId,
            'user'              => $safeUser,
            // Do not hand the plaintext code back on a successful send. It is
            // needed only for the one-time manual handover fallback.
            'code'              => $mail['ok'] ? null : $code,
            'email_sent'        => (bool) $mail['ok'],
            'email_masked'      => self::maskEmail($userEmail),
            'email_error'       => $mail['ok'] ? '' : ($mail['message'] ?? 'Email delivery failed.'),
            'expires_at'        => $codeExpiresAt,
            'expires_at_display' => self::displayTime($codeExpiresAt),
        ];
    }

    /**
     * Administrator-initiated code for a walk-in user whose identity has
     * already been verified. Creates (or resolves) an audit request record so
     * every issued code still has a request trail.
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

        $this->recordDelivery($requestId, $mail['ok'], $mail['reason'] ?? '');

        if ($hadPending) {
            $this->notifyRequestResolved($requestId, 'approved', $adminName, $mail['ok']);
        }

        log_message('info', 'Direct recovery code issued for user {user} by admin {admin} (request {request}), email {email}.', [
            'user'    => $userId,
            'admin'   => $adminId,
            'request' => $requestId,
            'email'   => $mail['ok'] ? 'sent' : 'failed',
        ]);

        return [
            'ok'                => true,
            'message'           => $mail['ok']
                ? 'The recovery code was emailed to ' . self::maskEmail($userEmail) . '.'
                : 'The code was generated, but email delivery failed. Show it once to the verified owner.',
            'request_id'        => $requestId,
            'user'              => $safeUser,
            // See approveRequest(): the plaintext code is only returned when
            // delivery failed and an administrator must hand it over.
            'code'              => $mail['ok'] ? null : $code,
            'email_sent'        => (bool) $mail['ok'],
            'email_masked'      => self::maskEmail($userEmail),
            'email_error'       => $mail['ok'] ? '' : ($mail['message'] ?? 'Email delivery failed.'),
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
        $config   = config('Email');
        $protocol = strtolower(trim((string) ($config->protocol ?? 'mail')));
        $from     = trim((string) ($config->fromEmail ?? '')) ?: trim((string) ($config->SMTPUser ?? ''));

        $configured = $from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL) !== false;

        if ($protocol === 'smtp') {
            $host       = strtolower(trim((string) ($config->SMTPHost ?? '')));
            $configured = $configured && $host !== '';

            // Gmail always requires an authenticated App Password. Other SMTP
            // relays (for example a local mail catcher) may intentionally run
            // without authentication, so only enforce credentials for Gmail.
            if ($host === 'gmail.com' || str_ends_with($host, '.gmail.com')) {
                $configured = $configured
                    && trim((string) ($config->SMTPUser ?? '')) !== ''
                    && trim((string) ($config->SMTPPass ?? '')) !== '';
            }
        }

        if (! $configured) {
            return [
                'configured' => false,
                'message'    => 'Email delivery is not configured. Codes will be shown once for manual handover until Gmail SMTP settings are added to .env.',
            ];
        }

        return [
            'configured' => true,
            'message'    => 'Recovery codes are sent through the configured mail transport.',
        ];
    }

    /**
     * Send the one-time code to the account's registered Gmail address.
     *
     * @return array{ok:bool, reason:string, message:string}
     */
    public function sendCodeEmail(array $user, string $code, string $expiresAt, string $adminName): array
    {
        $to = strtolower(trim((string) ($user['email'] ?? '')));

        if ($to === '' || preg_match('/[\r\n]/', $to) === 1 || ! str_ends_with($to, '@gmail.com') || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return $this->mailFailure('invalid-recipient', 'The account does not have a valid Gmail address.');
        }

        $config = config('Email');
        $from   = trim((string) ($config->fromEmail ?? '')) ?: trim((string) ($config->SMTPUser ?? ''));
        $name   = trim((string) ($config->fromName ?? '')) ?: 'Traffic System';

        if ($from === '' || filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            return $this->mailFailure('sender-not-configured', 'Email delivery is not configured.');
        }

        $protocol = strtolower(trim((string) ($config->protocol ?? 'mail')));
        if ($protocol === 'smtp' && trim((string) ($config->SMTPHost ?? '')) === '') {
            return $this->mailFailure('smtp-not-configured', 'The SMTP server is not configured.');
        }

        $smtpHost = strtolower(trim((string) ($config->SMTPHost ?? '')));

        if ($protocol === 'smtp'
            && ($smtpHost === 'gmail.com' || str_ends_with($smtpHost, '.gmail.com'))
            && (trim((string) ($config->SMTPUser ?? '')) === '' || trim((string) ($config->SMTPPass ?? '')) === '')) {
            return $this->mailFailure('smtp-credentials-not-configured', 'The Gmail SMTP account is not configured.');
        }

        $displayName = $this->displayName($user);
        $expiresText = self::displayTime($expiresAt);

        try {
            $html = view('emails/recovery_code', [
                'displayName' => $displayName,
                'code'        => $code,
                'expiresText' => $expiresText,
                'adminName'   => $adminName,
                'minutes'     => self::CODE_TTL_MINUTES,
            ]);

            $text = view('emails/recovery_code_text', [
                'displayName' => $displayName,
                'code'        => $code,
                'expiresText' => $expiresText,
                'adminName'   => $adminName,
                'minutes'     => self::CODE_TTL_MINUTES,
            ]);

            $email = Services::email($config, false);

            $email->setFrom($from, $name);
            $email->setReplyTo($from, $name);
            $email->setTo($to);
            $email->setSubject('Traffic System - Password recovery code');
            $email->setMailType('html');
            $email->setMessage($html);
            $email->setAltMessage($text);

            if ($email->send(false) !== true) {
                log_message('error', 'Recovery code email could not be sent for user {id}.', [
                    'id' => (int) ($user['id'] ?? 0),
                ]);

                return $this->mailFailure('send-failed', 'The mail server rejected the message.');
            }
        } catch (Throwable $e) {
            log_message('error', 'Recovery code email failed for user {id}: {message}', [
                'id'      => (int) ($user['id'] ?? 0),
                'message' => $e->getMessage(),
            ]);

            return $this->mailFailure('send-failed', 'The recovery email could not be prepared or sent.');
        }

        return ['ok' => true, 'reason' => '', 'message' => ''];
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

    private function recordDelivery(int $requestId, bool $sent, string $reason): void
    {
        if ($requestId <= 0) {
            return;
        }

        try {
            $this->db->table('password_reset_requests')->where('id', $requestId)->update([
                'code_sent_at'    => $sent ? date('Y-m-d H:i:s') : null,
                'delivery_status' => $sent ? 'emailed' : 'manual',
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

        app_notification_event([
            'key'        => 'password-reset-request.' . $requestId,
            'category'   => 'security',
            'type'       => 'password-reset-request',
            'severity'   => 'warning',
            'title'      => 'Password reset request',
            'message'    => $display . ' (' . $email . ') requested a password reset at ' . self::displayTime($requestedAt)
                . '. Verify the requester\'s identity, then approve to email a one-time code.',
            'url'        => base_url('password-reset-requests') . '#request-' . $requestId,
            'icon'       => 'bi-shield-lock',
            'actor'      => $email,
            'details'    => [
                'request_id'   => $requestId,
                'user_id'      => (int) ($user['id'] ?? 0),
                'email'        => $email,
                'requested_at' => $requestedAt,
            ],
        ]);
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
                'approved'  => $emailSent ? 'Password reset approved' : 'Password reset approved - email failed',
                'declined'  => 'Password reset declined',
                'expired'   => 'Password reset request expired',
                'completed' => 'Password reset completed',
                default     => 'Password reset request updated',
            };

            $message = match ($status) {
                'approved' => $emailSent
                    ? $adminName . ' approved the password reset request for ' . $name . '. A one-time code was emailed to ' . $masked . '.'
                    : $adminName . ' approved the password reset request for ' . $name . ', but email delivery failed. The code was shown once for manual handover.',
                'declined' => $adminName . ' declined the password reset request for ' . $name . '.',
                'expired'  => 'The password reset request for ' . $name . ' expired before it was approved.',
                'completed' => 'The password for ' . $name . ' was changed. The recovery request is complete.',
                default    => 'The password reset request for ' . $name . ' was updated.',
            };

            $severity = ($status === 'approved' && ! $emailSent) ? 'critical' : 'info';
            $icon     = match ($status) {
                'approved'  => $emailSent ? 'bi-shield-check' : 'bi-envelope-exclamation',
                'declined'  => 'bi-shield-x',
                'expired'   => 'bi-hourglass-bottom',
                'completed' => 'bi-check2-circle',
                default     => 'bi-shield-lock',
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
