<?php
/**
 * The shared paper standard for every printable report.
 *
 * Loaded last, after the view's own styles, so it can settle the differences
 * between the five report screens: one letterhead scale, one control band, one
 * sign-off, one page footer with the report number and "Page X of Y".
 *
 * Expected:
 *   $reportDoc array from report_document_context()
 */
$doc = $reportDoc;

$footerTitles = [
    'revenue'         => 'Traffic Citation and Revenue Report',
    'violations'      => 'Traffic Violations Summary Report',
    'violator'        => 'Violator Apprehension and Sanction Report',
    'violator_period' => 'Apprehension and Sanction Report',
    'violator_year'   => 'Annual Apprehension and Sanction Report',
];

$footerTitle = $footerTitles[$doc['family']] ?? 'Official Report';
$footerLeft  = report_css_content('CTRAMO · ' . $footerTitle);
$footerRef   = report_css_content('Report No. ' . $doc['reference']);

// Running header: the same page title the browser would print, but placed in
// the top-right margin instead of centred above the letterhead. With the
// browser's own headers switched off, this is the only line above the report.
$runningTitle = trim((string) ($title ?? ''));
if ($runningTitle === '') {
    $runningTitle = ucwords(mb_strtolower($doc['title']));
}
$headerRight = report_css_content($runningTitle . ' - Traffic System');
?>
<style>
/* ═══ Shared report document standard — screen ══════════════════════ */
.report-document-card .rep-province {
    font-size: 0.9rem;
    letter-spacing: 0.02em;
}
/* One letterhead voice across all five reports: the Republic line is always
   set in capitals, whatever a view's own screen styles used to do. */
.report-document-card .rep-sub {
    text-transform: uppercase !important;
    letter-spacing: 0.08em !important;
}

/* The seal sits inside the left margin, so the letterhead keeps a matching
   right margin and its lines wrap instead of running under the seal. */
.report-document-card .report-header {
    position: relative;
    padding-left: 84px;
    padding-right: 84px;
}
.report-document-card .report-header-seal {
    left: 0;
    top: 0;
}
.report-document-card .report-header-title {
    max-width: 100%;
}
.report-document-card .rep-main-title {
    text-decoration: underline;
    text-underline-offset: 3px;
    text-decoration-thickness: 1.5px;
}
.rep-period-sep { padding: 0 3px; }

/* Document control: report number, covered period, generation date. */
.report-control-band {
    display: grid;
    grid-template-columns: 1.05fr 1.35fr 1.1fr;
    margin: 0 0 12px;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    background: #f8fafc;
    overflow: hidden;
    font-family: Arial, Helvetica, sans-serif;
}
.report-control-band .rcb-cell {
    min-width: 0;
    padding: 7px 11px;
    border-right: 1px solid #dbe3ee;
}
.report-control-band .rcb-cell:last-child { border-right: 0; }
.rcb-label {
    display: block;
    font-size: 0.6rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #64748b;
}
.rcb-value {
    display: block;
    margin-top: 1px;
    font-size: 0.78rem;
    font-weight: 700;
    color: #0f172a;
    overflow-wrap: break-word;
}

/* The filter/type/paper strip under the control band. */
.report-meta-bar--official {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 5px 18px;
    align-items: start;
}
.report-meta-bar--official .rmb-item { min-width: 0; }
.report-meta-bar--official .rmb-item--wide { grid-column: 1 / -1; }
.rmb-label {
    display: block;
    font-size: 0.58rem;
    font-weight: 800;
    letter-spacing: 0.07em;
    text-transform: uppercase;
    color: #64748b;
}
.rmb-value {
    display: block;
    font-size: 0.76rem;
    font-weight: 600;
    color: #0f172a;
    overflow-wrap: break-word;
}

/* Legend under the detailed citation table: TCT, OR and DL are office
   shorthand, so the sheet spells them out once instead of in every heading. */
.report-table-legend {
    margin: 6px 0 0;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 0.7rem;
    line-height: 1.45;
    color: #475569;
}
.report-table-legend strong {
    color: #0f172a;
    font-weight: 800;
}

/* Office print setup note: screen guidance only, never printed. */
.rpt-print-hint {
    font-size: 0.72rem;
    line-height: 1.45;
    color: #64748b;
}
.rpt-print-hint strong {
    color: #334155;
    font-weight: 700;
}

/* Sign-off: the same two blocks, captions and date lines on every report. */
.report-sign-block .sig-container {
    position: relative;
    width: 70mm;
    max-width: 100%;
    min-height: 28mm;
    margin: 0 auto;
    text-align: center;
}
.report-sign-block .sig-line {
    width: 60mm;
    margin: 50px auto 6px;
    border-bottom: 1.5px solid #000;
}
.report-sign-block .sig-caption {
    font-size: 0.88rem;
    font-weight: 700;
    line-height: 1.3;
}
.report-sign-block .sig-role {
    font-size: 0.78rem;
    line-height: 1.35;
    color: #475569;
}
.report-sign-block .sig-date {
    margin-top: 10px;
    font-size: 0.74rem;
    line-height: 1.35;
    color: #475569;
}
.report-sign-block .sig-date-input {
    width: 34mm;
    padding: 0 2px;
    border: 0;
    border-bottom: 1px solid #000;
    background: transparent;
    color: inherit;
    font: inherit;
    text-align: center;
}
.report-sign-block .sig-date-input:focus {
    outline: 2px solid rgba(37, 99, 235, .35);
    outline-offset: 1px;
    border-radius: 2px;
}
.report-sign-block .report-sig-img {
    position: absolute;
    top: 0;
    bottom: auto !important;
    left: 50%;
    max-height: 48px;
    transform: translateX(-50%);
    z-index: 2;
}

@media screen and (max-width: 767px) {
    .report-document-card .report-header {
        padding-left: 0;
        padding-right: 0;
    }
    .report-control-band { grid-template-columns: 1fr; }
    .report-control-band .rcb-cell {
        border-right: 0;
        border-bottom: 1px solid #dbe3ee;
    }
    .report-control-band .rcb-cell:last-child { border-bottom: 0; }
    .report-meta-bar--official { grid-template-columns: 1fr; }
    .report-meta-bar--official .rmb-item--wide { grid-column: auto; }
    .report-sign-block .sig-container {
        width: 100%;
        min-height: 24mm;
    }
    .report-sign-block .sig-line {
        width: 200px;
        margin-top: 40px;
    }
}

/* ═══ Paper ═════════════════════════════════════════════════════════
   The page rule lives here, last, so it settles the paper size for every
   report family. The bottom margin holds the running footer below. */
@page {
    size: <?= $doc['paper']['css'] ?>;
    margin: 16mm 12mm 16mm;

    @top-right {
        content: "<?= $headerRight ?>";
        font-family: Arial, Helvetica, sans-serif;
        font-size: 7pt;
        color: #000;
        vertical-align: bottom;
        padding-bottom: 2mm;
    }
    @bottom-left {
        content: "<?= $footerLeft ?>";
        font-family: Arial, Helvetica, sans-serif;
        font-size: 7pt;
        color: #000;
        vertical-align: top;
        padding-top: 3mm;
    }
    @bottom-center {
        content: "<?= $footerRef ?>";
        font-family: Arial, Helvetica, sans-serif;
        font-size: 7pt;
        font-weight: 700;
        color: #000;
        vertical-align: top;
        padding-top: 3mm;
    }
    @bottom-right {
        content: "Page " counter(page) " of " counter(pages);
        font-family: Arial, Helvetica, sans-serif;
        font-size: 7pt;
        font-weight: 700;
        color: #000;
        vertical-align: top;
        padding-top: 3mm;
    }
}

@media print {
    /* ── Page canvas ───────────────────────────────────────────────────
       The app shell paints a light background and a "Skip to content"
       link. On paper both must go: the link was a flex item that pushed
       the whole report ~95px right and clipped its right edge, and the
       grey canvas printed on any page the document did not fill. */

    /* The install/update prompt is a fixed screen overlay. Chrome repeats a
       fixed element on every printed sheet, where it covered the bottom of
       the charts and the last table rows. It is screen furniture, never part
       of the official copy. */
    .pwa-notice-stack,
    .pwa-install-banner,
    .pwa-dialog,
    .pwa-banner {
        display: none !important;
    }

    html,
    body,
    .main-content,
    .main-content > .container-fluid,
    .report-document-card {
        background: #fff !important;
    }
    .main-content {
        margin-left: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
        transition: none !important;
    }
    .skip-link { display: none !important; }

    /* The page margin is the document margin. An outer box fragmented
       across sheets and left a stray border on an almost-empty page. */
    .report-document-card.report-document-card {
        border: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        box-shadow: none !important;
    }

    /* ── Letterhead ───────────────────────────────────────────────────
       One centred block: the seal stays in the left margin, and every line
       of the letterhead is centred in the remaining width so the top of the
       sheet reads as one balanced unit. A double rule closes the block. */
    .report-document-card .report-header {
        min-height: 0 !important;
        padding: 0 82px 6px !important;
        margin-bottom: 5mm !important;
        border-bottom: 3px double #000 !important;
        text-align: center !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .report-document-card .report-header-seal {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
    }
    .report-document-card .report-seal-img {
        width: 80px !important;
        height: 80px !important;
    }
    .report-document-card .report-header-title {
        max-width: 100% !important;
        text-align: center !important;
    }
    .report-document-card .rep-sub,
    .report-document-card .rep-province,
    .report-document-card .rep-city {
        font-size: 9.5pt !important;
        line-height: 1.3 !important;
        text-align: center !important;
        color: #000 !important;
    }
    .report-document-card .rep-office {
        font-size: 11pt !important;
        font-weight: 700 !important;
        line-height: 1.3 !important;
        text-align: center !important;
        color: #000 !important;
    }
    .report-document-card .rep-dept {
        font-size: 9.5pt !important;
        font-weight: 700 !important;
        line-height: 1.35 !important;
        margin-top: 1.2mm !important;
        text-align: center !important;
        color: #000 !important;
    }
    .report-document-card .rep-main-title {
        font-size: 14pt !important;
        font-weight: 900 !important;
        line-height: 1.3 !important;
        margin: 3.5mm 0 1.5mm !important;
        color: #000 !important;
        text-align: center !important;
        text-decoration: underline !important;
        text-underline-offset: 2px !important;
    }
    .report-document-card .rep-period {
        font-size: 9.5pt !important;
        font-style: normal !important;
        line-height: 1.35 !important;
        text-align: center !important;
        color: #000 !important;
    }

    /* ── Document control band ──────────────────────────────────────── */
    .report-control-band {
        display: grid !important;
        grid-template-columns: 1.05fr 1.35fr 1.1fr !important;
        margin: 0 0 3mm !important;
        border: 1px solid #000 !important;
        border-radius: 0 !important;
        background: #fff !important;
        font-family: Arial, Helvetica, sans-serif !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .report-control-band .rcb-cell {
        padding: 1.4mm 2.2mm !important;
        border-right: 1px solid #000 !important;
    }
    .report-control-band .rcb-cell:last-child { border-right: 0 !important; }
    .report-control-band .rcb-label {
        font-size: 6.8pt !important;
        letter-spacing: 0.06em !important;
        color: #000 !important;
    }
    .report-control-band .rcb-value {
        margin-top: 0.4mm !important;
        font-size: 8.5pt !important;
        font-weight: 700 !important;
        color: #000 !important;
    }

    /* ── Type / filter / paper strip ────────────────────────────────── */
    .report-meta-bar--official {
        display: grid !important;
        grid-template-columns: 1fr 1.1fr 0.9fr !important;
        gap: 1.2mm 5mm !important;
        padding: 1.6mm 2.5mm !important;
        margin-bottom: 3mm !important;
        border: 1px solid #000 !important;
        border-radius: 0 !important;
        background: #fff !important;
        font-family: Arial, Helvetica, sans-serif !important;
        font-size: 8pt !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .report-meta-bar--official .rmb-item--wide {
        grid-column: 1 / -1 !important;
    }
    .report-meta-bar--official .rmb-label {
        font-size: 6.6pt !important;
        letter-spacing: 0.05em !important;
        color: #000 !important;
    }
    .report-meta-bar--official .rmb-value {
        font-size: 8pt !important;
        color: #000 !important;
    }

    /* ── Typefaces: serif letterhead, sans-serif data ───────────────── */
    .report-document-card .report-header,
    .report-document-card .report-header * {
        font-family: "Times New Roman", Times, serif !important;
    }
    .report-document-card .report-control-band,
    .report-document-card .report-control-band *,
    .report-document-card .report-meta-bar,
    .report-document-card .report-meta-bar *,
    .report-document-card .report-table,
    .report-document-card .report-table *,
    .report-document-card .dly-table,
    .report-document-card .dly-table *,
    .report-document-card .report-sign-block,
    .report-document-card .report-sign-block *,
    .report-document-card .vsum-kpi-grid,
    .report-document-card .vsum-kpi-grid *,
    .report-document-card .vsum-recon,
    .report-document-card .vsum-recon * {
        font-family: Arial, Helvetica, sans-serif !important;
    }

    /* ── Detailed citation table ────────────────────────────────────── */
    .report-document-card .report-citations-table thead th {
        padding: 3px 3px !important;
        font-size: 7.4pt !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
        overflow-wrap: normal !important;
        word-break: keep-all !important;
    }
    .report-document-card .report-citations-table td {
        padding: 3px 4px !important;
        font-size: 7.8pt !important;
        line-height: 1.28 !important;
    }
    .report-document-card .report-citations-table .citation-driver-name {
        font-size: 8.2pt !important;
    }
    .report-document-card .report-citations-table .citation-driver-meta,
    .report-document-card .report-citations-table .citation-driver-plate {
        font-size: 7pt !important;
    }
    .report-document-card .report-citations-table .citation-amount {
        font-size: 7.7pt !important;
    }
    .report-document-card .report-citations-table .citation-tct {
        font-size: 7.5pt !important;
    }
    .report-document-card .report-citations-table .citation-status-badge {
        padding: 1px 4px !important;
        font-size: 6.6pt !important;
    }
    .report-document-card .report-citations-table .citation-date {
        font-size: 7.6pt !important;
        white-space: nowrap !important;
    }
    .report-document-card .report-citations-table .citation-time,
    .report-document-card .report-citations-table .citation-paid-date {
        font-size: 7pt !important;
        white-space: nowrap !important;
    }
    .report-document-card .report-table-legend {
        margin-top: 1.5mm !important;
        font-size: 7.2pt !important;
        color: #000 !important;
        page-break-before: avoid !important;
        break-before: avoid !important;
    }

    /* ── Every table: headings wrap at words, never through words ──────
       Several views used nowrap and break-word on dense headings, which
       printed "APPREHENSIONS" over the next column and split "Expired"
       into "Expi / red". One rule settles it for the whole document. */
    .report-document-card .report-table thead th {
        font-size: 7pt !important;
        line-height: 1.2 !important;
        white-space: normal !important;
        overflow-wrap: normal !important;
        word-break: keep-all !important;
    }
    .report-document-card .report-table td {
        /* Offense names and locations often carry slash-separated office
           shorthand ("Suspended/Revoked/Expired"). Normal wrapping leaves
           that whole token on one line, where it runs over the next column.
           break-word only splits a word when it cannot fit its own cell, so
           ordinary place names still wrap at their spaces. */
        overflow-wrap: break-word !important;
        word-break: normal !important;
    }
    .report-document-card .report-table .vpr-time,
    .report-document-card .report-table .citation-date,
    .report-document-card .report-table .citation-time,
    .report-document-card .report-table .citation-tct,
    .report-document-card .report-table .citation-amount {
        white-space: nowrap !important;
    }
    /* The 31-day grid's total column needs its full word on one line. */
    .report-document-card .vpr-matrix .vpr-mx-total {
        width: 7% !important;
        font-size: 7pt !important;
        white-space: nowrap !important;
    }

    /* ── Page breaks ────────────────────────────────────────────────── */
    .report-table thead { display: table-header-group !important; }
    .report-table tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .report-sec-title,
    .vpr-part-head {
        page-break-after: avoid !important;
        break-after: avoid-page !important;
    }
    /* Keep the explanatory line with the table or chart that follows it, so
       a section heading and its note are not stranded at the foot of a
       sheet while the table begins on the next one. */
    .report-document-card .vsum-sec-note {
        page-break-after: avoid !important;
        break-after: avoid-page !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    /* Short summary sections stay whole; a heading must never be left at
       the foot of a sheet with its table on the next one. The offense
       section is different: its chart must stay whole, but its 18-row table
       is allowed to flow onto the next sheet (with its column headings
       repeated) instead of pushing the sign-off onto a sheet of its own. */
    #secSummary,
    #secCategories,
    #yearViolatorSummarySection,
    #yearRevenueSummarySection,
    #periodViolatorSummarySection {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    #topOffenseSection .vsum-chart-box {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .report-sign-block {
        margin-top: 3mm !important;
        padding-top: 0 !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .report-sign-block .row {
        display: flex !important;
        flex-wrap: nowrap !important;
    }
    .report-sign-block .sig-container {
        width: 70mm !important;
        max-width: 100% !important;
        min-height: 18mm !important;
        margin: 0 auto !important;
        text-align: center !important;
    }
    .report-sign-block .sig-line {
        width: 60mm !important;
        margin: 8mm auto 1.5mm !important;
        border-bottom: 1px solid #000 !important;
    }
    .report-sign-block .sig-caption {
        font-size: 9.5pt !important;
        font-weight: 700 !important;
        color: #000 !important;
        line-height: 1.3 !important;
    }
    .report-sign-block .sig-role {
        font-size: 8.5pt !important;
        color: #000 !important;
        line-height: 1.3 !important;
    }
    .report-sign-block .sig-date {
        margin-top: 2mm !important;
        font-size: 8pt !important;
        color: #000 !important;
        line-height: 1.3 !important;
    }
    .report-sign-block .sig-date-input {
        width: 34mm !important;
        border-bottom: 1px solid #000 !important;
        background: transparent !important;
        color: #000 !important;
    }
    .report-sign-block .sig-date-input::-webkit-calendar-picker-indicator {
        display: none !important;
    }
    .report-sign-block .report-sig-img {
        top: 0 !important;
        bottom: auto !important;
        max-height: 42px !important;
    }
}
</style>
