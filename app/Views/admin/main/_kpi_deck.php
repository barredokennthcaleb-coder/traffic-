<?php
    /**
     * The four headline KPI cards.
     *
     * Kept as a partial so the dashboard's chart markup and this row can be
     * changed independently. The variables below are the dashboard view's own
     * render data: $summary, $year, $top_violations_list, $top_violators_list.
     */
    $summary       = is_array($summary ?? null) ? $summary : [];
    $topViolations = is_array($top_violations_list ?? null) ? $top_violations_list : [];
    $topViolators  = is_array($top_violators_list ?? null) ? $top_violators_list : [];
    $yearLabel     = (string) ($year ?? date('Y'));

    $totalViolators  = (int) ($summary['total_violators'] ?? count($topViolators));
    $totalViolations = (int) ($summary['total_violations'] ?? 0);
    $totalCollected  = (float) ($summary['total_collected'] ?? 0);
    $totalAssessed   = (float) ($summary['total_assessed'] ?? 0);
    $totalPending    = (float) ($summary['total_pending'] ?? 0);
    $collectionRate  = (float) ($summary['collection_rate'] ?? 0);
    $collectionWidth = max(0, min(100, $collectionRate));

    $topViolationName  = trim((string) ($topViolations[0]['violation_type'] ?? ''));
    $topViolationCount = (int) ($topViolations[0]['total_count'] ?? 0);

    // Keep the collection proof readable in a 200px-wide card without losing
    // the exact figure in the tooltip.
    $moneyCompact = static function (float $value): string {
        if ($value >= 1000000) {
            return '₱' . number_format($value / 1000000, 2) . 'M';
        }

        return '₱' . number_format($value, 0);
    };
?>
<div class="kpi-deck">
    <a class="kpi-card kpi-card--indigo" href="<?= base_url('violators') ?>">
        <span class="kpi-card__pointer-shine" aria-hidden="true"></span>
        <div class="kpi-card__body">
            <div class="kpi-card__top">
                <div class="kpi-card__label">Violators (<?= esc($yearLabel) ?>)</div>
                <span class="kpi-card__icon" aria-hidden="true"><span class="kpi-card__emoji">👥</span></span>
            </div>
            <p class="kpi-card__value kpi-countup"
               data-target="<?= $totalViolators ?>" data-prefix="" data-suffix=""><?= number_format($totalViolators) ?></p>
            <div class="kpi-card__bottom">
                <div class="kpi-card__footer">
                    <span class="kpi-card__footer-text"><b class="kpi-countup" data-target="<?= $totalViolations ?>" data-prefix="" data-suffix=""><?= number_format($totalViolations) ?></b> cited tickets</span>
                    <span class="kpi-card__arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
                </div>
                <span class="visually-hidden">Open the violator directory</span>
            </div>
        </div>
    </a>

    <a class="kpi-card kpi-card--emerald" href="<?= base_url('penalties/history') ?>">
        <span class="kpi-card__pointer-shine" aria-hidden="true"></span>
        <div class="kpi-card__body">
            <div class="kpi-card__top">
                <div class="kpi-card__label">Total Revenue</div>
                <span class="kpi-card__icon" aria-hidden="true"><span class="kpi-card__emoji">💵</span></span>
            </div>
            <p class="kpi-card__value kpi-countup"
               data-target="<?= $totalCollected ?>" data-prefix="₱" data-suffix="" data-decimals="2"
               title="₱<?= number_format($totalCollected, 2) ?>">₱<?= number_format($totalCollected, 2) ?></p>
            <div class="kpi-card__bottom">
                <div class="kpi-card__footer">
                    <span class="kpi-card__footer-text"><span class="kpi-card__dot" aria-hidden="true"></span>Pending: <b>₱<?= number_format($totalPending, 2) ?></b></span>
                    <span class="kpi-card__arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
                </div>
                <span class="visually-hidden">Open payment history</span>
            </div>
        </div>
    </a>

    <a class="kpi-card kpi-card--cyan" href="<?= base_url('cashier/pending') ?>">
        <span class="kpi-card__pointer-shine" aria-hidden="true"></span>
        <div class="kpi-card__body">
            <div class="kpi-card__top">
                <div class="kpi-card__label">Collection Rate</div>
                <span class="kpi-card__icon" aria-hidden="true"><span class="kpi-card__emoji">💰</span></span>
            </div>
            <p class="kpi-card__value kpi-countup"
               data-target="<?= $collectionRate ?>" data-prefix="" data-suffix="%" data-decimals="1"><?= number_format($collectionRate, 1) ?>%</p>
            <div class="kpi-card__bottom">
                <div class="kpi-card__meter">
                    <div class="kpi-card__meter-label"
                         title="₱<?= number_format($totalCollected, 2) ?> of ₱<?= number_format($totalAssessed, 2) ?> assessed"><?= $moneyCompact($totalCollected) ?> of <?= $moneyCompact($totalAssessed) ?> assessed</div>
                    <div class="kpi-progress" role="progressbar" aria-label="Collection rate"
                         aria-valuenow="<?= $collectionWidth ?>" aria-valuemin="0" aria-valuemax="100"
                         aria-valuetext="<?= number_format($collectionRate, 1) ?>% collected">
                        <div class="kpi-progress__fill" style="--kpi-progress: <?= number_format($collectionWidth, 1, '.', '') ?>%;"></div>
                    </div>
                </div>
                <div class="kpi-card__footer">
                    <span class="kpi-card__footer-text">View pending payments</span>
                    <span class="kpi-card__arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
                </div>
            </div>
        </div>
    </a>

    <a class="kpi-card kpi-card--amber" href="#topRankingsModal" data-bs-toggle="modal" data-rankings-tab="violations">
        <span class="kpi-card__pointer-shine" aria-hidden="true"></span>
        <div class="kpi-card__body">
            <div class="kpi-card__top">
                <div class="kpi-card__label">Most Violations</div>
                <span class="kpi-card__icon" aria-hidden="true"><span class="kpi-card__emoji kpi-card__emoji--warning">⚠️</span></span>
            </div>
            <p class="kpi-card__value kpi-card__value--text"
               title="<?= esc($topViolationName !== '' ? $topViolationName : 'No violations yet') ?>"><?= esc($topViolationName !== '' ? $topViolationName : 'No violations yet') ?></p>
            <div class="kpi-card__bottom">
                <div class="kpi-card__footer">
                    <span class="kpi-card__footer-text"><b class="kpi-countup" data-target="<?= $topViolationCount ?>" data-prefix="" data-suffix=""><?= number_format($topViolationCount) ?></b> cases recorded in <?= esc($yearLabel) ?></span>
                    <span class="kpi-card__arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
                </div>
                <span class="visually-hidden">Open the most violations committed rankings</span>
            </div>
        </div>
    </a>
</div>
