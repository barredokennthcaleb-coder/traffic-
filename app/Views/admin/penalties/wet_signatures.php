<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Wet-signed ORs - Admin<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4" style="max-width: 1150px; margin: 0 auto;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">
                <i class="bi bi-camera text-danger me-2"></i>Wet-signed ORs
            </h1>
            <p class="text-muted mb-0">
                Payments waiting for a photo or scan of the hand-signed Official Receipt.
                <?php if ($pending_count > 0): ?>
                    <span class="badge bg-danger ms-1"><?= (int) $pending_count ?> pending</span>
                <?php endif; ?>
            </p>
        </div>
        <a href="<?= base_url('penalties/history') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Payment History
        </a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">OR #</th>
                            <th>Paid</th>
                            <th>Collector</th>
                            <th>Tickets</th>
                            <th class="text-end">Total</th>
                            <th class="pe-3">Upload proof</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($receipts)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-check2-circle fs-3 d-block mb-2 text-success"></i>
                                    No missing wet-signed ORs.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($receipts as $receipt): ?>
                                <tr>
                                    <td class="ps-3">
                                        <span class="fw-bold font-monospace"><?= esc((string) ($receipt['receipt_number'] ?? '')) ?></span>
                                    </td>
                                    <td>
                                        <div><?= !empty($receipt['paid_at']) ? esc(date('M d, Y', strtotime($receipt['paid_at']))) : '—' ?></div>
                                        <div class="small text-muted"><?= !empty($receipt['paid_at']) ? esc(date('h:i A', strtotime($receipt['paid_at']))) : '' ?></div>
                                    </td>
                                    <td><?= esc((string) ($receipt['collector_name'] ?: '—')) ?></td>
                                    <td>
                                        <?php if (!empty($receipt['first_ticket'])): ?>
                                            <a href="<?= base_url('penalties/receipt/' . rawurlencode((string) $receipt['first_ticket'])) ?>?upload=1">
                                                View OR
                                            </a>
                                        <?php endif; ?>
                                        <div class="small text-muted text-break">
                                            <?= esc(implode(', ', $receipt['tickets'] ?? [])) ?>
                                        </div>
                                    </td>
                                    <td class="text-end fw-semibold">
                                        &#8369;<?= number_format((float) ($receipt['total_amount'] ?? 0), 2) ?>
                                    </td>
                                    <td class="pe-3">
                                        <form action="<?= base_url('penalties/wet-signatures/upload/' . (int) $receipt['receipt_no']) ?>"
                                              method="post" enctype="multipart/form-data" class="d-flex gap-2 flex-nowrap">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="return_to" value="penalties/wet-signatures">
                                            <input type="file" name="wet_signed_image"
                                                   accept="image/jpeg,image/png,image/webp"
                                                   class="form-control form-control-sm"
                                                   style="max-width: 220px;" required>
                                            <button type="submit" class="btn btn-sm btn-primary text-nowrap">
                                                <i class="bi bi-upload me-1"></i>Upload
                                            </button>
                                        </form>
                                        <div class="small text-muted mt-1">JPG, PNG, or WebP. Max 6 MB.</div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if (!empty($receipts)): ?>
            <div class="card-footer bg-white">
                <?= $pager->links('wet_signatures', 'bootstrap_pagination') ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
