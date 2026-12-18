<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Edit User - Admin<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
// Keep links origin-relative so the app works on whatever host/port is
// serving it (e.g. localhost:8080) rather than the configured baseURL host.
$routePath = static function (string $route): string {
    $path = parse_url(base_url($route), PHP_URL_PATH);

    return is_string($path) && $path !== '' ? $path : '/' . ltrim($route, '/');
};
$usersPath = $routePath('users');

// Small helpers for the account snapshot and per-field filled/empty states.
$fieldValue = static function (string $field) use ($user) {
    return old($field, $user[$field] ?? '');
};
$fieldClass = static function (string $field) use ($fieldValue): string {
    return trim((string) $fieldValue($field)) !== '' ? ' is-filled' : '';
};
$fieldState = static function (string $field) use ($fieldValue): string {
    return trim((string) $fieldValue($field)) !== ''
        ? '<span class="field-state field-state-filled"><i class="bi bi-check-circle-fill"></i>Filled</span>'
        : '<span class="field-state field-state-empty"><i class="bi bi-circle"></i>Not set</span>';
};

// Account e-signature: reuse a valid signature from a failed submission,
// otherwise show the one already saved on this account.
$storedSignature = trim((string) ($user['signature_image'] ?? ''));
$postedSignature = (string) old('signature_image', '');
$postedSignature = app_is_signature_data_url($postedSignature) ? trim($postedSignature) : '';
$signatureImage  = $postedSignature !== '' ? $postedSignature : $storedSignature;
?>

<style>
    /* Smooth Entrance & Keyframes */
    @keyframes fadeSlideIn {
        from {
            opacity: 0;
            transform: translateY(16px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes pulseSuccess {
        0% { transform: scale(1); }
        50% { transform: scale(1.03); }
        100% { transform: scale(1); }
    }

    .form-wrapper {
        max-width: 860px;
        margin: 0 auto;
        animation: fadeSlideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    .form-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        box-shadow: 0 10px 30px -8px rgba(15, 23, 42, 0.06), 0 4px 10px -3px rgba(15, 23, 42, 0.03);
        padding: 2.25rem 2.5rem;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    /* Account snapshot — saved values stay visible while editing. */
    .account-snapshot {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1rem 1.15rem;
        margin-bottom: 1.5rem;
        border: 1px solid #dbeafe;
        border-radius: 14px;
        background: linear-gradient(135deg, #f8fbff 0%, #ffffff 100%);
    }
    .snapshot-avatar {
        display: grid;
        place-items: center;
        width: 52px;
        height: 52px;
        flex: 0 0 auto;
        border-radius: 14px;
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        color: #ffffff;
        font-size: 1.05rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.4);
    }
    .snapshot-main {
        min-width: 0;
        flex: 1 1 auto;
    }
    .snapshot-name {
        color: #0f172a;
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.25;
    }
    .snapshot-id {
        margin-left: 0.4rem;
        color: #94a3b8;
        font-size: 0.75rem;
        font-weight: 600;
    }
    .snapshot-sub {
        display: flex;
        flex-wrap: wrap;
        gap: 0.3rem 0.9rem;
        margin-top: 0.2rem;
        color: #64748b;
        font-size: 0.78rem;
    }
    .snapshot-badges {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 0.5rem;
        margin-left: auto;
    }
    .snapshot-chip {
        display: inline-flex;
        align-items: center;
        padding: 0.3rem 0.65rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: capitalize;
        white-space: nowrap;
    }
    .snapshot-chip.role-enforcer {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }
    .snapshot-chip.role-admin,
    .snapshot-chip.role-driver {
        background: #fef2f2;
        border-color: #fecaca;
        color: #b91c1c;
    }
    .snapshot-chip.status-active {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #047857;
    }
    .snapshot-chip.status-inactive,
    .snapshot-chip.status-suspended {
        background: #f1f5f9;
        border-color: #e2e8f0;
        color: #475569;
    }

    /* Section Subheadings */
    .section-divider {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #475569;
        margin-top: 1.75rem;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .section-divider:first-of-type {
        margin-top: 0.25rem;
    }

    .section-icon {
        width: 26px;
        height: 26px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        transition: transform 0.2s ease;
    }

    /* Account e-signature preview and draw pad */
    .user-signature-preview {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 116px;
        padding: 0.85rem;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        background: #ffffff;
    }

    .user-signature-preview img {
        max-width: 100%;
        max-height: 92px;
        object-fit: contain;
    }

    #userSigCanvas {
        display: block;
        width: 100%;
        max-width: 520px;
        height: auto;
        margin: 0 auto;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        cursor: crosshair;
        touch-action: none;
    }

    /* Labels */
    .form-label {
        font-size: 0.82rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    /* Input Controls: Pure Clean White Blanks */
    .field-group {
        position: relative;
        display: flex;
        align-items: center;
    }

    .field-group .field-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-subtle, #5c6b80);
        font-size: 0.95rem;
        pointer-events: none;
        transition: color 0.2s ease, transform 0.2s ease;
        z-index: 3;
    }

    .field-group .form-control,
    .field-group .form-select {
        height: 44px;
        padding-left: 42px;
        padding-right: 14px;
        border: 1.5px solid #e2e8f0;
        background-color: #ffffff;
        border-radius: 11px;
        font-size: 0.9rem;
        color: #0f172a;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    }

    /* Filled values get a subtle tint so saved data reads at a glance. */
    .field-group .form-control.is-filled,
    .field-group .form-select.is-filled {
        background-color: #f8fbff;
        border-color: #c7ddff;
        color: #0f172a;
        font-weight: 600;
    }
    .field-state {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.1rem 0.45rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 0.01em;
        text-transform: none;
    }
    .field-state-filled {
        background: #ecfdf5;
        border-color: rgba(16, 185, 129, 0.22);
        color: #047857;
    }
    .field-state-empty {
        background: #f1f5f9;
        border-color: #e2e8f0;
        color: #64748b;
    }

    .field-group .form-control:hover,
    .field-group .form-select:hover {
        border-color: #cbd5e1;
        background-color: #ffffff;
    }

    .field-group .form-control:focus,
    .field-group .form-select:focus {
        background-color: #ffffff;
        border-color: #2563eb;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        outline: none;
    }

    .field-group:focus-within .field-icon {
        color: #2563eb;
        transform: translateY(-50%) scale(1.08);
    }

    /* Masked Secret Field: Suppresses Chrome Google Password Manager popup completely */
    .masked-secret-field.is-masked {
        -webkit-text-security: disc !important;
        text-security: disc !important;
        letter-spacing: 0.12em;
        font-family: inherit;
    }

    .masked-secret-field:not(.is-masked) {
        -webkit-text-security: none !important;
        text-security: none !important;
        letter-spacing: normal;
    }

    /* Toggle Password Button */
    .field-eye-btn {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        color: var(--text-subtle, #5c6b80);
        padding: 6px 10px;
        border-radius: 8px;
        cursor: pointer;
        z-index: 4;
        transition: all 0.18s ease;
    }

    .field-eye-btn:hover {
        color: #1e293b;
        background: #f1f5f9;
    }

    /* Role Selector */
    .role-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .role-card-item {
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        border-radius: 13px;
        padding: 12px 16px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 12px;
        user-select: none;
        position: relative;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .role-card-item:hover {
        border-color: var(--text-subtle, #5c6b80);
        background: #fafafa;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px -4px rgba(15, 23, 42, 0.08);
    }

    .role-card-item.selected.is-enforcer {
        border-color: #2563eb;
        background: linear-gradient(145deg, #f0f7ff 0%, #ffffff 100%);
        box-shadow: 0 4px 16px rgba(37, 99, 235, 0.14);
    }

    .role-card-item.selected.is-admin {
        border-color: #dc2626;
        background: linear-gradient(145deg, #fff5f5 0%, #ffffff 100%);
        box-shadow: 0 4px 16px rgba(220, 38, 38, 0.14);
    }

    .role-card-item .role-badge-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }

    .role-card-item:hover .role-badge-icon {
        transform: scale(1.06);
    }

    .role-card-item .role-check {
        margin-left: auto;
        font-size: 1.1rem;
        color: #cbd5e1;
        transition: all 0.2s ease;
    }

    .role-card-item.selected.is-enforcer .role-check {
        color: #2563eb;
        transform: scale(1.1);
    }

    .role-card-item.selected.is-admin .role-check {
        color: #dc2626;
        transform: scale(1.1);
    }

    /* Badges & Feedback */
    .calc-tag {
        font-size: 0.7rem;
        font-weight: 600;
        color: #059669;
        background: #ecfdf5;
        border: 1px solid rgba(16, 185, 129, 0.25);
        padding: 2px 7px;
        border-radius: 6px;
        text-transform: none;
        letter-spacing: normal;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: background 0.2s ease;
    }

    .match-status-tag {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 6px;
        display: none;
        transition: all 0.2s ease;
    }

    .match-status-tag.is-match {
        display: inline-block;
        background: #ecfdf5;
        color: #059669;
        border: 1px solid rgba(16, 185, 129, 0.3);
        animation: pulseSuccess 0.25s ease;
    }

    .match-status-tag.is-mismatch {
        display: inline-block;
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid rgba(239, 68, 68, 0.3);
    }

    /* Buttons */
    .btn-action-cancel {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        color: #64748b;
        font-weight: 600;
        font-size: 0.88rem;
        padding: 9px 18px;
        border-radius: 10px;
        text-decoration: none;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-action-cancel:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #1e293b;
    }

    .btn-submit-save {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        border: none;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.9rem;
        padding: 10px 24px;
        border-radius: 11px;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .btn-submit-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(37, 99, 235, 0.35);
        color: #ffffff;
    }

    .btn-submit-save:active {
        transform: translateY(1px);
    }

    /* Dark theme keeps the same hierarchy and contrast. */
    [data-bs-theme="dark"] .form-card {
        background: #0f172a;
        border-color: #1e293b;
    }
    [data-bs-theme="dark"] .form-card .text-dark {
        color: #f8fafc !important;
    }
    [data-bs-theme="dark"] .section-divider {
        color: #cbd5e1;
        border-color: #1e293b;
    }
    [data-bs-theme="dark"] .form-label {
        color: #cbd5e1;
    }
    [data-bs-theme="dark"] .field-group .form-control,
    [data-bs-theme="dark"] .field-group .form-select {
        background: #0b1220;
        border-color: #1e293b;
        color: #f8fafc;
    }
    [data-bs-theme="dark"] .field-group .form-control.is-filled,
    [data-bs-theme="dark"] .field-group .form-select.is-filled {
        background: rgba(59, 130, 246, 0.1);
        border-color: #3b82f6;
        color: #f8fafc;
    }
    [data-bs-theme="dark"] .role-card-item {
        background: #0f172a;
        border-color: #1e293b;
    }
    [data-bs-theme="dark"] .role-card-item:hover {
        background: #131c2e;
    }
    [data-bs-theme="dark"] .account-snapshot {
        background: linear-gradient(135deg, #131c2e 0%, #0f172a 100%);
        border-color: #1e293b;
    }
    [data-bs-theme="dark"] .snapshot-name {
        color: #f8fafc;
    }
    [data-bs-theme="dark"] .snapshot-sub {
        color: #94a3b8;
    }
    [data-bs-theme="dark"] .field-state-empty {
        background: rgba(148, 163, 184, 0.12);
        border-color: #334155;
        color: #94a3b8;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .form-card {
            padding: 1.75rem 1.25rem;
            border-radius: 16px;
        }

        .footer-action-bar {
            flex-direction: column-reverse;
            gap: 12px;
        }

        .btn-action-cancel {
            width: 100%;
            justify-content: center;
        }

        .btn-submit-save {
            width: 100%;
            justify-content: center;
            padding: 11px 20px;
        }
    }

    @media (max-width: 576px) {
        .form-card {
            padding: 1.25rem 0.95rem;
            border-radius: 14px;
        }

        .role-grid {
            grid-template-columns: 1fr;
            gap: 9px;
        }

        .field-group .form-control,
        .field-group .form-select {
            height: 44px;
            font-size: 16px; /* Smooth mobile typing without iOS auto-zoom */
        }

        .section-divider {
            font-size: 0.75rem;
            margin-top: 1.35rem;
        }
        .account-snapshot {
            flex-wrap: wrap;
            gap: 0.75rem;
            padding: 0.9rem;
        }
        .snapshot-badges {
            width: 100%;
            margin-left: 0;
            justify-content: flex-start;
        }
    }
</style>

<div class="container-fluid py-3 py-md-4">
    <div class="form-wrapper">
        <!-- Top Navigation -->
        <div class="d-flex align-items-center justify-content-between mb-3 px-1">
            <a href="<?= esc($usersPath) ?>" class="btn btn-sm btn-light border text-secondary px-3 py-1.5 btn-back-electric" style="border-radius: 8px;">
                <i class="bi bi-arrow-left me-1"></i> Back to Users
            </a>
            <span class="text-muted small fw-medium">Edit: <?= esc($user['username']) ?></span>
        </div>

        <!-- Form Card Container -->
        <div class="form-card">
            <!-- Header -->
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; font-size: 1.3rem;">
                    <i class="bi bi-pencil-square"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-dark mb-0.5">Edit User Account</h5>
                    <p class="text-muted small mb-0">Update system role, personal details, and account credentials.</p>
                </div>
            </div>

            <!-- Account snapshot: saved values stay visible while editing. -->
            <?php
            $snapshotName    = user_full_name($user);
            $snapshotInitial = strtoupper(
                substr(trim($user['firstname'] ?? ''), 0, 1) . substr(trim($user['lastname'] ?? ''), 0, 1)
            );
            if ($snapshotInitial === '') {
                $snapshotInitial = strtoupper(substr((string) ($user['username'] ?? '?'), 0, 1));
            }
            $snapshotRole   = (string) ($user['role'] ?? '');
            $snapshotStatus = (string) ($user['status'] ?? 'active');
            ?>
            <div class="account-snapshot">
                <div class="snapshot-avatar" aria-hidden="true"><?= esc($snapshotInitial) ?></div>
                <div class="snapshot-main">
                    <div class="snapshot-name">
                        <?= esc($snapshotName !== '' ? $snapshotName : ($user['username'] ?? 'User account')) ?>
                        <span class="snapshot-id">#<?= esc($user['id']) ?></span>
                    </div>
                    <div class="snapshot-sub">
                        <span><i class="bi bi-person-badge me-1" aria-hidden="true"></i><?= esc($user['username']) ?></span>
                        <span><i class="bi bi-envelope me-1" aria-hidden="true"></i><?= esc($user['email']) ?></span>
                    </div>
                </div>
                <div class="snapshot-badges">
                    <span class="snapshot-chip role-<?= esc($snapshotRole) ?>">
                        <i class="bi <?= $snapshotRole === 'admin' ? 'bi-shield-check' : 'bi-person-badge' ?> me-1" aria-hidden="true"></i>
                        <?= esc(ucfirst($snapshotRole)) ?>
                    </span>
                    <span class="snapshot-chip status-<?= esc($snapshotStatus) ?>">
                        <i class="bi bi-circle-fill me-1" aria-hidden="true"></i>
                        <?= esc(ucfirst($snapshotStatus)) ?>
                    </span>
                </div>
            </div>

            <!-- Validation Errors -->
            <?php if (session()->getFlashdata('errors')): ?>
                <div class="alert alert-danger border-0 shadow-sm mb-3 py-2.5 px-3" style="border-radius: 10px;" role="alert" id="errorSummary" tabindex="-1">
                    <div class="d-flex align-items-center mb-1">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                        <strong class="small">Please correct the following:</strong>
                    </div>
                    <ul class="mb-0 ps-4 small text-danger">
                        <?php foreach (session()->getFlashdata('errors') as $error): ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= esc($usersPath . '/update/' . $user['id']) ?>" method="POST" id="editUserForm" autocomplete="off">
                <?= csrf_field() ?>

                <?php $currentRoleVal = old('role', $user['role']); ?>

                <!-- 1. FIRST: SYSTEM ROLE -->
                <div class="section-divider">
                    <span class="section-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-shield-check"></i></span>
                    1. System Role &amp; Permissions
                </div>

                <div class="mb-3">
                    <label class="form-label">System Role <span class="text-danger">*</span></label>
                    <input type="hidden" name="role" id="roleInput" value="<?= esc($currentRoleVal) ?>">
                    <div class="role-grid" role="radiogroup" aria-label="System role">
                        <div class="role-card-item is-enforcer <?= $currentRoleVal === 'enforcer' ? 'selected' : '' ?>" data-role="enforcer"
                             role="radio" tabindex="<?= $currentRoleVal === 'enforcer' ? '0' : '-1' ?>" aria-checked="<?= $currentRoleVal === 'enforcer' ? 'true' : 'false' ?>">
                            <div class="role-badge-icon bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-person-badge"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.88rem; line-height: 1.2;">Traffic Enforcer</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Issue citations & roadside inspections</div>
                            </div>
                            <i class="bi bi-check-circle-fill role-check"></i>
                        </div>

                        <div class="role-card-item is-admin <?= $currentRoleVal === 'admin' ? 'selected' : '' ?>" data-role="admin"
                             role="radio" tabindex="<?= $currentRoleVal === 'admin' ? '0' : '-1' ?>" aria-checked="<?= $currentRoleVal === 'admin' ? 'true' : 'false' ?>">
                            <div class="role-badge-icon bg-danger bg-opacity-10 text-danger">
                                <i class="bi bi-shield-check"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.88rem; line-height: 1.2;">Administrator</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Full system, reports & staff controls</div>
                            </div>
                            <i class="bi bi-check-circle-fill role-check"></i>
                        </div>
                    </div>
                </div>

                <!-- 2. THEN: PERSONAL INFORMATION -->
                <div class="section-divider">
                    <span class="section-icon bg-info bg-opacity-10 text-info"><i class="bi bi-person-lines-fill"></i></span>
                    2. Personal Information
                </div>

                <!-- First Name, Last Name, Middle Initial, Suffix -->
                <div class="row g-2.5 g-md-3 mb-3">
                    <div class="col-12 col-sm-6 col-md-4">
                        <label for="firstname" class="form-label">First Name <span class="text-danger">*</span></label>
                        <div class="field-group">
                            <i class="bi bi-person field-icon"></i>
                            <input type="text" name="firstname" id="firstname" class="form-control<?= $fieldClass('firstname') ?>"
                                   required autocomplete="off"
                                   value="<?= esc(old('firstname', $user['firstname'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="col-12 col-sm-6 col-md-4">
                        <label for="lastname" class="form-label">Last Name <span class="text-danger">*</span></label>
                        <div class="field-group">
                            <i class="bi bi-person field-icon"></i>
                            <input type="text" name="lastname" id="lastname" class="form-control<?= $fieldClass('lastname') ?>"
                                   required autocomplete="off"
                                   value="<?= esc(old('lastname', $user['lastname'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="col-6 col-md-2">
                        <label for="middle_initial" class="form-label">M.I. <?= $fieldState('middle_initial') ?></label>
                        <div class="field-group">
                            <i class="bi bi-fonts field-icon"></i>
                            <input type="text" name="middle_initial" id="middle_initial" class="form-control text-center<?= $fieldClass('middle_initial') ?>"
                                   maxlength="10" autocomplete="off"
                                   value="<?= esc(old('middle_initial', $user['middle_initial'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="col-6 col-md-2">
                        <label for="name_suffix" class="form-label">Suffix <?= $fieldState('name_suffix') ?></label>
                        <div class="field-group">
                            <i class="bi bi-person-badge field-icon"></i>
                            <input type="text" name="name_suffix" id="name_suffix" class="form-control text-center<?= $fieldClass('name_suffix') ?>"
                                   maxlength="20" autocomplete="off" placeholder="Jr., Sr., III"
                                   value="<?= esc(old('name_suffix', $user['name_suffix'] ?? '')) ?>">
                        </div>
                    </div>
                </div>

                <!-- Birthdate & Age (Auto-calculated) -->
                <div class="row g-2.5 g-md-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="birthdate" class="form-label">Birthdate <span class="text-danger">*</span></label>
                        <div class="field-group">
                            <i class="bi bi-calendar-event field-icon"></i>
                            <input type="date" name="birthdate" id="birthdate" class="form-control<?= $fieldClass('birthdate') ?>" required
                                   value="<?= esc(old('birthdate', $user['birthdate'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="age" class="form-label">
                            <span>Age <span class="text-danger">*</span></span>
                            <span class="calc-tag"><i class="bi bi-magic"></i>Auto-fills from birthdate</span>
                        </label>
                        <div class="field-group">
                            <i class="bi bi-hash field-icon"></i>
                            <input type="number" name="age" id="age" class="form-control<?= $fieldClass('age') ?>" readonly
                                   min="1" max="120" step="1" required
                                   value="<?= esc(old('age', $user['age'] ?? '')) ?>">
                        </div>
                    </div>
                </div>

                <!-- Complete Address -->
                <div class="mb-3">
                    <label for="address" class="form-label">Complete Address <span class="text-danger">*</span></label>
                    <div class="field-group">
                        <i class="bi bi-geo-alt field-icon"></i>
                        <input type="text" name="address" id="address" class="form-control<?= $fieldClass('address') ?>"
                               required autocomplete="off"
                               value="<?= esc(old('address', $user['address'] ?? '')) ?>">
                    </div>
                </div>

                <!-- Contact Number (optional) -->
                <div class="mb-3">
                    <label for="contact_number" class="form-label">Contact Number <?= $fieldState('contact_number') ?></label>
                    <div class="field-group">
                        <i class="bi bi-telephone field-icon"></i>
                        <input type="tel" name="contact_number" id="contact_number" class="form-control<?= $fieldClass('contact_number') ?>"
                               placeholder="e.g. 0917 123 4567" maxlength="20" inputmode="tel" autocomplete="off"
                               value="<?= esc(old('contact_number', $user['contact_number'] ?? '')) ?>">
                    </div>
                </div>

                <!-- Driver's License (optional) -->
                <div class="mb-3">
                    <label for="license_number" class="form-label">Driver's License No. <?= $fieldState('license_number') ?></label>
                    <div class="field-group">
                        <i class="bi bi-card-text field-icon"></i>
                        <input type="text" name="license_number" id="license_number" class="form-control<?= $fieldClass('license_number') ?>"
                               placeholder="e.g. F02-00-123456" autocomplete="off"
                               value="<?= esc(old('license_number', $user['license_number'] ?? '')) ?>">
                    </div>
                </div>

                <!-- Assigned Station (Enforcer only) -->
                <div id="stationSection" style="<?= $currentRoleVal === 'enforcer' ? '' : 'display: none;' ?>">
                    <div class="mb-3">
                        <label for="assigned_station" class="form-label">Assigned Duty Station <?= $fieldState('assigned_station') ?></label>
                        <div class="field-group">
                            <i class="bi bi-geo field-icon"></i>
                            <input type="text" name="assigned_station" id="assigned_station" class="form-control<?= $fieldClass('assigned_station') ?>"
                                   placeholder="e.g. Ceres Terminal, Main Crossing..." autocomplete="off"
                                   value="<?= esc(old('assigned_station', $user['assigned_station'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="assigned_area" class="form-label">Assigned Place / Area <?= $fieldState('assigned_area') ?></label>
                        <div class="field-group">
                            <i class="bi bi-pin-map field-icon"></i>
                            <input type="text" name="assigned_area" id="assigned_area" class="form-control<?= $fieldClass('assigned_area') ?>"
                                   list="assignedAreaOptions" placeholder="e.g. Ceres Terminal" autocomplete="off"
                                   value="<?= esc(old('assigned_area', $user['assigned_area'] ?? '')) ?>">
                            <datalist id="assignedAreaOptions">
                                <?php foreach (tct_location_options() as $place): ?>
                                    <option value="<?= esc($place) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="form-text">The place or duty post this enforcer covers while on duty.</div>
                    </div>
                </div>

                <!-- 3. THEN: USERNAME & EMAIL + STATUS -->
                <div class="section-divider">
                    <span class="section-icon bg-warning bg-opacity-10 text-dark"><i class="bi bi-person-circle"></i></span>
                    3. Account Credentials
                </div>

                <div class="row g-2.5 g-md-3 mb-3">
                    <div class="col-12 col-md-4">
                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                        <div class="field-group">
                            <i class="bi bi-person-badge field-icon"></i>
                            <input type="text" name="username" id="username" class="form-control<?= $fieldClass('username') ?>" 
                                   required autocomplete="off"
                                   value="<?= esc(old('username', $user['username'])) ?>">
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="email" class="form-label">Gmail Address <span class="text-danger">*</span></label>
                        <div class="field-group">
                            <i class="bi bi-envelope field-icon"></i>
                            <input type="email" name="email" id="email" class="form-control<?= $fieldClass('email') ?>" 
                                   required autocomplete="off" placeholder="name@gmail.com"
                                   value="<?= esc(old('email', $user['email'])) ?>">
                        </div>
                        <div class="form-text">Only @gmail.com addresses can access the system.</div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="status" class="form-label">Account Status <span class="text-danger">*</span></label>
                        <div class="field-group">
                            <i class="bi bi-activity field-icon"></i>
                            <select name="status" id="status" class="form-select<?= $fieldClass('status') ?>" required>
                                <option value="active" <?= old('status', $user['status']) === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= old('status', $user['status']) === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                <option value="suspended" <?= old('status', $user['status']) === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- 4. E-SIGNATURE -->
                <div class="section-divider">
                    <span class="section-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-pen-fill"></i></span>
                    4. E-Signature
                </div>

                <div class="p-3 p-md-4 rounded-4 border bg-light bg-opacity-50 mb-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-12 col-md-5">
                            <div class="user-signature-preview" id="userSignaturePreviewBox">
                                <img id="userSignaturePreview" src="<?= esc($signatureImage) ?>" alt="Registered e-signature"
                                     <?= $signatureImage === '' ? 'style="display:none;"' : '' ?>>
                                <span id="userSignatureEmpty" class="text-muted small text-center"<?= $signatureImage !== '' ? ' style="display:none;"' : '' ?>>
                                    No e-signature registered yet.
                                </span>
                            </div>
                        </div>
                        <div class="col-12 col-md-7">
                            <p class="text-muted small mb-2">
                                Register this account's signature once. It is applied automatically to every
                                citation, report, and Official Receipt printed for this user.
                            </p>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3"
                                    data-bs-toggle="modal" data-bs-target="#userSignatureModal">
                                <i class="bi bi-pen me-1" aria-hidden="true"></i>
                                <span id="userSignatureBtnLabel"><?= $signatureImage !== '' ? 'Change E-Signature' : 'Apply E-Signature' ?></span>
                            </button>

                            <div class="form-check mt-3" id="removeSignatureWrap"<?= $signatureImage === '' ? ' style="display:none;"' : '' ?>>
                                <input class="form-check-input" type="checkbox" value="1" id="removeSignature" name="remove_signature">
                                <label class="form-check-label small text-muted" for="removeSignature">
                                    Remove the saved e-signature when I click Update Account
                                </label>
                            </div>

                            <input type="hidden" name="signature_image" id="userSignatureInput" value="<?= esc($postedSignature) ?>">
                            <div class="form-text">PNG, JPG, or WebP up to 5 MB. Draw with a mouse, pen, or finger.</div>
                        </div>
                    </div>
                </div>

                <!-- 5. PASSWORD SECURITY -->
                <div class="section-divider">
                    <span class="section-icon bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-key-fill"></i></span>
                    5. Password Security
                </div>

                <div class="p-3 p-md-4 rounded-4 border bg-light bg-opacity-50 mb-4">
                    <div class="d-flex align-items-start gap-3">
                        <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                            <i class="bi bi-shield-check fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Passwords are set by an administrator</h6>
                            <p class="text-muted small mb-2">
                                Administrators set a password from User Management and hand it to the owner.
                                Verify the owner's identity first; the change signs them out on every device.
                            </p>
                            <a href="<?= esc($usersPath) ?>" class="small fw-semibold text-decoration-none">
                                Open User Management to change a password
                                <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-4 footer-action-bar">
                    <a href="<?= esc($usersPath) ?>" class="btn-action-cancel">
                        <i class="bi bi-x-circle"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-submit-save">
                        <i class="bi bi-check2-circle"></i> Update Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- E-signature capture modal: drawing or uploading writes the data URL into
     #userSignatureInput, which the Update Account form posts. -->
<div class="modal fade" id="userSignatureModal" tabindex="-1" aria-labelledby="userSignatureModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow border-0 rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="userSignatureModalLabel">
                    <i class="bi bi-pen-fill text-primary me-2" aria-hidden="true"></i>Apply E-Signature
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <ul class="nav nav-pills nav-justified mb-3" id="userSigTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold" id="userSigDrawTab" data-bs-toggle="tab"
                                data-bs-target="#userSigDrawPanel" type="button" role="tab">
                            <i class="bi bi-fingerprint me-1" aria-hidden="true"></i> Draw Signature
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="userSigUploadTab" data-bs-toggle="tab"
                                data-bs-target="#userSigUploadPanel" type="button" role="tab">
                            <i class="bi bi-upload me-1" aria-hidden="true"></i> Upload Image
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="userSigDrawPanel" role="tabpanel">
                        <p class="text-muted small mb-2">Use a mouse, touch pen, or finger to draw inside the pad.</p>
                        <canvas id="userSigCanvas" width="520" height="200" aria-label="Signature drawing pad">
                            Your browser does not support the signature pad. Please upload an image instead.
                        </canvas>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="userSigClearPad">
                                <i class="bi bi-eraser-fill me-1" aria-hidden="true"></i> Clear Pad
                            </button>
                            <span class="text-muted small"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Smooth digital ink</span>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="userSigUploadPanel" role="tabpanel">
                        <p class="text-muted small mb-2">Select a PNG, JPG, or WebP image of the signature (max 5 MB).</p>
                        <input type="file" id="userSigFileInput" class="form-control" accept="image/png,image/jpeg,image/webp">
                        <div class="text-center mt-3 p-3 border rounded-3 bg-light" id="userSigUploadPreviewBox" style="display:none;">
                            <img id="userSigUploadPreview" src="" alt="Uploaded signature preview" style="max-height:100px; max-width:100%;">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary fw-bold px-4" id="userSigApplyBtn">
                    <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i> Apply Signature
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Role Cards Selection
        const roleCards = document.querySelectorAll('.role-card-item');
        const roleInput = document.getElementById('roleInput');

        function selectRole(card) {
            roleCards.forEach(c => {
                const isSelected = c === card;
                c.classList.toggle('selected', isSelected);
                c.setAttribute('aria-checked', isSelected ? 'true' : 'false');
                c.setAttribute('tabindex', isSelected ? '0' : '-1');
            });
            const selectedRole = card.getAttribute('data-role');
            if (roleInput) roleInput.value = selectedRole;

            const stationSection = document.getElementById('stationSection');
            if (stationSection) {
                stationSection.style.display = (selectedRole === 'enforcer') ? '' : 'none';
            }
        }

        roleCards.forEach((card, index) => {
            card.addEventListener('click', () => selectRole(card));
            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
                    e.preventDefault();
                    selectRole(card);
                } else if (e.key === 'ArrowRight' || e.key === 'ArrowDown' ||
                           e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    const delta = (e.key === 'ArrowRight' || e.key === 'ArrowDown') ? 1 : -1;
                    const next = roleCards[(index + delta + roleCards.length) % roleCards.length];
                    selectRole(next);
                    next.focus();
                }
            });
        });

        // Automatic Age Calculation from Birthdate
        const birthdateInput = document.getElementById('birthdate');
        const ageInput = document.getElementById('age');

        function calculateAge(birthdateStr) {
            if (!birthdateStr) return '';
            const birthDate = new Date(birthdateStr);
            if (isNaN(birthDate.getTime())) return '';
            
            const today = new Date();
            let age = today.getFullYear() - birthDate.getFullYear();
            const monthDiff = today.getMonth() - birthDate.getMonth();
            
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                age--;
            }
            return (age >= 0 && age <= 120) ? age : '';
        }

        if (birthdateInput && ageInput) {
            birthdateInput.addEventListener('change', function () {
                const computed = calculateAge(this.value);
                if (computed !== '') {
                    ageInput.value = computed;
                    ageInput.style.backgroundColor = '#ecfdf5';
                    setTimeout(() => {
                        ageInput.style.backgroundColor = '#ffffff';
                    }, 400);
                }
            });
        }

        // Announce and focus validation errors after a failed submit.
        const errorSummary = document.getElementById('errorSummary');
        if (errorSummary) errorSummary.focus();

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.querySelectorAll('.form-wrapper, .anim-fade-up').forEach(el => {
                el.style.animation = 'none';
            });
        }

        // ---- Account e-signature ----
        const sigCanvas = document.getElementById('userSigCanvas');
        const sigInput = document.getElementById('userSignatureInput');
        const sigPreview = document.getElementById('userSignaturePreview');
        const sigEmpty = document.getElementById('userSignatureEmpty');
        const sigLabel = document.getElementById('userSignatureBtnLabel');
        const removeWrap = document.getElementById('removeSignatureWrap');
        const removeCheck = document.getElementById('removeSignature');
        const sigFileInput = document.getElementById('userSigFileInput');

        if (sigCanvas && sigInput) {
            const sigCtx = sigCanvas.getContext('2d');
            let sigDrawing = false;
            let sigHasDrawn = false;
            let sigUploaded = '';

            function sigPoint(event) {
                const rect = sigCanvas.getBoundingClientRect();
                const touch = event.touches && event.touches.length > 0 ? event.touches[0] : null;
                const clientX = touch ? touch.clientX : event.clientX;
                const clientY = touch ? touch.clientY : event.clientY;

                return {
                    x: (clientX - rect.left) * (sigCanvas.width / rect.width),
                    y: (clientY - rect.top) * (sigCanvas.height / rect.height)
                };
            }

            function sigStart(event) {
                event.preventDefault();
                sigDrawing = true;
                sigHasDrawn = true;
                sigCtx.lineWidth = 2.5;
                sigCtx.lineCap = 'round';
                sigCtx.lineJoin = 'round';
                sigCtx.strokeStyle = '#0f172a';
                const pos = sigPoint(event);
                sigCtx.beginPath();
                sigCtx.moveTo(pos.x, pos.y);
            }

            function sigDraw(event) {
                if (!sigDrawing) return;
                event.preventDefault();
                const pos = sigPoint(event);
                sigCtx.lineTo(pos.x, pos.y);
                sigCtx.stroke();
            }

            function sigStop() {
                sigDrawing = false;
            }

            sigCanvas.addEventListener('mousedown', sigStart);
            sigCanvas.addEventListener('mousemove', sigDraw);
            sigCanvas.addEventListener('mouseup', sigStop);
            sigCanvas.addEventListener('mouseleave', sigStop);
            sigCanvas.addEventListener('touchstart', sigStart, { passive: false });
            sigCanvas.addEventListener('touchmove', sigDraw, { passive: false });
            sigCanvas.addEventListener('touchend', sigStop);

            document.getElementById('userSigClearPad')?.addEventListener('click', function () {
                sigCtx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
                sigHasDrawn = false;
            });

            // Scale uploads down before storing, so a phone photo of a
            // signature does not post megabytes back to the server.
            sigFileInput?.addEventListener('change', function () {
                sigUploaded = '';
                const previewBox = document.getElementById('userSigUploadPreviewBox');
                const previewImg = document.getElementById('userSigUploadPreview');
                const file = sigFileInput.files[0];
                if (previewBox) previewBox.style.display = 'none';
                if (!file) return;

                if (!/^image\/(png|jpeg|webp)$/.test(file.type)) {
                    Swal.fire({ icon: 'warning', title: 'Unsupported file', text: 'Choose a PNG, JPG, or WebP image.' });
                    sigFileInput.value = '';
                    return;
                }

                if (file.size > 5 * 1024 * 1024) {
                    Swal.fire({ icon: 'warning', title: 'Image too large', text: 'Choose an image under 5 MB.' });
                    sigFileInput.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (event) {
                    const image = new Image();
                    image.onload = function () {
                        const scale = Math.min(1, 900 / image.width);
                        const scaled = document.createElement('canvas');
                        scaled.width = Math.round(image.width * scale);
                        scaled.height = Math.round(image.height * scale);
                        scaled.getContext('2d').drawImage(image, 0, 0, scaled.width, scaled.height);

                        sigUploaded = scaled.toDataURL('image/png');
                        if (previewImg) previewImg.src = sigUploaded;
                        if (previewBox) previewBox.style.display = 'block';
                    };
                    image.src = event.target.result;
                };
                reader.readAsDataURL(file);
            });

            document.getElementById('userSigApplyBtn')?.addEventListener('click', function () {
                const onUploadTab = document.getElementById('userSigUploadTab')?.classList.contains('active');
                let signature = '';

                if (onUploadTab) {
                    if (!sigUploaded) {
                        Swal.fire({ icon: 'warning', title: 'No file selected', text: 'Please select an image of the signature first.' });
                        return;
                    }
                    signature = sigUploaded;
                } else {
                    if (!sigHasDrawn) {
                        Swal.fire({ icon: 'warning', title: 'Empty signature pad', text: 'Please draw the signature before applying it.' });
                        return;
                    }
                    signature = sigCanvas.toDataURL('image/png');
                }

                sigInput.value = signature;
                if (sigPreview) {
                    sigPreview.src = signature;
                    sigPreview.style.display = '';
                }
                if (sigEmpty) sigEmpty.style.display = 'none';
                if (sigLabel) sigLabel.textContent = 'Change E-Signature';
                if (removeWrap) removeWrap.style.display = '';
                if (removeCheck) removeCheck.checked = false;

                if (typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('userSignatureModal')).hide();
                }
            });

            // Checking "remove" wins over the hidden value on submit.
            removeCheck?.addEventListener('change', function () {
                if (removeCheck.checked && sigLabel) {
                    sigLabel.textContent = 'Apply a New E-Signature';
                } else if (!removeCheck.checked && sigLabel) {
                    sigLabel.textContent = sigPreview && sigPreview.style.display !== 'none' && sigPreview.getAttribute('src')
                        ? 'Change E-Signature'
                        : 'Apply E-Signature';
                }
            });
        }
    });
</script>
<?= $this->endSection() ?>
