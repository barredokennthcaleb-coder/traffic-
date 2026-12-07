<?php

use App\Libraries\RecoveryCodeService;

/**
 * Shared presentation helpers for the administrator-assisted recovery flow.
 */

if (! function_exists('app_recovery_pending_count')) {
    /**
     * Number of unexpired password-reset requests still waiting for review.
     * Used by the admin bell so the queue stays visible even after the
     * individual notification has been read or muted.
     */
    function app_recovery_pending_count(): int
    {
        try {
            $db = db_connect();

            if (! $db->tableExists('password_reset_requests')) {
                return 0;
            }

            $builder = $db->table('password_reset_requests')
                ->where('status', 'pending')
                ->where('expires_at >', date('Y-m-d H:i:s'));

            // Older deployments may not have the archive column yet. The
            // queue controller guards for it too, so the bell must not break
            // the header on those installs.
            if ($db->fieldExists('archived_at', 'password_reset_requests')) {
                $builder->where('archived_at', null);
            }

            return (int) $builder->countAllResults();
        } catch (Throwable $e) {
            log_message('error', 'Pending password reset count failed: {message}', [
                'message' => $e->getMessage(),
            ]);

            return 0;
        }
    }
}

if (! function_exists('app_recovery_wait_label')) {
    /**
     * Human-friendly "2 minutes" / "45 seconds" label for a retry window.
     */
    function app_recovery_wait_label(int $seconds): string
    {
        $seconds = max(1, $seconds);

        if ($seconds < 60) {
            return $seconds . ' second' . ($seconds === 1 ? '' : 's');
        }

        $minutes = (int) ceil($seconds / 60);

        if ($minutes < 60) {
            return $minutes . ' minute' . ($minutes === 1 ? '' : 's');
        }

        $hours    = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        return $hours . ' hour' . ($hours === 1 ? '' : 's')
            . ($remainder > 0 ? ' ' . $remainder . ' minute' . ($remainder === 1 ? '' : 's') : '');
    }
}

if (! function_exists('app_recovery_mask_email')) {
    function app_recovery_mask_email(string $email): string
    {
        return RecoveryCodeService::maskEmail($email);
    }
}
