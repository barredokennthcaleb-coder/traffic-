<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?><?= esc($title ?? 'OR - Cashier') ?><?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    /* On desktop the table already fits, so let row menus escape the scroll
       container; Popper then opens them below the button instead of flipping
       up over the table header. */
    @media (min-width: 1200px) {
        .or-series-table { overflow: visible; }
    }

    /* Below the xl breakpoint the page is one column, so stack every booklet
       as its own card: the six columns and the row menu stay readable
       without a sideways scroll. */
    @media (max-width: 1199.98px) {
        .or-series-table { overflow: visible; }
        .or-series-table thead { display: none; }
        .or-series-table table,
        .or-series-table tbody,
        .or-series-table tr,
        .or-series-table td { display: block; width: 100%; }
        .or-series-table tbody tr {
            padding: .85rem 1.25rem;
            border-bottom: 1px solid var(--bs-border-color-translucent, #e9ecef);
        }
        .or-series-table tbody tr:last-child { border-bottom: 0; }
        .or-series-table tbody td { padding: .2rem 0; border: 0; text-align: left; }
        .or-series-table tbody td[data-label]::before {
            content: attr(data-label);
            display: block;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--bs-secondary-color, #6c757d);
        }
        .or-series-table tbody td.text-end { text-align: left !important; }
        .or-series-table tbody td[data-label="Actions"] { padding-top: .75rem; }
        .or-series-table tbody td[data-label="Actions"]::before { display: none; }
        .or-series-table .dropdown-menu-end { right: auto; left: 0; }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $editing   = $editing ?? null;
    $hasIssued = $editing !== null
        && ((int) ($editing['used_count'] ?? 0) > 0 || (int) ($editing['last_number'] ?? 0) >= (int) ($editing['start_number'] ?? 1));
    $editStatus = (string) ($editing['status'] ?? '');
    // Show the range as printed, so a 001–100 booklet opens as 001, not 1.
    $startValue = $editing !== null
        ? or_format_number('', (int) $editing['start_number'], (int) ($editing['number_width'] ?? 6))
        : '';
    $endValue = $editing !== null
        ? or_format_number('', (int) $editing['end_number'], (int) ($editing['number_width'] ?? 6))
        : '';
?>
<div class="container-fluid py-4 cashier-page">
    <?= $this->include('admin/penalties/_cashier_tabs') ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-0">OR</h4>
            <p class="text-muted small mb-0">Manage the official receipt booklets. The active series supplies the exact OR number the Cashier prefills on payment and receipt screens; issued numbers stay reserved forever. The Starting number column follows the next OR to issue and moves up with every payment; once the End number is reached the series stops being Active.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('cashier/official-or') ?>" class="btn btn-success btn-sm">
                <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i> Official Receipt
            </a>
            <?php if ($editing !== null): ?>
                <a href="<?= base_url('cashier/series') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-lg me-1" aria-hidden="true"></i> Cancel edit
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (! ($ready ?? false)): ?>
        <div class="alert alert-warning" role="alert">The OR series table is not ready. Run the database migrations, then reload this page.</div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="mb-1"><?= $editing !== null ? 'Edit OR series' : 'Add OR series' ?></h5>
                    <p class="text-muted small"><?= $editing !== null ? 'Issued OR numbers stay reserved. Edit the letter and range carefully; set the booklet to Inactive when it is finished.' : 'Enter the letter and number range printed on the booklet.' ?></p>

                    <?php if ($editing !== null && $editStatus === 'Active' && ($editing['next_or'] ?? '') !== ''): ?>
                        <div class="alert alert-success py-2 px-3 small">
                            Cashier will prefill <span class="font-monospace fw-bold"><?= esc($editing['next_or']) ?></span>.
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= $editing !== null ? base_url('cashier/series/update/' . (int) $editing['id']) : base_url('cashier/series') ?>">
                        <?= csrf_field() ?>

                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <label for="orSeriesStart" class="form-label fw-semibold">Starting number</label>
                                <input type="number" class="form-control font-monospace" id="orSeriesStart" name="start_number"
                                       value="<?= esc(old('start_number', $startValue, false), 'attr') ?>"
                                       min="1" max="999999999999999999" step="1" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="orSeriesEnd" class="form-label fw-semibold">End number</label>
                                <input type="number" class="form-control font-monospace" id="orSeriesEnd" name="end_number"
                                       value="<?= esc(old('end_number', $endValue, false), 'attr') ?>"
                                       min="1" max="999999999999999999" step="1" required>
                            </div>
                        </div>
                        <?php if ($hasIssued): ?>
                            <div class="form-text mb-3">Numbers already issued stay reserved; the next OR continues after the last number used. A leading zero sets the printed width, e.g. 001 keeps three digits.</div>
                        <?php else: ?>
                            <div class="form-text mb-3">The Cashier uses the first free number in this range. A leading zero sets the printed width, e.g. 001 keeps three digits.</div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="orSeriesLetter" class="form-label fw-semibold">Letter <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" class="form-control font-monospace text-uppercase" id="orSeriesLetter" name="letter"
                                   value="<?= esc(old('letter', $editing['letter'] ?? '', false), 'attr') ?>"
                                   maxlength="6" pattern="[A-Za-z]{0,6}" autocomplete="off"
                                   placeholder="e.g. A">
                            <div class="form-text">Printed before the number, for example A-234581.</div>
                        </div>

                        <div class="mb-3">
                            <label for="orSeriesStatus" class="form-label fw-semibold">Status</label>
                            <select class="form-select" id="orSeriesStatus" name="status" required>
                                <option value="Active" <?= old('status', $editing['status'] ?? 'Active', false) === 'Active' ? 'selected' : '' ?>>Active</option>
                                <option value="Closed" <?= old('status', $editing['status'] ?? 'Active', false) === 'Closed' ? 'selected' : '' ?>>Inactive</option>
                                <?php if ($editStatus === 'Exhausted'): ?>
                                    <option value="Exhausted" selected>Exhausted</option>
                                <?php endif; ?>
                            </select>
                            <div class="form-text mb-3">Only one series may be Active at a time.</div>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i><?= $editing !== null ? 'Save series' : 'Add series' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive or-series-table">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">Series</th>
                                    <th>Letter</th>
                                    <th>Starting number</th>
                                    <th>End number</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (($series ?? []) === []): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No OR series yet. Add the first booklet above.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach (($series ?? []) as $row): ?>
                                    <?php
                                        $rowStatus = (string) ($row['status'] ?? 'Closed');
                                        $statusLabel = $rowStatus === 'Closed' ? 'Inactive' : $rowStatus;
                                        $badge = match ($rowStatus) {
                                            'Active'    => 'text-bg-success',
                                            'Exhausted' => 'text-bg-warning',
                                            default     => 'text-bg-secondary',
                                        };
                                        // Only a non-Active booklet can be removed; the
                                        // Active one supplies the next OR, so it must be
                                        // set to Inactive first.
                                        $canDelete = $rowStatus !== 'Active';

                                        // The Start column tracks the booklet's live
                                        // position: the next OR to issue while Active,
                                        // otherwise the last number reached. This is
                                        // display-only; the printed range never moves.
                                        $width       = max(1, (int) ($row['number_width'] ?? 6));
                                        $rangeStart  = max(1, (int) ($row['start_number'] ?? 1));
                                        $rangeEnd    = max($rangeStart, (int) ($row['end_number'] ?? 999999999));
                                        $lastNumber  = (int) ($row['last_number'] ?? 0);
                                        $shownNumber = isset($row['next_number']) && $row['next_number'] !== null
                                            ? (int) $row['next_number']
                                            : min($rangeEnd, max($rangeStart, $lastNumber));
                                        $startDisplay = or_format_number('', $shownNumber, $width);
                                        $rangeDisplay = or_format_number('', $rangeStart, $width);
                                    ?>
                                    <tr>
                                        <td class="ps-4" data-label="Series">
                                            <a href="<?= base_url('cashier/series/' . (int) $row['id'] . '/issued') ?>"
                                               class="text-muted small link-offset-2" title="View the OR numbers claimed from this series">#<?= (int) $row['id'] ?></a>
                                        </td>
                                        <td class="font-monospace fw-bold" data-label="Letter"><?= ($row['letter'] ?? '') !== '' ? esc($row['letter']) : '<span class="text-muted fw-normal">&mdash;</span>' ?></td>
                                        <td class="font-monospace" data-label="Starting number"><?= esc($startDisplay) ?>
                                            <?php if ($startDisplay !== $rangeDisplay): ?>
                                                <div class="text-muted small fw-normal" title="The booklet range began at <?= esc($rangeDisplay) ?>">from <?= esc($rangeDisplay) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="font-monospace" data-label="End number"><?= esc(or_format_number('', (int) $row['end_number'], (int) ($row['number_width'] ?? 6))) ?></td>
                                        <td data-label="Status"><span class="badge <?= $badge ?>"><?= esc($statusLabel) ?></span></td>
                                        <td class="text-end pe-4" data-label="Actions">
                                            <div class="dropdown">
                                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                                        id="seriesActions<?= (int) $row['id'] ?>"
                                                        data-bs-toggle="dropdown" aria-expanded="false"
                                                        aria-label="Actions for series #<?= (int) $row['id'] ?>">
                                                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="seriesActions<?= (int) $row['id'] ?>">
                                                    <li>
                                                        <a href="<?= base_url('cashier/series') . '?edit=' . (int) $row['id'] ?>" class="dropdown-item">
                                                            <i class="bi bi-pencil-square me-2" aria-hidden="true"></i>Edit
                                                        </a>
                                                    </li>
                                                    <?php if ($rowStatus === 'Active' || $rowStatus === 'Closed'): ?>
                                                        <li>
                                                            <form method="post" action="<?= base_url('cashier/series/toggle/' . (int) $row['id']) ?>"
                                                                  onsubmit="return confirm('<?= $rowStatus === 'Active' ? 'Set this OR series to Inactive?' : 'Activate this OR series?' ?>');">
                                                                <?= csrf_field() ?>
                                                                <button type="submit" class="dropdown-item">
                                                                    <i class="bi bi-<?= $rowStatus === 'Active' ? 'pause-circle' : 'play-circle' ?> me-2" aria-hidden="true"></i><?= $rowStatus === 'Active' ? 'Deactivate' : 'Activate' ?>
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>
                                                    <?php if ($canDelete): ?>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form method="post" action="<?= base_url('cashier/series/delete/' . (int) $row['id']) ?>"
                                                                  onsubmit="return confirm('Delete this OR series? Its issued OR numbers stay in the payment history.');">
                                                                <?= csrf_field() ?>
                                                                <button type="submit" class="dropdown-item text-danger">
                                                                    <i class="bi bi-trash me-2" aria-hidden="true"></i>Delete
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <p class="text-muted small mt-3 mb-0">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                OR numbers already issued stay in the payment ledger, so they are never reused.
                Set a series to Inactive before deleting it; deleting the booklet never erases its
                OR numbers. When the active series reaches its end number, the next series is
                created automatically.
            </p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
