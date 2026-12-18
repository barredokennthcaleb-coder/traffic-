<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?><?= esc($title ?? 'Official Receipt') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $orNumber = trim((string) ($next_orcr_number ?? ''));
    $activeSeries = $active_series ?? null;
?>
<style>
    .official-or-page {
        color-scheme: light;
        font-family: 'Times New Roman', Times, serif;
    }

    /* Keep the form's own widths so print (where Bootstrap's screen CSS drops
       out) does not let cell padding shift the table grid off the dividers. */
    .official-or-page,
    .official-or-page *,
    .official-or-page *::before,
    .official-or-page *::after {
        box-sizing: border-box;
    }

    .official-or-page .receipt-wrapper {
        width: 100%;
        max-width: 750px;
        margin: 0 auto;
        padding: 24px;
        background: #fff;
        color: #000;
        border: 1px solid #e9eef5;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, .08);
    }

    .official-or-page .receipt-container {
        position: relative;
        padding: 0;
        background: #fff;
        border: 2px solid #000;
    }

    .official-or-page .official-or-trace {
        padding: 6px 15px;
        border-top: 1px solid #000;
        font-size: 11px;
        color: #333;
        text-align: center;
        letter-spacing: .2px;
    }

    .official-or-page .receipt-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 15px;
        border-bottom: 2px solid #000;
    }

    .official-or-page .receipt-header img {
        width: 80px;
        height: 80px;
        object-fit: contain;
    }

    .official-or-page .header-text {
        flex-grow: 1;
        text-align: center;
    }

    .official-or-page .header-text h2 {
        margin: 0;
        color: #000;
        font-size: 26px;
        font-weight: bold;
        letter-spacing: 1px;
    }

    .official-or-page .header-text h3 {
        margin: 4px 0;
        color: #000;
        font-size: 20px;
        font-weight: bold;
    }

    .official-or-page .header-text p {
        margin: 0;
        color: #000;
        font-size: 16px;
    }

    .official-or-page .row-flex {
        display: flex;
        border-bottom: 2px solid #000;
    }

    .official-or-page .col-flex {
        padding: 10px;
        color: #000;
    }

    .official-or-page .border-right-black {
        border-right: 2px solid #000;
    }

    .official-or-page .table-container {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .official-or-page .table-container th,
    .official-or-page .table-container td {
        padding: 8px 12px;
        color: #000;
        border: 1px solid #000;
        vertical-align: middle;
    }

    .official-or-page .table-container th {
        border-top: 0;
        border-bottom: 2px solid #000;
        font-size: 14px;
        font-weight: normal;
        text-align: center;
    }

    .official-or-page .table-container td {
        height: 35px;
    }

    .official-or-page .col-nature {
        width: 50%;
        border-left: 0;
    }

    .official-or-page .col-account {
        width: 25%;
    }

    .official-or-page .col-amount {
        width: 25%;
        border-right: 0;
    }

    .official-or-page .or-amount-line {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 10px;
    }

    .official-or-page .or-peso {
        font-weight: normal;
    }

    .official-or-page .total-row,
    .official-or-page .total-row td {
        border-top: 2px solid #000 !important;
        font-weight: bold;
    }

    .official-or-page .amount-in-words {
        padding: 8px;
        color: #000;
        border-bottom: 2px solid #000;
    }

    .official-or-page .payment-type-bank {
        display: flex;
        border-bottom: 2px solid #000;
    }

    .official-or-page .payment-checkboxes {
        width: 35%;
        padding: 12px;
        color: #000;
        border-right: 2px solid #000;
    }

    .official-or-page .bank-details {
        display: flex;
        flex-direction: column;
        width: 65%;
    }

    .official-or-page .bank-header {
        display: flex;
        border-bottom: 2px solid #000;
    }

    .official-or-page .bank-header div {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 6px;
        color: #000;
        font-size: 14px;
        text-align: center;
    }

    .official-or-page .bank-header div:not(:last-child) {
        border-right: 2px solid #000;
    }

    .official-or-page .bank-inputs {
        display: flex;
        flex: 1;
        min-height: 30px;
    }

    .official-or-page .bank-inputs + .bank-inputs {
        border-top: 2px solid #000;
    }

    .official-or-page .bank-inputs div {
        flex: 1;
        border-right: 2px solid #000;
    }

    .official-or-page .bank-inputs div:last-child {
        border-right: 0;
    }

    .official-or-page .form-remarks {
        padding: 15px;
        color: #000;
    }

    .official-or-page .signature-section {
        padding: 20px;
        color: #000;
    }

    .official-or-page .receipt-static {
        display: inline-block;
        min-height: 24px;
        color: #000;
        border-bottom: 1px dashed #000;
    }

    .official-or-page .official-or-number {
        display: inline-block;
        min-width: 155px;
        min-height: 30px;
        padding: 0 6px;
        color: #dc2626;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 24px;
        font-weight: 700;
        line-height: 1.2;
        letter-spacing: 2px;
        text-align: center;
        overflow-wrap: anywhere;
        border-bottom: 1px dashed #000;
    }

    .official-or-page .official-or-check {
        display: inline-block;
        width: 14px;
        height: 14px;
        margin-right: 8px;
        vertical-align: -2px;
        border: 1px solid #000;
    }

    .official-or-page .official-or-remarks {
        min-height: 42px;
        border-bottom: 1px dashed #000;
    }

    .official-or-page .official-or-sig-line {
        height: 46px;
        border-bottom: 1px solid #000;
    }

    /* The OR is a paper form: keep its ink black even in dark mode. */
    .official-or-page .receipt-container,
    .official-or-page .receipt-container div,
    .official-or-page .receipt-container span,
    .official-or-page .receipt-container h2,
    .official-or-page .receipt-container h3,
    .official-or-page .receipt-container p,
    .official-or-page .receipt-container td,
    .official-or-page .receipt-container th {
        color: #000 !important;
        -webkit-text-fill-color: #000 !important;
    }

    .official-or-page .receipt-container .official-or-number {
        color: #dc2626 !important;
        -webkit-text-fill-color: #dc2626 !important;
    }

    @media (max-width: 768px) {
        .official-or-page .receipt-wrapper {
            padding: 12px;
            border-radius: 12px;
        }

        .official-or-page .receipt-header {
            flex-direction: column;
            gap: 10px;
        }

        .official-or-page .receipt-header img {
            width: 60px;
            height: 60px;
        }

        .official-or-page .header-text h2 { font-size: 20px; }
        .official-or-page .header-text h3 { font-size: 16px; }
        .official-or-page .row-flex { flex-direction: column; }
        .official-or-page .border-right-black {
            border-right: 0;
            border-bottom: 1px solid #000;
        }
        .official-or-page .payment-type-bank { flex-direction: column; }
        .official-or-page .payment-checkboxes {
            width: 100%;
            border-right: 0;
            border-bottom: 1px solid #000;
        }
        .official-or-page .bank-details { width: 100%; }
    }

    @media print {
        @page { size: A4 portrait; margin: 10mm; }

        .official-or-page {
            padding: 0 !important;
            background: #fff !important;
        }

        .official-or-page .container-fluid {
            padding: 0 !important;
        }

        .official-or-actions,
        .official-or-help,
        .official-or-page .cashier-tabs {
            display: none !important;
        }

        .official-or-page .receipt-wrapper {
            max-width: none;
            padding: 0;
            border: 0;
            border-radius: 0;
            box-shadow: none;
        }

        .official-or-page .receipt-container {
            border: 1.5px solid #000;
        }

        .official-or-page .receipt-container,
        .official-or-page .receipt-container * {
            background: #fff !important;
            box-shadow: none !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .official-or-page .receipt-container .official-or-number {
            color: #dc2626 !important;
            -webkit-text-fill-color: #dc2626 !important;
        }

        .official-or-page .table-container tr {
            break-inside: avoid;
        }
    }
</style>

<div class="official-or-page py-4">
    <div class="container-fluid">
        <?= $this->include('admin/penalties/_cashier_tabs') ?>

        <div class="official-or-actions d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="mb-0">Official Receipt</h4>
                <p class="text-muted small mb-0">Blank Accountable Form No. 51 original copy. The OR number is taken from the active series; a printed blank is valid only for the series and number on its trace line.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= base_url('cashier/series') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to OR
                </a>
                <button type="button" class="btn btn-success btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>Print Blank OR
                </button>
            </div>
        </div>

        <?php if ($orNumber === ''): ?>
            <div class="alert alert-warning official-or-help" role="alert">
                No active OR series. Add or reactivate one in OR so this form carries the next OR number.
            </div>
        <?php endif; ?>

        <div class="receipt-wrapper">
            <div class="receipt-container">
                <div class="receipt-header">
                    <img src="<?= base_url('img/pic-1.png') ?>" alt="City seal">
                    <div class="header-text">
                        <h2>OFFICIAL RECEIPT</h2>
                        <p>Republic of the Philippines</p>
                        <h3>OFFICE OF THE TREASURER</h3>
                        <p>City of Kabankalan</p>
                    </div>
                    <img src="<?= base_url('img/pic-1.png') ?>" alt="City seal">
                </div>

                <div class="row-flex">
                    <div class="col-flex border-right-black" style="width: 50%;">
                        <div style="font-size: 15px;">Accountable Form No. 51</div>
                        <div style="font-size: 15px;">Revised January, 1992</div>
                    </div>
                    <div class="col-flex" style="width: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; font-size: 20px;">
                        ORIGINAL
                    </div>
                </div>

                <div class="row-flex">
                    <div class="col-flex border-right-black" style="width: 50%; display: flex; align-items: flex-end;">
                        <div style="width: 60px;">DATE</div>
                        <span class="receipt-static" style="flex: 1; text-align: center; font-size: 18px;">&nbsp;</span>
                    </div>
                    <div class="col-flex" style="width: 50%; display: flex; align-items: center; justify-content: center;">
                        <span style="font-size: 20px; margin-right: 15px;">NO.</span>
                        <span class="official-or-number"><?= $orNumber !== '' ? esc($orNumber) : '&nbsp;' ?></span>
                    </div>
                </div>

                <div class="row-flex">
                    <div class="col-flex border-right-black" style="width: 75%; display: flex; align-items: flex-end;">
                        <div style="width: 70px;">PAYOR</div>
                        <span class="receipt-static" style="flex: 1; padding-left: 10px; font-size: 18px;">&nbsp;</span>
                    </div>
                    <div class="col-flex" style="width: 25%; text-align: center; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>FUND</div>
                        <span class="receipt-static" style="text-align: center; margin-top: 5px;">&nbsp;</span>
                    </div>
                </div>

                <table class="table-container">
                    <thead>
                        <tr>
                            <th class="col-nature">NATURE OF COLLECTION</th>
                            <th class="col-account">ACCOUNT<br>CODE</th>
                            <th class="col-amount">AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($i = 0; $i < 7; $i++): ?>
                            <tr>
                                <td class="col-nature"></td>
                                <td class="col-account"></td>
                                <td class="col-amount"><div class="or-amount-line"><span class="or-peso">&#8369;</span><span></span></div></td>
                            </tr>
                        <?php endfor; ?>
                        <tr class="total-row">
                            <td class="col-nature" style="text-align: center; letter-spacing: 5px;">T O T A L</td>
                            <td class="col-account"></td>
                            <td class="col-amount"><div class="or-amount-line"><span class="or-peso">&#8369;</span><span></span></div></td>
                        </tr>
                    </tbody>
                </table>

                <div class="amount-in-words">
                    <div style="font-size: 14px; margin-bottom: 5px;">AMOUNT IN WORDS</div>
                    <span class="receipt-static" style="display: block; min-height: 25px; padding-left: 10px; font-size: 16px; text-transform: uppercase;">&nbsp;</span>
                </div>

                <div class="payment-type-bank">
                    <div class="payment-checkboxes">
                        <div style="margin-bottom: 8px;"><span class="official-or-check"></span>Cash</div>
                        <div style="margin-bottom: 8px;"><span class="official-or-check"></span>Check</div>
                        <div><span class="official-or-check"></span>Money Order</div>
                    </div>
                    <div class="bank-details">
                        <div class="bank-header">
                            <div>DRAWEE<br>BANK</div>
                            <div>NUMBER</div>
                            <div>DATE</div>
                        </div>
                        <div class="bank-inputs"><div></div><div></div><div></div></div>
                        <div class="bank-inputs"><div></div><div></div><div></div></div>
                    </div>
                </div>

                <div class="form-remarks">
                    <div style="font-size: 14px; font-weight: bold; margin-bottom: 5px;">REMARKS / ADDITIONAL NOTES:</div>
                    <div class="official-or-remarks">&nbsp;</div>
                </div>

                <div class="signature-section">
                    <div style="font-size: 16px;">Received the amount stated above</div>
                    <div style="margin-top: 30px; padding-left: 50%;">
                        <div style="display: flex; align-items: flex-end;">
                            <div style="margin-right: 15px; font-size: 18px;">By:</div>
                            <div style="flex: 1; text-align: center;">
                                <div class="official-or-sig-line"></div>
                                <div style="margin-top: 5px; font-size: 14px; text-align: center;">COLLECTING OFFICER</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="padding: 15px; text-align: center; font-size: 14px; border-top: 2px solid #000;">
                    NOTE: Write the number and date of this receipt on the back of check or money order received.
                </div>

                <?php if ($orNumber !== '' && $activeSeries !== null): ?>
                    <div class="official-or-trace">
                        Series <?= ($activeSeries['letter'] ?? '') !== '' ? esc($activeSeries['letter']) . ' ' : '' ?>#<?= (int) ($activeSeries['id'] ?? 0) ?> ·
                        printed <?= esc(date('M d, Y H:i')) ?> ·
                        valid only for OR <?= esc($orNumber) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
