<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Violation Types - Admin<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container-fluid py-4">
    <div class="row mb-4 align-items-center">
        <div class="col-md-4">
            <h4 class="mb-0"><i class="bi bi-list-ul me-2 text-primary"></i>Violation Types</h4>
        </div>
        <div class="col-md-5">
            <label class="visually-hidden" for="searchInput">Search violation types</label>
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0" aria-hidden="true">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="search" id="searchInput" name="search" class="form-control border-start-0 ps-0"
                       placeholder="Search violation types…"
                       autocomplete="off" aria-controls="violationTable">
            </div>
        </div>
        <div class="col-md-3 text-end">
            <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Add Violation Type
            </button>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <i id="toastIcon" class="bi me-2"></i>
                <strong class="me-auto" id="toastTitle">Notification</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body" id="toastMessage"></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="violationTable">
                    <caption class="visually-hidden">Violation types</caption>
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Violation Name</th>
                            <th>Description</th>
                            <th>Fine Amount</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($violationTypes)): ?>
                            <tr id="noDataRow">
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    No violation types found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                                $groupedTypes = [];
                                foreach ($violationTypes as $type) {
                                    $groupedTypes[$type['category'] ?: 'Uncategorized'][] = $type;
                                }
                            ?>
                            <?php foreach ($groupedTypes as $category => $types): ?>
                            <?php
                                $letter = '';
                                $label  = $category;
                                if (preg_match('/^([A-Z])\.\s*(.+)$/', $category, $matches)) {
                                    $letter = $matches[1];
                                    $label  = $matches[2];
                                }
                            ?>
                            <tr class="violation-group" data-group="<?= esc($category, 'attr') ?>">
                                <td colspan="5" class="violation-group-cell ps-4 py-3">
                                    <?php if ($letter !== ''): ?>
                                        <span class="violation-group-letter" aria-hidden="true"><?= esc($letter) ?></span>
                                    <?php endif; ?>
                                    <span class="fw-bold text-uppercase small"><?= esc($label) ?></span>
                                    <span class="badge bg-secondary-subtle text-secondary ms-2"><?= count($types) ?></span>
                                </td>
                            </tr>
                            <?php foreach ($types as $type): ?>
                            <tr id="row-<?= $type['id'] ?>" class="violation-row" data-group="<?= esc($category, 'attr') ?>">
                                <td class="ps-4" data-label="Violation Name"><strong><?= esc($type['violation_name']) ?></strong></td>
                                <td class="text-muted small" data-label="Description"><?= esc($type['description'] ?? 'N/A') ?></td>
                                <td data-label="Fine Amount"><span class="badge bg-success-subtle text-success border border-success-subtle px-3">₱<?= number_format($type['fine_amount'], 2) ?></span></td>
                                <td data-label="Status">
                                    <?php if ($type['status'] == 'active'): ?>
                                        <span class="badge bg-success rounded-pill px-3">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary rounded-pill px-3">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4" data-label="Actions">
                                    <div class="btn-group shadow-sm" role="group" aria-label="Actions for <?= esc($type['violation_name'], 'attr') ?>">
                                        <button type="button" class="btn btn-sm btn-white border btn-edit vt-action-btn"
                                                data-type="<?= htmlspecialchars(json_encode($type)) ?>"
                                                title="Edit <?= esc($type['violation_name'], 'attr') ?>"
                                                aria-label="Edit <?= esc($type['violation_name'], 'attr') ?>">
                                            <i class="bi bi-pencil text-primary" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-white border btn-delete vt-action-btn"
                                                data-id="<?= $type['id'] ?>"
                                                data-name="<?= esc($type['violation_name']) ?>"
                                                title="Delete <?= esc($type['violation_name'], 'attr') ?>"
                                                aria-label="Delete <?= esc($type['violation_name'], 'attr') ?>">
                                            <i class="bi bi-trash text-danger" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addModalTitle"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Add Violation Type</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close add violation type dialog"></button>
            </div>
            <form id="addForm">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold" for="add_violation_name">Violation Name *</label>
                        <input type="text" name="violation_name" id="add_violation_name" class="form-control shadow-sm" required maxlength="255" placeholder="e.g. Over Speeding">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold" for="add_category">Category</label>
                        <select name="category" id="add_category" class="form-select shadow-sm">
                            <option value="">Uncategorized</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= esc($category, 'attr') ?>"><?= esc($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold" for="add_description">Description</label>
                        <textarea name="description" id="add_description" class="form-control shadow-sm" rows="2" placeholder="Brief description of the violation..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold" for="add_fine_amount">Fine Amount (₱) *</label>
                        <div class="input-group shadow-sm">
                            <span class="input-group-text" aria-hidden="true">₱</span>
                            <input type="number" name="fine_amount" id="add_fine_amount" class="form-control" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-bold" for="add_status">Status</label>
                        <select name="status" id="add_status" class="form-select shadow-sm">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 shadow-sm" id="saveBtn">Save Violation Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="editModalTitle"><i class="bi bi-pencil me-2" aria-hidden="true"></i>Edit Violation Type</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close edit violation type dialog"></button>
            </div>
            <form id="editForm">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label fw-bold" for="edit_violation_name">Violation Name *</label>
                        <input type="text" name="violation_name" id="edit_violation_name" class="form-control shadow-sm" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold" for="edit_category">Category</label>
                        <select name="category" id="edit_category" class="form-select shadow-sm">
                            <option value="">Uncategorized</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= esc($category, 'attr') ?>"><?= esc($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold" for="edit_description">Description</label>
                        <textarea name="description" id="edit_description" class="form-control shadow-sm" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold" for="edit_fine_amount">Fine Amount (₱) *</label>
                        <div class="input-group shadow-sm">
                            <span class="input-group-text" aria-hidden="true">₱</span>
                            <input type="number" name="fine_amount" id="edit_fine_amount" class="form-control" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-bold" for="edit_status">Status</label>
                        <select name="status" id="edit_status" class="form-select shadow-sm">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white px-4 shadow-sm" id="updateBtn">Update Violation Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <i class="bi bi-exclamation-triangle text-danger fs-1" aria-hidden="true"></i>
                </div>
                <h5 class="mb-2" id="deleteModalTitle">Confirm Delete</h5>
                <p class="text-muted small">Are you sure you want to delete <strong id="deleteTargetName"></strong>? This action cannot be undone.</p>
                <div class="d-flex justify-content-center gap-2 mt-4">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger px-4 shadow-sm" id="confirmDeleteBtn">Delete</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .violation-row { transition: background-color 0.3s ease; }
    .violation-row.highlight { background-color: #f0f7ff; }
    .violation-group-cell {
        background: var(--brand-tint-50, #eff6ff);
        border-top: 1px solid var(--border-soft, #e2e8f0);
        border-left: 4px solid var(--brand-primary, #0066ff);
        color: var(--brand-800, #1e40af);
    }
    .violation-group:first-child .violation-group-cell { border-top: 0; }
    .violation-group-letter {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        margin-right: 0.5rem;
        border-radius: 6px;
        background: var(--brand-primary, #0066ff);
        color: #fff;
        font-weight: 700;
        font-size: 0.85rem;
        vertical-align: middle;
    }
    .btn-white { background: #fff; }
    .btn-white:hover { background: #f8f9fa; }

    /* Icon-only actions need a real target, not a 28px glyph. */
    .vt-action-btn {
        width: 44px;
        height: 44px;
        min-width: 44px;
        min-height: 44px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--surface-card, #fff);
    }
    .vt-action-btn:hover,
    .vt-action-btn:focus-visible {
        background: var(--surface-muted, #f8f9fa);
    }

    :root[data-bs-theme="dark"] .violation-row.highlight {
        background-color: rgba(59, 130, 246, 0.16);
    }
    :root[data-bs-theme="dark"] .violation-group-cell {
        background: rgba(59, 130, 246, 0.16);
        border-left-color: var(--brand-500, #3b82f6);
        color: var(--brand-tint-300, #93c5fd);
    }
    :root[data-bs-theme="dark"] .btn-white {
        background: var(--surface-card, #0f172a);
    }
    :root[data-bs-theme="dark"] .btn-white:hover {
        background: var(--surface-muted, #131c2e);
    }

    @media (max-width: 768px) {
        #violationTable {
            display: block;
            width: 100%;
            min-width: 0;
        }
        #violationTable thead {
            display: none;
        }
        #violationTable tbody {
            display: block;
            width: 100%;
        }
        #violationTable tbody tr {
            display: block;
            margin-bottom: 0.85rem;
            overflow: hidden;
            border: 1px solid var(--border-soft, #e2e8f0);
            border-radius: 12px;
            background: var(--surface-card, #fff);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
        }
        #violationTable tbody td {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            width: 100%;
            padding: 0.65rem 1rem;
            border-bottom: 1px solid var(--border-soft, #f1f5f9);
            color: var(--text-body, #1e293b);
            text-align: right;
            overflow-wrap: anywhere;
        }
        #violationTable tbody td:last-child {
            border-bottom: 0;
        }
        #violationTable tbody td::before {
            content: attr(data-label);
            flex: 0 0 38%;
            margin-top: 1px;
            color: var(--text-muted, #64748b);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-align: left;
            text-transform: uppercase;
        }
        #violationTable tbody td[data-label="Actions"] {
            align-items: center;
            justify-content: flex-end;
        }
        #violationTable tbody td[data-label="Actions"]::before {
            display: none;
        }
        #violationTable tbody td > * {
            min-width: 0;
            max-width: 100%;
        }
        #violationTable tbody td[colspan] {
            display: block;
            text-align: center;
        }
        #violationTable tbody td[colspan]::before {
            display: none;
        }
        #violationTable .btn-group {
            flex-wrap: nowrap;
        }
        #violationTable tbody tr.violation-group {
            margin: 0.85rem 0 0.35rem;
            border: 0;
            border-radius: 0;
            background: transparent;
            box-shadow: none;
        }
        #violationTable tbody tr.violation-group td {
            display: block;
            padding: 0.35rem 0.25rem;
            border-bottom: 2px solid var(--border-soft, #e2e8f0);
            text-align: left;
        }
        #violationTable tbody tr.violation-group td::before {
            display: none;
        }
    }
</style>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    const toast = new bootstrap.Toast(document.getElementById('liveToast'));
    let deleteId = null;

    function showToast(message, type = 'success') {
        const title = document.getElementById('toastTitle');
        const icon = document.getElementById('toastIcon');
        const msg = document.getElementById('toastMessage');
        const header = document.querySelector('.toast-header');

        title.textContent = type === 'success' ? 'Success' : 'Error';
        icon.className = `bi me-2 ${type === 'success' ? 'bi-check-circle text-success' : 'bi-exclamation-circle text-danger'}`;
        msg.textContent = message;
        
        toast.show();
    }

    // Search Filtering
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const keyword = this.value.toLowerCase();
            const rows = document.querySelectorAll('.violation-row');
            const visibleGroups = new Set();
            let hasResults = false;

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(keyword)) {
                    row.style.display = '';
                    visibleGroups.add(row.dataset.group);
                    hasResults = true;
                } else {
                    row.style.display = 'none';
                }
            });

            document.querySelectorAll('.violation-group').forEach(header => {
                header.style.display = visibleGroups.has(header.dataset.group) ? '' : 'none';
            });

            const noDataRow = document.getElementById('noDataRow');
            if (!hasResults) {
                if (!noDataRow) {
                    const tbody = document.querySelector('#violationTable tbody');
                    const row = tbody.insertRow();
                    row.id = 'noDataRow';
                    row.innerHTML = `<td colspan="5" class="text-center py-5 text-muted">No matching results found.</td>`;
                }
            } else if (noDataRow) {
                noDataRow.remove();
            }
        });
    }

    // Add Submission
    document.getElementById('addForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('saveBtn');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';

        try {
            const formData = new FormData(this);
            const response = await fetch('<?= base_url('violation-types/store') ?>', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();

            if (result.status === 'success') {
                showToast(result.message);
                bootstrap.Modal.getInstance(document.getElementById('addModal')).hide();
                this.reset();
                // Refresh in place right away: the shell (logo, rail, top bar)
                // stays mounted and the new row appears without a delay or a
                // document reload.
                if (window.AppNavigation) window.AppNavigation.refresh('violation-type-created');
            } else {
                showToast(Object.values(result.errors).join('\n'), 'error');
            }
        } catch (error) {
            showToast('An unexpected error occurred.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });

    // Edit Modal Populator
    const editModal = new bootstrap.Modal(document.getElementById('editModal'));
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', function() {
            const data = JSON.parse(this.dataset.type);
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_violation_name').value = data.violation_name;
            document.getElementById('edit_category').value = data.category || '';
            document.getElementById('edit_description').value = data.description || '';
            document.getElementById('edit_fine_amount').value = data.fine_amount;
            document.getElementById('edit_status').value = data.status;
            
            editModal.show();
        });
    });

    // Update Submission
    document.getElementById('editForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('updateBtn');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Updating...';

        try {
            const formData = new FormData(this);
            const response = await fetch('<?= base_url('violation-types/update') ?>', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();

            if (result.status === 'success') {
                showToast(result.message);
                bootstrap.Modal.getInstance(document.getElementById('editModal')).hide();
                if (window.AppNavigation) window.AppNavigation.refresh('violation-type-updated');
            } else {
                showToast(Object.values(result.errors).join('\n'), 'error');
            }
        } catch (error) {
            showToast('An unexpected error occurred.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });

    // Delete Confirmation
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    const deleteTargetName = document.getElementById('deleteTargetName');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', function() {
            deleteId = this.dataset.id;
            deleteTargetName.textContent = this.dataset.name;
            deleteModal.show();
        });
    });

    confirmDeleteBtn.addEventListener('click', async function() {
        if (!deleteId) return;
        
        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Deleting...';

        try {
            const csrfData = new FormData();
            csrfData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

            const response = await fetch(`<?= base_url('violation-types/delete') ?>/${deleteId}`, {
                method: 'POST',
                body: csrfData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();

            if (result.status === 'success') {
                showToast(result.message);
                bootstrap.Modal.getInstance(document.getElementById('deleteModal')).hide();
                if (window.AppNavigation) window.AppNavigation.refresh('violation-type-deleted');
            } else {
                showToast(result.message, 'error');
            }
        } catch (error) {
            showToast('An unexpected error occurred.', 'error');
        } finally {
            this.disabled = false;
            this.textContent = 'Delete';
            deleteId = null;
        }
    });
</script>
<?= $this->endSection() ?>
