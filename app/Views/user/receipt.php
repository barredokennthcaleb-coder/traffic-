<?php
// One receipt line per violation; a legacy single-row ticket still prints once.
$receiptLines = $infractions ?? [];

if ($receiptLines === []) {
    $receiptLines = [[
        'violation_type' => $violation['violation_type'] ?? '',
        'penalty_amount' => $violation['penalty_amount'] ?? 0,
        'ticket_id'      => $violation['ticket_id'] ?? '',
    ]];
}

$receiptTotal = array_sum(array_map(
    static fn($line) => (float) $line['penalty_amount'],
    $receiptLines
));
$blankRows = max(0, 8 - count($receiptLines));

// Mark the payment method that was actually used on the official receipt.
$paymentMethod = strtolower(trim((string) ($violation['payment_method'] ?? '')));
$isCash        = $paymentMethod === 'cash';
$isCheck       = in_array($paymentMethod, ['check', 'cheque'], true);
$isMoneyOrder  = in_array($paymentMethod, ['money order', 'money_order', 'moneyorder'], true);

// Try to format number to words, fallback if extension is not loaded
$amountWords = '';
try {
    if(class_exists('NumberFormatter')) {
        $f = new NumberFormatter("en", NumberFormatter::SPELLOUT);
        $amountWords = ucwords($f->format($receiptTotal)) . ' Pesos';
    } else {
        $amountWords = ''; // Fallback
    }
} catch (\Exception $e) {
    $amountWords = '';
}
?>
<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Official Receipt<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
    .receipt-wrapper {
        font-family: 'Times New Roman', Times, serif;
        width: 100%;
        max-width: 750px;
        margin: 0 auto;
        background: #fff;
        color: #000;
        padding: 20px;
    }
    .receipt-container {
        border: 2px solid #000;
        padding: 0;
        background: #fff;
    }
    .receipt-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        border-bottom: 2px solid #000;
    }
    .receipt-header img {
        width: 80px;
        height: 80px;
        object-fit: contain;
    }
    .header-text {
        text-align: center;
        flex-grow: 1;
    }
    .header-text h2 {
        font-size: 26px;
        font-weight: bold;
        margin: 0;
        letter-spacing: 1px;
    }
    .header-text h3 {
        font-size: 20px;
        font-weight: bold;
        margin: 4px 0;
    }
    .header-text p {
        margin: 0;
        font-size: 16px;
    }
    .row-flex {
        display: flex;
        border-bottom: 2px solid #000;
    }
    .col-flex {
        padding: 10px;
    }
    .border-right-black {
        border-right: 2px solid #000;
    }
    
    .table-container {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .table-container th, .table-container td {
        border: 1px solid #000;
        padding: 8px 12px;
        line-height: 1.25;
        vertical-align: middle;
    }
    .table-container th {
        border-top: 0;
        border-bottom: 2px solid #000;
        font-weight: normal;
        font-size: 14px;
        text-align: center;
    }
    .col-nature { width: 50%; border-left: 0; }
    .col-account { width: 25%; text-align: center; }
    .col-amount { width: 25%; border-right: 0; text-align: right; }
    
    .table-container tr {
        height: 35px;
    }
    .table-container td {
        height: 35px; /* Empty rows */
    }
    /* Keep empty rows from collapsing when Chrome prints the table. */
    .table-container td:empty::after {
        content: "\00a0";
    }
    
    .total-row {
        border-top: 2px solid #000 !important;
        font-weight: bold;
    }
    .total-row td {
        border-top: 2px solid #000 !important;
    }
    .amount-in-words {
        padding: 8px;
        border-bottom: 2px solid #000;
    }
    .payment-type-bank {
        display: flex;
        border-bottom: 2px solid #000;
    }
    .payment-checkboxes {
        width: 35%;
        padding: 12px;
        border-right: 2px solid #000;
    }
    .bank-details {
        width: 65%;
        display: flex;
        flex-direction: column;
    }
    .bank-header {
        display: flex;
        border-bottom: 1px solid #000;
    }
    .bank-header div {
        flex: 1;
        text-align: center;
        padding: 6px;
        font-size: 14px;
    }
    .bank-header div:not(:last-child) {
        border-right: 1px solid #000;
    }
    .bank-inputs {
        display: flex;
        flex: 1;
        min-height: 30px;
    }
    .bank-inputs div {
        flex: 1;
        border-right: 1px solid #000;
    }
    .bank-inputs div:last-child {
        border-right: 0;
    }
    
    .signature-section {
        padding: 20px;
    }
    
    @media print {
        body { background: #fff !important; }
        .no-print { display: none !important; }
        .main-content {
            margin-left: 0 !important;
            padding: 0 !important;
            width: 100% !important;
        }
        .sidebar, .navbar { display: none !important; }
        .receipt-container {
            border: 2px solid #000 !important;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        /* Print engines drop collapsed borders and shrink empty rows unless
           every cell owns its border and has a line box. */
        .table-container {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .table-container tr {
            break-inside: avoid;
            page-break-inside: avoid;
            height: 35px !important;
        }
        .table-container th,
        .table-container td {
            border: 1px solid #000 !important;
            height: 35px !important;
            line-height: 1.25;
        }
    }

    /* ── OFFICIAL RECEIPT: ALWAYS PAPER WHITE ───────────────────────
       The OR is a printed government form. It stays clean white in
       Light, Dark and Auto themes (and under browser forced-dark),
       while the surrounding app shell keeps its own theme. */
    .receipt-wrapper {
        color-scheme: light !important;
        background: #ffffff !important;
    }
    .receipt-wrapper,
    .receipt-container,
    .receipt-container > div,
    .receipt-container table,
    .receipt-container table tbody,
    .receipt-container table tr,
    .receipt-container table td,
    .receipt-container table th {
        background-color: #ffffff !important;
        background-image: none !important;
        box-shadow: none !important;
        border-color: #000000 !important;
    }
    .receipt-wrapper,
    .receipt-wrapper div,
    .receipt-wrapper span,
    .receipt-wrapper h2,
    .receipt-wrapper h3,
    .receipt-wrapper p,
    .receipt-wrapper td,
    .receipt-wrapper th {
        color: #000000 !important;
        -webkit-text-fill-color: #000000 !important;
        text-shadow: none !important;
    }
    /* The receipt number is the only red figure on the form. */
    .receipt-wrapper .or-number {
        color: #dc2626 !important;
        -webkit-text-fill-color: #dc2626 !important;
    }
    /* Clean tick boxes for the selected mode of payment. */
    .or-payment-box {
        display: inline-block;
        width: 18px;
        height: 18px;
        border: 1px solid #000000;
        margin-right: 8px;
        vertical-align: middle;
        text-align: center;
        line-height: 17px;
        font-weight: bold;
        background: #ffffff;
    }
    @media print {
        .receipt-wrapper,
        .receipt-wrapper * {
            background: #ffffff !important;
            background-image: none !important;
            box-shadow: none !important;
            color: #000000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .receipt-wrapper .or-number {
            color: #dc2626 !important;
        }
    }
</style>

<div class="container-fluid py-4 no-print">
    <div class="d-flex justify-content-between mb-3 flex-wrap gap-2" style="max-width: 750px; margin: 0 auto;">
        <a href="<?= !empty($is_admin_receipt) ? base_url('penalties/history') : base_url('user/dashboard') ?>" class="btn btn-secondary btn-back-electric"><?= !empty($is_admin_receipt) ? 'Back to Payment History' : 'Back to Dashboard' ?></a>
        <div class="d-flex flex-wrap gap-2">
            <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> Print Official Receipt</button>
            <?php if (!empty($is_admin_receipt) && !empty($payment_receipt['paid_at']) && empty($payment_receipt['wet_signed_image'])): ?>
                <a href="#wetProofCard" class="btn btn-warning"><i class="bi bi-camera"></i> Upload Wet-signed OR</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="receipt-wrapper">
    <div class="receipt-container">
        <!-- Header -->
        <div class="receipt-header">
            <img src="<?= base_url('img/pic-1.png') ?>" alt="Logo">
            <div class="header-text">
                <h2>OFFICIAL RECEIPT</h2>
                <p>Republic of the Philippines</p>
                <h3>OFFICE OF THE TREASURER</h3>
                <p>City of Kabankalan</p>
            </div>
            <img src="<?= base_url('img/pic-1.png') ?>" alt="Logo">
        </div>

        <!-- Form Info -->
        <div class="row-flex">
            <div class="col-flex border-right-black" style="width: 50%;">
                <div style="font-size: 15px;">Accountable Form No. 51</div>
                <div style="font-size: 15px;">Revised January, 1992</div>
            </div>
            <div class="col-flex" style="width: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; font-size: 20px;">
                ORIGINAL
            </div>
        </div>

        <!-- Date & No -->
        <div class="row-flex">
            <div class="col-flex border-right-black" style="width: 50%; display: flex; align-items: flex-end;">
                <div style="width: 60px;">DATE</div>
                <div style="flex: 1; text-align: center; border-bottom: 1px solid #000; font-size: 18px;">
                    <?= date('M d, Y', strtotime($violation['paid_date'])) ?>
                </div>
            </div>
            <div class="col-flex" style="width: 50%; display: flex; align-items: center; justify-content: center;">
                <span style="font-size: 20px; margin-right: 15px;">NO.</span>
                <span class="or-number" style="color: red; font-size: 28px; font-weight: bold; letter-spacing: 2px; font-family: monospace;">
                    <?= esc($violation['receipt_number']) ?>
                </span>
            </div>
        </div>

        <!-- Payor -->
        <div class="row-flex">
            <div class="col-flex border-right-black" style="width: 75%; display: flex; align-items: flex-end;">
                <div style="width: 70px;">PAYOR</div>
                <div style="flex: 1; border-bottom: 1px solid #000; padding-left: 10px; font-size: 18px; text-transform: uppercase;">
                    <?= esc($violation['driver_name']) ?>
                </div>
            </div>
            <div class="col-flex" style="width: 25%; text-align: center; display: flex; flex-direction: column; justify-content: space-between;">
                <div>FUND</div>
                <div style="border-top: 1px solid #000; margin-top: 10px;"></div>
            </div>
        </div>

        <!-- Table -->
        <table class="table-container">
            <thead>
                <tr>
                    <th class="col-nature">NATURE OF COLLECTION</th>
                    <th class="col-account">ACCOUNT<br>CODE</th>
                    <th class="col-amount">AMOUNT</th>
                </tr>
            </thead>
            <tbody>
                <?php $lastTicketId = null; ?>
                <?php foreach ($receiptLines as $line): ?>
                <?php
                    $lineTicketId = trim((string) ($line['ticket_id'] ?? $violation['ticket_id'] ?? ''));
                    $showTicket   = $lineTicketId !== $lastTicketId;
                ?>
                <tr>
                    <td class="col-nature">
                        <?= esc($line['violation_type']) ?><?= $showTicket && $lineTicketId !== '' ? ' - Ticket #' . esc($lineTicketId) : '' ?>
                    </td>
                    <td class="col-account"></td>
                    <td class="col-amount"><?= number_format((float) $line['penalty_amount'], 2) ?></td>
                </tr>
                <?php $lastTicketId = $lineTicketId; ?>
                <?php endforeach; ?>
                <?php for($i=0; $i<$blankRows; $i++): ?>
                <tr>
                    <td class="col-nature"></td>
                    <td class="col-account"></td>
                    <td class="col-amount"></td>
                </tr>
                <?php endfor; ?>
                <tr class="total-row">
                    <td class="col-nature" style="letter-spacing: 5px; text-align: center;">T O T A L</td>
                    <td class="col-account"></td>
                    <td class="col-amount" style="position: relative;">
                        <span style="position: absolute; left: 12px; font-weight: normal;">₱</span>
                        <?= number_format($receiptTotal, 2) ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Amount in Words -->
        <div class="amount-in-words">
            <div style="font-size: 14px; margin-bottom: 5px;">AMOUNT IN WORDS</div>
            <div style="border-bottom: 1px solid #000; min-height: 25px; padding-left: 10px; text-transform: uppercase; font-size: 16px;">
                <?= $amountWords ?>
            </div>
        </div>

        <!-- Bank Details Section -->
        <div class="payment-type-bank">
            <div class="payment-checkboxes">
                <div style="margin-bottom: 8px;">
                    <span class="or-payment-box"><?= $isCash ? '✓' : '' ?></span> Cash
                </div>
                <div style="margin-bottom: 8px;">
                    <span class="or-payment-box"><?= $isCheck ? '✓' : '' ?></span> Check
                </div>
                <div>
                    <span class="or-payment-box"><?= $isMoneyOrder ? '✓' : '' ?></span> Money Order
                </div>
            </div>
            <div class="bank-details">
                <div class="bank-header">
                    <div>DRAWEE<br>BANK</div>
                    <div>NUMBER</div>
                    <div>DATE</div>
                </div>
                <div class="bank-inputs">
                    <div></div>
                    <div></div>
                    <div></div>
                </div>
                <div class="bank-inputs" style="border-top: 1px solid #000;">
                    <div></div>
                    <div></div>
                    <div></div>
                </div>
            </div>
        </div>

        <!-- Signature -->
        <div class="signature-section">
            <div style="font-size: 16px;">Received the amount stated above</div>
            <div style="margin-top: 30px; padding-left: 50%;">
                <div style="display:flex; align-items: flex-end;">
                    <div style="margin-right: 15px; font-size: 18px;">By:</div>
                    <div style="flex:1; text-align: center;">
                        <div style="border-bottom: 1px solid #000; min-height: 45px; display: flex; align-items: flex-end; justify-content: center;">
                            <?php if (!empty($violation['collecting_officer_signature'])): ?>
                                <img src="<?= esc($violation['collecting_officer_signature']) ?>" alt="Collecting Officer Signature" style="max-height: 52px; max-width: 100%; object-fit: contain;">
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($violation['collecting_officer_name'])): ?>
                            <div style="font-size: 15px; margin-top: 4px;"><?= esc($violation['collecting_officer_name']) ?></div>
                        <?php endif; ?>
                        <div style="text-align: center; font-size: 14px; margin-top: 5px;">COLLECTING OFFICER</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer Note -->
        <div style="padding: 15px; font-size: 14px; border-top: 2px solid #000; text-align: center;">
            NOTE: Write the number and date of this receipt on the back of check or money order received.
        </div>
    </div>
</div>

<?php if (!empty($is_admin_receipt) && !empty($payment_receipt['paid_at'])): ?>
<div class="container-fluid pb-4 no-print" style="max-width: 750px; margin: 0 auto;">
    <div class="card border-0 shadow-sm" id="wetProofCard">
        <div class="card-body">
            <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
                <div>
                    <h5 class="mb-1"><i class="bi bi-camera text-primary me-2"></i>Wet-signed OR</h5>
                    <p class="text-muted mb-0">
                        Print the OR, sign the hardcopy by hand, then upload a clear photo or scan.
                    </p>
                </div>
                <?php if (!empty($payment_receipt['wet_signed_image'])): ?>
                    <span class="badge bg-success fs-6"><i class="bi bi-check2-circle me-1"></i>Uploaded</span>
                <?php else: ?>
                    <span class="badge bg-danger fs-6"><i class="bi bi-exclamation-circle me-1"></i>Required</span>
                <?php endif; ?>
            </div>

            <?php if (!empty($just_recorded) && empty($payment_receipt['wet_signed_image'])): ?>
                <div class="alert alert-warning mt-3 mb-3">
                    <i class="bi bi-info-circle me-1"></i>
                    Payment recorded. The print dialog should already be open. After signing the paper OR, upload its photo/scan below.
                </div>
            <?php endif; ?>

            <?php if (!empty($payment_receipt['wet_signed_image'])): ?>
                <div class="mt-3">
                    <div class="small text-muted mb-2">
                        Uploaded <?= !empty($payment_receipt['wet_signed_at']) ? esc(date('M d, Y h:i A', strtotime($payment_receipt['wet_signed_at']))) : '' ?>
                    </div>
                    <img src="<?= esc($payment_receipt['wet_signed_image'], 'attr') ?>"
                         alt="Wet-signed Official Receipt"
                         style="max-width: 100%; max-height: 360px; border: 1px solid #e2e8f0; border-radius: 10px;">
                    <details class="mt-3">
                        <summary class="small text-primary" style="cursor: pointer;">Replace this photo</summary>
                        <form action="<?= base_url('penalties/wet-signatures/upload/' . (int) $payment_receipt['receipt_no']) ?>"
                              method="post" enctype="multipart/form-data" class="mt-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="return_to" value="<?= esc('penalties/receipt/' . rawurlencode((string) ($violation['ticket_id'] ?? '')), 'attr') ?>">
                            <div class="input-group">
                                <input type="file" name="wet_signed_image"
                                       class="form-control" accept="image/jpeg,image/png,image/webp" required>
                                <button type="submit" class="btn btn-outline-primary">Replace</button>
                            </div>
                            <div class="form-text">JPG, PNG, or WebP. Maximum 6 MB.</div>
                        </form>
                    </details>
                </div>
            <?php else: ?>
                <form action="<?= base_url('penalties/wet-signatures/upload/' . (int) $payment_receipt['receipt_no']) ?>"
                      method="post" enctype="multipart/form-data" class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_to" value="<?= esc('penalties/receipt/' . rawurlencode((string) ($violation['ticket_id'] ?? '')), 'attr') ?>">
                    <label for="wetSignedImage" class="form-label fw-semibold">Photo or scan of the signed OR</label>
                    <input type="file" id="wetSignedImage" name="wet_signed_image"
                           class="form-control" accept="image/jpeg,image/png,image/webp" required>
                    <div class="form-text">JPG, PNG, or WebP. Maximum 6 MB.</div>
                    <button type="submit" class="btn btn-primary mt-3">
                        <i class="bi bi-upload me-1"></i> Upload Wet-signed OR
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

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
