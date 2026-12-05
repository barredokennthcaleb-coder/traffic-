<?php
/**
 * Lightweight results fragment for User Management.
 *
 * Returned on its own for AJAX search / filter / pagination requests, so the
 * browser never re-downloads the page chrome, modals, CSS or scripts just to
 * refresh ten rows. The full view includes it inside #usersResults.
 */

$usersPath = $usersPath ?? (static function (): string {
    $path = parse_url(base_url('users'), PHP_URL_PATH);

    return is_string($path) && $path !== '' ? rtrim($path, '/') : '/users';
})();

$dutyMeta = $dutyMeta ?? static function (string $status): array {
    return match ($status) {
        'Active Patrol' => ['class' => 'active-patrol', 'label' => 'Active Patrol'],
        'On Break'      => ['class' => 'on-break', 'label' => 'On Break'],
        'Off Duty'      => ['class' => 'off-duty', 'label' => 'Off Duty'],
        default         => ['class' => 'off-duty', 'label' => 'Off Duty'],
    };
};
?>
<div id="usersResultsContent">
    <!-- Desktop Table View -->
    <div class="table-responsive d-none d-lg-block">
        <table class="table align-middle mb-0" id="userTable">
            <thead>
                <tr>
                    <th class="ps-4" style="width: 70px;">ID</th>
                    <th style="min-width: 220px;">User / Email</th>
                    <th style="min-width: 180px;">Full Name</th>
                    <th class="text-center" style="width: 80px;">Age</th>
                    <th style="width: 140px;">Role</th>
                    <th style="width: 155px;">Status</th>
                    <th class="pe-4 text-end" style="width: 170px;">Actions</th>
                </tr>
            </thead>
            <tbody id="userTableBody">
                <?php if (empty($users)): ?>
                    <tr id="emptyStaticRow">
                        <td colspan="7" class="text-center py-5 text-muted">
                            <div class="py-4">
                                <i class="bi bi-person-x fs-1 d-block mb-2 opacity-50 text-secondary"></i>
                                <h6 class="fw-bold mb-1">No users found</h6>
                                <p class="small text-muted mb-0">No records match the selected filter criteria.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <?php
                            $userRole = strtolower((string) ($user['role'] ?? 'enforcer'));
                            $roleColors = [
                                'admin' => ['bg' => 'linear-gradient(135deg, #0066ff 0%, #0052cc 100%)', 'icon' => 'bi-shield-check'],
                                'enforcer' => ['bg' => 'linear-gradient(135deg, #84cc16 0%, #4d7c0f 100%)', 'icon' => 'bi-person-badge']
                            ];
                            $avatarMeta = $roleColors[$userRole] ?? ['bg' => '#64748b', 'icon' => 'bi-person'];
                            $fullName = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
                            if (empty($fullName)) {
                                $fullName = '—';
                            }
                            $isEnforcer = $userRole === 'enforcer';
                            $dutyStatus = $isEnforcer ? (string) ($user['duty_status'] ?? 'Active Patrol') : '';
                            $dutyInfo   = $isEnforcer ? $dutyMeta($dutyStatus) : null;
                        ?>
                        <tr class="user-row" data-search="<?= esc(strtolower($user['username'] . ' ' . $user['email'] . ' ' . $fullName . ' ' . $userRole . ' ' . $dutyStatus)) ?>">
                            <td class="ps-4">
                                <span class="text-muted fw-bold small">#<?= esc($user['id']) ?></span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar text-white me-3" style="background: <?= $avatarMeta['bg'] ?>;">
                                        <?= strtoupper(substr((string) $user['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark lh-sm mb-0.5"><?= esc($user['username']) ?></div>
                                        <div class="text-muted small" style="font-size: 0.8rem;"><?= esc($user['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark"><?= esc($fullName) ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-secondary border px-2 py-1"><?= esc((string) ($user['age'] ?? '—')) ?></span>
                            </td>
                            <td>
                                <span class="role-pill <?= esc($userRole) ?>">
                                    <i class="bi <?= $avatarMeta['icon'] ?>"></i>
                                    <?= esc($userRole) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isEnforcer): ?>
                                    <span class="duty-status-pill <?= esc($dutyInfo['class']) ?>"
                                          data-id="<?= (int) $user['id'] ?>"
                                          data-duty="<?= esc($dutyStatus) ?>"
                                          title="Duty status set by this enforcer">
                                        <span class="dot"></span> <?= esc($dutyInfo['label']) ?>
                                    </span>
                                <?php elseif (($user['status'] ?? '') === 'active'): ?>
                                    <span class="status-dot-pill active">
                                        <span class="dot"></span> Active
                                    </span>
                                <?php else: ?>
                                    <span class="status-dot-pill inactive">
                                        <span class="dot"></span> Inactive
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="pe-4 text-end">
                                <div class="d-inline-flex gap-1.5 align-items-center">
                                    <?php if ($isEnforcer): ?>
                                        <a href="<?= esc($usersPath) ?>/view-enforcer/<?= (int) $user['id'] ?>" class="action-btn btn-view" title="View Enforcer Profile" aria-label="View enforcer profile for <?= esc($user['username']) ?>">
                                            <i class="bi bi-person-vcard"></i>
                                        </a>
                                    <?php endif; ?>

                                    <a href="<?= esc($usersPath) ?>/edit/<?= (int) $user['id'] ?>" class="action-btn btn-edit" title="Edit User" aria-label="Edit user <?= esc($user['username']) ?>">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <!-- Credential + destructive actions share one menu so Delete can never be mis-tapped beside View/Edit. Bootstrap handles outside-click, Escape and arrow-key navigation. -->
                                     <div class="dropdown">
                                         <button type="button" class="action-btn" id="userActions<?= (int) $user['id'] ?>"
                                                 data-bs-toggle="dropdown" aria-expanded="false"
                                                 aria-label="More actions for <?= esc($user['username']) ?>">
                                             <i class="bi bi-three-dots" aria-hidden="true"></i>
                                         </button>
                                         <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userActions<?= (int) $user['id'] ?>">
                                             <li><button type="button" class="dropdown-item btn-reset-password"
                                                         data-id="<?= $user['id'] ?>" data-username="<?= esc($user['username']) ?>">
                                                     <i class="bi bi-key me-2" aria-hidden="true"></i>Reset password
                                                 </button></li>
                                             <li><button type="button" class="dropdown-item btn-recovery-code"
                                                         data-id="<?= $user['id'] ?>" data-username="<?= esc($user['username']) ?>">
                                                     <i class="bi bi-shield-plus me-2" aria-hidden="true"></i>Generate &amp; email code
                                                 </button></li>
                                             <li><hr class="dropdown-divider"></li>
                                             <li><button type="button" class="dropdown-item text-danger btn-delete-user"
                                                         data-id="<?= $user['id'] ?>" data-username="<?= esc($user['username']) ?>">
                                                     <i class="bi bi-trash3 me-2" aria-hidden="true"></i>Delete user
                                                 </button></li>
                                         </ul>
                                     </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile & Tablet Responsive Cards -->
    <div class="d-lg-none p-3" id="mobileUsersRegion">
        <?php if (empty($users)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-person-x fs-1 d-block mb-2 opacity-50"></i>
                No users found.
            </div>
        <?php else: ?>
            <div class="row g-3" id="mobileCardsContainer">
                <?php foreach ($users as $user): ?>
                    <?php
                        $userRole = strtolower((string) ($user['role'] ?? 'enforcer'));
                        $fullName = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
                        if (empty($fullName)) $fullName = '—';
                        $isEnforcer = $userRole === 'enforcer';
                        $dutyStatus = $isEnforcer ? (string) ($user['duty_status'] ?? 'Active Patrol') : '';
                        $dutyInfo   = $isEnforcer ? $dutyMeta($dutyStatus) : null;
                    ?>
                    <div class="col-12 mobile-user-card" data-search="<?= esc(strtolower($user['username'] . ' ' . $user['email'] . ' ' . $fullName . ' ' . $userRole . ' ' . $dutyStatus)) ?>">
                        <div class="user-mobile-card">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar text-white me-2.5" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); width: 42px; height: 42px;">
                                        <?= strtoupper(substr((string) $user['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?= esc($user['username']) ?></div>
                                        <div class="text-muted small" style="font-size: 0.78rem;"><?= esc($user['email']) ?></div>
                                    </div>
                                </div>
                                <span class="role-pill <?= esc($userRole) ?>">
                                    <?= esc($userRole) ?>
                                </span>
                            </div>

                            <div class="bg-light p-2.5 rounded-3 mb-3 small d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-muted">Name:</span> <strong><?= esc($fullName) ?></strong>
                                </div>
                                <div>
                                    <?php if ($isEnforcer): ?>
                                        <span class="duty-status-pill <?= esc($dutyInfo['class']) ?>"
                                              data-id="<?= (int) $user['id'] ?>"
                                              data-duty="<?= esc($dutyStatus) ?>"
                                              title="Duty status set by this enforcer">
                                            <span class="dot"></span> <?= esc($dutyInfo['label']) ?>
                                        </span>
                                    <?php elseif (($user['status'] ?? '') === 'active'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary">Inactive</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="user-card-actions">
                                <div class="user-card-actions-primary">
                                    <?php if ($isEnforcer): ?>
                                        <a href="<?= esc($usersPath) ?>/view-enforcer/<?= (int) $user['id'] ?>" class="btn user-card-btn user-card-btn--view" title="View Enforcer Profile" aria-label="View enforcer profile for <?= esc($user['username']) ?>">
                                            <i class="bi bi-person-vcard" aria-hidden="true"></i><span>View</span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= esc($usersPath) ?>/edit/<?= (int) $user['id'] ?>" class="btn user-card-btn user-card-btn--edit" title="Edit User" aria-label="Edit user <?= esc($user['username']) ?>">
                                        <i class="bi bi-pencil" aria-hidden="true"></i><span>Edit</span>
                                    </a>
                                </div>
                                <div class="user-card-actions-secondary">
                                    <button type="button" class="btn user-card-btn user-card-btn--password btn-reset-password" data-id="<?= $user['id'] ?>" data-username="<?= esc($user['username']) ?>" title="Reset Password" aria-label="Reset password for <?= esc($user['username']) ?>">
                                        <i class="bi bi-key" aria-hidden="true"></i><span>Password</span>
                                    </button>
                                    <button type="button" class="btn user-card-btn user-card-btn--recovery btn-recovery-code" data-id="<?= $user['id'] ?>" data-username="<?= esc($user['username']) ?>" title="Generate &amp; Email Recovery Code" aria-label="Generate and email recovery code for <?= esc($user['username']) ?>">
                                        <i class="bi bi-shield-plus" aria-hidden="true"></i><span>Recovery</span>
                                    </button>
                                    <button type="button" class="btn user-card-btn user-card-btn--delete btn-delete-user" data-id="<?= $user['id'] ?>" data-username="<?= esc($user['username']) ?>" title="Delete User" aria-label="Delete user <?= esc($user['username']) ?>">
                                        <i class="bi bi-trash3" aria-hidden="true"></i><span>Delete</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination Footer -->
    <div class="card-footer bg-white border-top py-3 px-4">
        <div class="pagination-container" id="paginationContainer" aria-label="Users pagination">
            <?= $pager->links('users', 'bootstrap_pagination') ?>
        </div>
    </div>
</div>
