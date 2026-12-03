<?php

namespace App\Libraries;

/**
 * Dedicated audit trail for Google authentication.
 *
 * One JSON object per line in writable/logs/google-auth-YYYY-MM-DD.log, plus
 * a normal application log entry. Tokens, authorization codes, client
 * secrets, and raw ID tokens must never be passed to this class.
 */
final class GoogleAudit
{
    /**
     * Optional override for the audit directory. Tests point this at a
     * temporary folder so generated events never mix with the real trail.
     */
    private static ?string $logDirectory = null;

    public static function useLogDirectory(?string $directory): void
    {
        self::$logDirectory = $directory;
    }

    public static function record(string $event, array $context = []): void
    {
        $entry = [
            'timestamp'  => date('c'),
            'event'      => $event,
            'provider'   => 'google',
            'user_id'    => isset($context['user_id']) ? (int) $context['user_id'] : null,
            'email'      => isset($context['email']) ? (string) $context['email'] : null,
            'actor_id'   => isset($context['actor_id']) ? (int) $context['actor_id'] : null,
            'ip'         => isset($context['ip']) ? (string) $context['ip'] : null,
            'user_agent' => isset($context['user_agent'])
                ? mb_substr((string) $context['user_agent'], 0, 500)
                : null,
            'detail'     => isset($context['detail']) ? (string) $context['detail'] : null,
        ];

        $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($line !== false) {
            try {
                $directory = self::$logDirectory ?? WRITEPATH . 'logs';

                if (! is_dir($directory)) {
                    @mkdir($directory, 0775, true);
                }

                @file_put_contents(
                    $directory . DIRECTORY_SEPARATOR . 'google-auth-' . date('Y-m-d') . '.log',
                    $line . PHP_EOL,
                    FILE_APPEND | LOCK_EX
                );
            } catch (\Throwable $e) {
                // Never let an audit write failure break sign-in.
            }
        }

        log_message('info', 'Google auth audit: {event} user={user_id} email={email}', [
            'event'   => $event,
            'user_id' => $entry['user_id'],
            'email'   => $entry['email'],
        ]);
    }
}
