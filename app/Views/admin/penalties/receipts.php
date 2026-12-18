<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Official Receipts - Admin<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container-fluid py-4">
    <div class="row mb-4 align-items-center g-3">
        <div class="col-lg-5">
            <h4 class="mb-0"><i class="bi bi-receipt-cutoff me-2" style="color: #059669;"></i>Official Receipts (OR)</h4>
            <p class="text-muted small mb-0 mt-1">Search by OR, payor, or ticket — edit a number here to match the printed receipt.</p>
        </div>
        <div class="col-lg-4">
            <form class="input-group shadow-sm" role="search" method="get" action="<?= base_url('penalties/receipts') ?>">
                <span class="input-group-text bg-white border-end-0" aria-hidden="true">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="search" id="searchInput" name="q" class="form-control border-start-0 ps-0"
                       placeholder="Search OR number, payor, ticket…"
                       autocomplete="off" aria-label="Search official receipts"
                       value="<?= esc($keyword, 'attr') ?>">
            </form>
            <?php if ($keyword !== ''): ?>
                <div class="small text-muted mt-1">
                    Matches for “<?= esc($keyword) ?>”.
                    <a href="<?= base_url('penalties/receipts') ?>">Clear</a>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-lg-3 text-lg-end">
            <a href="<?= base_url('penalties/history') ?>" class="btn btn-outline-secondary shadow-sm">
                <i class="bi bi-clock-history me-1"></i> Payment History
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Issued official receipts</caption>
                    <thead>
                        <tr>
                            <th class="ps-4">OR No.</th>
                            <th>Payor</th>
                            <th>Tickets</th>
                            <th>Payment Method</th>
                            <th class="text-end">Amount</th>
                            <th>Collected By</th>
                            <th>Paid</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($receipts)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-receipt fs-1 d-block mb-2"></i>
                                    <?= $keyword !== '' ? 'No receipts match “' . esc($keyword) . '”.' : 'No official receipts issued yet.' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($receipts as $receipt): ?>
                                <?php
                                    $orNumber = (string) ($receipt['receipt_number'] ?? '');
                                    $payor    = trim((string) ($receipt['payor_name'] ?? ''));
                                    if ($payor === '') {
                                        $payor = trim((string) ($receipt['driver_name'] ?? ''));
                                    }
                                    $ticketIds = (array) ($receipt['ticket_ids'] ?? []);
                                    $amount    = trim((string) ($receipt['total_amount'] ?? '')) !== ''
                                        ? (float) $receipt['total_amount']
                                        : (float) ($receipt['computed_total'] ?? 0);
                                    $paidAt    = trim((string) ($receipt['paid_at'] ?? ''));
                                    if ($paidAt === '') {
                                        $paidAt = (string) ($receipt['computed_paid_at'] ?? '');
                                    }
                                    $firstTicket = (string) ($ticketIds[0] ?? '');
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <?php if ((int) ($receipt['violation_id'] ?? 0) > 0): ?>
                                            <form method="post" action="<?= base_url('penalties/receipt/update/' . (int) $receipt['violation_id']) ?>" class="d-flex align-items-center gap-1">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="return_to" value="receipts">
                                                <input type="text" name="receipt_number"
                                                       class="form-control form-control-sm font-monospace"
                                                       style="width: 8.5rem;"
                                                       value="<?= esc($orNumber, 'attr') ?>"
                                                       pattern="[A-Za-z]{0,6}-?[0-9]{1,18}" maxlength="18" required
                                                       aria-label="Official Receipt number for ticket <?= esc($firstTicket, 'attr') ?>"
                                                       title="Edit Official Receipt number">
                                                <button type="submit" class="btn btn-sm btn-success"
                                                        title="Save Official Receipt number" aria-label="Save Official Receipt number">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge text-bg-secondary font-monospace fs-6"><?= esc($orNumber) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $payor !== '' ? esc($payor) : '—' ?></td>
                                    <td>
                                        <?php if ($ticketIds !== []): ?>
                                            <span class="d-inline-block text-truncate" style="max-width: 220px;" title="<?= esc(implode(', ', $ticketIds), 'attr') ?>">
                                                <?= esc(implode(', ', $ticketIds)) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">No active payment</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc((string) ($receipt['payment_method'] ?? '')) ?: '—' ?></td>
                                    <td class="text-end">&#8369;<?= number_format($amount, 2) ?></td>
                                    <td><?= esc((string) ($receipt['collector_name'] ?? '')) ?: '—' ?></td>
                                    <td><?= $paidAt !== '' ? esc(date('M d, Y g:i A', strtotime($paidAt))) : '—' ?></td>
                                    <td class="text-end pe-4">
                                        <?php if ($firstTicket !== ''): ?>
                                            <a href="<?= base_url('penalties/receipt/' . rawurlencode($firstTicket)) ?>"
                                               class="btn btn-sm btn-outline-primary"
                                               title="View official receipt"
                                               aria-label="View official receipt <?= esc($orNumber, 'attr') ?>">
                                                <i class="bi bi-eye"></i>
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
        <?php if (! empty($receipts)): ?>
            <div class="card-footer bg-transparent border-0 py-3">
                <?= $pager->links('receipts', 'bootstrap_pagination') ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
