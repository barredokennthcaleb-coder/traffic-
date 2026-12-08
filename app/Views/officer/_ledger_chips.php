<div class="ledger-filter-chips" role="group" aria-label="Filter recorded violations by payment status">
    <button type="button" class="btn btn-sm btn-filter-chip btn-filter-all <?= empty($statusFilter) ? 'active' : '' ?>" data-status="" aria-pressed="<?= empty($statusFilter) ? 'true' : 'false' ?>">
        <i class="bi bi-collection" aria-hidden="true"></i>
        <span class="filter-chip-label">All</span>
        <span class="badge rounded-pill"><?= $totalViolators ?? 0 ?></span>
    </button>
    <button type="button" class="btn btn-sm btn-filter-chip btn-filter-pending <?= ($statusFilter ?? '') === 'pending' ? 'active' : '' ?>" data-status="pending" aria-pressed="<?= ($statusFilter ?? '') === 'pending' ? 'true' : 'false' ?>">
        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
        <span class="filter-chip-label">Pending</span>
        <span class="badge rounded-pill"><?= $pendingViolators ?? 0 ?></span>
    </button>
    <button type="button" class="btn btn-sm btn-filter-chip btn-filter-paid <?= ($statusFilter ?? '') === 'paid' ? 'active' : '' ?>" data-status="paid" aria-pressed="<?= ($statusFilter ?? '') === 'paid' ? 'true' : 'false' ?>">
        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
        <span class="filter-chip-label">Paid</span>
        <span class="badge rounded-pill"><?= $paidViolators ?? 0 ?></span>
    </button>
</div>
