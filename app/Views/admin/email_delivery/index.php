<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Password Recovery Email - Admin<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .ed-page {
        width: min(100%, 1120px);
        margin: 0 auto;
        padding: 0.25rem 0 2.5rem;
    }

    .ed-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.15rem;
    }

    .ed-header-main {
        display: flex;
        align-items: flex-start;
        gap: 0.9rem;
        min-width: 0;
    }

    .ed-header-icon {
        display: inline-flex;
        flex: 0 0 52px;
        align-items: center;
        justify-content: center;
        width: 52px;
        height: 52px;
        border-radius: 16px;
        background: linear-gradient(145deg, rgba(var(--brand-rgb), 0.16), rgba(var(--brand-rgb), 0.05));
        color: var(--brand-primary);
        font-size: 1.4rem;
        box-shadow: inset 0 0 0 1px rgba(var(--brand-rgb), 0.14);
    }

    .ed-title {
        margin: 0;
        font-size: clamp(1.45rem, 2.4vw, 1.9rem);
        font-weight: 800;
        letter-spacing: -0.025em;
    }

    .ed-subtitle {
        max-width: 72ch;
        margin: 0.3rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.9rem;
        line-height: 1.55;
    }

    .ed-header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        flex-shrink: 0;
    }

    .ed-header-actions .btn {
        white-space: nowrap;
    }

    .ed-readiness {
        margin-bottom: 1.25rem;
        padding: 1rem 1.1rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 18px;
    }

    .ed-readiness.is-setup {
        background: rgba(var(--brand-rgb), 0.035);
        border-color: rgba(var(--brand-rgb), 0.18);
    }

    .ed-readiness.is-testing {
        background: var(--bs-warning-bg-subtle);
        border-color: var(--bs-warning-border-subtle);
    }

    .ed-readiness.is-ready {
        background: var(--bs-success-bg-subtle);
        border-color: var(--bs-success-border-subtle);
    }

    .ed-readiness.is-error {
        background: var(--bs-danger-bg-subtle);
        border-color: var(--bs-danger-border-subtle);
    }

    .ed-readiness-head {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
    }

    .ed-readiness-icon {
        display: inline-flex;
        flex: 0 0 42px;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border: 1px solid var(--bs-border-color);
        border-radius: 13px;
        background: var(--bs-body-bg);
        color: var(--bs-secondary-color);
        font-size: 1.15rem;
    }

    .ed-readiness.is-ready .ed-readiness-icon {
        color: var(--bs-success-text-emphasis);
        border-color: var(--bs-success-border-subtle);
    }

    .ed-readiness.is-testing .ed-readiness-icon {
        color: var(--bs-warning-text-emphasis);
        border-color: var(--bs-warning-border-subtle);
    }

    .ed-readiness.is-error .ed-readiness-icon {
        color: var(--bs-danger-text-emphasis);
        border-color: var(--bs-danger-border-subtle);
    }

    .ed-readiness-main {
        min-width: 0;
    }

    .ed-readiness-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
        letter-spacing: -0.01em;
    }

    .ed-progress {
        display: inline-flex;
        align-items: center;
        padding: 0.22rem 0.5rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 999px;
        background: var(--bs-body-bg);
        color: var(--bs-secondary-color);
        font-size: 0.68rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .ed-readiness-copy {
        margin: 0.25rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.82rem;
        line-height: 1.45;
    }

    .ed-readiness-note {
        margin: 0.4rem 0 0;
        color: var(--bs-body-color);
        font-size: 0.78rem;
        line-height: 1.45;
    }

    .ed-steps {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.3rem;
        margin: 0.9rem 0 0;
        padding: 0;
        list-style: none;
    }

    .ed-step-link {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        height: 100%;
        padding: 0.6rem;
        border: 1px solid transparent;
        border-radius: 12px;
        color: inherit;
        text-decoration: none;
    }

    .ed-step-link:hover {
        background: var(--bs-body-bg);
        border-color: var(--bs-border-color);
        color: inherit;
    }

    .ed-step-link:focus-visible {
        outline: none;
        box-shadow: 0 0 0 0.2rem rgba(var(--brand-rgb), 0.25);
    }

    .ed-step-marker {
        display: inline-flex;
        flex: 0 0 29px;
        align-items: center;
        justify-content: center;
        width: 29px;
        height: 29px;
        border: 1px solid var(--bs-border-color);
        border-radius: 50%;
        background: var(--bs-body-bg);
        color: var(--bs-secondary-color);
        font-size: 0.74rem;
        font-weight: 800;
    }

    .ed-step.is-complete .ed-step-marker {
        border-color: var(--bs-success-border-subtle);
        background: var(--bs-success-bg-subtle);
        color: var(--bs-success-text-emphasis);
    }

    .ed-step.is-current .ed-step-marker {
        border-color: var(--brand-primary);
        background: var(--brand-primary);
        color: #fff;
    }

    .ed-step-label {
        display: block;
        font-size: 0.8rem;
        font-weight: 750;
        line-height: 1.25;
    }

    .ed-step-status {
        display: block;
        margin-top: 0.1rem;
        color: var(--bs-secondary-color);
        font-size: 0.71rem;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .ed-step-status.is-positive {
        color: var(--bs-success-text-emphasis);
    }

    .ed-step-status.is-negative {
        color: var(--bs-danger-text-emphasis);
    }

    .ed-card {
        border: 1px solid var(--bs-border-color);
        border-radius: 18px;
        box-shadow: 0 8px 28px rgba(15, 23, 42, 0.04);
    }

    .ed-card .card-body {
        padding: 1.25rem;
    }

    [data-bs-theme="dark"] .ed-card {
        box-shadow: none;
    }

    .ed-card-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-bottom: 1rem;
    }

    .ed-card-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
        letter-spacing: -0.01em;
    }

    .ed-card-copy {
        max-width: 52ch;
        margin: 0.2rem 0 0;
        color: var(--bs-secondary-color);
        font-size: 0.8rem;
        line-height: 1.45;
    }

    .ed-source,
    .ed-dirty-badge,
    .ed-state-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.22rem 0.5rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 999px;
        background: var(--bs-secondary-bg);
        color: var(--bs-secondary-color);
        font-size: 0.67rem;
        font-weight: 750;
        white-space: nowrap;
    }

    .ed-source--database {
        border-color: var(--bs-success-border-subtle);
        background: var(--bs-success-bg-subtle);
        color: var(--bs-success-text-emphasis);
    }

    .ed-source--env {
        border-color: var(--bs-info-border-subtle);
        background: var(--bs-info-bg-subtle);
        color: var(--bs-info-text-emphasis);
    }

    .ed-dirty-badge {
        border-color: var(--bs-warning-border-subtle);
        background: var(--bs-warning-bg-subtle);
        color: var(--bs-warning-text-emphasis);
    }

    .ed-state-pill.is-ready {
        border-color: var(--bs-success-border-subtle);
        background: var(--bs-success-bg-subtle);
        color: var(--bs-success-text-emphasis);
    }

    .ed-state-pill.is-warning {
        border-color: var(--bs-warning-border-subtle);
        background: var(--bs-warning-bg-subtle);
        color: var(--bs-warning-text-emphasis);
    }

    .ed-state-pill.is-danger {
        border-color: var(--bs-danger-border-subtle);
        background: var(--bs-danger-bg-subtle);
        color: var(--bs-danger-text-emphasis);
    }

    .ed-fieldset {
        margin: 0;
        padding: 1.15rem 0 0;
        border: 0;
        border-top: 1px solid var(--bs-border-color);
    }

    .ed-fieldset:first-of-type {
        padding-top: 0;
        border-top: 0;
    }

    .ed-fieldset + .ed-fieldset {
        margin-top: 1.15rem;
    }

    .ed-fieldset:target,
    #edStepTest:target {
        outline: 3px solid rgba(var(--brand-rgb), 0.22);
        outline-offset: 4px;
    }

    .ed-fieldset,
    #edStepTest {
        scroll-margin-top: 5.5rem;
    }

    .ed-legend {
        display: flex;
        float: none;
        align-items: center;
        gap: 0.5rem;
        width: 100%;
        margin: 0 0 0.2rem;
        font-size: 0.96rem;
        font-weight: 800;
    }

    .ed-legend-num {
        display: inline-flex;
        flex: 0 0 24px;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 8px;
        background: rgba(var(--brand-rgb), 0.1);
        color: var(--brand-primary);
        font-size: 0.72rem;
        font-weight: 800;
    }

    .ed-fieldset-help {
        margin: 0 0 0.75rem;
        color: var(--bs-secondary-color);
        font-size: 0.79rem;
        line-height: 1.5;
    }

    .ed-label {
        margin-bottom: 0.32rem;
        font-size: 0.79rem;
        font-weight: 700;
    }

    .ed-why-pass {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        height: 100%;
        padding: 0.8rem 0.85rem;
        border: 1px solid var(--bs-info-border-subtle);
        border-radius: 12px;
        background: var(--bs-info-bg-subtle);
    }

    .ed-why-pass > i {
        color: var(--bs-info-text-emphasis);
        font-size: 1rem;
        line-height: 1.2;
    }

    .ed-why-pass strong {
        display: block;
        font-size: 0.78rem;
    }

    .ed-why-pass span {
        display: block;
        margin-top: 0.12rem;
        color: var(--bs-secondary-color);
        font-size: 0.73rem;
        line-height: 1.4;
    }

    .ed-help-details,
    .ed-advanced {
        margin-top: 0.8rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 12px;
    }

    .ed-help-details summary,
    .ed-advanced summary {
        padding: 0.7rem 0.85rem;
        cursor: pointer;
        font-size: 0.79rem;
        font-weight: 750;
    }

    .ed-help-details[open] summary,
    .ed-advanced[open] summary {
        border-bottom: 1px solid var(--bs-border-color);
    }

    .ed-help-body,
    .ed-advanced-body {
        padding: 0.8rem 0.85rem 0.85rem;
    }

    .ed-help-steps {
        margin: 0;
        padding-left: 1.15rem;
        color: var(--bs-secondary-color);
        font-size: 0.78rem;
        line-height: 1.55;
    }

    .ed-help-steps li + li {
        margin-top: 0.25rem;
    }

    .ed-summary-note {
        display: block;
        margin-top: 0.1rem;
        color: var(--bs-secondary-color);
        font-size: 0.72rem;
        font-weight: 400;
    }

    .ed-check-card {
        display: flex;
        align-items: flex-start;
        gap: 0.55rem;
        height: 100%;
        padding: 0.8rem 0.9rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 12px;
        background: var(--bs-tertiary-bg);
    }

    .ed-check-card .form-check-input {
        flex-shrink: 0;
        margin-top: 0.15rem;
    }

    .ed-check-card label {
        font-size: 0.78rem;
        line-height: 1.4;
    }

    .ed-test-recipient {
        height: 100%;
        padding: 0.72rem 0.85rem;
        border: 1px dashed var(--bs-border-color);
        border-radius: 12px;
        background: var(--bs-body-bg);
    }

    .ed-test-recipient-label,
    .ed-last-label {
        display: block;
        color: var(--bs-secondary-color);
        font-size: 0.66rem;
        font-weight: 750;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .ed-test-recipient strong {
        display: block;
        margin-top: 0.12rem;
        font-size: 0.79rem;
        overflow-wrap: anywhere;
    }

    .ed-test-recipient-note {
        display: block;
        margin-top: 0.2rem;
        color: var(--bs-secondary-color);
        font-size: 0.71rem;
        line-height: 1.4;
    }

    .ed-form-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.65rem;
        margin-top: 1.15rem;
        padding-top: 1rem;
        border-top: 1px solid var(--bs-border-color);
    }

    .ed-form-help {
        flex: 1 1 220px;
        color: var(--bs-secondary-color);
        font-size: 0.74rem;
        line-height: 1.4;
    }

    .ed-inline-note {
        padding: 0.65rem 0.75rem;
        border-left: 3px solid var(--bs-info);
        border-radius: 0 10px 10px 0;
        background: var(--bs-info-bg-subtle);
        color: var(--bs-body-color);
        font-size: 0.77rem;
        line-height: 1.45;
    }

    #edLastTestValue {
        margin-top: 0.1rem;
        overflow-wrap: anywhere;
    }

    .ed-last-value {
        font-size: 0.78rem;
        font-weight: 600;
    }

    #edLastTestError {
        margin-top: 0.35rem;
        color: var(--bs-danger-text-emphasis);
        font-size: 0.73rem;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .ed-test-result {
        margin-top: 0.75rem;
        font-size: 0.78rem;
    }

    .ed-test-detail {
        max-height: 10rem;
        margin-top: 0.45rem;
        padding: 0.55rem 0.65rem;
        overflow: auto;
        border-radius: 9px;
        background: var(--bs-tertiary-bg);
        color: var(--bs-body-color);
        font-size: 0.71rem;
        line-height: 1.45;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .ed-missing {
        margin-top: 0.75rem;
        padding: 0.7rem 0.8rem;
        border: 1px solid var(--bs-warning-border-subtle);
        border-radius: 10px;
        background: var(--bs-warning-bg-subtle);
        font-size: 0.76rem;
        line-height: 1.45;
    }

    .ed-missing-title {
        font-weight: 750;
    }

    .ed-missing ul {
        margin: 0.3rem 0 0;
        padding-left: 1.05rem;
    }

    .ed-last-test {
        margin-top: 1rem;
        padding-top: 0.8rem;
        border-top: 1px dashed var(--bs-border-color);
    }

    .ed-help-list {
        margin: 0;
        padding-left: 1.05rem;
        color: var(--bs-secondary-color);
        font-size: 0.78rem;
        line-height: 1.5;
    }

    .ed-help-list li + li {
        margin-top: 0.25rem;
    }

    .ed-mail-preview {
        margin-top: 0.65rem;
        overflow: hidden;
        border: 1px solid var(--bs-border-color);
        border-radius: 11px;
        background: var(--bs-body-bg);
    }

    .ed-mail-preview-head {
        padding: 0.85rem 0.95rem;
        background: #0b1027;
        color: #fff;
    }

    .ed-mail-preview-eyebrow {
        display: block;
        color: #93c5fd;
        font-size: 0.63rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    .ed-mail-preview-title {
        display: block;
        margin-top: 0.2rem;
        font-size: 0.95rem;
        font-weight: 800;
    }

    .ed-mail-preview-body {
        padding: 0.85rem 0.95rem;
        font-size: 0.75rem;
        line-height: 1.5;
    }

    .ed-mail-preview-body p {
        margin: 0 0 0.45rem;
    }

    .ed-mail-preview-code {
        margin: 0.55rem 0;
        padding: 0.45rem 0.65rem;
        border: 1px dashed var(--bs-border-color);
        border-radius: 8px;
        background: var(--bs-tertiary-bg);
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 1rem;
        font-weight: 800;
        letter-spacing: 0.1em;
    }

    .ed-mail-preview-meta {
        margin-top: 0.6rem;
        padding-top: 0.5rem;
        border-top: 1px solid var(--bs-border-color);
        color: var(--bs-secondary-color);
        font-size: 0.68rem;
    }

    @media (max-width: 991.98px) {
        .ed-header {
            flex-direction: column;
        }

        .ed-header-actions {
            width: 100%;
        }
    }

    @media (max-width: 767.98px) {
        .ed-page {
            padding-bottom: 1.5rem;
        }

        .ed-header-main {
            gap: 0.7rem;
        }

        .ed-header-icon {
            flex-basis: 44px;
            width: 44px;
            height: 44px;
            font-size: 1.15rem;
        }

        .ed-title {
            font-size: 1.35rem;
        }

        .ed-steps {
            grid-template-columns: 1fr;
        }

        .ed-step-link {
            padding: 0.5rem 0.55rem;
        }

        .ed-card .card-body {
            padding: 1rem;
        }

        .ed-readiness {
            padding: 0.9rem;
        }
    }

    @media (max-width: 575.98px) {
        .ed-header-actions .btn {
            flex: 1 1 auto;
        }

        .ed-form-actions > .btn,
        .ed-form-actions > .form-help,
        .ed-form-help {
            width: 100%;
        }

        .ed-form-actions > .btn {
            justify-content: center;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $source = (string) ($status['source'] ?? 'none');
    $sourceLabel = match ($source) {
        'database' => 'Saved in app',
        'env'      => 'Using .env',
        default    => 'Not set up',
    };
    $sourceClass = match ($source) {
        'database' => 'ed-source--database',
        'env'      => 'ed-source--env',
        default    => 'ed-source--none',
    };

    $value = static function (string $key, string $default = '') use ($old, $settings): string {
        if (array_key_exists($key, $old)) {
            return (string) $old[$key];
        }

        return (string) ($settings[$key] ?? $default);
    };

    $testResult = is_array($testResult ?? null) ? $testResult : null;

    $advancedOpen = ! in_array(strtolower($value('smtp_host', 'smtp.gmail.com')), ['smtp.gmail.com', 'smtp.googlemail.com'], true)
        || ! in_array((int) $value('smtp_port', '587'), [465, 587], true)
        || ! in_array(strtolower($value('smtp_crypto', 'tls')), ['tls', 'ssl'], true);

    $configured      = ! empty($status['configured']);
    $encryptionReady = ! empty($status['encryption_ready']);
    $hasSaved        = ! empty($settings['has_saved']);
    $hasPassword     = ! empty($settings['has_password']);
    $savedEmail      = trim((string) ($settings['from_email'] ?? ''));
    $savedEmailValid = $savedEmail !== '' && filter_var($savedEmail, FILTER_VALIDATE_EMAIL) !== false;
    $senderReady     = $savedEmailValid && ($hasSaved || $source === 'env');
    $passwordReady   = $hasPassword;
    $lastTestAt      = trim((string) ($settings['last_tested_at'] ?? ''));
    $lastTestOk      = $settings['last_test_ok'] ?? null;
    $lastTestError   = trim((string) ($settings['last_test_error'] ?? ''));
    $testPassed      = $configured && $lastTestOk === true;
    $testFailed      = $configured && $lastTestOk === false;
    $completedSteps  = (int) $senderReady + (int) $passwordReady + (int) $testPassed;
    $setupComplete   = $configured && $testPassed;
    $nextStep        = ! $senderReady ? 1 : (! $passwordReady ? 2 : (! $testPassed ? 3 : 0));
    $draftSender     = trim($value('from_email'));
    $testDisabled    = ! $configured;
    $statusMessage   = trim((string) ($status['message'] ?? ''));
    $resolutionError = trim((string) ($settings['resolution_error'] ?? ''));
    $showStatusNote  = ! $configured
        && $statusMessage !== ''
        && ($resolutionError !== '' || ($senderReady && $passwordReady));
    $testTime        = $lastTestAt !== '' ? \App\Libraries\EmailDeliveryService::displayTime($lastTestAt) : '';

    $testRecipient = trim((string) ($suggestedTestEmail ?? ''));
    $testRecipientLabel = $testRecipient !== ''
        ? $testRecipient
        : ($savedEmail !== '' ? $savedEmail : 'the saved sender');

    $stepClass = static function (bool $done, int $number) use ($nextStep): string {
        if ($done) {
            return 'is-complete';
        }

        return $nextStep === $number ? 'is-current' : 'is-pending';
    };

    if ($setupComplete) {
        $readinessClass = 'is-ready';
        $readinessIcon  = 'bi-shield-check';
        $readinessTitle = 'Password recovery email is ready';
        $readinessCopy  = 'Gmail accepted the saved App Password. Recovery codes can be emailed now.';
    } elseif ($testFailed) {
        $readinessClass = 'is-error';
        $readinessIcon  = 'bi-exclamation-triangle';
        $readinessTitle = 'The last test failed';
        $readinessCopy  = 'The sender is saved, but the last test did not go through. Check the details and test again.';
    } elseif ($configured) {
        $readinessClass = 'is-testing';
        $readinessIcon  = 'bi-envelope-check';
        $readinessTitle = 'Sender saved — test it to finish';
        $readinessCopy  = 'Send a test email to confirm Gmail accepts the saved App Password.';
    } else {
        $readinessClass = 'is-setup';
        $readinessIcon  = 'bi-envelope-slash';
        $readinessTitle = 'Finish setting up recovery email';
        $readinessCopy  = 'Save a valid Gmail address and its 16-character App Password below.';
    }

    $step1Status = $senderReady
        ? 'Saved · ' . $savedEmail
        : ($draftSender !== '' ? 'Entered · save to continue' : 'Not saved yet');
    $step2Status = $passwordReady ? 'Saved · encrypted' : 'Not saved yet';
    if ($testPassed) {
        $step3Status = $testTime !== '' ? 'Passed · ' . $testTime : 'Passed';
        $step3StatusClass = 'is-positive';
    } elseif ($testFailed) {
        $step3Status = $testTime !== '' ? 'Failed · ' . $testTime : 'Failed';
        $step3StatusClass = 'is-negative';
    } elseif ($configured) {
        $step3Status = 'Not tested yet';
        $step3StatusClass = '';
    } else {
        $step3Status = ($senderReady && $passwordReady) ? 'Fix saved settings first' : 'Waiting for steps 1–2';
        $step3StatusClass = '';
    }

    $testStateClass = $setupComplete
        ? 'is-ready'
        : ($testFailed ? 'is-danger' : ($configured ? 'is-warning' : ''));
    $testStateLabel = $setupComplete
        ? 'Ready'
        : ($testFailed ? 'Check test' : ($configured ? 'Not tested' : 'Waiting'));

    $missingItems = [];
    if (! $senderReady) {
        $missingItems[] = 'Save a valid Gmail sender address.';
    }
    if (! $passwordReady) {
        $missingItems[] = 'Save the 16-character Gmail App Password.';
    }
    if ($senderReady && $passwordReady && ! $configured) {
        $missingItems[] = $statusMessage !== '' ? $statusMessage : 'Fix the saved sender settings.';
    }

    $lastTestValueClass = $testPassed ? 'text-success' : ($testFailed ? 'text-danger' : 'text-muted');
    if ($lastTestAt !== '') {
        $lastTestValueText = $testTime . ($testPassed ? ' · passed' : ($testFailed ? ' · failed' : ''));
    } else {
        $lastTestValueText = 'Not tested yet';
    }
?>
<div class="ed-page">
    <header class="ed-header">
        <div class="ed-header-main">
            <div class="ed-header-icon" aria-hidden="true">
                <i class="bi bi-shield-lock"></i>
            </div>
            <div>
                <h1 class="ed-title">Password Recovery Email</h1>
                <p class="ed-subtitle">
                    Set up the sender for password recovery codes and related account-security notices.
                    Recovery codes go only to the Gmail address already stored on the user's account.
                </p>
            </div>
        </div>
        <div class="ed-header-actions">
            <a class="btn btn-outline-secondary btn-sm btn-back-electric" href="<?= base_url('password-reset-requests') ?>">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Password requests
            </a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('settings/support-contact') ?>">
                <i class="bi bi-chat-dots me-1" aria-hidden="true"></i>Support Contact
            </a>
        </div>
    </header>

    <?php if (! $encryptionReady): ?>
        <div class="alert alert-danger border-0 shadow-sm" role="alert">
            <div class="fw-bold mb-1">The encryption key is missing.</div>
            <div class="small">
                Run <code>php spark key:generate</code> on the server before saving an App Password.
                Credentials are never stored in plaintext.
            </div>
        </div>
    <?php endif; ?>

    <?php if ($testResult !== null): ?>
        <div class="alert <?= ! empty($testResult['ok']) ? 'alert-success' : 'alert-danger' ?> border-0 shadow-sm" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi <?= ! empty($testResult['ok']) ? 'bi-check-circle' : 'bi-exclamation-triangle' ?> fs-5" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <div class="fw-bold"><?= ! empty($testResult['ok']) ? 'Test email sent.' : 'Test email failed.' ?></div>
                    <div class="small mt-1"><?= esc((string) ($testResult['message'] ?? '')) ?></div>
                    <?php if (! empty($testResult['detail'])): ?>
                        <pre class="ed-test-detail mb-0"><?= esc((string) $testResult['detail']) ?></pre>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <section class="ed-readiness <?= $readinessClass ?>" aria-labelledby="edReadinessTitle">
        <div class="ed-readiness-head">
            <div class="ed-readiness-icon" aria-hidden="true">
                <i class="bi <?= $readinessIcon ?>"></i>
            </div>
            <div class="ed-readiness-main">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 class="ed-readiness-title" id="edReadinessTitle"><?= esc($readinessTitle) ?></h2>
                    <span class="ed-progress"><?= $completedSteps ?> of 3 complete</span>
                </div>
                <p class="ed-readiness-copy"><?= esc($readinessCopy) ?></p>
                <?php if ($showStatusNote): ?>
                    <p class="ed-readiness-note"><?= esc($statusMessage) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <ol class="ed-steps" aria-label="Password recovery email setup steps">
            <li class="ed-step <?= $stepClass($senderReady, 1) ?>" data-ed-step="1">
                <a class="ed-step-link" href="#edStepSender" <?= $nextStep === 1 ? 'aria-current="step"' : '' ?>>
                    <span class="ed-step-marker" aria-hidden="true">
                        <?php if ($senderReady): ?>
                            <i class="bi bi-check-lg"></i>
                        <?php else: ?>
                            1
                        <?php endif; ?>
                    </span>
                    <span>
                        <span class="ed-step-label"><span class="visually-hidden">Step 1: </span>Gmail address</span>
                        <span class="ed-step-status <?= $senderReady ? 'is-positive' : '' ?>" id="edStep1Status"><?= esc($step1Status) ?></span>
                    </span>
                </a>
            </li>
            <li class="ed-step <?= $stepClass($passwordReady, 2) ?>" data-ed-step="2">
                <a class="ed-step-link" href="#edStepPassword" <?= $nextStep === 2 ? 'aria-current="step"' : '' ?>>
                    <span class="ed-step-marker" aria-hidden="true">
                        <?php if ($passwordReady): ?>
                            <i class="bi bi-check-lg"></i>
                        <?php else: ?>
                            2
                        <?php endif; ?>
                    </span>
                    <span>
                        <span class="ed-step-label"><span class="visually-hidden">Step 2: </span>App Password</span>
                        <span class="ed-step-status <?= $passwordReady ? 'is-positive' : '' ?>" id="edStep2Status"><?= esc($step2Status) ?></span>
                    </span>
                </a>
            </li>
            <li class="ed-step <?= $stepClass($testPassed, 3) ?>" data-ed-step="3">
                <a class="ed-step-link" href="#edStepTest" <?= $nextStep === 3 ? 'aria-current="step"' : '' ?>>
                    <span class="ed-step-marker" aria-hidden="true">
                        <?php if ($testPassed): ?>
                            <i class="bi bi-check-lg"></i>
                        <?php else: ?>
                            3
                        <?php endif; ?>
                    </span>
                    <span>
                        <span class="ed-step-label"><span class="visually-hidden">Step 3: </span>Test email</span>
                        <span class="ed-step-status <?= $step3StatusClass ?>" id="edStep3Status"><?= esc($step3Status) ?></span>
                    </span>
                </a>
            </li>
        </ol>
    </section>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card ed-card">
                <div class="card-body">
                    <div class="ed-card-head">
                        <div>
                            <h2 class="ed-card-title">Sender setup</h2>
                            <p class="ed-card-copy">
                                Use a dedicated Gmail account, not a personal mailbox. The App Password is
                                encrypted before it is saved and is never displayed again.
                            </p>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="ed-dirty-badge" id="edDirtyBadge" hidden>
                                <i class="bi bi-pencil" aria-hidden="true"></i>Unsaved changes
                            </span>
                            <span class="ed-source <?= $sourceClass ?>"><?= esc($sourceLabel) ?></span>
                        </div>
                    </div>

                    <form
                        method="post"
                        action="<?= base_url('email-delivery/save') ?>"
                        id="emailDeliveryForm"
                        autocomplete="off"
                        data-ed-has-draft="<?= ! empty($old) ? '1' : '0' ?>"
                        data-ed-saved-sender="<?= esc($savedEmail, 'attr') ?>"
                        data-ed-has-password="<?= $hasPassword ? '1' : '0' ?>"
                        data-ed-configured="<?= $configured ? '1' : '0' ?>"
                    >
                        <?= csrf_field() ?>

                        <fieldset class="ed-fieldset" id="edStepSender" tabindex="-1">
                            <legend class="ed-legend">
                                <span class="ed-legend-num" aria-hidden="true">1</span>
                                Gmail sender
                            </legend>
                            <p class="ed-fieldset-help">
                                This address appears in the From line. Use the same Gmail account that owns the
                                App Password.
                            </p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="ed-label" for="from_email">Sender Gmail address</label>
                                    <input
                                        type="email"
                                        class="form-control"
                                        id="from_email"
                                        name="from_email"
                                        maxlength="191"
                                        value="<?= esc($value('from_email')) ?>"
                                        placeholder="recovery.sender@gmail.com"
                                        autocomplete="off"
                                        required
                                    >
                                    <div class="form-text">
                                        The sender does not receive recovery codes; users receive them.
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="ed-label" for="from_name">Sender name</label>
                                    <input
                                        type="text"
                                        class="form-control"
                                        id="from_name"
                                        name="from_name"
                                        maxlength="120"
                                        value="<?= esc($value('from_name', 'Traffic System')) ?>"
                                        placeholder="Traffic System"
                                    >
                                    <div class="form-text">Shown next to the address in the recipient's inbox.</div>
                                </div>
                            </div>
                        </fieldset>

                        <fieldset class="ed-fieldset" id="edStepPassword" tabindex="-1">
                            <legend class="ed-legend">
                                <span class="ed-legend-num" aria-hidden="true">2</span>
                                App Password
                            </legend>
                            <p class="ed-fieldset-help">
                                Gmail blocks a normal account password for apps. Create a 16-character App
                                Password for this sender.
                                <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer">
                                    Create App Password
                                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                </a>
                            </p>

                            <div class="row g-3">
                                <div class="col-lg-7">
                                    <label class="ed-label" for="smtp_pass">Gmail App Password</label>
                                    <div class="input-group">
                                        <input
                                            type="password"
                                            class="form-control"
                                            id="smtp_pass"
                                            name="smtp_pass"
                                            maxlength="64"
                                            value=""
                                            placeholder="<?= $hasPassword ? 'Saved — leave blank to keep it' : '16 characters' ?>"
                                            autocomplete="new-password"
                                            autocapitalize="off"
                                            spellcheck="false"
                                            aria-describedby="smtpPassHelp smtpPassError"
                                            aria-invalid="false"
                                            <?= $hasPassword ? '' : 'required' ?>
                                        >
                                        <button class="btn btn-outline-secondary" type="button" id="toggleSmtpPass" aria-label="Show App Password">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <div class="form-text" id="smtpPassHelp">
                                        Use the 16-character App Password generated by Google — not your normal
                                        Gmail password. Spaces are removed automatically. The saved password is
                                        encrypted and never displayed again.
                                        <?php if ($hasPassword): ?>
                                            Leave this blank to keep it.
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-text text-danger d-none" id="smtpPassError" aria-live="polite"></div>
                                </div>

                                <div class="col-lg-5">
                                    <div class="ed-why-pass">
                                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                                        <div>
                                            <strong>Why not the normal password?</strong>
                                            <span>
                                                An App Password works only for this sender and can be revoked
                                                without changing the Gmail account password.
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <details class="ed-help-details">
                                <summary>How to get an App Password</summary>
                                <div class="ed-help-body">
                                    <ol class="ed-help-steps">
                                        <li>Sign in to the dedicated Gmail account.</li>
                                        <li>Turn on <strong>2-Step Verification</strong> in Google Account security.</li>
                                        <li>
                                            Open
                                            <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer">Google App Passwords</a>
                                            and create one named <strong>Traffic System</strong>.
                                        </li>
                                        <li>Copy the 16-character password here. Spaces are okay.</li>
                                    </ol>
                                    <div class="ed-inline-note mt-3">
                                        If App Passwords is unavailable, a Google Workspace administrator may have
                                        disabled it. Use an account where it is allowed, or configure Advanced SMTP.
                                    </div>
                                </div>
                            </details>
                        </fieldset>

                        <fieldset class="ed-fieldset" id="edStepSave" tabindex="-1">
                            <legend class="ed-legend">
                                <span class="ed-legend-num" aria-hidden="true">3</span>
                                Save and test
                            </legend>
                            <p class="ed-fieldset-help">
                                Saving validates the address and App Password. A test confirms Gmail accepts them.
                            </p>

                            <div class="ed-check-card">
                                <input class="form-check-input" type="checkbox" name="send_test" value="1" id="send_test" checked>
                                <label class="form-check-label" for="send_test">
                                    <span class="fw-semibold d-block">Send a test email after saving</span>
                                    <span class="text-muted">
                                        A test goes to <strong><?= esc($testRecipientLabel) ?></strong>.
                                        Recommended after changing the sender or App Password.
                                    </span>
                                </label>
                            </div>

                            <div class="ed-form-actions">
                                <button type="submit" class="btn btn-primary px-4 fw-bold" id="emailDeliverySaveButton" <?= $encryptionReady ? '' : 'disabled' ?>>
                                    <span class="spinner-border spinner-border-sm me-1 d-none" data-ed-save-spinner aria-hidden="true"></span>
                                    <i class="bi bi-check2-circle me-1" data-ed-save-icon aria-hidden="true"></i>
                                    <span data-ed-save-label>Save sender</span>
                                </button>

                                <?php if ($hasSaved): ?>
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#clearEmailSettingsModal">
                                        <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Remove saved settings
                                    </button>
                                <?php endif; ?>

                                <span class="ed-form-help">
                                    <?php if (! $encryptionReady): ?>
                                        Set the application encryption key before saving credentials.
                                    <?php else: ?>
                                        The App Password stays encrypted and is reused when left blank.
                                    <?php endif; ?>
                                </span>
                            </div>
                        </fieldset>

                        <details class="ed-advanced" <?= $advancedOpen ? 'open' : '' ?>>
                            <summary>
                                Advanced SMTP settings
                                <span class="ed-summary-note">Only for a non-Gmail relay</span>
                            </summary>
                            <div class="ed-advanced-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="ed-label" for="smtp_user">SMTP username</label>
                                        <input
                                            type="email"
                                            class="form-control"
                                            id="smtp_user"
                                            name="smtp_user"
                                            maxlength="191"
                                            value="<?= esc($value('smtp_user')) ?>"
                                            placeholder="recovery.sender@gmail.com"
                                            autocomplete="off"
                                        >
                                        <div class="form-text">Leave blank to use the sender Gmail address.</div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="ed-label" for="smtp_host">SMTP host</label>
                                        <input
                                            type="text"
                                            class="form-control"
                                            id="smtp_host"
                                            name="smtp_host"
                                            maxlength="191"
                                            value="<?= esc($value('smtp_host', 'smtp.gmail.com')) ?>"
                                            placeholder="smtp.gmail.com"
                                            autocomplete="off"
                                        >
                                    </div>

                                    <div class="col-md-4">
                                        <label class="ed-label" for="smtp_port">Port</label>
                                        <input
                                            type="number"
                                            class="form-control"
                                            id="smtp_port"
                                            name="smtp_port"
                                            min="1"
                                            max="65535"
                                            value="<?= esc($value('smtp_port', '587')) ?>"
                                        >
                                    </div>

                                    <div class="col-md-4">
                                        <label class="ed-label" for="smtp_crypto">Encryption</label>
                                        <select class="form-select" id="smtp_crypto" name="smtp_crypto">
                                            <option value="tls" <?= $value('smtp_crypto', 'tls') === 'tls' ? 'selected' : '' ?>>TLS (port 587)</option>
                                            <option value="ssl" <?= $value('smtp_crypto', 'tls') === 'ssl' ? 'selected' : '' ?>>SSL (port 465)</option>
                                            <option value="" <?= $value('smtp_crypto', 'tls') === '' ? 'selected' : '' ?>>None</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4 d-flex align-items-end">
                                        <div class="form-text mb-0">
                                            Gmail defaults are already filled in. Change these only for a custom
                                            mail relay.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </details>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card ed-card" id="edStepTest" tabindex="-1">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <div>
                            <h2 class="ed-card-title">Test the saved sender</h2>
                            <p class="ed-card-copy">
                                Send a real message through the saved sender. The recipient is fixed by the
                                system, never an arbitrary address.
                            </p>
                        </div>
                        <span class="ed-state-pill <?= $testStateClass ?>"><?= esc($testStateLabel) ?></span>
                    </div>

                    <form method="post" action="<?= base_url('email-delivery/test') ?>" id="emailDeliveryTestForm">
                        <?= csrf_field() ?>
                        <button
                            type="submit"
                            class="btn <?= $testDisabled ? 'btn-outline-secondary' : 'btn-outline-primary' ?> w-100 fw-bold"
                            id="emailDeliveryTestButton"
                            data-ed-disabled="<?= $testDisabled ? '1' : '0' ?>"
                            <?= $testDisabled ? 'disabled' : '' ?>
                            aria-describedby="testEmailHelp"
                        >
                            <span class="spinner-border spinner-border-sm me-1 d-none" data-ed-test-spinner aria-hidden="true"></span>
                            <i class="bi bi-send me-1" data-ed-test-icon aria-hidden="true"></i>
                            <span data-ed-test-label>Send test email</span>
                        </button>
                        <div class="ed-test-result" id="emailDeliveryTestResult" role="status" aria-live="polite" hidden></div>
                    </form>

                    <div class="ed-test-recipient mt-3">
                        <span class="ed-test-recipient-label">Test recipient</span>
                        <strong><?= esc($testRecipientLabel) ?></strong>
                        <span class="ed-test-recipient-note">No recipient field; delivery is fixed by the system.</span>
                    </div>

                    <?php if ($testDisabled): ?>
                        <div class="ed-missing" id="testEmailHelp">
                            <div class="ed-missing-title">Complete these first</div>
                            <ul>
                                <?php foreach ($missingItems as $missingItem): ?>
                                    <li><?= esc($missingItem) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php else: ?>
                        <p class="form-text mt-2 mb-0" id="testEmailHelp">
                            Tests are limited to the signed-in admin or saved sender. Rate-limited to 3 test emails every 5 minutes.
                        </p>
                    <?php endif; ?>

                    <div class="ed-last-test">
                        <span class="ed-last-label">Last test</span>
                        <div id="edLastTestValue" class="ed-last-value <?= $lastTestValueClass ?>">
                            <?= esc($lastTestValueText) ?>
                        </div>
                        <div id="edLastTestError" <?= $lastTestError === '' ? 'hidden' : '' ?>>
                            <?= esc($lastTestError) ?>
                        </div>
                    </div>

                    <details class="ed-advanced mt-3">
                        <summary>Preview the recovery email</summary>
                        <div class="ed-mail-preview">
                            <div class="ed-mail-preview-head">
                                <span class="ed-mail-preview-eyebrow"><?= esc($value('from_name', 'Traffic System')) ?></span>
                                <span class="ed-mail-preview-title">Password recovery code</span>
                            </div>
                            <div class="ed-mail-preview-body">
                                <p>Hello [User],</p>
                                <p>An administrator reviewed your request. Use this one-time code to continue:</p>
                                <div class="ed-mail-preview-code">123 456</div>
                                <p>It expires in 60 minutes. If you did not request this, ignore this email.</p>
                                <div class="ed-mail-preview-meta">
                                    From <?= esc($value('from_email', 'your sender')) ?> · Issued by [Administrator]
                                </div>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">
                            Sample only — the real email uses the user's name and a freshly generated code.
                        </p>
                    </details>
                </div>
            </div>

            <div class="card ed-card mt-4">
                <div class="card-body">
                    <h2 class="ed-card-title">What this sender sends</h2>
                    <ul class="ed-help-list mt-2">
                        <li>One-time recovery codes for password resets.</li>
                        <li>Password-change confirmations for affected accounts.</li>
                        <li>Alerts to administrators when a reset request is waiting.</li>
                    </ul>
                    <div class="ed-inline-note mt-3">
                        No free-form compose or arbitrary recipient. Recovery codes always go to the Gmail
                        address on the user account. If delivery fails, no code is issued and the request stays
                        in the pending queue until the sender is fixed.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($hasSaved): ?>
    <div class="modal fade" id="clearEmailSettingsModal" tabindex="-1" aria-labelledby="clearEmailSettingsModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="clearEmailSettingsModalTitle">Remove saved recovery email settings?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0 small text-muted">
                        Password recovery codes cannot be issued until a sender is configured again. If
                        <code>email.*</code> values exist in <code>.env</code>, those will be used instead.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="post" action="<?= base_url('email-delivery/clear') ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger fw-bold">
                            <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Remove settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        const password = document.getElementById('smtp_pass');
        const passwordError = document.getElementById('smtpPassError');
        const toggle = document.getElementById('toggleSmtpPass');

        if (password && toggle) {
            toggle.addEventListener('click', function () {
                const showing = password.type === 'text';
                password.type = showing ? 'password' : 'text';
                toggle.innerHTML = showing
                    ? '<i class="bi bi-eye" aria-hidden="true"></i>'
                    : '<i class="bi bi-eye-slash" aria-hidden="true"></i>';
                toggle.setAttribute('aria-label', showing ? 'Show App Password' : 'Hide App Password');
            });
        }

        const host = document.getElementById('smtp_host');
        const port = document.getElementById('smtp_port');
        const crypto = document.getElementById('smtp_crypto');

        if (host && port && crypto) {
            const syncGmailDefaults = function () {
                const value = (host.value || '').toLowerCase().trim();

                if (value === 'smtp.gmail.com' || value === 'smtp.googlemail.com') {
                    if (String(port.value) === '465') {
                        crypto.value = 'ssl';
                    } else if (String(port.value) === '587') {
                        crypto.value = 'tls';
                    }
                }
            };

            port.addEventListener('change', syncGmailDefaults);
            host.addEventListener('blur', syncGmailDefaults);
        }

        const saveForm = document.getElementById('emailDeliveryForm');
        const dirtyBadge = document.getElementById('edDirtyBadge');
        const saveButton = document.getElementById('emailDeliverySaveButton');
        const saveSpinner = saveButton ? saveButton.querySelector('[data-ed-save-spinner]') : null;
        const saveIcon = saveButton ? saveButton.querySelector('[data-ed-save-icon]') : null;
        const saveLabel = saveButton ? saveButton.querySelector('[data-ed-save-label]') : null;
        let dirty = false;
        let submitting = false;

        const senderInput = document.getElementById('from_email');
        const senderStepStatus = document.getElementById('edStep1Status');
        const passwordStepStatus = document.getElementById('edStep2Status');
        const testStepStatus = document.getElementById('edStep3Status');
        const savedSender = saveForm ? (saveForm.dataset.edSavedSender || '').trim() : '';
        const hasSavedPassword = saveForm ? saveForm.dataset.edHasPassword === '1' : false;
        const pageConfigured = saveForm ? saveForm.dataset.edConfigured === '1' : false;

        const passwordIsGmail = function () {
            if (! host) {
                return true;
            }

            const value = (host.value || '')
                .toLowerCase()
                .trim()
                .replace(/^(smtp|smtps|tls|ssl):\/\//, '')
                .replace(/\/+$/, '');

            return value === ''
                || value === 'gmail.com'
                || value === 'googlemail.com'
                || value === 'smtp.gmail.com'
                || value === 'smtp.googlemail.com'
                || value.endsWith('.gmail.com')
                || value.endsWith('.googlemail.com');
        };

        const compactPassword = function () {
            return password
                ? password.value.replace(/[\s\p{Cf}]+/gu, '')
                : '';
        };

        const setPasswordError = function (message) {
            if (! password || ! passwordError) {
                return;
            }

            passwordError.textContent = message;
            passwordError.classList.toggle('d-none', message === '');
            password.classList.toggle('is-invalid', message !== '');
            password.setAttribute('aria-invalid', message === '' ? 'false' : 'true');
        };

        const checkPassword = function (showWhenEmpty) {
            if (! password) {
                return true;
            }

            const compact = compactPassword();

            if (! passwordIsGmail()) {
                setPasswordError('');
                return true;
            }

            if (compact === '') {
                if (hasSavedPassword) {
                    setPasswordError('');
                    return true;
                }

                if (showWhenEmpty) {
                    setPasswordError('Enter the 16-character App Password generated by Google.');
                    return false;
                }

                setPasswordError('');
                return true;
            }

            if (compact.length !== 16) {
                setPasswordError(
                    'Gmail App Passwords are exactly 16 characters. You entered '
                        + compact.length
                        + ' characters. Use the App Password generated by Google, not your normal Gmail password.'
                );
                return false;
            }

            setPasswordError('');
            return true;
        };

        const syncDraftSteps = function () {
            if (! saveForm) {
                return;
            }

            if (senderInput && senderStepStatus) {
                const current = senderInput.value.trim();
                const looksValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(current);
                const matchesSaved = looksValid
                    && savedSender !== ''
                    && current.toLowerCase() === savedSender.toLowerCase();

                senderStepStatus.textContent = current === ''
                    ? (savedSender !== '' ? 'Required' : 'Not saved yet')
                    : (matchesSaved
                        ? 'Saved · ' + savedSender
                        : (looksValid ? 'Unsaved — save to continue' : 'Enter a valid email'));
                senderStepStatus.classList.toggle('is-positive', matchesSaved);
            }

            if (password && passwordStepStatus) {
                const draftLength = compactPassword().length;
                const hasDraftPassword = draftLength > 0;
                const draftNeedsLength = hasDraftPassword && passwordIsGmail() && draftLength !== 16;

                if (hasDraftPassword) {
                    passwordStepStatus.textContent = draftNeedsLength
                        ? 'Needs 16 characters · ' + draftLength + ' entered'
                        : 'New password ready to save';
                } else {
                    passwordStepStatus.textContent = hasSavedPassword ? 'Saved · encrypted' : 'Not saved yet';
                }

                passwordStepStatus.classList.toggle('is-positive', ! hasDraftPassword && hasSavedPassword);
                passwordStepStatus.classList.toggle('is-negative', draftNeedsLength);
            }

            if (testStepStatus && ! pageConfigured && dirty) {
                const senderFilled = senderInput ? senderInput.value.trim() !== '' : false;
                const passwordFilled = compactPassword() !== '' || hasSavedPassword;

                testStepStatus.textContent = senderFilled && passwordFilled
                    ? 'Save first'
                    : 'Waiting for steps 1–2';
            }
        };

        const markDirty = function () {
            if (dirty) {
                return;
            }

            dirty = true;
            if (dirtyBadge) {
                dirtyBadge.hidden = false;
            }
        };

        if (password) {
            password.addEventListener('blur', function () {
                checkPassword(false);
            });
            password.addEventListener('input', function () {
                if (passwordError && ! passwordError.classList.contains('d-none')) {
                    checkPassword(false);
                }
            });
        }

        if (host) {
            host.addEventListener('input', function () {
                if (passwordError && ! passwordError.classList.contains('d-none')) {
                    checkPassword(false);
                }
            });
            host.addEventListener('blur', function () {
                checkPassword(false);
            });
        }

        if (saveForm) {
            saveForm.addEventListener('input', markDirty);
            saveForm.addEventListener('change', markDirty);
            saveForm.addEventListener('input', syncDraftSteps);
            syncDraftSteps();

            if (saveForm.dataset.edHasDraft === '1') {
                markDirty();
            }

            saveForm.addEventListener('submit', function (event) {
                if (submitting) {
                    return;
                }

                if (! checkPassword(true)) {
                    event.preventDefault();

                    if (password) {
                        password.focus();
                        password.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    }

                    return;
                }

                submitting = true;
                dirty = false;

                if (dirtyBadge) {
                    dirtyBadge.hidden = true;
                }

                if (saveButton) {
                    saveButton.disabled = true;
                    saveButton.setAttribute('aria-busy', 'true');
                }

                if (saveSpinner) {
                    saveSpinner.classList.remove('d-none');
                }

                if (saveIcon) {
                    saveIcon.classList.add('d-none');
                }

                if (saveLabel) {
                    saveLabel.textContent = 'Saving…';
                }
            });
        }

        window.addEventListener('beforeunload', function (event) {
            if (!dirty || submitting) {
                return;
            }

            event.preventDefault();
            event.returnValue = '';
        });

        // In-place navigation bypasses beforeunload, so guard links while the
        // sender form has unpublished values.
        document.addEventListener('click', function (event) {
            if (!dirty || submitting) {
                return;
            }

            const link = event.target && event.target.closest ? event.target.closest('a[href]') : null;

            if (!link || link.target === '_blank') {
                return;
            }

            const href = link.getAttribute('href') || '';

            if (href === '' || href.charAt(0) === '#') {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            const proceed = function () {
                dirty = false;
                window.location.assign(link.href);
            };

            if (typeof window.AppConfirm === 'function') {
                window.AppConfirm({
                    icon: 'question',
                    title: 'Leave this page?',
                    text: 'You have unsaved password recovery email changes. Leaving now will discard them.',
                    confirmButtonText: 'Leave page',
                    cancelButtonText: 'Keep editing'
                }).then(function (result) {
                    if (result && result.isConfirmed) {
                        proceed();
                    }
                });
            } else if (window.confirm('Discard unsaved password recovery email changes?')) {
                proceed();
            }
        }, true);

        const testForm = document.getElementById('emailDeliveryTestForm');
        const testButton = document.getElementById('emailDeliveryTestButton');
        const testResultBox = document.getElementById('emailDeliveryTestResult');
        const testSpinner = testButton ? testButton.querySelector('[data-ed-test-spinner]') : null;
        const testIcon = testButton ? testButton.querySelector('[data-ed-test-icon]') : null;
        const testLabel = testButton ? testButton.querySelector('[data-ed-test-label]') : null;
        const lastTestValue = document.getElementById('edLastTestValue');
        const lastTestError = document.getElementById('edLastTestError');
        const readinessCard = document.querySelector('.ed-readiness');
        const readinessIcon = readinessCard ? readinessCard.querySelector('.ed-readiness-icon i') : null;
        const readinessTitle = document.getElementById('edReadinessTitle');
        const readinessCopy = readinessCard ? readinessCard.querySelector('.ed-readiness-copy') : null;
        const progressBadge = document.querySelector('.ed-progress');
        const testStep = document.querySelector('[data-ed-step="3"]');
        const testStepMarker = testStep ? testStep.querySelector('.ed-step-marker') : null;
        const testStepLink = testStep ? testStep.querySelector('.ed-step-link') : null;
        const testStatePill = document.querySelector('#edStepTest .ed-state-pill');

        const setTestLoading = function (loading) {
            if (!testButton) {
                return;
            }

            const structurallyDisabled = testButton.dataset.edDisabled === '1';

            testButton.disabled = loading || structurallyDisabled;
            testButton.setAttribute('aria-busy', loading ? 'true' : 'false');

            if (testSpinner) {
                testSpinner.classList.toggle('d-none', !loading);
            }

            if (testIcon) {
                testIcon.classList.toggle('d-none', loading);
            }

            if (testLabel) {
                testLabel.textContent = loading ? 'Sending…' : 'Send test email';
            }
        };

        const renderTestResult = function (result) {
            if (!testResultBox) {
                return;
            }

            const ok = result && result.ok === true;
            testResultBox.hidden = false;
            testResultBox.className = 'ed-test-result alert ' + (ok ? 'alert-success' : 'alert-danger') + ' border-0 shadow-sm';
            testResultBox.setAttribute('role', ok ? 'status' : 'alert');
            testResultBox.textContent = '';

            const wrapper = document.createElement('div');
            wrapper.className = 'd-flex align-items-start gap-2';

            const icon = document.createElement('i');
            icon.className = 'bi ' + (ok ? 'bi-check-circle' : 'bi-exclamation-triangle') + ' fs-5';
            icon.setAttribute('aria-hidden', 'true');

            const content = document.createElement('div');
            content.className = 'flex-grow-1';

            const title = document.createElement('div');
            title.className = 'fw-bold';
            title.textContent = ok ? 'Test email sent.' : 'Test email failed.';

            const message = document.createElement('div');
            message.className = 'small mt-1';
            message.textContent = (result && result.message) ? String(result.message) : 'No details were returned.';

            content.appendChild(title);
            content.appendChild(message);

            if (result && result.detail) {
                const detail = document.createElement('pre');
                detail.className = 'ed-test-detail mb-0';
                detail.textContent = String(result.detail);
                content.appendChild(detail);
            }

            wrapper.appendChild(icon);
            wrapper.appendChild(content);
            testResultBox.appendChild(wrapper);
        };

        const syncTestState = function (ok) {
            if (readinessCard) {
                readinessCard.classList.remove('is-setup', 'is-testing', 'is-ready', 'is-error');
                readinessCard.classList.add(ok ? 'is-ready' : 'is-error');
            }

            if (readinessIcon) {
                readinessIcon.className = ok ? 'bi bi-shield-check' : 'bi bi-exclamation-triangle';
            }

            if (readinessTitle) {
                readinessTitle.textContent = ok
                    ? 'Password recovery email is ready'
                    : 'The last test failed';
            }

            if (readinessCopy) {
                readinessCopy.textContent = ok
                    ? 'Gmail accepted the saved App Password. Recovery codes can be emailed now.'
                    : 'The sender is saved, but the last test did not go through. Check the details and test again.';
            }

            if (progressBadge) {
                progressBadge.textContent = ok ? '3 of 3 complete' : '2 of 3 complete';
            }

            if (testStep) {
                testStep.classList.toggle('is-complete', ok);
                testStep.classList.toggle('is-current', !ok);
                testStep.classList.remove('is-pending');
            }

            if (testStepMarker) {
                testStepMarker.innerHTML = ok ? '<i class="bi bi-check-lg"></i>' : '3';
            }

            if (testStepLink) {
                if (ok) {
                    testStepLink.removeAttribute('aria-current');
                } else {
                    testStepLink.setAttribute('aria-current', 'step');
                }
            }

            if (testStepStatus) {
                testStepStatus.textContent = ok ? 'Passed · Just now' : 'Failed · Just now';
                testStepStatus.classList.toggle('is-positive', ok);
                testStepStatus.classList.toggle('is-negative', !ok);
            }

            if (testStatePill) {
                testStatePill.classList.remove('is-ready', 'is-warning', 'is-danger');
                testStatePill.classList.add(ok ? 'is-ready' : 'is-danger');
                testStatePill.textContent = ok ? 'Ready' : 'Check test';
            }
        };

        const updateLastTest = function (result) {
            const ok = result && result.ok === true;

            if (lastTestValue) {
                lastTestValue.className = 'ed-last-value ' + (ok ? 'text-success' : 'text-danger');
                lastTestValue.textContent = 'Just now · ' + (ok ? 'passed' : 'failed');
            }

            if (lastTestError) {
                const detail = result && (result.detail || result.message)
                    ? String(result.detail || result.message)
                    : '';

                lastTestError.hidden = ok || detail === '';
                lastTestError.textContent = ok ? '' : detail;
            }

            syncTestState(ok);
        };

        if (testForm) {
            testForm.addEventListener('submit', async function (event) {
                if (!window.fetch || !window.FormData) {
                    return;
                }

                event.preventDefault();

                if (testResultBox) {
                    testResultBox.hidden = true;
                    testResultBox.textContent = '';
                }

                setTestLoading(true);

                try {
                    const response = await fetch(testForm.action, {
                        method: 'POST',
                        body: new FormData(testForm),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin'
                    });

                    const text = await response.text();
                    let result = null;

                    try {
                        result = JSON.parse(text);
                    } catch (parseError) {
                        result = null;
                    }

                    if (!result) {
                        throw new Error('The server returned an unexpected response. Refresh the page and try again.');
                    }

                    renderTestResult(result);
                    updateLastTest(result);
                } catch (error) {
                    const message = error && error.message
                        ? error.message
                        : 'The test could not be completed. Check your connection and try again.';

                    renderTestResult({ ok: false, message: message });

                    if (lastTestValue) {
                        lastTestValue.className = 'ed-last-value text-muted';
                    }
                } finally {
                    setTestLoading(false);
                }
            });
        }
    })();
</script>
<?= $this->endSection() ?>
