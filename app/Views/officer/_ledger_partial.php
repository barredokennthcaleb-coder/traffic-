<?= $this->include('officer/_ledger_chips', [
    'statusFilter'     => $statusFilter ?? '',
    'totalViolators'   => $totalViolators ?? 0,
    'pendingViolators' => $pendingViolators ?? 0,
    'paidViolators'    => $paidViolators ?? 0,
]) ?>
<?= $this->include('officer/_ledger_results', [
    'violations'   => $violations ?? [],
    'pager'        => $pager ?? null,
    'statusFilter' => $statusFilter ?? '',
    'searchTerm'   => $searchTerm ?? '',
]) ?>
