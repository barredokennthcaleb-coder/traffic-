<?php

namespace App\Libraries;

use App\Models\EmailDeliverySettingModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Config\Services;
use Config\Email as EmailConfig;
use Throwable;

/**
 * Resolves and uses the system's outbound email sender.
 *
 * Priority:
 *  1. An administrator-saved SMTP sender in email_delivery_settings.
 *  2. The existing email.* values in .env (backwards compatibility).
 *
 * Recovery codes are still sent only to the Gmail address already stored on
 * the user account. This class only controls the *sender*.
 */
class EmailDeliveryService
{
    private const DEFAULT_FROM_NAME = 'Traffic System';
    private const DEFAULT_SMTP_HOST = 'smtp.gmail.com';
    private const DEFAULT_SMTP_PORT = 587;
    private const DEFAULT_SMTP_CRYPTO = 'tls';

    private ?BaseConnection $db;
    private CredentialCipher $cipher;
    private ?EmailDeliverySettingModel $model = null;
    private string $resolutionError = '';

    public function __construct(?BaseConnection $db = null, ?CredentialCipher $cipher = null)
    {
        $this->db     = $db;
        $this->cipher = $cipher ?? new CredentialCipher();
    }

    /**
     * Status for the admin screens and for the recovery queue. Never returns
     * the password or any other secret.
     *
     * @return array{
     *   configured: bool,
     *   message: string,
     *   source: string,
     *   encryption_ready: bool,
     *   from_email: string,
     *   from_name: string,
     *   smtp_host: string,
     *   smtp_port: int,
     *   smtp_crypto: string,
     *   last_tested_at: ?string,
     *   last_test_ok: ?bool,
     *   last_test_error: ?string
     * }
     */
    public function status(): array
    {
        $settings        = $this->resolveSettings();
        $encryptionReady = $this->cipher->isReady();

        if ($settings === null) {
            $message = match ($this->resolutionError) {
                'credential-decryption-failed' => 'The saved App Password cannot be decrypted. Re-enter it on the Password Recovery Email page.',
                'settings-table-missing'       => 'Password recovery email is not configured. The settings table is missing; run "php spark migrate", then save the sender here.',
                default                        => 'Password recovery email is not configured. Add the Gmail address and 16-character App Password below. Codes cannot be issued until delivery is configured.',
            };

            if (! $encryptionReady) {
                $message = 'Password recovery email cannot store credentials because the application encryption key is missing. Run "php spark key:generate", then save the sender here.';
            }

            return [
                'configured'       => false,
                'message'          => $message,
                'source'           => 'none',
                'encryption_ready' => $encryptionReady,
                'from_email'       => '',
                'from_name'        => self::DEFAULT_FROM_NAME,
                'smtp_host'        => self::DEFAULT_SMTP_HOST,
                'smtp_port'        => self::DEFAULT_SMTP_PORT,
                'smtp_crypto'      => self::DEFAULT_SMTP_CRYPTO,
                'last_tested_at'   => null,
                'last_test_ok'     => null,
                'last_test_error'  => null,
            ];
        }

        $error = $this->usabilityError($settings);

        if ($error !== null) {
            return [
                'configured'       => false,
                'message'          => $error,
                'source'           => (string) $settings['source'],
                'encryption_ready' => $encryptionReady,
                'from_email'       => (string) $settings['from_email'],
                'from_name'        => (string) $settings['from_name'],
                'smtp_host'        => (string) $settings['smtp_host'],
                'smtp_port'        => (int) $settings['smtp_port'],
                'smtp_crypto'      => (string) $settings['smtp_crypto'],
                'last_tested_at'   => $settings['last_tested_at'] ?? null,
                'last_test_ok'     => $settings['last_test_ok'] ?? null,
                'last_test_error'  => $settings['last_test_error'] ?? null,
            ];
        }

        return [
            'configured'       => true,
            'message'          => 'Recovery codes are emailed through ' . $settings['smtp_host'] . ' from ' . $settings['from_email'] . '.',
            'source'           => (string) $settings['source'],
            'encryption_ready' => $encryptionReady,
            'from_email'       => (string) $settings['from_email'],
            'from_name'        => (string) $settings['from_name'],
            'smtp_host'        => (string) $settings['smtp_host'],
            'smtp_port'        => (int) $settings['smtp_port'],
            'smtp_crypto'      => (string) $settings['smtp_crypto'],
            'last_tested_at'   => $settings['last_tested_at'] ?? null,
            'last_test_ok'     => $settings['last_test_ok'] ?? null,
            'last_test_error'  => $settings['last_test_error'] ?? null,
        ];
    }

    /**
     * Values the settings form may display. It never includes the password.
     *
     * @return array{
     *   source: string,
     *   has_saved: bool,
     *   has_password: bool,
     *   from_email: string,
     *   from_name: string,
     *   smtp_host: string,
     *   smtp_port: int,
     *   smtp_crypto: string,
     *   smtp_user: string,
     *   last_tested_at: ?string,
     *   last_test_ok: ?bool,
     *   last_test_error: ?string,
     *   resolution_error: string
     * }
     */
    public function settingsForDisplay(): array
    {
        $row       = $this->rawRow();
        $settings  = $this->resolveSettings();
        $hasSaved  = $row !== null;
        $hasPassword = $settings !== null
            && trim((string) ($settings['smtp_pass'] ?? '')) !== '';

        $values = $row ?? $settings;

        return [
            'source'           => (string) ($settings['source'] ?? 'none'),
            'has_saved'        => $hasSaved,
            'has_password'     => $hasPassword,
            'from_email'       => (string) ($values['from_email'] ?? ''),
            'from_name'        => (string) ($values['from_name'] ?? self::DEFAULT_FROM_NAME),
            'smtp_host'        => (string) ($values['smtp_host'] ?? self::DEFAULT_SMTP_HOST),
            'smtp_port'        => (int) ($values['smtp_port'] ?? self::DEFAULT_SMTP_PORT),
            'smtp_crypto'      => (string) ($values['smtp_crypto'] ?? self::DEFAULT_SMTP_CRYPTO),
            'smtp_user'        => (string) ($values['smtp_user'] ?? ''),
            'last_tested_at'   => $values['last_tested_at'] ?? null,
            'last_test_ok'     => isset($values['last_test_ok']) ? (bool) $values['last_test_ok'] : null,
            'last_test_error'  => $values['last_test_error'] ?? null,
            'resolution_error' => $this->resolutionError,
        ];
    }

    /**
     * Validate and save the sender. The saved password is reused when the
     * password field is left blank.
     *
     * @return array{ok:bool, message:string}
     */
    public function save(array $input): array
    {
        if (! $this->hasSettingsTable() || $this->model() === null) {
            return $this->failure('The email settings table is missing. Run "php spark migrate" and try again.');
        }

        if (! $this->cipher->isReady()) {
            return $this->failure('The application encryption key is missing. Run "php spark key:generate" and try again.');
        }

        $existing         = $this->model()->current();
        $existingPassword = '';

        if ($existing !== null) {
            $candidate = $this->cipher->decrypt((string) ($existing['smtp_pass_encrypted'] ?? ''));

            if (is_string($candidate)) {
                $existingPassword = $candidate;
            }
        } else {
            // When the sender currently comes from .env, "leave blank to keep
            // it" must also work while the administrator saves the first
            // database-backed copy.
            $resolved = $this->resolveSettings();

            if ($resolved !== null && $resolved['source'] === 'env') {
                $existingPassword = (string) ($resolved['smtp_pass'] ?? '');
            }
        }

        $hasExistingPassword = $existingPassword !== '';

        $validation = self::validateSettings($input, $hasExistingPassword);

        if (! $validation['ok']) {
            return $this->failure($validation['message']);
        }

        $values = $validation['values'];

        if (! empty($values['keep_password'])) {
            if ($existingPassword === '') {
                return $this->failure('The saved password cannot be decrypted. Enter the Gmail App Password again.');
            }

            $values['smtp_pass'] = $existingPassword;
        }

        $encrypted = $this->cipher->encrypt($values['smtp_pass']);

        if ($encrypted === null) {
            return $this->failure('The email password could not be encrypted. Check the application encryption key and try again.');
        }

        $data = [
            'provider'            => 'smtp',
            'from_email'          => $values['from_email'],
            'from_name'           => $values['from_name'],
            'smtp_host'           => $values['smtp_host'],
            'smtp_port'           => $values['smtp_port'],
            'smtp_crypto'         => $values['smtp_crypto'],
            'smtp_user'           => $values['smtp_user'],
            'smtp_pass_encrypted' => $encrypted,
            'last_tested_at'      => null,
            'last_test_ok'        => null,
            'last_test_error'     => null,
        ];

        try {
            if ($existing !== null) {
                $this->model()->update((int) $existing['id'], $data);
            } else {
                $this->model()->insert($data);
            }
        } catch (Throwable $e) {
            log_message('error', 'Email delivery settings could not be saved: {class}', [
                'class' => $e::class,
            ]);

            return $this->failure('The password recovery email settings could not be saved. Please try again.');
        }

        return [
            'ok'      => true,
            'message' => 'Password recovery email settings saved. Send a test email to confirm Gmail accepts the App Password.',
        ];
    }

    /**
     * Remove the saved settings. If email.* values exist in .env they become
     * the fallback again.
     *
     * @return array{ok:bool, message:string}
     */
    public function clear(): array
    {
        if (! $this->hasSettingsTable() || $this->model() === null) {
            return $this->failure('There are no saved password recovery email settings to remove.');
        }

        try {
            $db = $this->database();

            if ($db === null) {
                return $this->failure('The saved password recovery email settings could not be removed.');
            }

            $db->table('email_delivery_settings')->where('id >', 0)->delete();
        } catch (Throwable $e) {
            log_message('error', 'Email delivery settings could not be cleared: {class}', [
                'class' => $e::class,
            ]);

            return $this->failure('The saved password recovery email settings could not be removed.');
        }

        return [
            'ok'      => true,
            'message' => 'Saved password recovery email settings removed.',
        ];
    }

    /**
     * Send a test message through the currently resolved sender.
     *
     * @return array{ok:bool, message:string, detail:string}
     */
    public function test(string $to = ''): array
    {
        $settings = $this->resolveSettings();

        if ($settings === null) {
            return $this->testFailure($this->status()['message']);
        }

        $error = $this->usabilityError($settings);

        if ($error !== null) {
            return $this->testFailure($error);
        }

        $to = strtolower(trim($to));

        if ($to === '') {
            $to = (string) $settings['from_email'];
        }

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return $this->testFailure('Enter a valid email address for the test.');
        }

        $sentAt = date('Y-m-d H:i:s');

        $html = view('emails/delivery_test', [
            'fromEmail' => (string) $settings['from_email'],
            'sentAt'    => $sentAt,
        ]);

        $text = view('emails/delivery_test_text', [
            'fromEmail' => (string) $settings['from_email'],
            'sentAt'    => $sentAt,
        ]);

        $result = $this->sendMessage(
            $to,
            'Traffic System - Password recovery email test',
            $html,
            $text
        );

        if (($settings['source'] ?? '') === 'database' && ! empty($settings['id'])) {
            $this->recordTestResult((int) $settings['id'], $result);
        }

        if ($result['ok']) {
            return [
                'ok'      => true,
                'message' => 'Test email sent to ' . self::maskEmail($to) . '. Check the inbox and spam folder.',
                'detail'  => '',
            ];
        }

        return $this->testFailure($result['message'], $result['detail'] ?? '');
    }

    /**
     * Send the one-time password recovery code. The recipient must already be
     * a Gmail address stored on the account.
     *
     * @return array{ok:bool, reason:string, message:string}
     */
    public function sendRecoveryCode(array $user, string $code, string $expiresAt, string $adminName): array
    {
        $to = strtolower(trim((string) ($user['email'] ?? '')));

        if ($to === ''
            || preg_match('/[\r\n]/', $to) === 1
            || ! str_ends_with($to, '@gmail.com')
            || filter_var($to, FILTER_VALIDATE_EMAIL) === false
        ) {
            return $this->mailFailure('invalid-recipient', 'The account does not have a valid Gmail address.');
        }

        $settings = $this->resolveSettings();

        if ($settings === null) {
            return $this->mailFailure('sender-not-configured', $this->status()['message']);
        }

        $error = $this->usabilityError($settings);

        if ($error !== null) {
            return $this->mailFailure('smtp-credentials-not-configured', $error);
        }

        $displayName = $this->displayName($user);
        $expiresText = self::displayTime($expiresAt);

        try {
            $html = view('emails/recovery_code', [
                'displayName' => $displayName,
                'code'        => $code,
                'expiresText' => $expiresText,
                'adminName'   => $adminName,
                'minutes'     => 60,
            ]);

            $text = view('emails/recovery_code_text', [
                'displayName' => $displayName,
                'code'        => $code,
                'expiresText' => $expiresText,
                'adminName'   => $adminName,
                'minutes'     => 60,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Recovery code email could not be rendered for user {id}: {class}', [
                'id'    => (int) ($user['id'] ?? 0),
                'class' => $e::class,
            ]);

            return $this->mailFailure('send-failed', 'The recovery email could not be prepared.');
        }

        $result = $this->sendMessage(
            $to,
            'Traffic System - Password recovery code',
            $html,
            $text
        );

        if (! $result['ok']) {
            return $this->mailFailure($result['reason'], $result['message']);
        }

        return ['ok' => true, 'reason' => '', 'message' => ''];
    }

    /**
     * Confirm to the account owner that their password changed.
     *
     * This is deliberately a confirmation only: it never contains a password,
     * a recovery code, or any credential. If delivery fails the caller keeps
     * the successful reset and simply logs the problem.
     *
     * @return array{ok:bool, reason:string, message:string}
     */
    public function sendPasswordChanged(array $user, string $changedAt, string $ip = ''): array
    {
        $to = strtolower(trim((string) ($user['email'] ?? '')));

        if ($to === ''
            || preg_match('/[\r\n]/', $to) === 1
            || ! str_ends_with($to, '@gmail.com')
            || filter_var($to, FILTER_VALIDATE_EMAIL) === false
        ) {
            return $this->mailFailure('invalid-recipient', 'The account does not have a valid Gmail address.');
        }

        $settings = $this->resolveSettings();

        if ($settings === null) {
            return $this->mailFailure('sender-not-configured', $this->status()['message']);
        }

        $error = $this->usabilityError($settings);

        if ($error !== null) {
            return $this->mailFailure('smtp-credentials-not-configured', $error);
        }

        $displayName = $this->displayName($user);
        $changedText = self::displayTime($changedAt);

        try {
            $html = view('emails/password_changed', [
                'displayName' => $displayName,
                'changedText' => $changedText,
                'ipAddress'   => $ip,
            ]);

            $text = view('emails/password_changed_text', [
                'displayName' => $displayName,
                'changedText' => $changedText,
                'ipAddress'   => $ip,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Password-changed email could not be rendered for user {id}: {class}', [
                'id'    => (int) ($user['id'] ?? 0),
                'class' => $e::class,
            ]);

            return $this->mailFailure('send-failed', 'The password-changed email could not be prepared.');
        }

        $result = $this->sendMessage(
            $to,
            'Traffic System - Your password was changed',
            $html,
            $text
        );

        if (! $result['ok']) {
            return $this->mailFailure($result['reason'], $result['message']);
        }

        return ['ok' => true, 'reason' => '', 'message' => ''];
    }

    /**
     * Alert an administrator that a new password-reset request is waiting.
     *
     * The message contains no code and no new password. It points at the
     * review queue so an administrator can verify the requester first.
     *
     * @return array{ok:bool, reason:string, message:string}
     */
    public function sendAdminPasswordRequestAlert(
        array $admin,
        array $requester,
        int $requestId,
        string $requestedAt,
        string $reviewUrl
    ): array {
        $to = strtolower(trim((string) ($admin['email'] ?? '')));

        if ($to === ''
            || preg_match('/[\r\n]/', $to) === 1
            || filter_var($to, FILTER_VALIDATE_EMAIL) === false
        ) {
            return $this->mailFailure('invalid-recipient', 'The administrator does not have a valid email address.');
        }

        $settings = $this->resolveSettings();

        if ($settings === null) {
            return $this->mailFailure('sender-not-configured', $this->status()['message']);
        }

        $error = $this->usabilityError($settings);

        if ($error !== null) {
            return $this->mailFailure('smtp-credentials-not-configured', $error);
        }

        $adminName      = $this->displayName($admin);
        $requesterName  = $this->displayName($requester);
        $requesterEmail = self::maskEmail((string) ($requester['email'] ?? ''));
        $requestedText  = self::displayTime($requestedAt);

        try {
            $html = view('emails/password_request_admin', [
                'adminName'           => $adminName,
                'requesterName'       => $requesterName,
                'requesterEmailMasked'=> $requesterEmail,
                'requestedText'       => $requestedText,
                'requestId'           => $requestId,
                'reviewUrl'           => $reviewUrl,
            ]);

            $text = view('emails/password_request_admin_text', [
                'adminName'           => $adminName,
                'requesterName'       => $requesterName,
                'requesterEmailMasked'=> $requesterEmail,
                'requestedText'       => $requestedText,
                'requestId'           => $requestId,
                'reviewUrl'           => $reviewUrl,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Administrator reset alert could not be rendered for request {request}: {class}', [
                'request' => $requestId,
                'class'   => $e::class,
            ]);

            return $this->mailFailure('send-failed', 'The administrator alert could not be prepared.');
        }

        $result = $this->sendMessage(
            $to,
            'Traffic System - New password reset request',
            $html,
            $text
        );

        if (! $result['ok']) {
            return $this->mailFailure($result['reason'], $result['message']);
        }

        return ['ok' => true, 'reason' => '', 'message' => ''];
    }

    /**
     * @return array{ok:bool, reason:string, message:string, detail?:string}
     */
    private function sendMessage(string $to, string $subject, string $html, string $text): array
    {
        $settings = $this->resolveSettings();

        if ($settings === null) {
            return [
                'ok'      => false,
                'reason'  => 'sender-not-configured',
                'message' => $this->status()['message'],
                'detail'  => '',
            ];
        }

        $error = $this->usabilityError($settings);

        if ($error !== null) {
            return [
                'ok'      => false,
                'reason'  => 'smtp-credentials-not-configured',
                'message' => $error,
                'detail'  => '',
            ];
        }

        try {
            $config = clone config(EmailConfig::class);

            $config->protocol       = 'smtp';
            $config->SMTPHost       = (string) $settings['smtp_host'];
            $config->SMTPPort       = (int) $settings['smtp_port'];
            $config->SMTPCrypto     = (string) $settings['smtp_crypto'];
            $config->SMTPUser       = (string) $settings['smtp_user'];
            $config->SMTPPass       = (string) $settings['smtp_pass'];
            $config->SMTPAuthMethod = 'login';
            $config->SMTPTimeout    = 20;
            $config->fromEmail      = (string) $settings['from_email'];
            $config->fromName       = (string) $settings['from_name'];
            $config->mailType       = 'html';
            $config->validate       = true;

            $email = Services::email($config, false);

            $email->setFrom((string) $settings['from_email'], (string) $settings['from_name']);
            $email->setReplyTo((string) $settings['from_email'], (string) $settings['from_name']);
            $email->setTo($to);
            $email->setSubject($subject);
            $email->setMailType('html');
            $email->setMessage($html);
            $email->setAltMessage($text);

            if ($email->send(false) !== true) {
                $detail = $this->sanitizeSmtpDetail($email->printDebugger([]));

                log_message('error', 'Outbound email was rejected by {host} while sending to {to}. Detail: {detail}', [
                    'host'   => (string) $settings['smtp_host'],
                    'to'     => self::maskEmail($to),
                    'detail' => $detail,
                ]);

                return [
                    'ok'      => false,
                    'reason'  => 'send-failed',
                    'message' => 'The mail server rejected the message. Check the Gmail App Password and email settings, then try again.',
                    'detail'  => $detail,
                ];
            }
        } catch (Throwable $e) {
            // Do not log the exception message: SMTP libraries can include
            // server conversation details that are not needed in the log.
            log_message('error', 'Outbound email could not be sent to {to} through {host}: {class}', [
                'to'    => self::maskEmail($to),
                'host'  => (string) ($settings['smtp_host'] ?? ''),
                'class' => $e::class,
            ]);

            return [
                'ok'      => false,
                'reason'  => 'send-failed',
                'message' => 'The recovery email could not be prepared or sent. Check the password recovery email settings.',
                'detail'  => '',
            ];
        }

        return ['ok' => true, 'reason' => '', 'message' => ''];
    }

    /**
     * Pure validation used by the controller and unit tests.
     *
     * @return array{ok:bool, message:string, values:array}
     */
    public static function validateSettings(array $input, bool $hasExistingPassword = false): array
    {
        $fromEmail        = strtolower(trim((string) ($input['from_email'] ?? '')));
        $fromName         = trim((string) ($input['from_name'] ?? ''));
        $host             = strtolower(trim((string) ($input['smtp_host'] ?? '')));
        $port             = (int) ($input['smtp_port'] ?? self::DEFAULT_SMTP_PORT);
        $crypto           = strtolower(trim((string) ($input['smtp_crypto'] ?? '')));
        $cryptoProvided   = array_key_exists('smtp_crypto', $input);
        $user             = strtolower(trim((string) ($input['smtp_user'] ?? '')));
        $rawPassword      = (string) ($input['smtp_pass'] ?? '');

        $host = preg_replace('#^(smtp|smtps|tls|ssl)://#i', '', $host) ?? $host;
        $host = rtrim($host, '/');

        if ($fromName === '') {
            $fromName = self::DEFAULT_FROM_NAME;
        }

        if ($host === '') {
            $host = self::DEFAULT_SMTP_HOST;
        }

        // An absent encryption field means "use the provider default", while
        // an explicitly submitted empty value means "no encryption" for a
        // non-Gmail relay. Gmail rejects the latter below.
        if (! $cryptoProvided) {
            $crypto = $port === 465 ? 'ssl' : self::DEFAULT_SMTP_CRYPTO;
        }

        if ($user === '' && self::isGmailHost($host)) {
            $user = $fromEmail;
        }

        $password = self::isGmailHost($host)
            ? self::normalizeAppPassword($rawPassword)
            : trim($rawPassword);

        $errors = [];

        if ($fromEmail === '' || filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Enter a valid sender email address.';
        } elseif (strlen($fromEmail) > 191) {
            $errors[] = 'The sender email address is too long.';
        }

        if (strlen($fromName) > 120) {
            $errors[] = 'The sender name must be 120 characters or fewer.';
        }

        if (! self::isValidHost($host)) {
            $errors[] = 'Enter a valid SMTP host, for example smtp.gmail.com.';
        }

        if ($port < 1 || $port > 65535) {
            $errors[] = 'The SMTP port must be between 1 and 65535.';
        }

        if (! in_array($crypto, ['', 'tls', 'ssl'], true)) {
            $errors[] = 'The SMTP encryption must be TLS, SSL, or none.';
        }

        if ($user === '') {
            $errors[] = 'Enter the SMTP username (the Gmail address).';
        } elseif (strlen($user) > 191) {
            $errors[] = 'The SMTP username is too long.';
        }

        if (self::isGmailHost($host)) {
            if ($user !== $fromEmail) {
                $errors[] = 'For Gmail, the sender address and SMTP username must be the same Gmail address.';
            }

            if ($password !== '' && strlen($password) !== 16) {
                $errors[] = 'Gmail App Passwords are exactly 16 characters after spaces are removed. You entered '
                    . strlen($password)
                    . ' characters. Use the App Password generated by Google, not your normal Gmail password.';
            }

            if ($port !== 465 && $port !== 587) {
                $errors[] = 'Gmail SMTP uses port 587 with TLS or port 465 with SSL.';
            }

            if ($port === 587 && $crypto !== 'tls') {
                $errors[] = 'Use TLS encryption with Gmail SMTP port 587.';
            }

            if ($port === 465 && $crypto !== 'ssl') {
                $errors[] = 'Use SSL encryption with Gmail SMTP port 465.';
            }
        }

        if ($password === '' && ! $hasExistingPassword) {
            $errors[] = 'Enter the SMTP password or App Password.';
        }

        if (strlen($password) > 255) {
            $errors[] = 'The SMTP password is too long.';
        }

        if ($errors !== []) {
            return [
                'ok'      => false,
                'message' => implode(' ', $errors),
                'values'  => [],
            ];
        }

        return [
            'ok'      => true,
            'message' => '',
            'values'  => [
                'provider'      => 'smtp',
                'from_email'    => $fromEmail,
                'from_name'     => $fromName,
                'smtp_host'     => $host,
                'smtp_port'     => $port,
                'smtp_crypto'   => $crypto,
                'smtp_user'     => $user,
                'smtp_pass'     => $password,
                'keep_password' => $password === '' && $hasExistingPassword,
            ],
        ];
    }

    public static function normalizeAppPassword(string $value): string
    {
        $value = trim($value);

        // Google displays App Passwords in groups separated by spaces. Copying
        // from that screen can also introduce non-breaking or zero-width
        // characters, which are invisible but would otherwise make a valid
        // 16-character password fail the length check.
        $normalized = preg_replace('/[\s\p{Z}\p{Cf}]+/u', '', $value);

        if ($normalized === null) {
            // Fall back for non-UTF-8 input; App Passwords are ASCII anyway.
            $normalized = preg_replace('/\s+/', '', $value) ?? $value;
        }

        return (string) $normalized;
    }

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

    public static function displayTime(string $datetime): string
    {
        $timestamp = strtotime($datetime);

        return $timestamp === false
            ? $datetime
            : date('M j, Y g:i A T', $timestamp);
    }

    private function usabilityError(array $settings): ?string
    {
        $fromEmail = strtolower(trim((string) ($settings['from_email'] ?? '')));
        $host      = strtolower(trim((string) ($settings['smtp_host'] ?? '')));
        $user      = strtolower(trim((string) ($settings['smtp_user'] ?? '')));
        $password  = (string) ($settings['smtp_pass'] ?? '');
        $port      = (int) ($settings['smtp_port'] ?? 0);
        $crypto    = strtolower(trim((string) ($settings['smtp_crypto'] ?? '')));

        if (self::isGmailHost($host)) {
            $password = self::normalizeAppPassword($password);
        }

        if ($fromEmail === '' || filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
            return 'The saved sender address is not valid. Update it on the Password Recovery Email page.';
        }

        if ($host === '' || ! self::isValidHost($host)) {
            return 'The saved SMTP host is not valid. Update it on the Password Recovery Email page.';
        }

        if ($user === '') {
            return 'The saved SMTP username is missing. Update it on the Password Recovery Email page.';
        }

        if ($password === '') {
            return 'The saved SMTP password is missing. Re-enter the Gmail App Password on the Password Recovery Email page.';
        }

        if ($port < 1 || $port > 65535) {
            return 'The saved SMTP port is not valid. Update it on the Password Recovery Email page.';
        }

        if (! in_array($crypto, ['', 'tls', 'ssl'], true)) {
            return 'The saved SMTP encryption setting is not valid. Update it on the Password Recovery Email page.';
        }

        if (self::isGmailHost($host)) {
            if ($user !== $fromEmail) {
                return 'For Gmail, the sender address and SMTP username must be the same Gmail address.';
            }

            if (strlen($password) !== 16) {
                return 'Gmail requires a 16-character App Password. Re-enter it on the Password Recovery Email page.';
            }

            if ($port !== 465 && $port !== 587) {
                return 'Gmail SMTP uses port 587 with TLS or port 465 with SSL. Update the port on the Password Recovery Email page.';
            }

            if ($port === 587 && $crypto !== 'tls') {
                return 'Use TLS encryption with Gmail SMTP port 587.';
            }

            if ($port === 465 && $crypto !== 'ssl') {
                return 'Use SSL encryption with Gmail SMTP port 465.';
            }
        }

        return null;
    }

    /**
     * @return array{source:string, id?:int, provider:string, from_email:string, from_name:string, smtp_host:string, smtp_port:int, smtp_crypto:string, smtp_user:string, smtp_pass:string, last_tested_at:?string, last_test_ok:?bool, last_test_error:?string}|null
     */
    private function resolveSettings(): ?array
    {
        $this->resolutionError = '';

        $row = $this->rawRow();

        if ($row !== null) {
            $password = $this->cipher->decrypt((string) ($row['smtp_pass_encrypted'] ?? ''));

            if (! is_string($password) || $password === '') {
                $this->resolutionError = 'credential-decryption-failed';

                return null;
            }

            return [
                'source'         => 'database',
                'id'             => (int) $row['id'],
                'provider'       => (string) ($row['provider'] ?? 'smtp'),
                'from_email'     => (string) ($row['from_email'] ?? ''),
                'from_name'      => (string) ($row['from_name'] ?? self::DEFAULT_FROM_NAME),
                'smtp_host'      => (string) ($row['smtp_host'] ?? self::DEFAULT_SMTP_HOST),
                'smtp_port'      => (int) ($row['smtp_port'] ?? self::DEFAULT_SMTP_PORT),
                'smtp_crypto'    => (string) ($row['smtp_crypto'] ?? self::DEFAULT_SMTP_CRYPTO),
                'smtp_user'      => (string) ($row['smtp_user'] ?? ''),
                'smtp_pass'      => $password,
                'last_tested_at' => $row['last_tested_at'] ?? null,
                'last_test_ok'   => isset($row['last_test_ok']) ? (bool) $row['last_test_ok'] : null,
                'last_test_error' => $row['last_test_error'] ?? null,
            ];
        }

        $config   = clone config(EmailConfig::class);
        $protocol = strtolower(trim((string) ($config->protocol ?? 'smtp')));

        $from = trim((string) ($config->fromEmail ?? '')) ?: trim((string) ($config->SMTPUser ?? ''));
        $user = trim((string) ($config->SMTPUser ?? ''));
        $pass = (string) ($config->SMTPPass ?? '');

        if ($protocol !== 'smtp' || $from === '' || $user === '' || $pass === '') {
            if (! $this->hasSettingsTable()) {
                $this->resolutionError = 'settings-table-missing';
            }

            return null;
        }

        return [
            'source'         => 'env',
            'provider'       => 'smtp',
            'from_email'     => strtolower($from),
            'from_name'      => trim((string) ($config->fromName ?? '')) ?: self::DEFAULT_FROM_NAME,
            'smtp_host'      => strtolower(trim((string) ($config->SMTPHost ?? ''))) ?: self::DEFAULT_SMTP_HOST,
            'smtp_port'      => (int) ($config->SMTPPort ?? self::DEFAULT_SMTP_PORT),
            'smtp_crypto'    => strtolower(trim((string) ($config->SMTPCrypto ?? ''))) ?: self::DEFAULT_SMTP_CRYPTO,
            'smtp_user'      => strtolower($user),
            'smtp_pass'      => $pass,
            'last_tested_at' => null,
            'last_test_ok'   => null,
            'last_test_error' => null,
        ];
    }

    private function rawRow(): ?array
    {
        if (! $this->hasSettingsTable() || $this->model() === null) {
            return null;
        }

        try {
            return $this->model()->current();
        } catch (Throwable $e) {
            log_message('error', 'Email delivery settings could not be read: {class}', [
                'class' => $e::class,
            ]);

            return null;
        }
    }

    private function recordTestResult(int $settingId, array $result): void
    {
        try {
            $this->model()?->update($settingId, [
                'last_tested_at'  => date('Y-m-d H:i:s'),
                'last_test_ok'    => $result['ok'] ? 1 : 0,
                'last_test_error' => $result['ok'] ? null : $this->sanitizeSmtpDetail((string) ($result['detail'] ?? $result['message'] ?? '')),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Email delivery test result could not be recorded: {class}', [
                'class' => $e::class,
            ]);
        }
    }

    private function hasSettingsTable(): bool
    {
        $db = $this->database();

        if ($db === null) {
            return false;
        }

        try {
            return $db->tableExists('email_delivery_settings');
        } catch (Throwable $e) {
            return false;
        }
    }

    private function model(): ?EmailDeliverySettingModel
    {
        if ($this->model !== null) {
            return $this->model;
        }

        if (! $this->hasSettingsTable()) {
            return null;
        }

        try {
            $this->model = new EmailDeliverySettingModel();
        } catch (Throwable $e) {
            log_message('error', 'Email delivery settings model is unavailable: {class}', [
                'class' => $e::class,
            ]);

            return null;
        }

        return $this->model;
    }

    private function database(): ?BaseConnection
    {
        if ($this->db !== null) {
            return $this->db;
        }

        try {
            $this->db = db_connect();
        } catch (Throwable $e) {
            log_message('error', 'Database is unavailable while reading email delivery settings: {class}', [
                'class' => $e::class,
            ]);

            return null;
        }

        return $this->db;
    }

    private function sanitizeSmtpDetail(string $detail): string
    {
        $detail = strip_tags($detail);
        $detail = preg_replace('/\s+/', ' ', trim($detail)) ?? '';
        $detail = preg_replace(
            '/([A-Z0-9._%+\-])[A-Z0-9._%+\-]*@([A-Z0-9.\-]+\.[A-Z]{2,})/i',
            '$1***@$2',
            $detail
        ) ?? $detail;

        return strlen($detail) > 500 ? substr($detail, 0, 500) . '...' : $detail;
    }

    private static function isValidHost(string $host): bool
    {
        if ($host === '' || strlen($host) > 191) {
            return false;
        }

        if ($host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        return (bool) preg_match(
            '/^(?=.{1,191}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i',
            $host
        );
    }

    private static function isGmailHost(string $host): bool
    {
        $host = strtolower(trim($host));

        return $host === 'gmail.com'
            || $host === 'googlemail.com'
            || $host === 'smtp.gmail.com'
            || $host === 'smtp.googlemail.com'
            || str_ends_with($host, '.gmail.com')
            || str_ends_with($host, '.googlemail.com');
    }

    private function displayName(array $user): string
    {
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

    /**
     * @return array{ok:false, reason:string, message:string, detail:string}
     */
    private function testFailure(string $message, string $detail = ''): array
    {
        return [
            'ok'      => false,
            'message' => $message,
            'detail'  => $detail,
        ];
    }

    /**
     * @return array{ok:false, reason:string, message:string}
     */
    private function mailFailure(string $reason, string $message): array
    {
        return [
            'ok'      => false,
            'reason'  => $reason,
            'message' => $message,
        ];
    }

    /**
     * @return array{ok:false, message:string}
     */
    private function failure(string $message): array
    {
        return [
            'ok'      => false,
            'message' => $message,
        ];
    }
}
