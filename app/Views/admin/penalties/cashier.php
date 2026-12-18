<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Cashier - Admin<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $violation = $violation ?? null;
    $violator  = $violator ?? null;

    $personName = trim((string) ($violator['driver_name'] ?? ''));
    if ($personName === '' && $violation !== null) {
        $personName = trim((string) ($violation['driver_name'] ?? ''));
    }
    if ($personName === '') {
        $personName = 'Unknown violator';
    }

    $pick = static function (string $field) use ($violator, $violation): string {
        $value = trim((string) ($violator[$field] ?? ''));
        if ($value === '' && $violation !== null) {
            $value = trim((string) ($violation[$field] ?? ''));
        }

        return $value;
    };
?>
<div class="container-fluid py-4 cashier-page">
    <div class="row justify-content-center">
        <div class="col-xl-9">
            <?= $this->include('admin/penalties/_cashier_tabs') ?>

            <div class="card border-0 shadow-sm cashier-hero">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <span class="cashier-hero__icon" aria-hidden="true"><i class="bi bi-cash-stack"></i></span>
                        <div>
                            <h4 class="mb-0">Cashier</h4>
                            <p class="text-muted mb-0 small">Search the TCT number printed on the citation, or pick a pending violator below to collect payment.</p>
                        </div>
                    </div>

                    <form method="get" action="<?= base_url('cashier') ?>" role="search" class="mt-3">
                        <label for="cashierTctInput" class="form-label fw-semibold">TCT number</label>
                        <div class="input-group input-group-lg shadow-sm">
                            <span class="input-group-text bg-white border-end-0" aria-hidden="true">
                                <i class="bi bi-upc-scan text-muted"></i>
                            </span>
                            <input type="search"
                                   id="cashierTctInput"
                                   name="q"
                                   class="form-control border-start-0 ps-0 font-monospace"
                                   value="<?= esc($keyword ?? '', 'attr') ?>"
                                   placeholder="e.g. <?= esc(date('Y') . '-0000001', 'attr') ?>"
                                   maxlength="20"
                                   autocomplete="off"
                                   autofocus
                                   aria-describedby="cashierTctHelp">
                            <button type="submit" class="btn btn-success px-4">
                                <i class="bi bi-search me-1" aria-hidden="true"></i> Search
                            </button>
                        </div>
                        <div id="cashierTctHelp" class="form-text">
                            Accepts the full number (<span class="font-monospace"><?= esc(date('Y')) ?>-0000001</span>),
                            the serial alone for a current-year ticket, or a number typed with the
                            <span class="font-monospace">TCT-</span> prefix.
                        </div>
                    </form>
                </div>
            </div>

            <?php if (($notice ?? '') !== ''): ?>
                <div class="alert alert-<?= esc($notice_type ?? 'warning', 'attr') ?> shadow-sm mt-3" role="alert">
                    <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>
                    <?= esc($notice) ?>
                </div>
            <?php endif; ?>

            <?php if ($violation !== null): ?>
                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                            <div>
                                <div class="text-uppercase text-muted small fw-bold letter-spacing">Violator</div>
                                <h5 class="mb-1"><?= esc($personName) ?></h5>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <?php if ($pick('license_plate') !== ''): ?>
                                        <span class="cashier-chip"><i class="bi bi-car-front" aria-hidden="true"></i><?= esc($pick('license_plate')) ?></span>
                                    <?php endif; ?>
                                    <?php if ($pick('license_number') !== ''): ?>
                                        <span class="cashier-chip"><i class="bi bi-card-text" aria-hidden="true"></i>DL <?= esc($pick('license_number')) ?></span>
                                    <?php endif; ?>
                                    <?php if ($pick('address') !== ''): ?>
                                        <span class="cashier-chip"><i class="bi bi-geo-alt" aria-hidden="true"></i><?= esc($pick('address')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="text-uppercase text-muted small fw-bold letter-spacing">Searched TCT</div>
                                <div class="font-monospace fw-bold fs-5"><?= esc($ticket_number) ?></div>
                                <span class="badge <?= ($violation['status'] ?? '') === 'Pending' ? 'text-bg-warning' : (($violation['status'] ?? '') === 'Paid' ? 'text-bg-success' : 'text-bg-secondary') ?>">
                                    <?= esc((string) ($violation['status'] ?? 'Unknown')) ?>
                                </span>
                                <?php if (! empty($violation['violator_id'])): ?>
                                    <a href="<?= base_url('penalties/violator/' . (int) $violation['violator_id']) ?>" class="d-block small mt-2">
                                        Open violator profile
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-header bg-white border-0 p-4 pb-0 d-flex flex-wrap justify-content-between align-items-end gap-2">
                        <div>
                            <h5 class="mb-0">Pending transactions</h5>
                            <p class="text-muted small mb-0">Every unpaid ticket for this violator. Open one to collect all selected tickets under a single OR.</p>
                        </div>
                        <div class="text-end">
                            <div class="text-uppercase text-muted small fw-bold letter-spacing">Total due</div>
                            <div class="cashier-total">&#8369;<?= number_format((float) ($pending_total ?? 0), 2) ?></div>
                        </div>
                    </div>
                    <div class="card-body p-0 mt-3">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <caption class="visually-hidden">Pending transactions for <?= esc($personName) ?></caption>
                                <thead>
                                    <tr>
                                        <th class="ps-4">TCT No.</th>
                                        <th>Violation(s)</th>
                                        <th>Issued</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (($pending_tickets ?? []) === []): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <i class="bi bi-check-circle fs-1 d-block mb-2 text-success"></i>
                                                No pending transactions for this violator.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($pending_tickets as $ticket): ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <span class="font-monospace fw-bold"><?= esc($ticket['ticket_id']) ?></span>
                                                    <?php if (! empty($ticket['searched'])): ?>
                                                        <span class="badge text-bg-info ms-1">Searched</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1">
                                                        <?php foreach ($ticket['infractions'] as $infraction): ?>
                                                            <div class="small">
                                                                <span class="text-danger" aria-hidden="true">&bull;</span>
                                                                <?= esc($infraction['type']) ?>
                                                                <span class="text-muted font-monospace">&#8369;<?= number_format((float) $infraction['amount'], 2) ?></span>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </td>
                                                <td class="text-nowrap small">
                                                    <?= ! empty($ticket['violation_date']) ? esc(date('M d, Y', strtotime((string) $ticket['violation_date']))) : '&mdash;' ?>
                                                </td>
                                                <td class="text-end font-monospace fw-bold">
                                                    &#8369;<?= number_format((float) $ticket['total'], 2) ?>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <a href="<?= base_url('cashier/process/' . (int) $ticket['id']) ?>"
                                                       class="btn btn-sm btn-success">
                                                        <i class="bi bi-cash-coin me-1" aria-hidden="true"></i> Process payment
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
            <?php elseif (($keyword ?? '') === ''): ?>
                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-header bg-white border-0 p-4 pb-0 d-flex flex-wrap justify-content-between align-items-end gap-2">
                        <div>
                            <h5 class="mb-0">Pending violators</h5>
                            <p class="text-muted small mb-0">Open a pending ticket to collect payment without searching for its TCT number.</p>
                        </div>
                        <?php if (($pending_queue ?? []) !== []): ?>
                            <a href="<?= base_url('cashier/pending') ?>" class="btn btn-outline-success btn-sm">
                                View all pending <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-0 mt-3">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <caption class="visually-hidden">Pending violators waiting for payment</caption>
                                <thead>
                                    <tr>
                                        <th class="ps-4">TCT No.</th>
                                        <th>Violator</th>
                                        <th>Violation(s)</th>
                                        <th>Issued</th>
                                        <th class="text-end">Amount</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (($pending_queue ?? []) === []): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-5 text-muted">
                                                <i class="bi bi-check-circle fs-1 d-block mb-2 text-success"></i>
                                                No pending violators. All clear!
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($pending_queue as $row): ?>
                                            <?php
                                                $queueName = trim((string) ($row['driver_name'] ?? ''));
                                                if ($queueName === '') {
                                                    $queueName = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                                                }
                                                if ($queueName === '') {
                                                    $queueName = 'Unknown violator';
                                                }
                                                $queuePlate = trim((string) ($row['license_plate'] ?? ''));
                                                $queueDate  = trim((string) ($row['violation_date'] ?? ''));
                                                $queueCount = (int) ($row['infraction_count'] ?? 0);
                                            ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <span class="font-monospace fw-bold"><?= esc(tct_display_ticket_id((string) ($row['ticket_id'] ?? ''))) ?></span>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold"><?= esc($queueName) ?></div>
                                                    <?php if (! in_array(strtolower($queuePlate), ['no', 'none', 'n/a', '-', ''], true)): ?>
                                                        <span class="cashier-chip mt-1"><i class="bi bi-car-front" aria-hidden="true"></i><?= esc($queuePlate) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small">
                                                    <?= esc(trim((string) ($row['violation_summary'] ?? '')) !== '' ? (string) $row['violation_summary'] : '—') ?>
                                                    <?php if ($queueCount > 1): ?>
                                                        <span class="text-muted">(<?= $queueCount ?>)</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-nowrap small">
                                                    <?= $queueDate !== '' ? esc(date('M d, Y', strtotime($queueDate))) : '&mdash;' ?>
                                                </td>
                                                <td class="text-end font-monospace fw-bold">
                                                    &#8369;<?= number_format((float) ($row['total_amount'] ?? 0), 2) ?>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <a href="<?= base_url('cashier/process/' . (int) ($row['process_id'] ?? 0)) ?>"
                                                       class="btn btn-sm btn-success">
                                                        <i class="bi bi-cash-coin me-1" aria-hidden="true"></i> Process payment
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
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.cashier-hero__icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #059669, #047857);
    color: #fff;
    font-size: 1.5rem;
}
.cashier-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.2rem 0.6rem;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    background: #f8fafc;
    font-size: 0.78rem;
    font-weight: 600;
}
.cashier-total {
    font-size: 1.35rem;
    font-weight: 800;
    color: #b45309;
}
.letter-spacing { letter-spacing: 0.06em; }
.cashier-page thead th {
    background: #f8fafc;
    color: #475569;
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 0.85rem 1rem;
    border-bottom: 2px solid #e2e8f0;
    white-space: nowrap;
}
</style>
<?= $this->endSection() ?>
