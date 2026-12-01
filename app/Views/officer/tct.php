<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Violation Details - Traffic System<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $isPrintMode  = service('request')->getGet('print') === '1';
    $fromViolations = service('request')->getGet('from') === 'violations';
    $fromViolators  = service('request')->getGet('from') === 'violators';
    $fromProfileId  = (int) service('request')->getGet('violator');
    $fromViolatorPage = service('request')->getGet('from') === 'violator-profile' && $fromProfileId > 0;
    $isAdmin = session()->get('role') === 'admin';

    // Keep the reader in the part of the app they came from.
    if ($fromViolators || ($isAdmin && ! $fromViolatorPage)) {
        $backUrl   = base_url('violators');
        $backLabel = 'Back to Violators';
    } elseif ($fromViolatorPage) {
        $backUrl   = base_url('officer/violator-profile/' . $fromProfileId);
        $backLabel = 'Back to Violator Profile';
    } else {
        $backUrl   = base_url('officer/violations');
        $backLabel = 'Back to Violations';
    }

    $printParams = ['print' => 1, 'format' => 'tct'];
    if ($fromViolators) {
        $printParams['from'] = 'violators';
    } elseif ($fromViolations) {
        $printParams['from'] = 'violations';
    } elseif ($fromViolatorPage) {
        $printParams['from'] = 'violator-profile';
        $printParams['violator'] = $fromProfileId;
    }
    $printUrl = base_url('officer/view/' . (int) ($violation['id'] ?? 0)) . '?' . http_build_query($printParams);

    $totalFine   = 0;
    $vList       = isset($all_violations) ? $all_violations : [$violation];
    $activeViolationNames = [];
    foreach ($vList as $v) {
        $totalFine += (float) ($v['penalty_amount'] ?? 0);
        $vName = $v['violation_type'] ?? $v['violation_name'] ?? '';
        if ($vName) {
            $activeViolationNames[] = strtolower(trim($vName));
        }
    }

    // The printed checklist, its name matching and the "Other Violations"
    // fallback all live in tct_helper.php, so the enforcer, print, admin and
    // driver layouts can never drift apart.
    $standardViolations = tct_standard_violations();
?>

<!-- Screen toolbar (hidden on print) -->
<div class="container-fluid py-3 no-print">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a href="<?= esc($backUrl) ?>" class="btn btn-outline-secondary btn-sm btn-back-electric">
            <i class="bi bi-arrow-left me-1"></i> <?= esc($backLabel) ?>
        </a>
        <div class="d-flex gap-2">
            <?php if (! empty($violation['violator_id'])): ?>
                <a href="<?= base_url('officer/violator-profile/' . (int) $violation['violator_id']) ?>"
                   class="btn btn-outline-dark btn-sm shadow-sm">
                    <i class="bi bi-person-vcard me-1"></i> Violator Profile
                </a>
            <?php endif; ?>
            <a href="<?= esc($printUrl) ?>" class="btn btn-primary btn-sm shadow-sm">
                <i class="bi bi-printer me-1"></i> Print Ticket
            </a>
        </div>
    </div>
</div>

<!-- TCT Official Document Wrapper -->
<div class="container-fluid pb-4">
    <div class="tct-official-card" id="tctCard">

        <!-- Header -->
        <div class="tct-header-area">
            <div class="tct-seal-box">
                <img src="<?= base_url('img/pic-1.png') ?>" alt="Kabankalan City Logo" class="tct-seal-img">
            </div>
            <div class="tct-header-text">
                <div class="tct-rep">Republic of the Philippines</div>
                <div class="tct-office">OFFICE OF THE CITY MAYOR</div>
                <div class="tct-city">Kabankalan City</div>
                <h1 class="tct-doc-title">TRAFFIC CITATION TICKET (TCT)</h1>
                <div class="tct-ord-no">C.O. # 2023-006</div>
            </div>
        </div>

        <!-- Section 1: Driver & Vehicle Info -->
        <div class="tct-doc-section">
            <!-- TO: and Driver's Name share one line, the way the printed ticket
                 stock has them, with the name parts lined up to their right. -->
            
            <div class="tct-row mb-2" style="display: flex; align-items: flex-start;">
                <span class="tct-bold-label me-3" style="white-space: nowrap; padding-top: 3px;">TO:</span>
                <span class="tct-bold-label me-2" style="white-space: nowrap; padding-top: 3px;">Driver's Name:</span>
                <div class="flex-1 d-flex flex-column" style="min-width: 0;">
                    <?php $tctName = tct_split_name($violation['first_name'] ?? null, $violation['middle_name'] ?? null, $violation['last_name'] ?? null, $violation['driver_name'] ?? null); ?>
                    <div class="d-flex w-100" style="min-width: 0; gap: 4px; align-items: flex-start;">
                        <div class="d-flex flex-column text-center" style="min-width: 0; flex: 1 1 auto;">
                            <span class="tct-field-underline d-block" style="min-width: 0;"><?= esc($tctName['first']) ?></span>
                            <span class="d-block" style="font-size: 0.72rem; font-style: italic; font-family: Arial, sans-serif; color: #64748b; margin-top: 2px;">(First)</span>
                        </div>
                        <div class="d-flex flex-column text-center" style="min-width: 0; flex: 1 1 auto;">
                            <span class="tct-field-underline d-block" style="min-width: 0;"><?= esc($tctName['middle']) ?></span>
                            <span class="d-block" style="font-size: 0.72rem; font-style: italic; font-family: Arial, sans-serif; color: #64748b; margin-top: 2px;">(Middle)</span>
                        </div>
                        <div class="d-flex flex-column text-center" style="min-width: 0; flex: 1 1 auto;">
                            <span class="tct-field-underline d-block" style="min-width: 0;"><?= esc($tctName['last']) ?></span>
                            <span class="d-block" style="font-size: 0.72rem; font-style: italic; font-family: Arial, sans-serif; color: #64748b; margin-top: 2px;">(Last)</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tct-row mb-2 align-items-end">
                <span class="tct-bold-label me-2">Address:</span>
                <span class="tct-field-underline flex-1"><?= esc($violation['address'] ?? '—') ?></span>
            </div>

            <div class="tct-row mb-2 align-items-end">
                <div class="d-flex flex-1 align-items-end me-3">
                    <span class="tct-bold-label me-1">DL/Permit No.</span>
                    <span class="tct-field-underline flex-1"><?= esc($violation['license_number'] ?? '—') ?></span>
                </div>
                <div class="d-flex flex-1 align-items-end me-3">
                    <span class="tct-bold-label me-1">Plate#</span>
                    <span class="tct-field-underline flex-1"><?= esc($violation['license_plate'] ?? '—') ?></span>
                </div>
                <div class="d-flex flex-1 align-items-end me-3">
                    <span class="tct-bold-label me-1">MTOP#</span>
                    <span class="tct-field-underline flex-1"><?= esc($violation['mtop_number'] ?? '—') ?></span>
                </div>
                <div class="d-flex flex-1 align-items-end">
                    <span class="tct-bold-label me-1">Vehicle</span>
                    <span class="tct-field-underline flex-1"><?= esc($violation['vehicle_type'] ?? '—') ?></span>
                </div>
            </div>

            <div class="tct-row align-items-end">
                <div class="d-flex flex-1 align-items-end me-3">
                    <span class="tct-bold-label me-1">Owner:</span>
                    <span class="tct-field-underline flex-1"><?= esc($violation['owner_name'] ?? $violation['driver_name'] ?? '—') ?></span>
                </div>
                <div class="d-flex flex-1 align-items-end">
                    <span class="tct-bold-label me-1">Address</span>
                    <span class="tct-field-underline flex-1"><?= esc(trim((string) ($violation['owner_address'] ?? '')) !== '' ? $violation['owner_address'] : ($violation['address'] ?? '—')) ?></span>
                </div>
            </div>
        </div>

        <!-- Section 2: Violations Checklist -->
        <div class="tct-doc-section">
            <div class="tct-sec-heading text-center">VIOLATIONS</div>
            <div class="tct-sec-notice text-center mb-3">
                You are hereby charged/cited for comitting the violations marked "x" hereunder:
            </div>

            <div class="tct-checklist-container">
                <?php foreach ($standardViolations as $std): 
                    $checked = tct_is_checked($std, $activeViolationNames);
                ?>
                    <div class="tct-check-item">
                        <div class="tct-box <?= $checked ? 'is-checked' : '' ?>">
                            <?= $checked ? 'X' : '' ?>
                        </div>
                        <span class="tct-item-text"><?= esc($std) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="tct-fine-total">
                <span class="tct-fine-total-label">Total Fine:</span>
                <span class="tct-fine-total-value">&#8369;<?= number_format($totalFine, 2) ?></span>
            </div>
        </div>

        <!-- Section 3: Place, Date & Legal Notice -->
        <div class="tct-doc-section">
            <div class="tct-row align-items-end mb-3">
                <div class="d-flex flex-1 align-items-end me-4">
                    <span class="tct-bold-label me-1">Place:</span>
                    <span class="tct-field-underline flex-1"><?= esc(trim((string) ($violation['location'] ?? '')) !== '' ? $violation['location'] : 'Kabankalan City') ?></span>
                </div>
                <div class="d-flex flex-1 align-items-end">
                    <span class="tct-bold-label me-1">Date &amp; Time</span>
                    <span class="tct-field-underline flex-1">
                        <?= isset($violation['violation_date']) ? date('M d, Y h:i A', strtotime($violation['violation_date'])) : date('M d, Y') ?>
                    </span>
                </div>
            </div>

            <div class="tct-legal-text">
                You are likewise directed to pay before the Office of the City Treasurer of Kabankalan City within three (3) days from the date of this citation and to secure clearance from the CTRAMO for disposition, Failure on your part to comply will constrain the Office to file the appropriate criminal action against you with the proper court.
            </div>
        </div>

        <!-- Section 4: Acknowledgment & Signatures -->
        <div class="tct-doc-section border-bottom-0 pb-0">
            <div class="tct-ack-heading mb-2">I HEREBY ACKNOWLEDGE RECEIPT OF THIS TCT.</div>

            <?php 
                $ackStr = strtolower($violation['acknowledgment'] ?? '');
                $isAdmitted = (strpos($ackStr, 'admitted') !== false);
                $isProtest  = (strpos($ackStr, 'protest') !== false);
            ?>
            <div class="d-flex gap-5 mb-4">
                <div class="d-flex align-items-center">
                    <div class="tct-box me-2 <?= $isAdmitted ? 'is-checked' : '' ?>">
                        <?= $isAdmitted ? 'X' : '' ?>
                    </div>
                    <span class="fw-semibold">Admitted</span>
                </div>
                <div class="d-flex align-items-center">
                    <div class="tct-box me-2 <?= $isProtest ? 'is-checked' : '' ?>">
                        <?= $isProtest ? 'X' : '' ?>
                    </div>
                    <span class="fw-semibold">Under Protest</span>
                </div>
            </div>

            <div class="tct-driver-signature-area text-center mb-4">
                <div class="tct-sig-wrapper mx-auto position-relative" style="width: 260px;">
                    <?php if (!empty($violation['driver_signature'])): ?>
                        <img src="<?= esc($violation['driver_signature']) ?>" alt="Driver Signature" style="max-height: 45px; position: absolute; bottom: 4px; left: 50%; transform: translateX(-50%);">
                    <?php endif; ?>
                    <div class="tct-sig-underline w-100"></div>
                </div>
                <div class="tct-sub-label mt-1">Signature of the Driver</div>
            </div>

            <div class="tct-officer-signature-area mb-3">
                <div class="tct-sub-label mb-1">Printed Name and Signature of Apprehending Officer.</div>
                <div class="tct-officer-box position-relative">
                    <?php if (!empty($violation['officer_signature'])): ?>
                        <img src="<?= esc($violation['officer_signature']) ?>" alt="Officer Signature" style="max-height: 48px; position: absolute; z-index: 1;">
                    <?php endif; ?>
                    <span class="officer-printed-name"><?= esc($violation['officer_name'] ?? 'OFFICER') ?></span>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="tct-footer-area d-flex justify-content-between align-items-center pt-2">
            <div class="tct-driver-copy-tag">Driver's Copy</div>
            <div class="tct-number-tag">
                TCT No. <?= format_tct_number_display($violation['ticket_id'] ?? null, (int) ($violation['id'] ?? 0), $violation['violation_date'] ?? null) ?>
            </div>
        </div>

    </div>
</div>

<!-- Styles -->
<style>
    /* Electric blue stays #0066ff on the printed-result screen: the toolbar
       actions neither shift shade on hover/focus nor pick up the role's
       electric blue --brand-primary. Only the shadow/lift gives feedback. */
    .no-print .btn-back-electric,
    .no-print .btn-back-electric:hover,
    .no-print .btn-back-electric:focus-visible,
    .no-print .btn-primary,
    .no-print .btn-primary:hover,
    .no-print .btn-primary:focus-visible {
        background: #0066ff !important;
        border-color: #0066ff !important;
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(0, 102, 255, 0.3);
    }

    .tct-official-card {
        max-width: 720px;
        margin: 0 auto;
        background: #fff;
        border: 2px solid #000;
        padding: 24px 32px;
        font-family: 'Times New Roman', Times, serif, Arial, sans-serif;
        color: #000;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }

    /* Header */
    .tct-header-area {
        position: relative;
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 20px;
        min-height: 90px;
    }
    .tct-seal-box {
        position: absolute;
        left: 0;
        top: 0;
        width: 75px;
        height: 75px;
    }
    .tct-seal-img {
        width: 75px !important;
        height: 75px !important;
        max-width: 75px !important;
        max-height: 75px !important;
        object-fit: contain;
        display: block;
    }
    .tct-header-text {
        text-align: center;
        line-height: 1.25;
    }
    .tct-rep {
        font-size: 1rem;
    }
    .tct-office {
        font-size: 1.15rem;
        font-weight: bold;
    }
    .tct-city {
        font-size: 1rem;
    }
    .tct-doc-title {
        font-size: 1.35rem;
        font-weight: 900;
        margin-top: 8px;
        margin-bottom: 2px;
        letter-spacing: 0.02em;
        font-family: Arial, sans-serif;
    }
    .tct-ord-no {
        font-size: 1.05rem;
        font-weight: bold;
    }

    /* Sections */
    .tct-doc-section {
        border-bottom: 1.5px solid #000;
        padding-bottom: 14px;
        margin-bottom: 14px;
    }
    .tct-row {
        display: flex;
        width: 100%;
    }
    .tct-bold-label {
        font-weight: bold;
        font-size: 0.95rem;
        white-space: nowrap;
        font-family: Arial, sans-serif;
    }
    .tct-sub-label {
        font-size: 0.82rem;
        font-style: italic;
        color: #333;
    }

    /* Inline fields */
    .tct-name-group {
        display: flex;
        justify-content: space-between;
        gap: 15px;
    }
    .tct-name-col {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        border-bottom: 1px solid #000;
    }
    .tct-field-val {
        font-size: 1rem;
        font-weight: bold;
        text-transform: uppercase;
        font-family: Arial, sans-serif;
        min-height: 1.2rem;
    }
    .tct-field-underline {
        border-bottom: 1px solid #000;
        padding-left: 8px;
        padding-right: 8px;
        font-size: 0.98rem;
        font-weight: bold;
        font-family: Arial, sans-serif;
        min-height: 1.25rem;
    }

    /* Violations Checklist */
    .tct-sec-heading {
        font-size: 1.1rem;
        font-weight: bold;
        letter-spacing: 0.05em;
        font-family: Arial, sans-serif;
    }
    .tct-sec-notice {
        font-size: 0.88rem;
        font-style: italic;
    }
    .tct-checklist-container {
        display: grid;
        grid-template-columns: 1fr;
        gap: 6px 12px;
    }
    .tct-check-item {
        display: flex;
        align-items: center;
        font-size: 0.92rem;
    }
    .tct-box {
        width: 18px;
        height: 18px;
        border: 1.5px solid #000;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 0.85rem;
        font-family: monospace;
        line-height: 1;
        margin-right: 10px;
        flex-shrink: 0;
        background: #fff;
    }
    .tct-box.is-checked {
        background: #000;
        color: #fff;
    }
    .tct-item-text {
        font-family: Arial, sans-serif;
        font-size: 0.92rem;
    }

    /* Fine total: the amount due for the offenses charged on this citation,
       set off from the checklist so it reads as the form's summary line. */
    .tct-fine-total {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px dashed #000;
        font-family: Arial, sans-serif;
    }
    .tct-fine-total-label {
        font-size: 0.95rem;
        font-weight: 700;
    }
    .tct-fine-total-value {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 96px;
        padding: 3px 8px;
        border: 1.5px solid #000;
        font-size: 1rem;
        font-weight: 800;
        line-height: 1.2;
    }

    /* Legal Notice */
    .tct-legal-text {
        font-size: 0.85rem;
        line-height: 1.35;
        text-align: justify;
        font-family: Times, 'Times New Roman', serif;
    }

    /* Signatures */
    .tct-ack-heading {
        font-weight: bold;
        font-size: 0.9rem;
        font-family: Arial, sans-serif;
    }
    .tct-sig-underline {
        width: 260px;
        border-bottom: 1.5px solid #000;
        height: 35px;
    }
    .tct-officer-box {
        border: 1.5px solid #000;
        height: 55px;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fafafa;
    }
    .officer-printed-name {
        font-weight: bold;
        font-size: 1.05rem;
        text-transform: uppercase;
        font-family: Arial, sans-serif;
        letter-spacing: 0.05em;
    }

    /* Footer */
    .tct-driver-copy-tag {
        font-weight: bold;
        font-size: 1rem;
        font-family: Arial, sans-serif;
    }
    .tct-number-tag {
        font-weight: bold;
        font-size: 1.15rem;
        font-family: Arial, sans-serif;
    }
    .tct-year-prefix {
        color: #000;
        font-weight: 700;
    }
    .tct-red-no {
        color: #dc3545;
        font-family: 'Courier New', monospace;
        font-size: 1.3rem;
        font-weight: 900;
        letter-spacing: 0.05em;
    }

    /* ── MOBILE: streamline the ticket into one readable column ──────────
       Screen only — the 58mm print layout below must never be restacked.
       On a phone the certificate-style side-by-side fields collapse into
       stacked label / value pairs with full-width underlines, so no value
       is squeezed into a two-letter stub or pushed off the card. */
    @media screen and (max-width: 768px) {
        .tct-official-card {
            padding: 16px 14px !important;
            border-width: 1.5px;
        }

        /* Toolbar: actions drop below the back button and share the width. */
        .no-print.container-fluid .d-flex.flex-wrap { gap: 0.5rem; }
        .no-print.container-fluid .d-flex.gap-2 { width: 100%; }
        .no-print.container-fluid .d-flex.gap-2 .btn { flex: 1 1 auto; }

        /* Letterhead: seal above the centred text, smaller type so the long
           title fits on a narrow screen without awkward wrapping. */
        .tct-header-area {
            flex-direction: column !important;
            gap: 8px;
            min-height: 0 !important;
            margin-bottom: 14px !important;
        }
        .tct-seal-box {
            position: static !important;
            width: 60px !important;
            height: 60px !important;
        }
        .tct-seal-img {
            width: 60px !important;
            height: 60px !important;
            max-width: 60px !important;
            max-height: 60px !important;
        }
        .tct-rep, .tct-city { font-size: 0.9rem; }
        .tct-office { font-size: 1rem; }
        .tct-doc-title { font-size: 1.1rem; letter-spacing: 0; margin-top: 4px !important; }
        .tct-ord-no { font-size: 0.95rem; }

        /* Tighter rhythm so the single column stays compact. */
        .tct-doc-section { padding-bottom: 10px !important; margin-bottom: 10px !important; }

        /* One field per line: label above its underline, underline full width. */
        .tct-official-card .tct-row {
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 8px;
        }
        .tct-official-card .tct-row > div {
            width: 100% !important;
            margin-right: 0 !important;
        }
        .tct-official-card .tct-row .d-flex {
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 2px;
            width: 100% !important;
            min-width: 0 !important;
        }
        .tct-official-card .tct-bold-label { white-space: normal !important; }
        .tct-field-underline { width: 100%; min-height: 1.35rem; }

        /* Driver's name: First / Middle / Last become three labelled rows,
           label first (column-reverse) and left-aligned like every field. */
        .tct-official-card .d-flex.w-100 {
            flex-direction: column !important;
            gap: 8px !important;
        }
        .tct-official-card .d-flex.w-100 .d-flex.flex-column {
            flex-direction: column-reverse !important;
            align-items: stretch !important;
            text-align: left !important;
        }

        /* Checklist & legal notice. */
        .tct-checklist-container { gap: 4px; }
        .tct-check-item, .tct-item-text { font-size: 0.9rem; }
        .tct-legal-text { text-align: left; }

        /* Acknowledgment + signatures: roomier tap targets, fluid underline. */
        .tct-official-card .d-flex.gap-5 { gap: 1.25rem !important; }
        .tct-official-card .tct-sig-wrapper {
            width: 100% !important;
            max-width: 100% !important;
        }
        .tct-sig-underline { width: 100% !important; }

        /* Footer: let the two tags wrap onto their own lines. */
        .tct-footer-area { flex-wrap: wrap; gap: 4px 12px; }
    }

    /* Print styling — exact 58mm thermal roll. The page is declared 58mm
       wide and the ticket is drawn at true size (zoom 1), so the print-out
       needs no A4 canvas and no printer-side squeezing. Its length follows
       the content, one field per line. */
    @media print {
        /* Keep the ticket shading on paper: the black "X" boxes that mark each
           charged violation are background paints, which browsers drop by
           default in print. */
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .no-print,
        .sidebar, .sidebar-toggle, .mobile-topbar,
        .mobile-sidebar-backdrop,
        .desktop-header, .breadcrumb, .btn,
        .alert, nav, header, footer,
        .container-fluid.py-3.no-print {
            display: none !important;
        }
        .main-content,
        .container-fluid {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            transform: none !important;
        }
        /* Plain A4 canvas: the print app owns the roll mapping, we only make
           sure nothing limits the canvas. The root font-size rescales every
           rem-based size of the ticket at once. */
        html, body {
            width: 100% !important;
            height: auto !important;
            font-size: 9px !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }
        .tct-official-card {
            width: 58mm !important;
            max-width: 58mm !important;
            margin: 0 auto !important;
            border: none !important;
            box-shadow: none !important;
            /* ~5mm side margins keep every line inside the printable band. */
            padding: 6px 20px 8px !important;
            /* True size on the 58mm roll — no A4 squeeze factor needed. */
            zoom: 1 !important;
            transform: none !important;
        }

        /* Letterhead: the seal sits in the top-left corner with the three
           letterhead lines centred beside it — the way the official ticket
           stock is printed. */
        .tct-header-area {
            display: block !important;
            position: relative;
            min-height: 0 !important;
            margin-bottom: 4px !important;
            text-align: center;
        }
        .tct-seal-box {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 34px !important;
            height: 34px !important;
            margin: 0 !important;
        }
        .tct-seal-img {
            width: 34px !important;
            height: 34px !important;
            max-width: 34px !important;
            max-height: 34px !important;
            margin: 0 !important;
        }
        /* The lines sharing the seal's row keep clear of it. */
        .tct-rep, .tct-office, .tct-city { margin-left: 9mm; }
        .tct-doc-title { font-size: 9.2px; margin: 3px 0 1px; }
        .tct-office { font-size: 9.5px; }

        /* 58mm of paper cannot hold side-by-side columns: give every field
           its own line so nothing is squeezed into a two-letter column. */
        .tct-row { display: block !important; }
        .tct-row > .d-flex {
            margin-right: 0 !important;
            margin-bottom: 3px !important;
        }

        /* Driver's name: stack First / Middle / Last, left-aligned. */
        .tct-official-card .d-flex.w-100 {
            flex-direction: column !important;
            align-items: stretch !important;
        }
        .tct-official-card .d-flex.w-100 .d-flex.flex-column {
            text-align: left !important;
        }
        .tct-official-card .d-flex.w-100 .d-block:not(.tct-field-underline) {
            font-size: 7px !important;
            color: #000 !important;
        }

        /* Sections: tighten the air around each block. */
        .tct-doc-section {
            padding-bottom: 3px;
            margin-bottom: 3px;
        }
        .tct-doc-section .mb-2 { margin-bottom: 3px !important; }
        .tct-doc-section .mb-3 { margin-bottom: 5px !important; }
        .tct-doc-section .mb-4 { margin-bottom: 6px !important; }
        .tct-sub-label { font-size: 7.5px; color: #000; }
        .tct-field-underline {
            font-size: 8.5px;
            min-height: 10px;
            padding-left: 3px;
            padding-right: 3px;
        }

        /* Violations checklist: box and text sized for the narrow paper. */
        .tct-sec-notice {
            font-size: 8px;
            margin-bottom: 4px !important;
        }
        .tct-checklist-container { gap: 2px 0; line-height: 1.2; }
        .tct-check-item,
        .tct-item-text { font-size: 8.5px; }
        .tct-check-item { align-items: flex-start; }
        .tct-box {
            width: 12px;
            height: 12px;
            font-size: 7px;
            margin-right: 4px;
            border-width: 1px;
        }
        .tct-fine-total {
            gap: 4px;
            margin-top: 4px;
            padding-top: 3px;
        }
        .tct-fine-total-label { font-size: 8.5px; }
        .tct-fine-total-value {
            min-width: 64px;
            padding: 1px 3px;
            border-width: 1px;
            font-size: 9px;
        }

        /* Legal notice: justified text leaves rivers this narrow; left-align. */
        .tct-legal-text {
            font-size: 8.5px;
            line-height: 1.25;
            text-align: left;
        }
        .tct-ack-heading { font-size: 9px; }

        /* Acknowledgment + signatures. */
        .tct-official-card .d-flex.gap-5 {
            gap: 14px !important;
            margin-bottom: 10px !important;
        }
        .tct-official-card .tct-sig-wrapper {
            width: 100% !important;
            max-width: 100% !important;
        }
        .tct-sig-underline {
            width: 100% !important;
            height: 24px;
        }
        .tct-officer-box { height: 36px; }
        .officer-printed-name { font-size: 9px; letter-spacing: 0.02em; }
        .tct-driver-signature-area { margin-bottom: 6px !important; }
        .tct-officer-signature-area { margin-bottom: 0 !important; }

        /* Footer: the two tags may wrap onto their own lines. */
        .tct-footer-area {
            flex-wrap: wrap;
            gap: 2px 8px;
            padding-top: 0 !important;
        }
        .tct-number-tag { font-size: 10px; }

        /* Readability pass: enlarge the type on the 58mm roll without changing
           the A4 pre-scale or the one-field-per-line geometry above. */
        html, body { font-size: 10px !important; }
        .tct-seal-box,
        .tct-seal-img {
            width: 36px !important;
            height: 36px !important;
            max-width: 36px !important;
            max-height: 36px !important;
        }
        .tct-doc-title { font-size: 10px !important; margin: 4px 0 2px !important; }
        .tct-office { font-size: 10.5px !important; }
        .tct-doc-section { padding-bottom: 4px !important; margin-bottom: 4px !important; }
        .tct-row > .d-flex { margin-bottom: 4px !important; }
        .tct-sub-label,
        .tct-official-card .d-flex.w-100 .d-block:not(.tct-field-underline) { font-size: 8px !important; }
        .tct-field-underline { font-size: 9.5px !important; min-height: 11px !important; }
        .tct-sec-notice { font-size: 9px !important; }
        .tct-checklist-container { line-height: 1.25 !important; }
        .tct-check-item,
        .tct-item-text { font-size: 10px !important; }
        .tct-box { width: 14px !important; height: 14px !important; font-size: 8px !important; }
        .tct-fine-total-label { font-size: 9.5px !important; }
        .tct-fine-total-value { font-size: 10px !important; min-width: 70px !important; }
        .tct-legal-text { font-size: 9.5px !important; line-height: 1.3 !important; }
        .tct-ack-heading { font-size: 10px !important; }
        .tct-officer-box { height: 40px !important; }
        .officer-printed-name { font-size: 10px !important; }
        .tct-number-tag { font-size: 11px !important; }

        /* The spool canvas the app squeezes onto the roll is A4-shaped; keep
           it flat (no margins) so the geometry above stays predictable. */
        @page {
            size: 58mm 297mm;
            margin: 0;
        }
        html, body { width: 58mm !important; margin: 0 auto !important; }
        .tct-official-card { zoom: 1 !important; }
    }

</style>

<?php if ($isPrintMode): ?>
<script>
    window.addEventListener('load', function () {
        // On touch devices the print sheet only opens from a tap; the helper
        // shows a "Tap to Print" button and returns the reader afterwards.
        if (window.TrafficPrint) {
            window.TrafficPrint.autoOrPrompt({ backUrl: <?= json_encode($backUrl) ?> });
        } else {
            window.print();
        }
    });
</script>
<?php endif; ?>

<?= $this->endSection() ?>
