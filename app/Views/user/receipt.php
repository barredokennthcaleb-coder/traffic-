<?php
// Details-only values for the pre-printed Accountable Form No. 51 (AF51).
$receiptLines = $infractions ?? [];

if ($receiptLines === []) {
    $receiptLines = [[
        'violation_type' => $violation['violation_type'] ?? '',
        'penalty_amount' => $violation['penalty_amount'] ?? 0,
    ]];
}
$receiptLines = array_values($receiptLines);

$receiptTotal = array_sum(array_map(
    static fn ($line) => (float) ($line['penalty_amount'] ?? 0),
    $receiptLines
));

$paidDate = !empty($violation['paid_date']) ? strtotime((string) $violation['paid_date']) : false;

$payorName = trim((string) ($payor_name ?? ''));
if ($payorName === '') {
    $payorName = trim((string) ($violation['driver_name'] ?? ''));
}

$print = config('ReceiptPrint');

// Millimetre values without trailing zeros, safe inside CSS values.
$mm = static fn (float $value): string => rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

$paperW  = (float) $print->paperW;
$paperH  = (float) $print->paperH;
$dateX   = (float) $print->dateX;
$dateY   = (float) $print->dateY;
$dateW   = (float) $print->dateW;
$payorX  = (float) $print->payorX;
$payorY  = (float) $print->payorY;
$payorW  = (float) $print->payorW;
$natureX = (float) $print->natureX;
$natureW = (float) $print->natureW;
$rowY    = (float) $print->rowY;
$rowGap  = (float) $print->rowGap;
$amtX    = (float) $print->amtX;
$totalY  = (float) $print->totalY;

// More items than the calibrated rows fit: tighten the spacing so every
// item still prints between the first row and the TOTAL line.
if ($rowY < $totalY && $receiptLines !== []) {
    $rowGap = max(1.0, min($rowGap, ($totalY - $rowY) / count($receiptLines)));
}

$sheetStyle = implode('; ', [
    '--paper-w: ' . $mm($paperW) . 'mm',
    '--paper-h: ' . $mm($paperH) . 'mm',
    '--date-x: ' . $mm($dateX) . 'mm',
    '--date-y: ' . $mm($dateY) . 'mm',
    '--date-w: ' . $mm($dateW) . 'mm',
    '--payor-x: ' . $mm($payorX) . 'mm',
    '--payor-y: ' . $mm($payorY) . 'mm',
    '--payor-w: ' . $mm($payorW) . 'mm',
    '--nature-x: ' . $mm($natureX) . 'mm',
    '--nature-w: ' . $mm($natureW) . 'mm',
    '--row-y: ' . $mm($rowY) . 'mm',
    '--amt-x: ' . $mm($amtX) . 'mm',
    '--total-y: ' . $mm($totalY) . 'mm',
]);
?>
<?php // ?print=1 prints the receipt on its own sheet, with no sidebar or dashboard chrome. ?>
<?= $this->extend(!empty($auto_print) ? 'layouts/print' : 'layouts/admin') ?>

<?= $this->section('title') ?>Official Receipt<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
    @page { size: <?= $mm($paperW) ?>mm <?= $mm($paperH) ?>mm; margin: 0; }

    /* Only the variable payment details are printed, positioned in millimetres
       over the pre-printed AF51 form. The OR number, fund and account code are
       left to the pre-printed paper. */
    .official-or-page {
        color-scheme: light;
        overflow-x: auto;
    }

    .official-or-page .or-sheet {
        position: relative;
        width: var(--paper-w);
        height: var(--paper-h);
        margin: 0 auto;
        overflow: hidden;
        color: #000;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, .08);
        font-family: 'Times New Roman', Times, serif;
    }

    .official-or-page .or-field {
        position: absolute;
        margin: 0;
        padding: 0;
        color: #000;
        font-size: 12pt;
        line-height: 1.15;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .official-or-page .or-date {
        left: var(--date-x);
        top: var(--date-y);
        width: var(--date-w);
    }

    .official-or-page .or-payor {
        left: var(--payor-x);
        top: var(--payor-y);
        width: var(--payor-w);
        text-transform: uppercase;
    }

    .official-or-page .or-nature {
        left: var(--nature-x);
        width: var(--nature-w);
    }

    .official-or-page .or-amount {
        left: var(--amt-x);
        width: calc(var(--paper-w) - var(--amt-x) - 5mm);
    }

    .official-or-page .or-total {
        top: var(--total-y);
        font-weight: 700;
    }

    @media print {
        .no-print { display: none !important; }
        html, body {
            width: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }
        .main-content {
            width: 100% !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .official-or-page {
            padding: 0 !important;
            background: #fff !important;
            overflow: visible !important;
        }
        .official-or-page .container-fluid {
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .official-or-page .or-sheet {
            margin: 0 !important;
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            break-inside: avoid;
            page-break-inside: avoid;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .official-or-page .or-field {
            color: #000 !important;
            -webkit-text-fill-color: #000 !important;
        }
    }
</style>

<div class="official-or-page py-4">
    <div class="container-fluid">
        <div class="no-print d-flex justify-content-between mb-3 flex-wrap gap-2" style="max-width: 750px; margin: 0 auto;">
            <a href="<?= !empty($is_admin_receipt) ? base_url('penalties/history') : base_url('user/dashboard') ?>" class="btn btn-secondary btn-back-electric"><?= !empty($is_admin_receipt) ? 'Back to Payment History' : 'Back to Dashboard' ?></a>
            <div class="d-flex flex-wrap gap-2">
                <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> Print Receipt</button>
                <?php if (!empty($is_admin_receipt)): ?>
                    <a href="<?= base_url('cashier/pending/next') ?>" class="btn btn-success" data-no-nav><i class="bi bi-person-walking"></i> Next Violator</a>
                <?php endif; ?>
            </div>
        </div>

        <p class="no-print text-center text-muted small mb-3" style="max-width: 750px; margin: 0 auto;">
            Details-only preview. It prints on the pre-printed AF51 form; the OR number, fund and account code stay on the form.
        </p>

        <div class="or-sheet" style="<?= esc($sheetStyle) ?>">
            <div class="or-field or-date"><?= $paidDate !== false ? esc(date('m/d/Y', $paidDate)) : '' ?></div>
            <div class="or-field or-payor"><?= esc($payorName) ?></div>

            <?php foreach ($receiptLines as $index => $line): ?>
                <?php $rowOffset = $index * $rowGap; ?>
                <div class="or-field or-nature" style="top: calc(var(--row-y) + <?= $mm($rowOffset) ?>mm);"><?= esc((string) ($line['violation_type'] ?? '')) ?></div>
                <div class="or-field or-amount" style="top: calc(var(--row-y) + <?= $mm($rowOffset) ?>mm);"><?= number_format((float) ($line['penalty_amount'] ?? 0), 2) ?></div>
            <?php endforeach; ?>

            <div class="or-field or-amount or-total"><?= number_format($receiptTotal, 2) ?></div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?php if (!empty($auto_print)): ?>
    <?= $this->section('scripts') ?>
    <script>
        window.addEventListener('load', function () {
            window.setTimeout(function () {
                // On iOS the dialog only opens from a user tap; the helper
                // shows a "Tap to Print" button there instead.
                if (window.TrafficPrint) { window.TrafficPrint.autoOrPrompt(); } else { window.print(); }
            }, 250);
        });
    </script>
    <?= $this->endSection() ?>
<?php endif; ?>
