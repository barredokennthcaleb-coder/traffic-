<div class="ledger-filter-chips d-flex align-items-center gap-2">
    <div class="vr mx-1 d-none d-md-block" style="height: 20px;"></div>
    <button type="button" class="btn btn-sm btn-filter-chip btn-filter-all <?= empty($statusFilter) ? 'active' : '' ?>" data-status="" aria-pressed="<?= empty($statusFilter) ? 'true' : 'false' ?>">
        All <span class="badge ms-1 rounded-pill"><?= $totalViolators ?? 0 ?></span>
    </button>
    <button type="button" class="btn btn-sm btn-filter-chip btn-filter-pending <?= ($statusFilter ?? '') === 'pending' ? 'active' : '' ?>" data-status="pending" aria-pressed="<?= ($statusFilter ?? '') === 'pending' ? 'true' : 'false' ?>">
        Pending <span class="badge filter-badge-pending ms-1 rounded-pill"><?= $pendingViolators ?? 0 ?></span>
    </button>
    <button type="button" class="btn btn-sm btn-filter-chip btn-filter-paid <?= ($statusFilter ?? '') === 'paid' ? 'active' : '' ?>" data-status="paid" aria-pressed="<?= ($statusFilter ?? '') === 'paid' ? 'true' : 'false' ?>">
        Paid <span class="badge filter-badge-paid ms-1 rounded-pill"><?= $paidViolators ?? 0 ?></span>
    </button>
</div>
