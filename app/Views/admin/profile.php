<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>My Profile<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $photoFile    = trim((string) ($user['profile_image'] ?? ''));
    $hasPhotoName = $photoFile !== '';
    $hasPhoto     = $hasPhotoName && is_file(FCPATH . 'uploads/profile/' . $photoFile);
    $photoUrl     = $hasPhoto ? base_url('uploads/profile/' . $photoFile) : null;
    $fullName  = user_full_name($user) ?: (string) ($user['username'] ?? 'Admin');
    $initials  = strtoupper(substr($fullName, 0, 1));
?>
<div class="container-fluid py-4 admin-profile-page">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">
        <!-- Identity / photo -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white py-3 border-bottom border-light">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-person-badge me-2 text-primary"></i>Administrator Profile
                    </h6>
                </div>
                <div class="card-body p-4 text-center">
                    <form id="adminPhotoForm" action="<?= base_url('profile/photo') ?>" method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="file" id="adminProfilePhoto" name="profile_photo" class="d-none"
                               accept="image/png,image/jpeg,image/jpg,image/webp">
                    </form>

                    <button type="button" class="admin-profile-avatar-wrap" id="adminAvatarBtn"
                            title="Change profile photo" aria-label="Change profile photo">
                        <?php if ($photoUrl): ?>
                            <img src="<?= esc($photoUrl) ?>" alt="<?= esc($fullName) ?>" class="admin-profile-avatar-img">
                        <?php else: ?>
                            <span class="admin-profile-avatar-initials"><?= esc($initials) ?></span>
                        <?php endif; ?>
                        <span class="admin-profile-avatar-overlay">
                            <i class="bi bi-camera-fill"></i>
                            <span>Change</span>
                        </span>
                    </button>

                    <h4 class="fw-bold text-dark mt-3 mb-1"><?= esc($fullName) ?></h4>
                    <div class="text-muted small mb-2">@<?= esc($user['username'] ?? '-') ?></div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 text-uppercase" style="font-size:0.68rem;letter-spacing:0.04em;">
                        <i class="bi bi-shield-check me-1"></i>System Admin
                    </span>

                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                        <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold" id="adminPhotoBtn">
                            <i class="bi bi-camera-fill me-1"></i><?= $hasPhotoName ? 'Change Photo' : 'Add Photo' ?>
                        </button>
                        <?php if ($hasPhotoName): ?>
                            <form action="<?= base_url('profile/photo/remove') ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold">
                                    <i class="bi bi-trash3 me-1"></i>Remove
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <small class="d-block text-muted mt-3" style="font-size:0.72rem;">
                        JPG, PNG, WEBP &middot; Max 10MB
                    </small>
                </div>
            </div>
        </div>

        <!-- Account details -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white py-3 border-bottom border-light">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-person-lines-fill me-2 text-primary"></i>Account Information
                    </h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6 admin-profile-field">
                            <span class="admin-profile-label"><i class="bi bi-at" aria-hidden="true"></i>Username</span>
                            <span class="admin-profile-value">@<?= esc($user['username'] ?? '-') ?></span>
                        </div>
                        <div class="col-sm-6 admin-profile-field">
                            <span class="admin-profile-label"><i class="bi bi-envelope" aria-hidden="true"></i>Email</span>
                            <span class="admin-profile-value text-break"><?= esc($user['email'] ?? '-') ?></span>
                        </div>
                        <div class="col-sm-6 admin-profile-field">
                            <span class="admin-profile-label"><i class="bi bi-shield-check" aria-hidden="true"></i>Role</span>
                            <span class="admin-profile-value">System Administrator</span>
                        </div>
                        <div class="col-sm-6 admin-profile-field">
                            <span class="admin-profile-label"><i class="bi bi-toggle-on" aria-hidden="true"></i>Status</span>
                            <span class="admin-profile-value">
                                <span class="badge <?= ($user['status'] ?? '') === 'active' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2.5 py-1">
                                    <?= ucfirst(esc($user['status'] ?? 'Active')) ?>
                                </span>
                            </span>
                        </div>
                        <?php if (! empty($user['created_at'])): ?>
                            <div class="col-sm-6 admin-profile-field">
                                <span class="admin-profile-label"><i class="bi bi-calendar3" aria-hidden="true"></i>Member Since</span>
                                <span class="admin-profile-value"><?= esc(date('F j, Y', strtotime((string) $user['created_at']))) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="admin-profile-note mt-4">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        Your profile photo appears in the top bar and sidebar across the dashboard.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .admin-profile-avatar-wrap {
        position: relative;
        display: inline-flex;
        width: 148px;
        height: 148px;
        padding: 0;
        appearance: none;
        border-radius: 50%;
        overflow: hidden;
        cursor: pointer;
        border: 4px solid rgba(var(--brand-rgb), 0.22);
        box-shadow: 0 10px 28px rgba(var(--brand-rgb), 0.2);
        background: rgba(var(--brand-rgb), 0.1);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .admin-profile-avatar-wrap:hover,
    .admin-profile-avatar-wrap:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 14px 32px rgba(var(--brand-rgb), 0.28);
    }
    .admin-profile-avatar-wrap:focus-visible {
        outline: 3px solid var(--brand-tint-400);
        outline-offset: 3px;
    }
    .admin-profile-avatar-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .admin-profile-avatar-initials {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3.1rem;
        font-weight: 800;
        color: var(--brand-primary);
        background: linear-gradient(145deg, var(--brand-tint-50), var(--brand-tint-100));
    }
    .admin-profile-avatar-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.25rem;
        background: rgba(15, 23, 42, 0.62);
        color: #fff;
        font-size: 0.72rem;
        font-weight: 700;
        opacity: 0;
        transition: opacity 0.2s ease;
    }
    .admin-profile-avatar-wrap:hover .admin-profile-avatar-overlay,
    .admin-profile-avatar-wrap:focus-visible .admin-profile-avatar-overlay {
        opacity: 1;
    }
    .admin-profile-field {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        padding: 0.85rem 1rem;
        border: 1px solid var(--border-soft);
        border-radius: 12px;
        background: var(--surface-muted);
    }
    .admin-profile-label {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        color: var(--text-muted);
        font-size: 0.66rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .admin-profile-value {
        color: var(--text-strong);
        font-size: 0.9rem;
        font-weight: 700;
    }
    .admin-profile-note {
        padding: 0.85rem 1rem;
        border-radius: 12px;
        border: 1px solid var(--border-soft);
        background: var(--surface-muted);
        color: var(--text-muted);
        font-size: 0.78rem;
    }
</style>

<script>
    (function () {
        var input = document.getElementById('adminProfilePhoto');
        var trigger = function () { input.click(); };

        document.getElementById('adminAvatarBtn').addEventListener('click', trigger);
        document.getElementById('adminPhotoBtn').addEventListener('click', trigger);

        input.addEventListener('change', function () {
            if (this.files && this.files.length) {
                this.form.submit();
            }
        });
    })();
</script>
<?= $this->endSection() ?>
