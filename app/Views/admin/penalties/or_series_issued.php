<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?><?= esc($title ?? 'Issued ORs') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $rows        = $rows ?? [];
    $letter      = (string) ($series['letter'] ?? '');
    $status      = (string) ($series['status'] ?? 'Closed');
    $statusLabel = $status === 'Closed' ? 'Inactive' : $status;
    $badge       = match ($status) {
        'Active'    => 'text-bg-success',
        'Exhausted' => 'text-bg-warning',
        default     => 'text-bg-secondary',
    };
    $spoiled = 0;
    foreach ($rows as $row) {
        if ((string) ($row['ticket_id'] ?? '') === 'SPOILED') {
            $spoiled++;
        }
    }
?>
<div class="container-fluid py-4 cashier-page">
    <?= $this->include('admin/penalties/_cashier_tabs') ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0">Series <?= $letter !== '' ? esc($letter) . ' ' : '' ?>#<?= (int) $series['id'] ?> — claimed ORs</h4>
            <p class="text-muted small mb-0">
                <span class="font-monospace"><?= esc(or_format_number($letter, (int) $series['start_number'], (int) ($series['number_width'] ?? 6))) ?></span> to
                <span class="font-monospace"><?= esc(or_format_number($letter, (int) $series['end_number'], (int) ($series['number_width'] ?? 6))) ?></span>
                <span class="badge <?= $badge ?> ms-1"><?= esc($statusLabel) ?></span>
                <?php if (($series['remarks'] ?? '') !== ''): ?>
                    · <?= esc((string) $series['remarks']) ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('cashier/official-or') ?>" class="btn btn-success btn-sm">
                <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i> Official Receipt
            </a>
            <a href="<?= base_url('cashier/series') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to OR
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">OR number</th>
                            <th>Ticket</th>
                            <th>Payor</th>
                            <th>Method</th>
                            <th class="text-end">Amount</th>
                            <th>Recorded</th>
                            <th>Status</th>
                            <th class="pe-4">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($rows === []): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No OR numbers have been claimed from this series yet.</td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($rows as $row): ?>
                            <?php $isSpoiled = (string) ($row['ticket_id'] ?? '') === 'SPOILED'; ?>
                            <tr>
                                <td class="ps-4 font-monospace fw-bold"><?= esc((string) ($row['receipt_number'] ?? '')) ?></td>
                                <td>
                                    <?php if ($isSpoiled): ?>
                                        <span class="text-muted">&mdash;</span>
                                    <?php else: ?>
                                        <span class="font-monospace"><?= esc((string) $row['ticket_id']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (string) ($row['payor_name'] ?? '') !== '' ? esc((string) $row['payor_name']) : '<span class="text-muted">&mdash;</span>' ?></td>
                                <td><?= (string) ($row['payment_method'] ?? '') !== '' ? esc((string) $row['payment_method']) : '<span class="text-muted">&mdash;</span>' ?></td>
                                <td class="text-end font-monospace">
                                    <?php if ($isSpoiled || ! isset($row['total_amount'])): ?>
                                        <span class="text-muted">&mdash;</span>
                                    <?php else: ?>
                                        &#8369;<?= number_format((float) $row['total_amount'], 2) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="font-monospace small">
                                    <?= esc((string) (($row['paid_at'] ?? '') ?: ($row['created_at'] ?? ''))) ?: '&mdash;' ?>
                                </td>
                                <td>
                                    <?php if ($isSpoiled): ?>
                                        <span class="badge text-bg-danger">Spoiled</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-success">Issued</span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 small text-muted"><?= esc((string) ($row['remarks'] ?? '')) ?: '&mdash;' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($rows !== []): ?>
        <p class="text-muted small mt-3 mb-0">
            <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
            <?= number_format(count($rows)) ?> number<?= count($rows) === 1 ? '' : 's' ?> claimed,
            <?= number_format($spoiled) ?> spoiled. Spoiled numbers were never issued but stay reserved so they cannot be reused.
        </p>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
