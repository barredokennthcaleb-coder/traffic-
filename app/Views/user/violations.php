<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>My Violation Records - Driver Portal<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h4 class="mb-0"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>My Violation Records</h4>
            <p class="text-muted small mb-0">List of all your traffic violations, including pending and paid.</p>
        </div>
        <div class="col-md-6 text-end">
            <a href="<?= base_url('user/dashboard') ?>" class="btn btn-outline-secondary btn-back-electric">
                <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 driver-card-table">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Ticket ID</th>
                            <th>Violation Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Violation Date</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($violations)): ?>
                            <tr class="driver-empty-row">
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    No violation records found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($violations as $violation): ?>
                            <tr>
                                <td data-label="Ticket"><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 font-monospace"><?= esc($violation['ticket_id'] ?? 'N/A') ?></span></td>
                                <td data-label="Violation">
                                    <div class="fw-semibold text-dark"><?= esc($violation['violation_type']) ?></div>
                                    <small class="text-muted"><?= esc($violation['location'] ?? 'Location not specified') ?></small>
                                </td>
                                <td data-label="Amount"><span class="badge bg-success-subtle text-success border border-success-subtle px-3 font-monospace">₱<?= number_format($violation['penalty_amount'], 2) ?></span></td>
                                <td data-label="Status">
                                    <?php if ($violation['status'] == 'Pending'): ?>
                                        <span class="badge bg-warning rounded-pill px-3">Pending</span>
                                    <?php elseif ($violation['status'] == 'Paid'): ?>
                                        <span class="badge bg-success rounded-pill px-3">Paid</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary rounded-pill px-3">Cancelled</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Date"><?= date('M d, Y', strtotime($violation['violation_date'])) ?></td>
                                <td class="text-end pe-4" data-label="Actions">
                                    <a href="<?= base_url('user/view/' . esc($violation['ticket_id'])) ?>" class="btn btn-sm btn-outline-primary me-1" title="View Ticket">
                                        <i class="bi bi-eye me-1"></i> View Ticket
                                    </a>
                                    <?php if ($violation['status'] == 'Pending'): ?>
                                        <a href="<?= base_url('user/pay/' . esc($violation['ticket_id'])) ?>" class="btn btn-sm btn-success px-3">
                                            <i class="bi bi-credit-card me-1"></i> Pay Now
                                        </a>
                                    <?php elseif ($violation['status'] == 'Paid'): ?>
                                        <a href="<?= base_url('user/receipt/' . esc($violation['ticket_id'])) ?>" class="btn btn-sm btn-info text-white px-3">
                                            <i class="bi bi-receipt me-1"></i> Receipt
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
/* Phones: one card per citation instead of a six-column table the driver has
   to pan sideways. Labels come from data-label so every value is named. */
@media (max-width: 767.98px) {
    .driver-card-table,
    .driver-card-table tbody { display: block; width: 100%; }
    .driver-card-table thead { display: none; }
    .driver-card-table tbody tr {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 0.45rem 0.75rem;
        margin-bottom: 0.8rem;
        padding: 0.95rem 1rem;
        border: 1px solid var(--border-soft);
        border-radius: var(--ui-radius-md, 12px);
        background: var(--surface-card);
    }
    .driver-card-table tbody td {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        min-width: 0;
        padding: 0;
        border: 0;
        text-align: right;
    }
    .driver-card-table tbody td::before {
        content: attr(data-label);
        flex: 0 0 auto;
        color: var(--text-muted);
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        text-align: left;
    }
    .driver-card-table tbody td > div { min-width: 0; }
    .driver-card-table tbody td:first-child { grid-column: 1 / -1; }
    .driver-card-table tbody td:first-child::before { display: none; }
    .driver-card-table tbody td:last-child {
        grid-column: 1 / -1;
        flex-wrap: wrap;
        justify-content: flex-end;
        padding-top: 0.35rem;
    }
    .driver-card-table tbody td:last-child .btn { min-height: 44px; }
    .driver-card-table tbody tr.driver-empty-row { display: block; }
    .driver-card-table tbody tr.driver-empty-row td::before { display: none; }
}
</style>

<?= $this->endSection() ?>
