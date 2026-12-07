<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Payment History - Driver Portal<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h4 class="mb-0"><i class="bi bi-receipt me-2 text-primary"></i>Payment History</h4>
            <p class="text-muted small mb-0">Records of all your settled traffic violation payments.</p>
        </div>
        <div class="col-md-6 text-end">
            <a href="<?= base_url('user/dashboard') ?>" class="btn btn-outline-secondary btn-back-electric">
                <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle driver-card-table">
                    <thead class="table-light">
                        <tr>
                            <th>Ticket ID</th>
                            <th>Violation Type</th>
                            <th>Amount Paid</th>
                            <th>Payment Method</th>
                            <th>Date Paid</th>
                            <th class="text-end">Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($violations)): ?>
                            <tr class="driver-empty-row">
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    No payment history found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($violations as $violation): ?>
                            <tr>
                                <td data-label="Ticket"><span class="badge bg-secondary"><?= esc($violation['ticket_id'] ?? 'N/A') ?></span></td>
                                <td data-label="Violation"><?= esc($violation['violation_type']) ?></td>
                                <td data-label="Amount"><strong class="text-success">₱<?= number_format($violation['penalty_amount'], 2) ?></strong></td>
                                <td data-label="Method"><?= esc($violation['payment_method']) ?></td>
                                <td data-label="Date Paid"><?= date('M d, Y', strtotime($violation['paid_date'])) ?></td>
                                <td class="text-end" data-label="Receipt">
                                    <a href="<?= base_url('user/receipt/' . esc($violation['ticket_id'])) ?>" class="btn btn-sm btn-outline-primary px-3">
                                        <i class="bi bi-printer me-1"></i> View & Print
                                    </a>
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
/* Phones: one card per payment instead of a six-column table. */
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
