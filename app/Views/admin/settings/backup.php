<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Backup - Admin<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .bk-page {
        width: min(100%, 1240px);
        margin: 0 auto;
        padding: 0.25rem 0 2.5rem;
    }

    .bk-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.15rem;
    }

    .bk-header-main {
        display: flex;
        align-items: flex-start;
        gap: 0.95rem;
        min-width: 0;
    }

    .bk-header-icon {
        display: inline-flex;
        flex: 0 0 54px;
        align-items: center;
        justify-content: center;
        width: 54px;
        height: 54px;
        border-radius: 16px;
        background: linear-gradient(145deg, rgba(var(--brand-rgb), 0.18), rgba(var(--brand-rgb), 0.06));
        color: var(--brand-primary);
        font-size: 1.45rem;
        box-shadow: inset 0 0 0 1px rgba(var(--brand-rgb), 0.14);
    }

    .bk-title {
        margin: 0;
        font-size: clamp(1.45rem, 2.4vw, 1.9rem);
        font-weight: 800;
        letter-spacing: -0.025em;
        color: var(--bs-body-color);
    }

    .bk-subtitle {
        max-width: 78ch;
        margin: 0.3rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.9rem;
        line-height: 1.55;
    }

    .bk-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-top: 0.7rem;
    }

    .bk-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.24rem 0.58rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 999px;
        background: var(--bs-body-bg);
        color: var(--bs-secondary-color);
        font-size: 0.69rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        white-space: nowrap;
    }

    .bk-pill--accent {
        border-color: rgba(var(--brand-rgb), 0.22);
        background: rgba(var(--brand-rgb), 0.07);
        color: var(--brand-primary);
    }

    .bk-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        flex: 0 0 auto;
    }

    .bk-header-actions .btn {
        white-space: nowrap;
    }

    .bk-status-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.65rem;
        margin-bottom: 1.15rem;
    }

    .bk-status {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        min-width: 0;
        padding: 0.78rem 0.85rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 14px;
        background: var(--bs-body-bg);
        box-shadow: 0 5px 18px rgba(15, 23, 42, 0.025);
    }

    .bk-status-icon {
        display: inline-flex;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 11px;
        background: var(--bs-tertiary-bg);
        color: var(--bs-secondary-color);
        font-size: 0.98rem;
    }

    .bk-status.is-ok .bk-status-icon {
        background: var(--bs-success-bg-subtle);
        color: var(--bs-success-text-emphasis);
    }

    .bk-status.is-error .bk-status-icon {
        background: var(--bs-danger-bg-subtle);
        color: var(--bs-danger-text-emphasis);
    }

    .bk-status-copy {
        min-width: 0;
    }

    .bk-status-label {
        display: block;
        color: var(--bs-secondary-color);
        font-size: 0.65rem;
        font-weight: 800;
        letter-spacing: 0.045em;
        text-transform: uppercase;
    }

    .bk-status-value {
        display: block;
        margin-top: 0.08rem;
        color: var(--bs-body-color);
        font-size: 0.81rem;
        font-weight: 700;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .bk-status.is-ok .bk-status-value {
        color: var(--bs-success-text-emphasis);
    }

    .bk-status.is-error .bk-status-value {
        color: var(--bs-danger-text-emphasis);
    }

    .bk-card {
        border: 1px solid var(--bs-border-color);
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(15, 23, 42, 0.04);
    }

    .bk-card .card-body {
        padding: 1.2rem;
    }

    .bk-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .bk-card-title {
        margin: 0;
        font-size: 1.02rem;
        font-weight: 800;
        letter-spacing: -0.01em;
    }

    .bk-card-sub {
        margin: 0.25rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.8rem;
        line-height: 1.5;
    }

    .bk-count {
        display: inline-flex;
        align-items: center;
        gap: 0.28rem;
        flex: 0 0 auto;
        padding: 0.24rem 0.55rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 999px;
        background: var(--bs-tertiary-bg);
        color: var(--bs-secondary-color);
        font-size: 0.7rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .bk-backup-list {
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
    }

    .bk-backup {
        display: flex;
        align-items: flex-start;
        gap: 0.8rem;
        padding: 0.85rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 14px;
        background: var(--bs-body-bg);
        transition: border-color 0.16s ease, background-color 0.16s ease;
    }

    .bk-backup:hover {
        border-color: rgba(var(--brand-rgb), 0.28);
        background: rgba(var(--brand-rgb), 0.025);
    }

    .bk-backup-icon {
        display: inline-flex;
        flex: 0 0 42px;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: rgba(var(--brand-rgb), 0.1);
        color: var(--brand-primary);
        font-size: 1.15rem;
    }

    .bk-backup-main {
        flex: 1 1 auto;
        min-width: 0;
    }

    .bk-backup-name {
        color: var(--bs-body-color);
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
        font-size: 0.84rem;
        font-weight: 700;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .bk-backup-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.3rem 0.65rem;
        margin-top: 0.35rem;
        color: var(--bs-secondary-color);
        font-size: 0.72rem;
        line-height: 1.45;
    }

    .bk-backup-meta > span {
        display: inline-flex;
        align-items: center;
        gap: 0.24rem;
        min-width: 0;
    }

    .bk-backup-error {
        margin-top: 0.4rem;
        color: var(--bs-danger-text-emphasis);
        font-size: 0.72rem;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .bk-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.24rem;
        padding: 0.18rem 0.46rem;
        border-radius: 999px;
        font-size: 0.64rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .bk-badge--ok {
        background: var(--bs-success-bg-subtle);
        color: var(--bs-success-text-emphasis);
    }

    .bk-badge--warn {
        background: var(--bs-warning-bg-subtle);
        color: var(--bs-warning-text-emphasis);
    }

    .bk-badge--muted {
        background: var(--bs-tertiary-bg);
        color: var(--bs-secondary-color);
    }

    .bk-badge--brand {
        background: rgba(var(--brand-rgb), 0.11);
        color: var(--brand-primary);
    }

    .bk-backup-actions {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        flex: 0 0 auto;
    }

    .bk-backup-actions .btn {
        white-space: nowrap;
    }

    .bk-empty {
        padding: 2rem 1rem;
        border: 1px dashed var(--bs-border-color);
        border-radius: 14px;
        text-align: center;
        background: var(--bs-tertiary-bg);
    }

    .bk-empty-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 54px;
        height: 54px;
        border-radius: 16px;
        background: rgba(var(--brand-rgb), 0.09);
        color: var(--brand-primary);
        font-size: 1.35rem;
    }

    .bk-empty h3 {
        margin: 0.75rem 0 0.25rem;
        font-size: 0.98rem;
        font-weight: 800;
    }

    .bk-empty p {
        max-width: 46ch;
        margin: 0 auto 0.9rem;
        color: var(--bs-secondary-color);
        font-size: 0.8rem;
        line-height: 1.5;
    }

    .bk-last {
        margin-top: 0.85rem;
        padding: 0.65rem 0.75rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 11px;
        background: var(--bs-tertiary-bg);
        color: var(--bs-secondary-color);
        font-size: 0.74rem;
        line-height: 1.5;
    }

    .bk-last strong {
        color: var(--bs-body-color);
    }

    .bk-last-name {
        display: block;
        margin-top: 0.2rem;
        color: var(--bs-body-color);
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 0.7rem;
        overflow-wrap: anywhere;
    }

    .bk-form-label {
        margin-bottom: 0.32rem;
        color: var(--bs-secondary-color);
        font-size: 0.71rem;
        font-weight: 800;
        letter-spacing: 0.035em;
        text-transform: uppercase;
    }

    .bk-schedule {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.5rem;
        margin: 0.85rem 0;
    }

    .bk-schedule-item {
        min-width: 0;
        padding: 0.62rem 0.7rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 11px;
        background: var(--bs-tertiary-bg);
    }

    .bk-schedule-label {
        display: block;
        color: var(--bs-secondary-color);
        font-size: 0.64rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .bk-schedule-value {
        display: block;
        margin-top: 0.12rem;
        color: var(--bs-body-color);
        font-size: 0.78rem;
        font-weight: 700;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .bk-help {
        margin: 0.85rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.74rem;
        line-height: 1.55;
    }

    .bk-help code,
    .bk-detail code {
        color: var(--bs-body-color);
        font-size: 0.72rem;
        overflow-wrap: anywhere;
    }

    .bk-last-error {
        margin-top: 0.85rem;
        padding: 0.7rem 0.8rem;
        border: 1px solid var(--bs-warning-border-subtle);
        border-radius: 11px;
        background: var(--bs-warning-bg-subtle);
        color: var(--bs-warning-text-emphasis);
        font-size: 0.74rem;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .bk-last-error strong {
        display: block;
        margin-bottom: 0.18rem;
        font-size: 0.68rem;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .bk-card--danger {
        border-color: var(--bs-danger-border-subtle);
        background: linear-gradient(180deg, var(--bs-danger-bg-subtle), transparent 8rem);
    }

    .bk-danger-head {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
    }

    .bk-danger-icon {
        display: inline-flex;
        flex: 0 0 42px;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border-radius: 13px;
        background: var(--bs-danger-bg-subtle);
        color: var(--bs-danger-text-emphasis);
        font-size: 1.12rem;
    }

    .bk-danger-note {
        display: flex;
        align-items: flex-start;
        gap: 0.55rem;
        margin-top: 0.9rem;
        padding: 0.75rem 0.85rem;
        border: 1px solid var(--bs-danger-border-subtle);
        border-radius: 12px;
        background: var(--bs-danger-bg-subtle);
        color: var(--bs-danger-text-emphasis);
        font-size: 0.78rem;
        line-height: 1.55;
    }

    .bk-danger-note i {
        flex: 0 0 auto;
        margin-top: 0.1rem;
    }

    .bk-restore-form {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--bs-border-color);
    }

    .bk-restore-form .form-control,
    .bk-restore-form .form-check-input {
        border-color: var(--bs-border-color);
    }

    .bk-details {
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
        margin: 0;
    }

    .bk-detail {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.8rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px dashed var(--bs-border-color);
        font-size: 0.74rem;
        line-height: 1.45;
    }

    .bk-detail:last-child {
        padding-bottom: 0;
        border-bottom: 0;
    }

    .bk-detail dt {
        flex: 0 0 auto;
        margin: 0;
        color: var(--bs-secondary-color);
        font-weight: 700;
    }

    .bk-detail dd {
        min-width: 0;
        margin: 0;
        color: var(--bs-body-color);
        font-weight: 600;
        text-align: right;
        overflow-wrap: anywhere;
    }

    .bk-restore-failure {
        border: 0;
        border-radius: 16px;
        box-shadow: 0 8px 30px rgba(15, 23, 42, 0.05);
    }

    .bk-restore-failure code {
        color: inherit;
        overflow-wrap: anywhere;
    }

    @media (max-width: 1199.98px) {
        .bk-header {
            flex-direction: column;
        }

        .bk-header-actions {
            align-items: center;
        }
    }

    @media (max-width: 991.98px) {
        .bk-status-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .bk-backup {
            flex-wrap: wrap;
        }

        .bk-backup-actions {
            width: 100%;
            justify-content: flex-end;
            padding-top: 0.1rem;
            padding-left: 3.5rem;
        }

        .bk-backup-actions .btn-primary {
            flex: 1 1 auto;
        }
    }

    @media (max-width: 575.98px) {
        .bk-header-main {
            gap: 0.75rem;
        }

        .bk-header-icon {
            flex-basis: 46px;
            width: 46px;
            height: 46px;
            font-size: 1.2rem;
        }

        .bk-title {
            font-size: 1.3rem;
        }

        .bk-card .card-body {
            padding: 1rem;
        }

        .bk-status-grid {
            grid-template-columns: 1fr;
        }

        .bk-schedule {
            grid-template-columns: 1fr;
        }

        .bk-backup-actions {
            padding-left: 0;
        }

        .bk-backup-actions .btn {
            flex: 1 1 auto;
        }

        .bk-detail {
            flex-direction: column;
            gap: 0.15rem;
        }

        .bk-detail dd {
            text-align: left;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .bk-backup,
        .bk-status {
            transition: none !important;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $backups        = is_array($backups ?? null) ? $backups : [];
    $settings       = is_array($settings ?? null) ? $settings : [];
    $status         = is_array($status ?? null) ? $status : [];
    $schedule       = is_array($schedule ?? null) ? $schedule : [];
    $restoreFailure = is_array($restoreFailure ?? null) ? $restoreFailure : null;

    $dump      = is_array($status['mysqldump'] ?? null) ? $status['mysqldump'] : [];
    $mysql     = is_array($status['mysql'] ?? null) ? $status['mysql'] : [];
    $directory = is_array($status['directory'] ?? null) ? $status['directory'] : [];

    $dumpOk      = ! empty($dump['ok']);
    $mysqlOk     = ! empty($mysql['ok']);
    $directoryOk = ! empty($directory['ok']);
    $driverOk    = strcasecmp((string) ($status['driver'] ?? ''), 'MySQLi') === 0;
    $toolsReady  = $dumpOk && $mysqlOk && $directoryOk && $driverOk;
    $canCreate   = $dumpOk && $directoryOk && $driverOk;
    $canRestore  = $canCreate && $mysqlOk;

    $database     = (string) ($status['database'] ?? '');
    $uploadLabel  = (string) ($status['upload_label'] ?? '40 MB');
    $uploadMax    = (int) ($status['upload_max'] ?? 0);
    $keyId        = substr((string) ($status['key_id'] ?? ''), 0, 12);
    $backupPath   = (string) ($backupPath ?? ($directory['path'] ?? ''));

    $autoEnabled   = ! empty($settings['auto_enabled']);
    $autoFrequency = (string) ($settings['auto_frequency'] ?? 'daily');
    $retention     = (int) ($settings['retention'] ?? 10);
    $lastError     = trim((string) ($settings['last_error'] ?? ''));
    $lastErrorAt   = trim((string) ($settings['last_error_at'] ?? ''));
    $lastBackupAt  = trim((string) ($settings['last_backup_at'] ?? ''));
    $lastBackupZip = trim((string) ($settings['last_backup_name'] ?? ''));
    $lastAutoAt    = trim((string) ($settings['last_auto_at'] ?? ''));
    $lastRestoreAt = trim((string) ($settings['last_restore_at'] ?? ''));
    $lastRestoreBy = trim((string) ($settings['last_restore_by'] ?? ''));
    $lastRestoreZip = trim((string) ($settings['last_restore_name'] ?? ''));

    $formatWhen = static function (?string $iso, string $fallback = 'Never'): string {
        $iso = trim((string) $iso);
        if ($iso === '') {
            return $fallback;
        }

        $timestamp = strtotime($iso);

        return $timestamp === false ? $fallback : date('M j, Y g:i A', $timestamp);
    };

    $formatBytes = static function (int $bytes): string {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        if ($bytes < 1073741824) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        return number_format($bytes / 1073741824, 2) . ' GB';
    };

    $lastBackupLabel   = $formatWhen($lastBackupAt);
    $lastAutoLabel     = $formatWhen($lastAutoAt);
    $lastRestoreLabel  = $formatWhen($lastRestoreAt);
    $lastErrorLabel    = $formatWhen($lastErrorAt);
    $nextRunLabel      = ! $autoEnabled
        ? 'Automatic backups are off'
        : ($formatWhen((string) ($schedule['next_at'] ?? ''), 'Due on the next scheduled run'));
    $scheduleDue       = $autoEnabled && ! empty($schedule['due']);
    $backupCount       = count($backups);
    $fileLabel         = $backupCount === 1 ? 'file' : 'files';
?>
<div class="bk-page">
    <div class="bk-header">
        <div class="bk-header-main">
            <div class="bk-header-icon" aria-hidden="true">
                <i class="bi bi-cloud-arrow-down"></i>
            </div>
            <div>
                <h1 class="bk-title">Backup &amp; Restore</h1>
                <p class="bk-subtitle">
                    Every download here is a signed ZIP containing the whole database. Create a backup now,
                    keep an automatic schedule, or restore the live database from a ZIP created by this installation.
                </p>
                <div class="bk-pills">
                    <span class="bk-pill bk-pill--accent">
                        <i class="bi bi-file-earmark-zip" aria-hidden="true"></i>ZIP downloads only
                    </span>
                    <span class="bk-pill">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>Signed manifest
                    </span>
                    <span class="bk-pill">
                        <i class="bi bi-database" aria-hidden="true"></i><?= esc($database !== '' ? $database : 'Database') ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="bk-header-actions">
            <a class="btn btn-light border btn-sm" href="#bkDirectory">
                <i class="bi bi-folder2-open me-1" aria-hidden="true"></i>Backup directory
            </a>
            <a class="btn btn-primary btn-sm" href="#bkCreateCard">
                <i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i>Create backup
            </a>
        </div>
    </div>

    <?php if ($restoreFailure !== null): ?>
        <?php
            $rfMessage = trim((string) ($restoreFailure['message'] ?? 'The restore did not complete.'));
            $rfDetail  = trim((string) ($restoreFailure['detail'] ?? ''));
            $rfSafety  = trim((string) ($restoreFailure['safety_backup'] ?? ''));
            $rfFile    = trim((string) ($restoreFailure['file'] ?? ''));
            $rfRollback = is_array($restoreFailure['rollback'] ?? null) ? $restoreFailure['rollback'] : null;
            $rfRollbackAttempted = $rfRollback !== null && ! empty($rfRollback['attempted']);
        ?>
        <div class="alert alert-danger bk-restore-failure" role="alert" tabindex="-1">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-octagon-fill fs-5 mt-1" aria-hidden="true"></i>
                <div class="min-w-0">
                    <div class="fw-bold">
                        Restore did not complete<?= $rfFile !== '' ? ': ' . esc($rfFile) : '' ?>
                    </div>
                    <div class="small mt-1"><?= esc($rfMessage) ?></div>

                    <?php if ($rfRollback !== null): ?>
                        <div class="small mt-2">
                            <strong><?= $rfRollbackAttempted ? 'Automatic rollback:' : 'Rollback not attempted:' ?></strong>
                            <?= esc(trim((string) ($rfRollback['message'] ?? 'No rollback information was returned.'))) ?>
                        </div>
                    <?php elseif ($rfDetail !== ''): ?>
                        <div class="small mt-2"><?= esc($rfDetail) ?></div>
                    <?php endif; ?>

                    <?php if ($rfSafety !== ''): ?>
                        <div class="small mt-1">
                            Safety copy kept: <code><?= esc($rfSafety) ?></code>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="bk-status-grid" aria-label="Backup tool readiness">
        <div class="bk-status <?= $dumpOk ? 'is-ok' : 'is-error' ?>" title="<?= esc((string) ($dump['path'] ?? 'mysqldump was not found'), 'attr') ?>">
            <span class="bk-status-icon" aria-hidden="true"><i class="bi bi-database-add"></i></span>
            <div class="bk-status-copy">
                <span class="bk-status-label">Dump tool</span>
                <span class="bk-status-value"><?= $dumpOk ? 'mysqldump ready' : 'Not found' ?></span>
            </div>
        </div>
        <div class="bk-status <?= $mysqlOk ? 'is-ok' : 'is-error' ?>" title="<?= esc((string) ($mysql['path'] ?? 'mysql client was not found'), 'attr') ?>">
            <span class="bk-status-icon" aria-hidden="true"><i class="bi bi-database-check"></i></span>
            <div class="bk-status-copy">
                <span class="bk-status-label">Import tool</span>
                <span class="bk-status-value"><?= $mysqlOk ? 'mysql client ready' : 'Not found' ?></span>
            </div>
        </div>
        <div class="bk-status <?= $directoryOk ? 'is-ok' : 'is-error' ?>" title="<?= esc($backupPath, 'attr') ?>">
            <span class="bk-status-icon" aria-hidden="true"><i class="bi bi-folder-check"></i></span>
            <div class="bk-status-copy">
                <span class="bk-status-label">Backup folder</span>
                <span class="bk-status-value"><?= $directoryOk ? 'Writable' : 'Not writable' ?></span>
            </div>
        </div>
        <div class="bk-status <?= $keyId !== '' ? 'is-ok' : 'is-error' ?>">
            <span class="bk-status-icon" aria-hidden="true"><i class="bi bi-key"></i></span>
            <div class="bk-status-copy">
                <span class="bk-status-label">Signing key</span>
                <span class="bk-status-value"><?= $keyId !== '' ? 'Key ' . esc($keyId) : 'Unavailable' ?></span>
            </div>
        </div>
    </div>

    <?php if (! $toolsReady): ?>
        <div class="alert alert-warning border-0 shadow-sm" role="status">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-tools fs-5 mt-1" aria-hidden="true"></i>
                <div>
                    <div class="fw-bold">Some backup tools need attention.</div>
                    <div class="small mt-1">
                        <?php if (! $driverOk): ?>
                            Database backups require the MySQLi database driver. Current driver:
                            <code><?= esc((string) ($status['driver'] ?? 'unknown')) ?></code>.
                        <?php else: ?>
                            Set <code>backup.mysqldumpPath</code> and <code>backup.mysqlPath</code> in
                            <code>.env</code> if auto-detection cannot find the MySQL client tools. The backup folder
                            must be writable by the web server.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card bk-card" id="bkDirectory">
                <div class="card-body">
                    <div class="bk-card-head">
                        <div>
                            <h2 class="bk-card-title">Backup directory</h2>
                            <p class="bk-card-sub">
                                Newest first. Every entry is a ZIP archive that can be downloaded here.
                            </p>
                        </div>
                        <span class="bk-count">
                            <i class="bi bi-file-earmark-zip" aria-hidden="true"></i>
                            <?= (int) $backupCount ?> <?= esc($fileLabel) ?>
                        </span>
                    </div>

                    <?php if ($backups === []): ?>
                        <div class="bk-empty">
                            <span class="bk-empty-icon" aria-hidden="true"><i class="bi bi-folder2-open"></i></span>
                            <h3>No backups yet</h3>
                            <p>
                                Create the first signed ZIP backup. It will appear here for download and will be
                                included in the retention count.
                            </p>
                            <a class="btn btn-primary btn-sm" href="#bkCreateCard">
                                <i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i>Create a backup
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="bk-backup-list">
                            <?php foreach ($backups as $backup): ?>
                                <?php
                                    if (! is_array($backup)) {
                                        continue;
                                    }

                                    $name      = (string) ($backup['name'] ?? '');
                                    $source    = (string) ($backup['source'] ?? 'unknown');
                                    $sourceLabel = (string) ($backup['source_label'] ?? 'Unknown');
                                    $verified  = ! empty($backup['verified']);
                                    $tables    = (int) ($backup['tables'] ?? 0);
                                    $sizeLabel = (string) ($backup['size_label'] ?? $formatBytes((int) ($backup['size'] ?? 0)));
                                    $createdAt = (string) ($backup['created_at'] ?? '');
                                    $backupError = trim((string) ($backup['error'] ?? ''));
                                    $manifest  = is_array($backup['manifest'] ?? null) ? $backup['manifest'] : [];
                                    $shaShort  = substr((string) ($manifest['sql']['sha256'] ?? ''), 0, 12);

                                    $sourceClass = match ($source) {
                                        'auto'        => 'bk-badge--brand',
                                        'pre-restore' => 'bk-badge--warn',
                                        default       => 'bk-badge--muted',
                                    };
                                ?>
                                <div class="bk-backup">
                                    <span class="bk-backup-icon" aria-hidden="true"><i class="bi bi-file-earmark-zip"></i></span>
                                    <div class="bk-backup-main">
                                        <div class="bk-backup-name"><?= esc($name) ?></div>
                                        <div class="bk-backup-meta">
                                            <span><i class="bi bi-calendar3" aria-hidden="true"></i><?= esc($createdAt) ?></span>
                                            <span><i class="bi bi-hdd" aria-hidden="true"></i><?= esc($sizeLabel) ?></span>
                                            <span><i class="bi bi-table" aria-hidden="true"></i><?= (int) $tables ?> tables</span>
                                            <span class="bk-badge <?= esc($sourceClass, 'attr') ?>"><?= esc($sourceLabel) ?></span>
                                            <?php if ($verified): ?>
                                                <span class="bk-badge bk-badge--ok">
                                                    <i class="bi bi-shield-check" aria-hidden="true"></i>Signed
                                                </span>
                                            <?php else: ?>
                                                <span class="bk-badge bk-badge--warn">
                                                    <i class="bi bi-shield-exclamation" aria-hidden="true"></i>Unverified
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($shaShort !== ''): ?>
                                                <span title="SHA-256 of database.sql">
                                                    <i class="bi bi-fingerprint" aria-hidden="true"></i><?= esc($shaShort) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($backupError !== ''): ?>
                                            <div class="bk-backup-error"><?= esc($backupError) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="bk-backup-actions">
                                        <a class="btn btn-primary btn-sm"
                                           href="<?= base_url('settings/backup/download/' . rawurlencode($name)) ?>"
                                           aria-label="Download ZIP backup <?= esc($name, 'attr') ?>">
                                            <i class="bi bi-download me-1" aria-hidden="true"></i>Download ZIP
                                        </a>
                                        <form method="post"
                                              action="<?= base_url('settings/backup/delete') ?>"
                                              class="m-0"
                                              data-bk-delete-form>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="name" value="<?= esc($name, 'attr') ?>">
                                            <button type="submit"
                                                    class="btn btn-outline-danger btn-sm"
                                                    title="Delete this ZIP backup"
                                                    aria-label="Delete ZIP backup <?= esc($name, 'attr') ?>">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <p class="bk-help mb-0">
                        Keep at most <strong><?= (int) $retention ?></strong> of these ZIP files; the oldest are pruned
                        after a successful backup. A backup is only downloadable as a ZIP — raw SQL is never exposed.
                    </p>
                </div>
            </div>

            <div class="card bk-card bk-card--danger mt-4" id="bkRestoreCard">
                <div class="card-body">
                    <div class="bk-danger-head">
                        <span class="bk-danger-icon" aria-hidden="true"><i class="bi bi-arrow-counterclockwise"></i></span>
                        <div>
                            <h2 class="bk-card-title text-danger">Restore from ZIP</h2>
                            <p class="bk-card-sub">
                                Replace the live database with a signed backup. This is the only import path;
                                loose SQL files are not accepted.
                            </p>
                        </div>
                    </div>

                    <div class="bk-danger-note">
                        <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
                        <div>
                            Restoring replaces every table in <strong><?= esc($database !== '' ? $database : 'the live database') ?></strong>
                            with the contents of the upload. A signed safety ZIP is created first. If the import or its
                            verification fails, the safety copy is imported again automatically.
                        </div>
                    </div>

                    <form method="post"
                          action="<?= base_url('settings/backup/restore') ?>"
                          enctype="multipart/form-data"
                          class="bk-restore-form"
                          id="bkRestoreForm">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label bk-form-label" for="bkBackupFile">Backup ZIP file</label>
                            <input type="file"
                                   class="form-control"
                                   id="bkBackupFile"
                                   name="backup_file"
                                   accept=".zip,application/zip"
                                   required
                                   <?= $canRestore ? '' : 'disabled' ?>
                                   aria-describedby="bkBackupFileHelp">
                            <div class="form-text" id="bkBackupFileHelp">
                                Maximum upload size: <?= esc($uploadLabel) ?>. Use a ZIP created by this installation;
                                it must carry the same signing key.
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input"
                                   type="checkbox"
                                   id="bkConfirmRestore"
                                   name="confirm_restore"
                                   value="1"
                                   required
                                   <?= $canRestore ? '' : 'disabled' ?>>
                            <label class="form-check-label small" for="bkConfirmRestore">
                                I understand that the live database will be replaced and a safety ZIP will be created first.
                            </label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label bk-form-label" for="bkConfirmWord">
                                Type <code>RESTORE</code> to confirm
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="bkConfirmWord"
                                   name="confirm_word"
                                   placeholder="RESTORE"
                                   autocomplete="off"
                                   autocapitalize="characters"
                                   spellcheck="false"
                                   pattern="[Rr][Ee][Ss][Tt][Oo][Rr][Ee]"
                                   title="Type RESTORE"
                                   required
                                   <?= $canRestore ? '' : 'disabled' ?>>
                        </div>

                        <button type="submit"
                                class="btn btn-outline-danger fw-bold"
                                id="bkRestoreButton"
                                <?= $canRestore ? '' : 'disabled' ?>>
                            <span class="spinner-border spinner-border-sm me-1 d-none"
                                  data-bk-spinner aria-hidden="true"></span>
                            <i class="bi bi-arrow-counterclockwise me-1" data-bk-icon aria-hidden="true"></i>
                            <span data-bk-label>Restore database</span>
                        </button>

                        <?php if (! $canRestore): ?>
                            <p class="bk-help mb-0">
                                Restore is unavailable until both MySQL client tools are found and the backup folder is writable.
                            </p>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card bk-card" id="bkCreateCard">
                <div class="card-body">
                    <h2 class="bk-card-title">Create a backup</h2>
                    <p class="bk-card-sub">
                        Runs a consistent <code>mysqldump</code>, checks for the completion marker, signs the manifest,
                        and stores one ZIP. Nothing is downloaded automatically.
                    </p>

                    <?php if (! $canCreate): ?>
                        <div class="bk-last-error">
                            <strong>Not available</strong>
                            The dump tool or backup folder is not ready. Fix the tool status above first.
                        </div>
                    <?php endif; ?>

                    <form method="post"
                          action="<?= base_url('settings/backup/create') ?>"
                          class="mt-3"
                          id="bkCreateForm">
                        <?= csrf_field() ?>
                        <button type="submit"
                                class="btn btn-primary w-100 fw-bold"
                                id="bkCreateButton"
                                <?= $canCreate ? '' : 'disabled' ?>>
                            <span class="spinner-border spinner-border-sm me-1 d-none"
                                  data-bk-spinner aria-hidden="true"></span>
                            <i class="bi bi-cloud-arrow-up me-1" data-bk-icon aria-hidden="true"></i>
                            <span data-bk-label>Create backup now</span>
                        </button>
                    </form>

                    <div class="bk-last">
                        <?php if ($lastBackupAt !== ''): ?>
                            Last backup <strong><?= esc($lastBackupLabel) ?></strong>.
                            <?php if ($lastBackupZip !== ''): ?>
                                <span class="bk-last-name" title="<?= esc($lastBackupZip, 'attr') ?>"><?= esc($lastBackupZip) ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            No backup has been created from this page yet.
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card bk-card mt-4" id="bkAutoCard">
                <div class="card-body">
                    <div class="bk-card-head">
                        <div>
                            <h2 class="bk-card-title">Automatic backups</h2>
                            <p class="bk-card-sub">
                                Save the schedule used by <code>php spark backup:database --auto</code>.
                            </p>
                        </div>
                        <?php if ($scheduleDue): ?>
                            <span class="bk-badge bk-badge--warn">Due now</span>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="<?= base_url('settings/backup/settings') ?>" id="bkSettingsForm">
                        <?= csrf_field() ?>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input"
                                   type="checkbox"
                                   role="switch"
                                   id="bkAutoEnabled"
                                   name="auto_enabled"
                                   value="1"
                                   <?= $autoEnabled ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="bkAutoEnabled">
                                Enable automatic database backups
                            </label>
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label bk-form-label" for="bkAutoFrequency">Frequency</label>
                                <select class="form-select form-select-sm" id="bkAutoFrequency" name="auto_frequency">
                                    <option value="daily" <?= $autoFrequency === 'daily' ? 'selected' : '' ?>>Every day</option>
                                    <option value="weekly" <?= $autoFrequency === 'weekly' ? 'selected' : '' ?>>Every week</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label bk-form-label" for="bkRetention">Keep ZIPs</label>
                                <input type="number"
                                       class="form-control form-control-sm"
                                       id="bkRetention"
                                       name="retention"
                                       min="3"
                                       max="50"
                                       step="1"
                                       value="<?= (int) $retention ?>"
                                       required>
                            </div>
                        </div>

                        <div class="bk-schedule">
                            <div class="bk-schedule-item">
                                <span class="bk-schedule-label">Next run</span>
                                <span class="bk-schedule-value"><?= esc($nextRunLabel) ?></span>
                            </div>
                            <div class="bk-schedule-item">
                                <span class="bk-schedule-label">Last automatic</span>
                                <span class="bk-schedule-value"><?= esc($lastAutoLabel) ?></span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-outline-primary w-100 fw-bold" id="bkSettingsButton">
                            <span class="spinner-border spinner-border-sm me-1 d-none"
                                  data-bk-spinner aria-hidden="true"></span>
                            <i class="bi bi-check2-circle me-1" data-bk-icon aria-hidden="true"></i>
                            <span data-bk-label>Save automatic settings</span>
                        </button>
                    </form>

                    <hr class="my-3">

                    <form method="post" action="<?= base_url('settings/backup/run-auto') ?>" id="bkRunAutoForm">
                        <?= csrf_field() ?>
                        <button type="submit"
                                class="btn btn-light border w-100"
                                id="bkRunAutoButton"
                                <?= ($autoEnabled && $canCreate) ? '' : 'disabled' ?>
                                title="<?= $autoEnabled ? 'Run the automatic generator if it is due' : 'Turn automatic backups on first' ?>">
                            <span class="spinner-border spinner-border-sm me-1 d-none"
                                  data-bk-spinner aria-hidden="true"></span>
                            <i class="bi bi-play-circle me-1" data-bk-icon aria-hidden="true"></i>
                            <span data-bk-label>Run now if due</span>
                        </button>
                        <p class="bk-help mb-0">
                            Saving the schedule does not register a Windows task by itself. Install the included task or
                            call <code>php spark backup:database --auto</code> from your scheduler.
                            This page also runs a due check when it opens; the button runs the due check on demand.
                        </p>
                    </form>

                    <?php if ($lastError !== ''): ?>
                        <div class="bk-last-error">
                            <strong>Last backup or restore error<?= $lastErrorAt !== '' ? ' · ' . esc($lastErrorLabel) : '' ?></strong>
                            <?= esc($lastError) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card bk-card mt-4">
                <div class="card-body">
                    <h2 class="bk-card-title">Storage &amp; signing</h2>
                    <p class="bk-card-sub">
                        Backups stay inside the application's writable folder and are never web-accessible directly.
                    </p>

                    <dl class="bk-details mt-3">
                        <div class="bk-detail">
                            <dt>Database</dt>
                            <dd><code><?= esc($database !== '' ? $database : 'unknown') ?></code></dd>
                        </div>
                        <div class="bk-detail">
                            <dt>Folder</dt>
                            <dd><code><?= esc($backupPath !== '' ? $backupPath : 'writable/backups/database') ?></code></dd>
                        </div>
                        <div class="bk-detail">
                            <dt>Upload limit</dt>
                            <dd><?= esc($uploadLabel) ?></dd>
                        </div>
                        <div class="bk-detail">
                            <dt>Signing key</dt>
                            <dd><code><?= esc($keyId !== '' ? $keyId : 'unavailable') ?></code></dd>
                        </div>
                        <?php if ($lastRestoreAt !== ''): ?>
                            <div class="bk-detail">
                                <dt>Last restore</dt>
                                <dd>
                                    <?= esc($lastRestoreLabel) ?>
                                    <?php if ($lastRestoreBy !== ''): ?>
                                        by <?= esc($lastRestoreBy) ?>
                                    <?php endif; ?>
                                    <?php if ($lastRestoreZip !== ''): ?>
                                        <br><code><?= esc($lastRestoreZip) ?></code>
                                    <?php endif; ?>
                                </dd>
                            </div>
                        <?php endif; ?>
                    </dl>

                    <p class="bk-help mb-0">
                        Keep <code>writable/backups/.backup-signing.key</code> together with your backups. A ZIP from
                        another installation cannot be imported unless it shares this signing key. Never place the key
                        or a raw SQL dump inside <code>public/</code>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const uploadMax = <?= (int) $uploadMax ?>;

    const setBusy = (form, label) => {
        const button = form.querySelector('button[type="submit"]');
        if (!button) return;

        button.disabled = true;
        const spinner = button.querySelector('[data-bk-spinner]');
        const icon = button.querySelector('[data-bk-icon]');
        const text = button.querySelector('[data-bk-label]');

        if (spinner) spinner.classList.remove('d-none');
        if (icon) icon.classList.add('d-none');
        if (text && label) text.textContent = label;
    };

    document.querySelectorAll('[data-bk-delete-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            const nameInput = form.querySelector('input[name="name"]');
            const name = nameInput ? nameInput.value : 'this backup';

            const proceed = () => {
                setBusy(form, 'Deleting…');
                form.submit();
            };

            if (typeof window.AppDanger !== 'function') {
                if (window.confirm('Delete ' + name + '? This cannot be undone.')) {
                    proceed();
                }
                return;
            }

            window.AppDanger({
                title: 'Delete this ZIP backup?',
                text: 'Delete ' + name + '? This cannot be undone.',
                confirmButtonText: '<i class="bi bi-trash3 me-1"></i>Delete ZIP',
                focusCancel: true
            }).then((result) => {
                if (result.isConfirmed) {
                    proceed();
                }
            });
        });
    });

    const createForm = document.getElementById('bkCreateForm');
    if (createForm) {
        createForm.addEventListener('submit', () => {
            setBusy(createForm, 'Creating ZIP…');
        });
    }

    const settingsForm = document.getElementById('bkSettingsForm');
    if (settingsForm) {
        settingsForm.addEventListener('submit', () => {
            setBusy(settingsForm, 'Saving…');
        });
    }

    const runAutoForm = document.getElementById('bkRunAutoForm');
    if (runAutoForm) {
        runAutoForm.addEventListener('submit', () => {
            setBusy(runAutoForm, 'Checking schedule…');
        });
    }

    const restoreForm = document.getElementById('bkRestoreForm');
    if (restoreForm) {
        const fileInput = document.getElementById('bkBackupFile');

        if (fileInput && uploadMax > 0) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;

                if (file && file.size > uploadMax) {
                    fileInput.value = '';
                    fileInput.setCustomValidity('This ZIP is larger than the server upload limit.');
                    fileInput.reportValidity();

                    if (window.Toast) {
                        window.Toast.fire({
                            icon: 'error',
                            title: 'That ZIP is larger than the server upload limit.'
                        });
                    }
                } else {
                    fileInput.setCustomValidity('');
                }
            });
        }

        restoreForm.addEventListener('submit', (event) => {
            event.preventDefault();

            if (!restoreForm.reportValidity()) {
                return;
            }

            const file = fileInput && fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
            const fileName = file ? file.name : 'the selected ZIP';

            const proceed = () => {
                setBusy(restoreForm, 'Restoring database…');
                restoreForm.submit();
            };

            if (typeof window.AppDanger !== 'function') {
                if (window.confirm('Restore ' + fileName + ' over the live database? A safety backup will be created first.')) {
                    proceed();
                }
                return;
            }

            window.AppDanger({
                title: 'Restore the live database?',
                html: 'This will replace the live database with <strong>' + escapeHtml(fileName) + '</strong>.'
                    + '<br><br>A safety ZIP is created first, and the import is rolled back automatically if it fails.',
                confirmButtonText: '<i class="bi bi-arrow-counterclockwise me-1"></i>Restore database',
                focusCancel: true
            }).then((result) => {
                if (result.isConfirmed) {
                    proceed();
                }
            });
        });
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        })[character]);
    }
})();
</script>
<?= $this->endSection() ?>
