<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>My Recorded Violations - Traffic Officer<?= $this->endSection() ?>

<?= $this->section('content') ?>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-check-circle me-2"></i><?= session()->getFlashdata('success') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i><?= session()->getFlashdata('error') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <ul class="mb-0 ps-3">
                <?php foreach (session()->getFlashdata('errors') as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?= $this->include('officer/partials/record_ticket_modal') ?>


<div class="container-fluid pb-4">

    <!-- ═══════════════════════════════════════════════════════════
         TICKET LEDGER
         ═══════════════════════════════════════════════════════════ -->
    <div id="ledgerPane">

    <!-- ═══ CITATION TABLE CARD ═══════════════════════════════════ -->
    <div class="row justify-content-center">
        <div class="col-lg-12">
            <div class="card border-0 shadow-sm main-table-glass-card premium-reveal" style="--reveal-delay:.3s;">
                
                <!-- Card Header with Filters & Actions -->
                <div class="card-header py-3 px-4 main-table-header d-flex justify-content-between align-items-center gap-3 flex-wrap">
                    
                    <!-- Left: Title & Filter Chips -->
                    <div class="d-flex align-items-center gap-2 flex-wrap ledger-filter">
                        <span class="fw-bold text-dark me-2 ledger-filter-title" style="font-size: 0.95rem;">
                            <i class="bi bi-list-check me-1 text-primary"></i>My Recorded Violations
                        </span>
                        <?= $this->include('officer/_ledger_chips', [
                            'statusFilter'     => $statusFilter,
                            'totalViolators'   => $totalViolators,
                            'pendingViolators' => $pendingViolators,
                            'paidViolators'    => $paidViolators,
                        ]) ?>

                    </div>

                    <!-- Right: Search & Record Violation Button -->
                    <div class="d-flex gap-2 flex-wrap align-items-center ms-auto">
                        <div class="modern-search-box position-relative">
                            <i class="bi bi-search search-icon" aria-hidden="true"></i>
                            <input type="text" id="tableSearchInput" class="form-control form-control-sm modern-search-input" placeholder="Search name, plate or license..." aria-label="Search violators by name, plate or license number" value="<?= esc($searchTerm ?? '') ?>" autocomplete="off">
                            <button type="button" class="btn btn-sm btn-clear-search d-none" id="btnClearSearch" aria-label="Clear search">
                                <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                            </button>
                        </div>
                        <button type="button" class="btn btn-sm btn-new-violation rounded-pill px-3 shadow-sm d-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#recordViolationModal">
                            <span class="d-inline-flex align-items-center justify-content-center bg-white text-primary rounded-circle me-1" style="width: 18px; height: 18px; font-size: 11px; flex-shrink: 0;">
                                <i class="bi bi-plus-lg fw-bold" style="-webkit-text-stroke: 0.5px currentColor;"></i>
                            </span>
                            <span>New Violation</span>
                        </button>
                    </div>
                </div>

                <!-- Everything the status chips change lives in here, so it can
                     be swapped in place instead of reloading the page. -->
                <?= $this->include('officer/_ledger_results', [
                    'violations'   => $violations,
                    'pager'        => $pager,
                    'statusFilter' => $statusFilter,
                    'searchTerm'   => $searchTerm,
                ]) ?>
            </div>
        </div>
    </div>
    </div><!-- /#ledgerPane -->

</div><!-- /.container-fluid -->

<div class="modal fade" id="cancelViolationModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Cancel Violation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="cancelViolationForm" method="POST">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <p class="fw-bold">Are you sure you want to cancel this ticket?</p>
                    <p class="text-muted small mb-3"><i class="bi bi-info-circle me-1"></i>All violations under this ticket will be cancelled.</p>
                    <div class="mb-0">
                        <label class="form-label fw-bold">Reason</label>
                        <textarea class="form-control shadow-sm" name="reason" rows="3" required placeholder="Provide a reason for cancellation..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">Keep Ticket</button>
                    <button type="submit" class="btn btn-danger px-4 shadow-sm">Confirm Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->include('officer/partials/edit_ticket_modal') ?>

<div class="modal fade" id="deleteViolationModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Delete Violation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="deleteViolationForm" method="POST">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <p class="fw-bold mb-1">Delete this violation record permanently?</p>
                    <p class="text-muted small mb-0">This action cannot be undone.</p>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger px-4 shadow-sm">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── MOBILE ENFORCER TAB BAR ──────────────────────────────────────
     Phone-only dock. The centred + opens the same built-in "Record New
     Violation" modal as the header's labelled button — the header button
     stays on the page. It is a second entry point, not a replacement.
     Active states come from the same decision table as the side drawer. -->
<?php
    $enforcerTabRole = 'enforcer';
    $tabOnViolations = app_nav_section_active('violations', $enforcerTabRole);
    $tabOnProfile    = app_nav_section_active('profile', $enforcerTabRole);
?>
<nav class="enforcer-tabbar no-print" aria-label="Enforcer quick navigation">
    <a href="<?= base_url('officer') ?>" class="enforcer-tab <?= $tabOnViolations ? 'is-active' : '' ?>" <?= $tabOnViolations ? 'aria-current="page"' : '' ?>>
        <i class="bi bi-list-ul" aria-hidden="true"></i>
        <span>Violations</span>
    </a>
    <button type="button" class="fab-new-violation" data-bs-toggle="modal" data-bs-target="#recordViolationModal" title="Add New Violation" aria-label="Add New Violation">
        <i class="bi bi-plus-lg"></i>
    </button>
    <a href="<?= base_url('officer/profile') ?>" class="enforcer-tab <?= $tabOnProfile ? 'is-active' : '' ?>" <?= $tabOnProfile ? 'aria-current="page"' : '' ?>>
        <i class="bi bi-person" aria-hidden="true"></i>
        <span>Profile</span>
    </a>
</nav>

<style>
    /* ── DASHBOARD HERO BANNER ─────────────────────────────────── */
    .officer-hero-banner {
        position: relative;
        background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #0066ff 100%);
        border-radius: 20px;
        padding: 1.75rem 2rem;
        overflow: hidden;
        box-shadow: 0 12px 32px rgba(30, 58, 138, 0.25);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    .hero-bg-orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(50px);
        pointer-events: none;
        opacity: 0.35;
    }
    .orb-1 { width: 200px; height: 200px; background: #60a5fa; top: -60px; right: 10%; }
    .orb-2 { width: 150px; height: 150px; background: #93c5fd; bottom: -50px; right: 25%; }
    .hero-icon-badge {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.25);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        box-shadow: 0 6px 16px rgba(0,0,0,0.2);
    }
    .live-duty-badge {
        display: inline-flex;
        align-items: center;
        background: rgba(255, 255, 255, 0.25);
        border: 1px solid rgba(255, 255, 255, 0.4);
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.2rem 0.6rem;
        border-radius: 20px;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .btn-record-hero {
        background: #fff;
        color: #1e3a8a;
        font-weight: 700;
        font-size: 0.9rem;
        border-radius: 12px;
        padding: 0.65rem 1.3rem;
        border: none;
        transition: all 0.25s cubic-bezier(0.2, 0, 0, 1);
        display: inline-flex;
        align-items: center;
    }
    .btn-record-hero:hover {
        background: #eff6ff;
        color: #0066ff;
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.25) !important;
    }

    /* ── STAT KPI GLASS CARDS ──────────────────────────────────── */
    .stat-glass-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        transition: all 0.25s ease;
        overflow: hidden;
    }
    .stat-glass-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
    }
    .stat-card-body {
        padding: 1.25rem 1.25rem 1rem;
    }
    .stat-label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
    }
    .stat-icon-wrap {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
    }
    .stat-counter-value {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.1;
        letter-spacing: -0.03em;
        color: #1e293b;
        margin-bottom: 0.35rem;
    }
    .stat-footer-text {
        font-size: 0.75rem;
    }
    .pulse-dot-amber {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #ca8a04;
        box-shadow: 0 0 6px rgba(202, 138, 4, 0.8);
        animation: pulseAmber 2s infinite;
    }
    @keyframes pulseAmber {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(0.85); }
    }

    /* ── MAIN TABLE GLASS CARD ─────────────────────────────────── */
    .main-table-glass-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 8px 30px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .main-table-header {
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
    }
    /* ── STATUS FILTER RAIL ──
       One segmented rail instead of three loose pills: the track holds the
       filters together and the active chip is a raised colour fill. Same
       build as the admin violators registry. Each status keeps its colour
       on the label, icon and count badge, so the filter and the rows it
       shows read as one palette. */
    .ledger-filter-chips {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 3px;
        padding: 4px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        background: linear-gradient(180deg, #ffffff 0%, #f1f5f9 100%);
        box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .btn-filter-chip {
        background: transparent;
        border: 1px solid transparent;
        color: #64748b;
        font-weight: 700;
        font-size: 0.82rem;
        border-radius: 999px;
        padding: 0 13px;
        height: 36px;
        transition: background-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        line-height: 1;
        box-shadow: none;
        white-space: nowrap;
    }
    .btn-filter-chip > i {
        font-size: 0.82rem;
        opacity: 0.95;
        color: currentColor;
        transition: color 0.18s ease, opacity 0.18s ease;
    }
    /* The status colour is visible before selection; the rail itself stays
       quiet so the active chip is the only strong fill. */
    .btn-filter-all { color: #1d4ed8; }
    .btn-filter-pending { color: #b91c1c; }
    .btn-filter-paid { color: #047857; }
    .btn-filter-chip:hover {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 2px 7px rgba(15, 23, 42, 0.12);
        transform: translateY(-1px);
    }
    .btn-filter-all:hover { color: #1d4ed8; }
    .btn-filter-pending:hover { color: #b91c1c; }
    .btn-filter-paid:hover { color: #047857; }
    .btn-filter-chip:active { transform: translateY(0) scale(0.98); }
    .btn-filter-chip:focus-visible {
        outline: 2px solid #2563eb;
        outline-offset: 2px;
    }
    .btn-filter-chip .badge {
        font-size: 0.71rem;
        font-weight: 800;
        min-width: 22px;
        height: 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 6px;
        border-radius: 999px;
        border: 1px solid transparent;
        background: rgba(15, 23, 42, 0.06);
        color: #475569;
        font-variant-numeric: tabular-nums;
        transition: background-color 0.18s ease, color 0.18s ease, border-color 0.18s ease;
    }
    .btn-filter-all .badge { background: #dbeafe; color: #1d4ed8; border-color: #bfdbfe; }
    .btn-filter-pending .badge { background: #fee2e2; color: #b91c1c; border-color: #fecaca; }
    .btn-filter-paid .badge { background: #d1fae5; color: #047857; border-color: #a7f3d0; }
    .btn-filter-chip.active,
    .btn-filter-all.active,
    .btn-filter-chip.active:hover,
    .btn-filter-all.active:hover,
    .btn-filter-chip.active:focus-visible,
    .btn-filter-all.active:focus-visible {
        color: #ffffff;
        border-color: transparent;
        animation: filter-chip-settle 0.24s cubic-bezier(0.2, 0.8, 0.2, 1) backwards;
    }
    .btn-filter-chip.active > i { opacity: 1; color: #ffffff; }
    .btn-filter-chip.active .badge {
        /* A dark inset counter keeps the 12px number at 4.5:1 or better on
           every active gradient, instead of white-on-a-lighter-tint. */
        background: rgba(15, 23, 42, 0.24) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.16) !important;
        box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.16);
    }
    .btn-filter-all.active,
    .btn-filter-all.active:hover,
    .btn-filter-all.active:focus-visible {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.32), inset 0 1px 0 rgba(255, 255, 255, 0.25);
    }
    .btn-filter-pending.active,
    .btn-filter-pending.active:hover,
    .btn-filter-pending.active:focus-visible {
        background: linear-gradient(135deg, #dc2626, #991b1b);
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.32), inset 0 1px 0 rgba(255, 255, 255, 0.25);
    }
    .btn-filter-paid.active,
    .btn-filter-paid.active:hover,
    .btn-filter-paid.active:focus-visible {
        background: linear-gradient(135deg, #047857, #065f46);
        box-shadow: 0 4px 12px rgba(4, 120, 87, 0.32), inset 0 1px 0 rgba(255, 255, 255, 0.25);
    }
    @keyframes filter-chip-settle {
        0%   { transform: scale(0.94); }
        60%  { transform: scale(1.03); }
        100% { transform: scale(1); }
    }

    /* ── LEDGER STATUS CHIPS ──
       One row can hold a settled ticket and a fresh one at the same time, so
       the chips report both amounts instead of collapsing the record to one
       state. */
    .ledger-status-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.72rem;
        font-weight: 700;
        line-height: 1;
        padding: 0.32rem 0.6rem;
        border-radius: 999px;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .ledger-status-chip i {
        font-size: 0.72rem;
    }
    .ledger-status-chip--pending {
        background: #fee2e2;
        color: #991b1b;
        border-color: #f87171;
        box-shadow: 0 1px 5px rgba(220, 38, 38, 0.14);
    }
    .ledger-status-chip--pending .ledger-status-count {
        background: rgba(220, 38, 38, 0.14);
        color: #991b1b;
    }
    .ledger-status-chip--paid {
        background: #ecfdf5;
        color: #065f46;
        border-color: #10b981;
    }
    /* A row can be pending and paid at once. The number makes the two states
       unambiguous without changing what either chip means. */
    .ledger-status-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 18px;
        padding: 0 4px;
        border-radius: 999px;
        background: rgba(15, 23, 42, 0.08);
        font-size: 0.66rem;
        font-weight: 800;
        line-height: 1;
    }
    [data-bs-theme="dark"] .ledger-status-count { background: rgba(255, 255, 255, 0.16); }

    /* ── VIOLATOR LEDGER DETAILS ── */
    .ledger-identity-text { min-width: 0; }
    .ledger-license {
        font-size: 0.76rem;
        color: #64748b;
        margin-top: 2px;
        word-break: break-word;
    }
    .ledger-plate {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
        border-radius: 8px;
        padding: 0.24rem 0.6rem;
        font-family: ui-monospace, 'SFMono-Regular', Menlo, Monaco, Consolas, monospace;
        font-size: 0.76rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        white-space: nowrap;
    }
    .ledger-plate i, .ledger-plate .tricycle-icon { font-size: 0.72rem; }
    .ledger-plate--none {
        background: #f1f5f9;
        color: #64748b;
        border-color: #e2e8f0;
        font-family: inherit;
        letter-spacing: 0;
    }
    .ledger-vehicle {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.3rem;
        min-width: 0;
    }
    .ledger-vehicle-meta {
        display: flex;
        flex-direction: column;
        gap: 0.12rem;
        font-size: 0.74rem;
        line-height: 1.35;
        min-width: 0;
    }
    .ledger-vehicle-name {
        color: #334155;
        font-weight: 600;
        word-break: break-word;
    }
    /* Labels the line beneath "No plate" as the vehicle, so the two never
       read as one broken license plate. */
    .ledger-field-label {
        color: #64748b;
        font-weight: 500;
    }
    [data-bs-theme="dark"] .ledger-field-label { color: #94a3b8; }
    .ledger-mtop {
        color: #64748b;
        font-family: ui-monospace, 'SFMono-Regular', Menlo, Monaco, Consolas, monospace;
        letter-spacing: 0.03em;
    }
    .ledger-state {
        display: flex;
        flex-direction: column;
        /* The STATUS heading starts at the column's left edge on desktop, so
           the pills and the offense line under it start on that same edge.
           The phone card layout re-aligns them to the trailing edge further
           down. */
        align-items: flex-start;
        gap: 0.3rem;
        min-width: 0;
    }
    /* One status per line, all on the same left edge: a row with a single
       state and a row with both states read as the same column instead of two
       pills of different widths sitting side by side. */
    .ledger-state-chips {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
        min-width: 0;
    }
    [data-bs-theme="dark"] .ledger-license {
        color: #94a3b8;
    }
    [data-bs-theme="dark"] .ledger-plate {
        background: #422006;
        color: #fcd34d;
        border-color: #78350f;
    }
    [data-bs-theme="dark"] .ledger-plate--none {
        background: #1e293b;
        color: #94a3b8;
        border-color: #334155;
    }
    [data-bs-theme="dark"] .ledger-vehicle-name {
        color: #cbd5e1;
    }
    [data-bs-theme="dark"] .ledger-mtop {
        color: #94a3b8;
    }

    /* ── NEW VIOLATION BUTTON ──
       Electric blue stays #0066ff at rest and on hover/focus; only the
       shadow and lift change, so the colour never shifts mid-action. */
    .btn-new-violation {
        background: #0066ff;
        border: none;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 0.45rem 1rem;
        border-radius: 999px;
        box-shadow: 0 2px 10px rgba(0, 102, 255, 0.3);
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none;
        white-space: nowrap;
    }
    .btn-new-violation:hover,
    .btn-new-violation:focus-visible {
        background: #0066ff;
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 5px 16px rgba(0, 102, 255, 0.45);
    }
    .btn-new-violation:active {
        transform: translateY(0);
        box-shadow: 0 2px 6px rgba(0, 102, 255, 0.2);
    }

    #addNewInfractionBtn {
        background: #0066ff;
        border-color: #0066ff;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(0, 102, 255, 0.28);
    }
    #addNewInfractionBtn:hover,
    #addNewInfractionBtn:focus-visible {
        background: #0066ff;
        border-color: #0066ff;
        color: #ffffff;
        box-shadow: 0 4px 14px rgba(0, 102, 255, 0.4);
    }

    #recordViolationModal #submitPrintBtn {
        background: #0066ff;
        border-color: #0066ff;
        color: #ffffff;
        box-shadow: 0 2px 10px rgba(0, 102, 255, 0.3);
    }
    #recordViolationModal #submitPrintBtn:hover,
    #recordViolationModal #submitPrintBtn:focus-visible {
        background: #0066ff;
        border-color: #0066ff;
        color: #ffffff;
        box-shadow: 0 5px 16px rgba(0, 102, 255, 0.45);
    }
    /* Disabled "Processing Ticket..." state keeps the same blue, just dimmed. */
    #recordViolationModal #submitPrintBtn:disabled {
        background: #0066ff;
        border-color: #0066ff;
        color: #ffffff;
        opacity: 0.75;
    }
    #recordViolationModal [data-open-signature] {
        color: #0066ff;
        border-color: #0066ff;
    }
    #recordViolationModal [data-open-signature]:hover,
    #recordViolationModal [data-open-signature]:focus-visible {
        background: #eff6ff;
        color: #0066ff;
        border-color: #0066ff;
    }

    .officer-violations-table .btn-white {
        color: #0052cc;
        border-color: #bfdbfe;
    }
    .officer-violations-table .btn-white:hover {
        background: #eff6ff;
        color: #1e3a8a;
        border-color: #60a5fa;
    }
    .officer-violations-table .btn-ledger-add,
    .officer-violations-table .btn-ledger-add:hover,
    .officer-violations-table .btn-ledger-add:focus-visible {
        background: #0066ff;
        border-color: #0066ff;
        color: #ffffff;
    }

    /* ── THIRD SANCTION — VISIBLE WARNING, RED ACTIONS ──
       Three sanctions on this ledger is the three-strike mark: the warning
       sign stays visible beside the name, the row wears a red spine and both
       action buttons turn red at rest instead of only on hover. Hovering or
       focusing a sign nudges its triangle, and the badge on the + button
       pops, so the warning answers the pointer on the way to the click. */
    .officer-violations-table .row-third-sanction td:first-child {
        box-shadow: inset 3px 0 0 #dc2626;
    }
    .ledger-sanction-warn {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 0.14rem 0.55rem 0.14rem 0.2rem;
        border-radius: 999px;
        background: #fef2f2; border: 1px solid #fecaca; color: #991b1b;
        font-size: 0.68rem; font-weight: 800; letter-spacing: 0.03em;
        line-height: 1.35; white-space: nowrap; cursor: help;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.08);
        transition: background-color 0.16s ease, border-color 0.16s ease, transform 0.16s ease, box-shadow 0.16s ease;
    }
    .ledger-sanction-icon {
        display: inline-flex; align-items: center; justify-content: center;
        width: 18px; height: 18px; border-radius: 50%;
        background: #dc2626; color: #ffffff;
        font-size: 0.68rem; font-weight: 900; line-height: 1;
        box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.16);
    }
    .ledger-sanction-warn:hover,
    .ledger-sanction-warn:focus-visible {
        background: #fee2e2; border-color: #fca5a5; color: #7f1d1d;
        transform: translateY(-1px) scale(1.03);
        box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.12), 0 4px 12px rgba(220, 38, 38, 0.22);
        outline: 2px solid rgba(220, 38, 38, 0.35); outline-offset: 1px;
    }
    @keyframes ledgerWarnNudge {
        0%, 100% { transform: rotate(0deg); }
        25% { transform: rotate(-14deg); }
        60% { transform: rotate(12deg); }
    }
    .officer-violations-table .btn-ledger-view--danger {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #b91c1c;
    }
    .officer-violations-table .btn-ledger-view--danger:hover {
        background: #fee2e2;
        border-color: #ef4444;
        color: #991b1b;
    }
    .officer-violations-table .btn-ledger-view--danger .bi-eye { color: #dc2626 !important; }
    .btn-ledger-warn-sign { font-size: 0.68rem; color: #dc2626; margin-left: 2px; }
    .officer-violations-table .btn-ledger-view--danger:hover .btn-ledger-warn-sign,
    .officer-violations-table .btn-ledger-view--danger:focus-visible .btn-ledger-warn-sign {
        animation: ledgerWarnNudge 0.5s ease;
    }
    .officer-violations-table .btn-ledger-add--danger {
        position: relative;
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        border-color: #dc2626;
        color: #ffffff;
    }
    .officer-violations-table .btn-ledger-add--danger:hover {
        background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
        border-color: #b91c1c;
        color: #ffffff;
    }
    .ledger-add-warn {
        position: absolute; top: -4px; right: -4px;
        width: 15px; height: 15px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        background: #ffffff; color: #dc2626; font-size: 0.58rem; line-height: 1;
        border: 1px solid #fca5a5;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.18);
        transition: transform 0.16s ease, color 0.16s ease, border-color 0.16s ease;
    }
    .officer-violations-table .btn-ledger-add--danger:hover .ledger-add-warn,
    .officer-violations-table .btn-ledger-add--danger:focus-visible .ledger-add-warn {
        color: #991b1b; border-color: #ef4444;
        transform: scale(1.18) rotate(-8deg);
    }

    /* ── MOBILE ENFORCER TAB BAR + CENTRED QUICK-ADD ──
       Phone-only dock with three thumb zones: Violations, Record New
       Violation (+), Profile. The + opens the same built-in modal as the
       header's "New Violation" button, which stays on the page. Desktop
       keeps the header button only; print hides the whole dock. */
    .enforcer-tabbar { display: none; }

    @media (max-width: 767.98px) {
        .enforcer-tabbar {
            position: fixed;
            inset-inline: 0;
            bottom: 0;
            z-index: 1030;
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            min-height: 56px;
            padding: 0 max(0.35rem, env(safe-area-inset-left, 0px))
                     env(safe-area-inset-bottom, 0px)
                     max(0.35rem, env(safe-area-inset-right, 0px));
            background: var(--surface-card, #ffffff);
            border-top: 1px solid var(--border-soft, #e2e8f0);
            box-shadow: 0 -6px 24px rgba(15, 23, 42, 0.08);
        }
        .enforcer-tab {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.15rem;
            min-width: 0;
            min-height: var(--ui-tap, 44px);
            color: var(--text-muted, #64748b);
            font-size: 0.72rem;
            font-weight: 600;
            text-decoration: none;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
            transition: color 0.18s ease;
        }
        .enforcer-tab i { font-size: 1.15rem; line-height: 1; }
        .enforcer-tab.is-active,
        .enforcer-tab:hover,
        .enforcer-tab:focus-visible { color: var(--brand-primary, #0066ff); }
        .enforcer-tab.is-active { font-weight: 800; }
        .enforcer-tab:focus-visible {
            outline: 2px solid var(--brand-tint-300, #93c5fd);
            outline-offset: 2px;
            border-radius: 10px;
        }

        /* Raised centre button. It sits in its own grid lane, so a long
           "Violations" label can never push it off centre. */
        .fab-new-violation {
            position: relative;
            right: auto;
            bottom: auto;
            justify-self: center;
            align-self: start;
            box-sizing: border-box;
            width: 56px;
            height: 56px;
            margin-top: -14px;
            border: 4px solid var(--surface-card, #ffffff);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--brand-primary, #0066ff);
            color: #ffffff;
            box-shadow: 0 6px 18px rgba(0, 102, 255, 0.4);
            z-index: 1;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.22s ease;
        }
        .fab-new-violation i { font-size: 1.5rem; line-height: 1; }
        .fab-new-violation:hover,
        .fab-new-violation:focus-visible {
            background: var(--brand-primary, #0066ff);
            color: #ffffff;
            transform: scale(1.06);
            box-shadow: 0 10px 24px rgba(0, 102, 255, 0.5);
        }
        .fab-new-violation:active {
            transform: scale(0.96);
            box-shadow: 0 4px 12px rgba(0, 102, 255, 0.35);
        }
        .fab-new-violation:focus-visible {
            outline: 3px solid var(--brand-tint-300, #93c5fd);
            outline-offset: 2px;
        }

        /* The final card must clear the dock and the home indicator. */
        #ledgerPane { padding-bottom: calc(96px + env(safe-area-inset-bottom, 0px)); }

        /* The phone drawer keeps Logout at the bottom of its own scroll
           column. Lift that column above the dock so Logout and the
           built-in tab bar are both visible when the menu is open.
           Page-scoped: screens without a dock keep their normal spacing. */
        .sidebar > .position-sticky {
            padding-bottom: calc(96px + env(safe-area-inset-bottom, 0px)) !important;
        }
    }
    @media (max-width: 767.98px) and (pointer: coarse) {
        .fab-new-violation { width: 60px; height: 60px; margin-top: -16px; }
        .fab-new-violation i { font-size: 1.6rem; }
    }
    @media (max-width: 576px) {
        /* The row's round + is a thumb target too, not a mouse-only icon. */
        .officer-violations-table .btn-ledger-add {
            width: 44px !important;
            height: 44px !important;
        }
        .officer-violations-table .btn-ledger-add i {
            font-size: 1rem;
        }
    }
    @media (min-width: 768px) {
        .enforcer-tabbar { display: none !important; }
    }
    @media print {
        .enforcer-tabbar { display: none !important; }
        #ledgerPane { padding-bottom: 0 !important; }
    }

    /* ── SEARCH BOX ────────────────────────────────────────────── */
    .modern-search-box {
        min-width: 260px;
        /* Keep the clear button anchored: the box never grows with the typed
           text, so the X stays at the same spot in the search bar. */
        flex: 0 0 260px;
        width: 260px;
    }
    .search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-subtle, #5c6b80);
        font-size: 0.85rem;
        pointer-events: none;
    }
    .modern-search-input {
        padding-left: 34px !important;
        padding-right: 30px !important;
        border-radius: 20px !important;
        border: 2px solid #0066ff !important;
        background: #fff !important;
        font-size: 0.85rem !important;
        height: 36px;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .modern-search-input:focus {
        border-color: #0066ff !important;
        box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.16) !important;
    }
    .btn-clear-search {
        position: absolute;
        right: 8px;
        /* Pin to the input's full height and center inside a fixed-size box:
           no vertical drift when the field height changes (desktop/mobile). */
        top: 0;
        bottom: 0;
        margin: auto 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        flex: 0 0 24px;
        color: var(--text-subtle, #5c6b80);
        padding: 0;
        border: none;
        background: transparent;
        font-size: 0.85rem;
        line-height: 1;
    }
    .btn-clear-search.d-none { display: none !important; }
    .btn-clear-search:hover { color: #334155; }

    /* ── PAGER ──
       Matches the Violators directory: a full-width strip under the last row,
       so the page count lines up at the left edge and the buttons at the
       right. The footer it used to sit in centred the whole strip. */
    #ledgerResults { transition: opacity 0.15s ease; }
    #ledgerResults.is-updating { opacity: 0.55; }
    .ledger-pager {
        padding: 12px 1.5rem;
        border-top: 1px solid #eef2f7;
        background: #ffffff;
    }
    /* The pager used to inherit bare Bootstrap links here (only the unrelated
       .card-footer variant was styled), which read as tiny grey squares on a
       phone. Give it the same rounded, electric-blue treatment in both themes. */
    .ledger-pager .pagination { margin-bottom: 0; gap: 6px; }
    .ledger-pager .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 38px;
        min-height: 38px;
        border-radius: 9px !important;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-weight: 600;
        font-size: 0.85rem;
        transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .ledger-pager .page-link:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #0066ff;
    }
    .ledger-pager .page-item.active .page-link {
        background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%);
        border-color: #0066ff;
        color: #ffffff;
        box-shadow: 0 3px 8px rgba(0, 102, 255, 0.25);
    }
    [data-bs-theme="dark"] .ledger-pager .page-link {
        background: #1e293b;
        border-color: #334155;
        color: #cbd5e1;
    }
    [data-bs-theme="dark"] .ledger-pager .page-link:hover {
        background: #1e3a8a;
        border-color: #3b82f6;
        color: #dbeafe;
    }
    [data-bs-theme="dark"] .ledger-pager .page-item.active .page-link {
        background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%);
        border-color: #60a5fa;
        color: #ffffff;
    }

    /* Empty ledger: a calm, centred plate instead of a bare icon floating in
       a large white card. Kept token-neutral so both roles share it. */
    .empty-state-icon-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
    }
    .empty-state-icon-wrap i { margin: 0; color: #0066ff; font-size: 1.7rem; }
    [data-bs-theme="dark"] .empty-state-icon-wrap {
        background: rgba(0, 102, 255, 0.12);
        border-color: rgba(96, 165, 250, 0.35);
    }
    [data-bs-theme="dark"] .empty-state-icon-wrap i { color: #60a5fa; }

    /* The shared .empty-state i rule turns every icon in the plate into a
       2.2rem block, which pushed the CTA's + above its label and made the
       button read as a huge two-line tile. Keep the icon inline, small and
       white-on-blue so the label and icon stay legible in both schemes. */
    .empty-state .btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        min-height: 46px;
        padding: 0.55rem 1.25rem;
        font-size: clamp(0.84rem, 0.8rem + 0.2vw, 0.9rem);
        line-height: 1.2;
        white-space: nowrap;
    }
    .empty-state .btn-primary i {
        display: inline-block;
        margin: 0;
        font-size: 0.95rem;
        line-height: 1;
        color: #ffffff;
        vertical-align: 0;
    }
    .empty-state .btn-primary:hover i,
    .empty-state .btn-primary:focus-visible i { color: #ffffff; }

    /* ── TABLE ROW & CELL BADGES (CLEAN, SMOOTH & RESPONSIVE) ── */
    .officer-violations-table {
        border-collapse: separate;
        border-spacing: 0;
    }
    .officer-violations-table thead th {
        background: #f8f9fa;
        color: #475569;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 0.85rem 1rem;
        border-bottom: 1.5px solid #e2e8f0;
        white-space: nowrap;
    }
    .officer-violations-table thead th:first-child { padding-left: 1.5rem; }
    .officer-violations-table thead th:last-child  { padding-right: 1.5rem; }
    .officer-violations-table tbody td {
        padding: 0.95rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.88rem;
        vertical-align: middle;
        background: #ffffff;
        transition: background-color 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .driver-name-link {
        cursor: pointer;
        color: inherit;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .driver-name-link:hover .driver-name-text {
        color: #0066ff !important;
        text-decoration: underline;
    }
    .driver-link-icon {
        transition: transform 0.18s ease, opacity 0.18s ease;
    }
    .driver-name-text {
        display: inline-flex; flex-wrap: wrap; align-items: center; gap: 6px;
        color: #0f172a;
        font-weight: 700;
        font-size: 0.93rem;
        letter-spacing: -0.01em;
        transition: color 0.15s ease;
    }
    .amount-text {
        color: #475569;
        font-family: 'ui-monospace', 'SFMono-Regular', Menlo, Monaco, Consolas, monospace;
        font-size: 0.84rem;
        font-weight: 600;
    }
    .date-text {
        color: #475569;
        font-size: 0.84rem;
        font-weight: 500;
    }
    .btn-white {
        background: #ffffff;
        color: #475569;
        border-color: #dee2e6;
        transition: all 0.2s ease;
    }
    .btn-white:hover {
        background: #f8f9fa;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    /* ── SMOOTH ROWS & HOVER ── */
    .officer-violations-table tbody tr {
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
        position: relative;
        z-index: 1;
        background: #ffffff;
    }
    .officer-violations-table tbody tr:hover td {
        background-color: #eff6ff !important;
    }
    .officer-violations-table tbody tr:hover {
        z-index: 2;
        transform: translateY(-1.5px);
        box-shadow: 0 4px 14px rgba(0, 102, 255, 0.06);
    }
    /* Elevate row when its action dropdown is opened or focused */
    .officer-violations-table tbody tr:focus-within,
    .officer-violations-table tbody tr:has(.dropdown-menu.show),
    .officer-violations-table tbody tr:has(.show),
    .officer-violations-table tbody tr.has-open-dropdown {
        z-index: 1065 !important;
        position: relative;
    }
    .officer-violations-table tbody tr.row-pending,
    .officer-violations-table tbody tr.row-paid,
    .officer-violations-table tbody tr.row-cancelled {
        background: #ffffff;
    }
    /* Responsive: mobile card layout */
    @media (max-width: 767px) {
        .officer-violations-table {
            min-width: 0;
            width: 100%;
        }
        .officer-violations-table .col-actions {
            width: auto;
            white-space: normal;
        }
        .officer-violations-table thead { display: none; }
        .officer-violations-table tbody tr {
            display: block;
            margin-bottom: 0.85rem;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(15,23,42,0.06);
            transform: none !important;
            padding: 0.4rem 0;
            background: #ffffff !important;
        }
        .officer-violations-table tbody td {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 0.55rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.83rem;
            color: #1e293b;
        }
        .officer-violations-table tbody td:last-child { border-bottom: none; }
        /* Keep the violator name and license together in the mobile card. */
        .officer-violations-table tbody td[data-label="Violator"] {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.4rem;
        }
        .officer-violations-table tbody td::before {
            content: attr(data-label);
            font-weight: 700;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            flex-shrink: 0;
            margin-right: 0.75rem;
            margin-top: 2px;
        }
        /* The name and action buttons are self-explanatory on a card.
           Repeating those two headers only makes each card taller. */
        .officer-violations-table tbody td[data-label="Violator"]::before,
        .officer-violations-table tbody td[data-label="Actions"]::before {
            display: none;
        }
        .officer-violations-table tbody td {
            padding: 0.45rem 0.9rem;
        }
        .officer-violations-table tbody tr {
            margin-bottom: 0.6rem;
        }
        .col-actions { justify-content: flex-end; }

        /* The card layout was hard-coded white, so a dark screen showed a
           white ledger on a navy page. */
        [data-bs-theme="dark"] .officer-violations-table tbody tr,
        [data-bs-theme="dark"] .officer-violations-table tbody td {
            background: #111b2f !important;
            border-color: #1e293b !important;
            color: #e2e8f0;
        }
        [data-bs-theme="dark"] .officer-violations-table tbody td::before {
            color: #94a3b8;
        }

    }

    /* Ticket ID Glass Pill */
    .ticket-id-pill {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #0052cc;
        padding: 0.25rem 0.65rem;
        border-radius: 8px;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        letter-spacing: 0.02em;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        user-select: none;
    }
    .ticket-id-pill:hover {
        background: #dbeafe;
        border-color: #93c5fd;
        color: #0047b3;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(0, 102, 255, 0.15);
    }
    .ticket-id-pill.copied {
        background: #dcfce7 !important;
        border-color: #86efac !important;
        color: #15803d !important;
        box-shadow: 0 0 10px rgba(22, 163, 74, 0.2) !important;
    }

    /* Vehicle Plate & DL Pills */
    .plate-pill {
        background: #ffffff !important;
        color: #0f172a !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 6px;
        padding: 0.18rem 0.55rem;
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        display: inline-flex;
        align-items: center;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
        transition: all 0.2s ease;
    }
    .plate-pill i {
        color: #0066ff !important;
        margin-right: 0.25rem;
    }
    .plate-pill:hover {
        background: #f1f5f9 !important;
        border-color: var(--text-subtle, #5c6b80) !important;
        color: #000000 !important;
    }
    .dl-pill {
        background: #f8fafc;
        color: #0f172a;
        border: 1.5px solid #cbd5e1;
        border-radius: 6px;
        padding: 0.18rem 0.55rem;
        font-size: 0.74rem;
        font-weight: 600;
        letter-spacing: 0.02em;
        display: inline-flex;
        align-items: center;
    }

    /* Violation Infraction Chip */
    .violation-chip {
        font-size: 0.81rem;
        color: #1e293b;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 0.22rem 0.55rem;
        display: inline-flex;
        align-items: center;
        line-height: 1.35;
        font-weight: 500;
        word-break: break-word;
        transition: all 0.18s ease;
    }
    .violation-chip .violation-dot {
        color: #ef4444;
        font-size: 1.15rem;
        line-height: 0.9;
        margin-right: 5px;
        font-weight: bold;
    }
    .officer-violation-row:hover .violation-chip {
        background: #ffffff;
        border-color: #cbd5e1;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }

    /* Total Fine Badge (Subtle Soft Colors, High Readability) */
    .total-fine-badge {
        font-size: 0.94rem;
        font-weight: 800;
        letter-spacing: -0.01em;
        padding: 0.25rem 0.65rem;
        border-radius: 7px;
        display: inline-block;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .total-fine-pending {
        color: #854d0e;
        background: #fef9c3;
        border: 1px solid #facc15;
    }
    .total-fine-paid {
        color: #15803d;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
    }
    .officer-violation-row:hover .total-fine-badge {
        transform: scale(1.02);
    }

    /* Status Badges (Alive, Subtle Glow & Dot Animation) */
    .status-glow-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.32rem 0.8rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .status-pending {
        background: #fef9c3;
        color: #854d0e;
        border: 1px solid #eab308;
    }
    .status-pending .status-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #d97706;
        margin-right: 6px;
        box-shadow: 0 0 6px rgba(217, 119, 6, 0.6);
        animation: pulseMustard 2s infinite ease-in-out;
        flex-shrink: 0;
    }
    @keyframes pulseMustard {
        0%, 100% { opacity: 1; transform: scale(1); }
        50%       { opacity: 0.35; transform: scale(0.75); }
    }
    .status-paid {
        background: #ecfdf5;
        color: #15803d;
        border: 1px solid #86efac;
    }
    .status-paid i {
        color: #16a34a;
    }
    .status-cancelled {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .status-cancelled i {
        color: #dc2626;
    }
    .officer-violation-row:hover .status-glow-badge {
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
    }

    /* Action Icon Buttons */
    .btn-action-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #64748b;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        padding: 0;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        text-decoration: none;
    }
    .btn-action-icon:hover {
        transform: translateY(-2px);
    }
    .btn-action-print:hover {
        background: #ecfdf5;
        border-color: #86efac;
        color: #059669;
        box-shadow: 0 4px 10px rgba(16, 185, 129, 0.2);
    }
    .btn-action-view:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #0066ff;
        box-shadow: 0 4px 10px rgba(0, 102, 255, 0.2);
    }
    .btn-action-more:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #334155;
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.08);
    }

    /* Dropdown Menu Polish */
    .officer-violations-table .col-actions {
        position: relative;
    }
    .officer-violations-table .col-actions .dropdown {
        position: relative;
    }
    .officer-violations-table .dropdown-menu,
    .dropdown-menu:not(.notification-menu):not(.notification-action-menu) {
        border-radius: 12px !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16) !important;
        padding: 0.4rem !important;
        background-color: #ffffff !important;
        z-index: 1070 !important;
    }
    .dropdown-item {
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 500;
        padding: 0.45rem 0.85rem;
        transition: all 0.15s ease;
        color: #1e293b;
    }
    .dropdown-item:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }
    .dropdown-item.btn-cancel-violation,
    .dropdown-item.btn-delete-violation {
        color: #dc2626 !important;
    }
    .dropdown-item.btn-cancel-violation:hover,
    .dropdown-item.btn-delete-violation:hover {
        background-color: #fef2f2 !important;
        color: #b91c1c !important;
    }

    /* Modern Pagination */
    .card-footer .pagination {
        margin-bottom: 0;
        gap: 4px;
    }
    .card-footer .page-link {
        border-radius: 8px !important;
        border: 1px solid #e2e8f0;
        color: #475569;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 0.4rem 0.75rem;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .card-footer .page-link:hover {
        background: #f1f5f9;
        color: #1e293b;
        border-color: #cbd5e1;
        transform: translateY(-1px);
    }
    .card-footer .page-item.active .page-link {
        background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%);
        border-color: #0052cc;
        color: #fff;
        box-shadow: 0 3px 8px rgba(0, 102, 255, 0.25);
    }

    /* Smooth Scrollbar for Table */
    .table-responsive::-webkit-scrollbar {
        height: 7px;
    }
    .table-responsive::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 4px;
    }
    .table-responsive::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
        transition: background 0.2s ease;
    }
    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: var(--text-subtle, #5c6b80);
    }

    /* ── DARK THEME ADAPTATIONS ────────────────────────────────── */
    [data-bs-theme="dark"] .stat-glass-card,
    [data-bs-theme="dark"] .main-table-glass-card {
        background: #111b2f;
        border-color: #1e293b;
    }
    [data-bs-theme="dark"] .stat-counter-value { color: #f8fafc; }
    /* Names and the ledger title were hard-coded near-black, which left them
       invisible once the dark palette is active. */
    [data-bs-theme="dark"] .driver-name-text { color: #f8fafc; }
    [data-bs-theme="dark"] .main-table-header .text-dark { color: #e2e8f0 !important; }
    [data-bs-theme="dark"] .main-table-header { background: #0f172a; border-color: #1e293b; }
    [data-bs-theme="dark"] .officer-violations-table thead th { background: #0f172a; border-color: #1e293b; color: #94a3b8; }
    [data-bs-theme="dark"] .officer-violations-table tbody td { border-color: #1e293b; }
    [data-bs-theme="dark"] .officer-violations-table tbody tr:hover { background-color: #172554 !important; border-left-color: #60a5fa !important; }
    [data-bs-theme="dark"] .ticket-id-pill { background: #1e293b; border-color: #3b82f6; color: #93c5fd; }
    [data-bs-theme="dark"] .ticket-id-pill:hover { background: #1e3a8a; border-color: #60a5fa; color: #bfdbfe; }
    [data-bs-theme="dark"] .dl-pill { background: #1e293b; color: #94a3b8; border-color: #334155; }
    [data-bs-theme="dark"] .violation-chip { background: #1e293b; border-color: #334155; color: #e2e8f0; }
    [data-bs-theme="dark"] .total-fine-pending { color: #f8fafc; background: #1e293b; border-color: #334155; }
    [data-bs-theme="dark"] .total-fine-paid { color: #34d399; background: rgba(16, 185, 129, 0.15); border-color: rgba(16, 185, 129, 0.3); }
    [data-bs-theme="dark"] .ledger-status-chip--pending { background: rgba(239, 68, 68, 0.15); border-color: rgba(248, 113, 113, 0.35); color: #fca5a5; }
    [data-bs-theme="dark"] .ledger-status-chip--paid { background: rgba(16, 185, 129, 0.15); border-color: rgba(16, 185, 129, 0.3); color: #34d399; }
    /* Third sanction in dark mode: solid red warning (white letters) and a
       lifted red View button, so neither sinks into the dark card. */
    [data-bs-theme="dark"] .ledger-sanction-warn { background: #dc2626; border-color: #991b1b; color: #ffffff; }
    [data-bs-theme="dark"] .officer-violations-table .btn-ledger-view--danger {
        background: rgba(239, 68, 68, 0.14); border-color: rgba(248, 113, 113, 0.45); color: #fca5a5;
    }
    [data-bs-theme="dark"] .officer-violations-table .btn-ledger-view--danger:hover {
        background: rgba(239, 68, 68, 0.24); border-color: #ef4444; color: #fecaca;
    }
    [data-bs-theme="dark"] .officer-violations-table .btn-ledger-view--danger .bi-eye { color: #fca5a5 !important; }
    [data-bs-theme="dark"] .btn-ledger-warn-sign { color: #fca5a5; }
    [data-bs-theme="dark"] .ledger-add-warn { background: #0f172a; border-color: #7f1d1d; }

    [data-bs-theme="dark"] .btn-action-icon { background: #1e293b; border-color: #334155; color: #94a3b8; }
    [data-bs-theme="dark"] .btn-action-more:hover { background: #334155; color: #f8fafc; }
    [data-bs-theme="dark"] .modern-search-input { background: #1e293b !important; border-color: #334155 !important; color: #f8fafc !important; }
    [data-bs-theme="dark"] .dropdown-menu:not(.notification-menu):not(.notification-action-menu) { background: #111b2f !important; border-color: #334155 !important; }
    [data-bs-theme="dark"] .dropdown-item { color: #e2e8f0 !important; }
    [data-bs-theme="dark"] .dropdown-item:hover { background: #1e293b !important; }
    [data-bs-theme="dark"] .table-responsive::-webkit-scrollbar-track { background: #0f172a; }
    [data-bs-theme="dark"] .table-responsive::-webkit-scrollbar-thumb { background: #334155; }
    [data-bs-theme="dark"] .table-responsive { scrollbar-color: #334155 #0f172a; }

    /* The ledger's rows, pager and neutral buttons were only darkened inside
       the <=767px card layout, so at desktop width the dark theme painted a
       white table under the near-white names it had already switched over.
       Scoped to the table rather than the whole page so the modals keep their
       light form styling. */
    [data-bs-theme="dark"] .officer-violations-table tbody tr,
    [data-bs-theme="dark"] .officer-violations-table tbody td {
        background-color: #111b2f !important;
        border-color: #1e293b !important;
    }
    [data-bs-theme="dark"] .officer-violations-table tbody tr:hover td {
        background-color: #172554 !important;
    }
    /* Chips and amount badges repaint themselves white on row hover, which
       undid their dark colours at the moment the row was highlighted. */
    [data-bs-theme="dark"] .officer-violation-row:hover .violation-chip {
        background: #1e3a8a;
        border-color: #3b82f6;
        color: #dbeafe;
    }
    [data-bs-theme="dark"] .ledger-pager {
        background: #111b2f;
        border-color: #1e293b;
    }
    [data-bs-theme="dark"] .officer-violations-table .btn-white {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #cbd5e1 !important;
    }
    [data-bs-theme="dark"] .officer-violations-table .btn-white:hover {
        background: #334155 !important;
        color: #f8fafc !important;
    }
    /* Dark theme: the rail sits a shade above the card; the status colours
       stay in the labels, icons and count badges, and the active chip keeps
       its solid fill so the current section survives the dark surface. */
    [data-bs-theme="dark"] .ledger-filter-chips {
        background: linear-gradient(180deg, rgba(30, 41, 59, 0.7) 0%, rgba(15, 23, 42, 0.35) 100%);
        border-color: #1e293b;
        box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.35), 0 1px 2px rgba(0, 0, 0, 0.2);
    }
    [data-bs-theme="dark"] .btn-filter-chip:not(.active) {
        background: transparent;
        border-color: transparent;
    }
    [data-bs-theme="dark"] .btn-filter-all:not(.active) { color: #93c5fd; }
    [data-bs-theme="dark"] .btn-filter-pending:not(.active) { color: #fca5a5; }
    [data-bs-theme="dark"] .btn-filter-paid:not(.active) { color: #6ee7b7; }
    [data-bs-theme="dark"] .btn-filter-chip:not(.active):hover {
        background: #1e293b;
        border-color: transparent;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
    }
    [data-bs-theme="dark"] .btn-filter-all:not(.active):hover { color: #bfdbfe; }
    [data-bs-theme="dark"] .btn-filter-pending:not(.active):hover { color: #fecaca; }
    [data-bs-theme="dark"] .btn-filter-paid:not(.active):hover { color: #a7f3d0; }
    [data-bs-theme="dark"] .btn-filter-chip .badge {
        background: rgba(148, 163, 184, 0.16);
        color: #cbd5e1;
        border-color: transparent;
    }
    [data-bs-theme="dark"] .btn-filter-all .badge {
        background: rgba(59, 130, 246, 0.18);
        color: #93c5fd;
        border-color: rgba(96, 165, 250, 0.35);
    }
    [data-bs-theme="dark"] .btn-filter-pending .badge {
        background: rgba(239, 68, 68, 0.2);
        color: #fca5a5;
        border-color: rgba(248, 113, 113, 0.35);
    }
    [data-bs-theme="dark"] .btn-filter-paid .badge {
        background: rgba(16, 185, 129, 0.2);
        color: #6ee7b7;
        border-color: rgba(16, 185, 129, 0.35);
    }
    [data-bs-theme="dark"] .btn-filter-chip.active .badge {
        background: rgba(15, 23, 42, 0.3) !important;
        border-color: rgba(255, 255, 255, 0.16) !important;
        color: #ffffff !important;
    }

    .no-caret::after {
        display: none !important;
    }
    .tct-layout .form-label {
        font-size: 0.84rem;
    }
    .tct-checklist {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.45rem 1rem;
        padding: 0.75rem;
        border: 1px solid #bfdbfe;
        border-radius: 10px;
        background: #fbfaff;
        max-height: 240px;
        overflow: auto;
    }
    .tct-check-item {
        display: flex;
        align-items: flex-start;
        gap: 0.45rem;
        font-size: 0.88rem;
        line-height: 1.25rem;
    }
    .tct-check-item input {
        margin-top: 0.2rem;
    }
    .tct-checklist-single {
        grid-template-columns: 1fr;
    }
    
    .pill-select-wrapper {
        position: relative;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.25rem;
        padding: 0.375rem 0.75rem;
        min-height: 42px;
        background-color: #fff;
        border: 1px solid #bfdbfe;
        border-radius: 10px;
        cursor: text;
    }
    .pill-select-wrapper:focus-within {
        border-color: #3b82f6;
        box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
    }
    .pill-selected-items {
        display: flex;
        flex-wrap: wrap;
        gap: 0.25rem;
    }
    .pill-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.25rem 0.5rem;
        font-size: 0.8rem;
        font-weight: 500;
        background: #eff6ff;
        color: #3b82f6;
        border: 1px solid #bfdbfe;
        border-radius: 6px;
    }
    .pill-badge .remove-pill {
        cursor: pointer;
        opacity: 0.6;
        transition: opacity 0.2s;
    }
    .pill-badge .remove-pill:hover {
        opacity: 1;
        color: #dc3545;
    }
    .pill-search-input {
        border: none;
        outline: none;
        flex-grow: 1;
        min-width: 120px;
        background: transparent;
        font-size: 0.9rem;
    }
    .pill-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        max-height: 200px;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        z-index: 1050;
        display: none;
        margin-top: 4px;
    }
    .pill-dropdown.show {
        display: block;
    }
    .pill-option {
        padding: 0.5rem 0.75rem;
        cursor: pointer;
        font-size: 0.9rem;
        transition: background 0.2s;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .pill-option:hover, .pill-option.focused {
        background: #eff6ff;
        color: #3b82f6;
    }
    .pill-option.selected {
        background: #eff6ff;
        color: #3b82f6;
        font-weight: 500;
    }
    .pill-option.selected::after {
        content: '\F26A'; /* Bootstrap icon check */
        font-family: 'bootstrap-icons';
        font-size: 0.9rem;
    }
    [data-bs-theme="dark"] .pill-select-wrapper {
        background-color: #121d35;
        border-color: #2a3b60;
    }
    [data-bs-theme="dark"] .pill-search-input {
        color: #bfdbfe;
    }
    [data-bs-theme="dark"] .pill-dropdown {
        background: #111b2f;
        border-color: #2a3b60;
        box-shadow: 0 10px 25px rgba(0,0,0,0.5);
    }
    [data-bs-theme="dark"] .pill-option:hover, [data-bs-theme="dark"] .pill-option.focused {
        background: #16233f;
        color: #bfdbfe;
    }
    [data-bs-theme="dark"] .pill-option.selected {
        background: #1e293b;
        color: #bfdbfe;
    }
    [data-bs-theme="dark"] .pill-badge {
        background: #1e293b;
        color: #bfdbfe;
        border-color: #2e3a59;
    }
    .enforcer-card {
        overflow: hidden;
        border: 1px solid #bfdbfe !important;
        border-radius: 16px;
        background: linear-gradient(165deg, rgba(255,255,255,0.95) 0%, rgba(247,250,255,0.88) 100%);
        transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .enforcer-header {
        background: linear-gradient(120deg, rgba(0, 102, 255, 0.14) 0%, rgba(255,255,255,0.95) 65%);
        border-bottom: 1px solid #bfdbfe;
    }
    .enforcer-header h4 {
        color: #1e3a8a;
        font-weight: 700;
    }
    .enforcer-card .form-label {
        color: #0047b3;
        font-weight: 600;
    }
    .section-label {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.76rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #0052cc;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 999px;
        padding: 0.35rem 0.75rem;
    }
    .enforcer-card .form-text {
        font-size: 0.76rem;
        color: #3b82f6;
        margin-top: 0.25rem;
    }
    .enforcer-card .input-group-text {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #0052cc;
    }
    .enforcer-card .form-control,
    .enforcer-card .form-select {
        border-color: #bfdbfe;
        border-radius: 10px;
    }
    .enforcer-card .form-control,
    .enforcer-card .form-select,
    .enforcer-card .input-group-text {
        min-height: 42px;
    }
    .enforcer-card .form-control.bg-light {
        background: #eff6ff !important;
    }
    .info-box {
        background: linear-gradient(120deg, #dbeafe 0%, #eff6ff 100%);
        color: #1e3a8a;
        border: 1px solid #bfdbfe;
    }
    .btn-white { background: #fff; }
    .btn-white:hover { background: #f8f9fa; }
    .enforcer-card .table thead th {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #0047b3;
        border-bottom: 1px solid #dbeafe;
    }
    .enforcer-card .table tbody tr:hover {
        background-color: #eff6ff;
    }
    .enforcer-card .btn-group .btn {
        border-radius: 8px !important;
    }
    .officer-violations-table {
        table-layout: fixed;
    }
    @media (min-width: 768px) {
        .officer-violations-table {
            min-width: 1040px;
        }
        .officer-violations-table .col-violator { width: 30%; }
        .officer-violations-table .col-vehicle { width: 19%; }
        .officer-violations-table .col-status { width: 35%; }
        .officer-violations-table .col-actions { width: 16%; }
    }
    .officer-violations-table th,
    .officer-violations-table td {
        vertical-align: middle;
    }
    @media (min-width: 768px) {
        .officer-violations-table .col-actions {
            width: 16%;
            white-space: nowrap;
        }
    }
    .officer-violations-table .actions-group {
        flex-wrap: nowrap;
    }
    .table-responsive {
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 #f8fafc;
        border-radius: 0 0 16px 16px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .table-responsive::-webkit-scrollbar {
        height: 6px;
    }
    .table-responsive::-webkit-scrollbar-track {
        background: #f8fafc;
    }
    .table-responsive::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 99px;
    }
    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: var(--text-subtle, #5c6b80);
    }
    .enforcer-card .card-header h4,
    .enforcer-card .card-header h5 {
        letter-spacing: -0.01em;
    }
    .enforcer-card .card-header small {
        display: block;
        margin-top: 0.25rem;
        color: #3b82f6 !important;
    }
    #violationForm .row.g-4 {
        --bs-gutter-y: 1rem;
    }
    #violationForm hr {
        opacity: 0.12;
    }
    .form-footer {
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 12px;
        padding: 0.75rem 0.9rem;
    }
    #violationForm .btn-outline-primary {
        border-width: 1px;
    }
    #tableSearchInput,
    #statusFilter {
        min-height: 40px;
    }
    .analytics-tilt {
        transform-style: preserve-3d;
        will-change: transform;
    }
    #tableSearchInput {
        border-radius: 0 10px 10px 0;
    }
    /* Keep the ledger search aligned with the Enforcer electric-blue accent. */
    #tableSearchInput.modern-search-input {
        border: 2px solid #0066ff !important;
        outline: none !important;
    }
    #tableSearchInput.modern-search-input:focus,
    #tableSearchInput.modern-search-input:focus-visible {
        outline: none !important;
        box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.16) !important;
    }
    @media (max-width: 768px) {
        .tct-checklist {
            grid-template-columns: 1fr;
        }
        .enforcer-card .card-body {
            padding: 1rem !important;
        }
        .section-label {
            width: 100%;
            justify-content: center;
        }
        .enforcer-header h4 {
            font-size: 1.1rem;
        }
        .enforcer-card .input-group {
            flex-wrap: nowrap;
        }
        .enforcer-card .input-group .btn {
            white-space: nowrap;
            font-size: 0.85rem;
            padding-left: 0.65rem;
            padding-right: 0.65rem;
        }
        .enforcer-card .d-flex.justify-content-between.align-items-center {
            flex-direction: column;
            align-items: stretch !important;
            gap: 0.75rem;
        }
        .form-footer {
            padding: 0.7rem;
        }
        .enforcer-card .d-flex.gap-2 {
            width: 100%;
            display: grid !important;
            grid-template-columns: 1fr;
        }
        .enforcer-card .d-flex.gap-2 .btn {
            width: 100%;
        }
        #statusFilter {
            max-width: 100% !important;
        }
    }

<?= $this->include('officer/partials/tct_ticket_styles') ?>

    /* ── MOBILE: enforcer streamlining ───────────────────────────── */
    @media (max-width: 767.98px) {
        /* The header stops squeezing: the title and chips keep their own
           lines while search takes the full-width row. */
        /* Fluid values instead of one-size-fits-all pixels: the same card reads
           well on a 320px Android, a 430px iPhone and in landscape. */
        .main-table-header {
            padding: clamp(0.6rem, 1.8vw, 0.85rem) clamp(0.75rem, 3vw, 1.1rem) !important;
            gap: clamp(0.4rem, 1.5vw, 0.65rem) !important;
            align-items: stretch !important;
        }
        .main-table-header > div { width: 100%; min-width: 0; }
        .main-table-header .ledger-filter-title {
            font-size: clamp(0.84rem, 0.78rem + 0.3vw, 0.95rem);
        }
        .main-table-header .modern-search-box {
            min-width: 0;
            width: auto;
            flex: 1 1 0;
        }
        .main-table-header .modern-search-input {
            height: clamp(40px, 11vw, 44px);
            font-size: clamp(0.8rem, 0.76rem + 0.2vw, 0.85rem);
        }
        .main-table-header .btn-filter-chip {
            flex: 0 0 auto;
            font-size: clamp(0.78rem, 0.74rem + 0.2vw, 0.84rem);
        }

        /* The pager and the empty plate get the same comfortable rhythm as the
           rest of the phone UI: 44px page taps, a readable paragraph width and
           no oversized empty padding. */
        .ledger-pager { padding: 0.85rem 0.9rem; }
        .ledger-pager .pagination { flex-wrap: wrap; justify-content: flex-end; }
        .ledger-pager .page-link { min-width: 44px; min-height: 44px; }
        .empty-state { padding: 1.75rem 1rem !important; }
        .empty-state p { max-width: min(100%, 34rem); margin-left: auto; margin-right: auto; }
        .empty-state .btn { min-height: 44px; }

        /* Thumbs, not mice: the row's actions reach a 44px target without
           making the cards any taller than they already are. */
        .officer-violations-table tbody td.col-actions .btn {
            min-height: 44px;
            min-width: 44px;
        }
        .officer-violations-table tbody td.col-actions a.btn.rounded-circle {
            width: 44px !important;
            height: 44px !important;
        }
        .officer-violations-table tbody td {
            padding-left: 0.9rem;
            padding-right: 0.9rem;
        }
        /* Record / edit citation: the header and footer stay within reach
           while the long form scrolls between them, so Save is never a
           2,800px scroll away from the field being filled. */
        #recordViolationModal .modal-content,
        #editViolationModal .modal-content {
            display: flex;
            flex-direction: column;
            max-height: calc(100vh - 2rem);
            max-height: calc(100dvh - 2rem);
        }
        #recordViolationModal .modal-body,
        #editViolationModal .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* The form's own action bar rides along at the bottom of that scroll,
           so Save & Print Ticket stays under the thumb the whole way down a
           2,700px ticket instead of hiding at the end of it. */
        #recordViolationModal .tct-modal-card .d-flex.justify-content-end.gap-2.border-top,
        #editViolationModal .tct-modal-card .d-flex.justify-content-between.border-top {
            position: sticky;
            bottom: 0;
            z-index: 3;
            background: #ffffff;
            margin-top: 0.75rem;
            padding-bottom: 0.35rem;
            box-shadow: 0 -10px 14px -10px rgba(15, 23, 42, 0.25);
        }
        #editViolationModal .tct-modal-card .d-flex.justify-content-between.border-top {
            flex-wrap: wrap;
            gap: 0.35rem 0.75rem;
        }
        #editViolationModal .tct-modal-card .d-flex.justify-content-between.border-top .d-flex.gap-2 {
            flex: 1 1 auto;
            justify-content: flex-end;
            flex-wrap: wrap;
        }
        #editViolationModal .tct-modal-card .d-flex.justify-content-between.border-top .d-flex.gap-2 .btn {
            min-height: 44px;
        }

        /* A table box keeps its own column widths even after its rows become
           cards, so every card stayed a quarter of the width and its content
           spilled out sideways (the vehicle name broke letter by letter).
           Making the table and its body blocks lets each card take the whole
           column - the same fix the payment list already uses. */
        .officer-violations-table,
        .officer-violations-table tbody {
            display: block;
            width: 100%;
            min-width: 0;
            table-layout: auto;
        }
        .officer-violations-table tbody tr,
        .officer-violations-table tbody td {
            width: 100%;
            box-sizing: border-box;
        }
        .officer-violations-table tbody td {
            row-gap: 0.35rem;
            flex-wrap: wrap;
        }
        .officer-violations-table tbody td::before {
            max-width: 45%;
        }
        .officer-violations-table tbody td > * {
            min-width: 0;
            max-width: 100%;
        }
        /* Label left, value right: the value side takes the rest of the row
           and parks its pills at the trailing edge instead of hugging the
           label with dead space on the far side. */
        .officer-violations-table tbody td:not([data-label="Violator"]) > div {
            flex: 1 1 auto;
            text-align: right;
        }
        .officer-violations-table tbody td .ledger-vehicle,
        .officer-violations-table tbody td .ledger-state {
            align-items: flex-end;
        }
        .officer-violations-table tbody td .ledger-vehicle-meta {
            align-items: flex-end;
            text-align: right;
        }
        .officer-violations-table tbody td .ledger-state-chips {
            justify-content: flex-end;
        }
    }

    @media (max-width: 575.98px) {
        /* The title owns its line and the three chips scroll sideways as one
           row, instead of a lonely chip dropping to a second line. */
        .main-table-header .ledger-filter-title { flex: 0 0 100%; }
        /* Three equal segments: the icon steps out so the label and count
           keep their full words down to 320px. */
        .ledger-filter-chips .btn-filter-chip > i { display: none; }
        .ledger-filter-chips .btn-filter-chip { gap: 5px; }
        .ledger-filter-chips {
            width: 100%;
            min-width: 0;
            flex-wrap: nowrap;
            overflow-x: auto;
            padding-bottom: 2px;
            scrollbar-width: none;
            -ms-overflow-style: none;
            -webkit-overflow-scrolling: touch;
            /* Proximity snapping keeps a chip centred after a swipe without
               hijacking the scroll the way mandatory snapping does. */
            scroll-snap-type: x proximity;
        }
        .ledger-filter-chips::-webkit-scrollbar { display: none; }
        .ledger-filter-chips .btn-filter-chip { flex: 0 0 auto; scroll-snap-align: start; }
    }

    /* A lifted row is a hover state, not a pressed one: touch screens would
       otherwise keep it stuck after a tap. The warning signs keep their full
       colour on those screens, they just stop moving. */
    @media (hover: none), (pointer: coarse) {
        .officer-violations-table tbody tr:hover { transform: none !important; }
        .btn-filter-chip:hover,
        .ledger-sanction-warn:hover { transform: none; }
        .officer-violations-table .btn-ledger-add--danger:hover .ledger-add-warn,
        .officer-violations-table .btn-ledger-add--danger:focus-visible .ledger-add-warn { transform: none; }
    }

    @media (prefers-reduced-motion: reduce) {
        .ledger-sanction-warn,
        .ledger-sanction-warn i,
        .ledger-add-warn,
        .btn-ledger-warn-sign,
        .btn-filter-chip,
        .btn-filter-chip > i { transition: none !important; }
        .btn-filter-chip.active { animation: none !important; }
        .btn-filter-chip:hover,
        .btn-filter-chip:active,
        .ledger-sanction-warn:hover,
        .ledger-sanction-warn:focus-visible { transform: none !important; }
        .ledger-sanction-warn:hover i,
        .ledger-sanction-warn:focus-visible i,
        .officer-violations-table .btn-ledger-view--danger:hover .btn-ledger-warn-sign,
        .officer-violations-table .btn-ledger-view--danger:focus-visible .btn-ledger-warn-sign,
        .officer-violations-table .btn-ledger-add--danger:hover .ledger-add-warn,
        .officer-violations-table .btn-ledger-add--danger:focus-visible .ledger-add-warn { animation: none !important; }
    }

    /* ── MOBILE: compact enforcer ledger cards ─────────────────────
       The phone card was three stacked rows with the caption on the left
       and its value pinned to the far right, so a 400px card had a dead
       gap in the middle and the View / + buttons on a row of their own.
       Grid reorders the same four cells at phone widths only: the name
       and its actions share the first line, and each detail's caption
       sits on the same line as its left-aligned value. Desktop uses the
       normal table. */
    @media (max-width: 767.98px) {
        .officer-violations-table tbody tr {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            grid-template-areas:
                "identity actions"
                "vehicle  vehicle"
                "status   status";
            column-gap: 0.5rem;
            padding: 0.75rem 0.9rem;
        }
        .officer-violations-table tbody td:nth-child(1) { grid-area: identity; align-self: center; }
        .officer-violations-table tbody td:nth-child(2) { grid-area: vehicle; }
        .officer-violations-table tbody td:nth-child(3) { grid-area: status; }
        .officer-violations-table tbody td:nth-child(4) { grid-area: actions; align-self: center; }

        /* Caption on the card's left edge with the value beside it. The
           caption must stay natural-width: forcing it to 100% collapsed
           the value div to zero width and wrapped text letter by letter. */
        .officer-violations-table tbody td::before {
            display: block;
            flex: 0 0 auto;
            width: auto;
            max-width: none;
            margin: 0 0.45rem 0 0;
        }
        .officer-violations-table tbody td[data-label="Violator"]::before,
        .officer-violations-table tbody td[data-label="Actions"]::before { display: none; }
        .officer-violations-table tbody td:not([data-label="Violator"]):not([data-label="Actions"]) > div {
            flex: 1 1 100%;
            text-align: left;
            max-width: 100%;
        }
        .officer-violations-table tbody td .ledger-vehicle,
        .officer-violations-table tbody td .ledger-state,
        .officer-violations-table tbody td .ledger-vehicle-meta,
        .officer-violations-table tbody td .ledger-state-chips {
            align-items: flex-start;
            text-align: left;
        }
        /* Pending and Paid sit side by side and wrap only when they must. */
        .officer-violations-table tbody td .ledger-state-chips {
            flex-direction: row;
            flex-wrap: wrap;
            justify-content: flex-start;
        }
        .officer-violations-table tbody td:nth-child(2),
        .officer-violations-table tbody td:nth-child(3) {
            padding: 0.55rem 0 0;
            border-top: 1px solid #f1f5f9;
            border-bottom: 0;
        }
        [data-bs-theme="dark"] .officer-violations-table tbody td:nth-child(2),
        [data-bs-theme="dark"] .officer-violations-table tbody td:nth-child(3) { border-top-color: #1e293b; }
        .officer-violations-table tbody td.col-actions {
            padding: 0 !important;
            border: 0 !important;
            justify-content: flex-end;
        }
        .officer-violations-table tbody td.col-actions .d-inline-flex {
            gap: 0.35rem;
            flex-wrap: nowrap;
        }
        .officer-violations-table tbody td.col-actions a.btn-white {
            padding-left: 0.6rem;
            padding-right: 0.6rem;
        }
        /* The empty-state row is a single colspan cell, not a record card. */
        .officer-violations-table tbody tr#noTableDataRow { display: block; }
        .officer-violations-table tbody #noTableDataRow td {
            display: block;
            width: 100%;
            padding: 1rem !important;
        }
        .officer-violations-table tbody #noTableDataRow td::before { display: none !important; }
    }

    /* ── MOBILE LEDGER: FINAL REFINEMENT (iOS + Android) ───────────────
       Kept last in this sheet so it wins over the earlier phone rules
       without rewriting them. Fluid, token-based values let the same
       cards fit a 320px Android, a 430px iPhone and landscape, with
       44pt/48dp tap targets and the shell's existing safe-area gutters. */
    @media (max-width: 767.98px) {
        :root {
            --ledger-gutter: clamp(0.5rem, 2.2vw, 0.75rem);
            --ledger-card-pad: clamp(0.7rem, 3vw, 0.95rem);
            --ledger-rule: #eef2f7;
        }

        /* The sticky shell bar already says "My Recorded Violations".
           Hiding the duplicate title gives the filters a clean first row. */
        .main-table-header .ledger-filter-title { display: none !important; }
        .main-table-header > div,
        .main-table-header .ledger-filter { width: 100%; min-width: 0; }

        /* Three filters share the width evenly — no sideways scrolling on a
           normal phone, but the chips still wrap if text scaling demands it. */
        .ledger-filter-chips {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 3px;
            width: 100%;
            overflow: visible !important;
            padding: 4px !important;
            scroll-snap-type: none !important;
        }
        .ledger-filter-chips .btn-filter-chip {
            justify-content: center;
            min-height: var(--ui-tap);
            padding: 0.4rem 0.35rem;
            font-size: clamp(0.74rem, 0.7rem + 0.2vw, 0.84rem);
            white-space: nowrap;
        }

        /* Search keeps the leftover width; the primary action keeps its full
           label, so neither gets squeezed into an unreadable stub. */
        .main-table-header .modern-search-box {
            flex: 1 1 auto;
            width: auto;
            min-width: 0;
        }
        .main-table-header .modern-search-input {
            width: 100%;
            min-width: 0;
            min-height: var(--ui-tap);
        }
        /* Phones use the centred + in the enforcer dock as the single add
           action. The labelled header button returns at desktop widths. */
        .main-table-header .btn-new-violation { display: none !important; }

        /* Fluid gutters that stay in step with the shell's safe-area padding. */
        .container-fluid {
            padding-left: var(--ledger-gutter);
            padding-right: var(--ledger-gutter);
        }

        /* A table box keeps its column widths even after the rows turn into
           cards; making the table/body blocks lets each card fill the width. */
        .officer-violations-table,
        .officer-violations-table tbody {
            display: block !important;
            width: 100%;
            min-width: 0;
            table-layout: auto;
        }
        .officer-violations-table tbody tr,
        .officer-violations-table tbody td {
            width: 100%;
            box-sizing: border-box;
        }

        /* One compact record per card: identity + actions on the first line,
           then two label/value rows. No dead gap in the middle. */
        .officer-violations-table tbody tr {
            grid-template-areas:
                "identity actions"
                "vehicle  vehicle"
                "status   status";
            column-gap: var(--ui-space-2);
            row-gap: clamp(0.4rem, 1.6vw, 0.6rem);
            padding: var(--ledger-card-pad);
            border-radius: var(--ui-radius-lg);
            margin-bottom: var(--ui-space-3);
            box-sizing: border-box;
        }

        /* Name and optional sanction badge flow together; the licence sits
           directly underneath. Actions pin to the top-right instead of
           floating mid-card when the name wraps to two lines. */
        .officer-violations-table tbody td:nth-child(1) {
            grid-area: identity;
            align-self: start;
            display: block;
            padding: 0 !important;
            border: 0 !important;
        }
        .officer-violations-table tbody td:nth-child(1) .ledger-identity-text { min-width: 0; }
        .officer-violations-table tbody td:nth-child(1) .driver-name-text {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.2rem 0.4rem;
        }
        .officer-violations-table tbody td:nth-child(1) .driver-name-text > span:first-child { min-width: 0; }
        .officer-violations-table tbody td:nth-child(1) .ledger-license { margin-top: 0.15rem; }

        .officer-violations-table tbody td.col-actions {
            grid-area: actions;
            align-self: start;
            padding: 0 !important;
            border: 0 !important;
        }
        .officer-violations-table tbody td.col-actions .d-inline-flex {
            gap: var(--ui-space-2);
            flex-wrap: nowrap;
        }

        /* Caption and value on the SAME line: a fluid-width caption column
           keeps every value aligned, even when a long value wraps. */
        .officer-violations-table tbody td::before {
            flex: 0 0 clamp(5.25rem, 26vw, 6.75rem);
            width: auto;
            max-width: none;
            margin: 0.1rem var(--ui-space-2) 0 0;
            font-size: 0.68rem;
            line-height: 1.45;
        }
        .officer-violations-table tbody td:nth-child(2),
        .officer-violations-table tbody td:nth-child(3) {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 0.3rem var(--ui-space-2);
            padding: var(--ui-space-3) 0 0 !important;
            border: 0 !important;
            border-top: 1px solid var(--ledger-rule) !important;
            min-width: 0;
        }
        .officer-violations-table tbody td:not([data-label="Violator"]):not([data-label="Actions"]) > div {
            flex: 1 1 auto;
            min-width: 0;
            max-width: 100%;
            text-align: left;
        }

        /* Plate, vehicle and MTOP sit inline and wrap as one unit. */
        .officer-violations-table tbody td .ledger-vehicle {
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.3rem 0.5rem;
        }
        .officer-violations-table tbody td .ledger-vehicle-meta {
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.1rem 0.5rem;
        }

        /* One row of status pills; they wrap only when they must. */
        .officer-violations-table tbody td .ledger-state-chips {
            flex-direction: row;
            flex-wrap: wrap;
            justify-content: flex-start;
            gap: 0.3rem;
        }

        /* The three-strike marker belongs to the whole card, not just the
           name cell, so the red spine runs the full height on phones too. */
        .officer-violations-table tbody tr.row-third-sanction {
            position: relative;
            box-shadow: inset 3px 0 0 #dc2626;
        }
        .officer-violations-table tbody tr.row-third-sanction td:first-child { box-shadow: none; }
        .officer-violations-table tbody tr.row-third-sanction:hover {
            box-shadow: inset 3px 0 0 #dc2626, 0 4px 14px rgba(15, 23, 42, 0.08);
        }

        [data-bs-theme="dark"] { --ledger-rule: #1e293b; }
        [data-bs-theme="dark"] .officer-violations-table tbody td:nth-child(2),
        [data-bs-theme="dark"] .officer-violations-table tbody td:nth-child(3) {
            border-top-color: #1e293b !important;
        }
    }

    /* Android's 48dp guideline; iOS's 44pt target is already met above.
       Coarse pointers get the larger, thumb-friendly value throughout. */
    @media (max-width: 767.98px) and (pointer: coarse) {
        .ledger-filter-chips .btn-filter-chip,
        .officer-violations-table tbody td.col-actions .btn {
            min-height: var(--ui-tap-lg);
        }
        .officer-violations-table tbody td.col-actions a.btn.rounded-circle {
            width: var(--ui-tap-lg) !important;
            height: var(--ui-tap-lg) !important;
        }
    }

    /* 320–340px Androids: tighter chips and a shorter caption column. */
    @media (max-width: 359.98px) {
        .ledger-filter-chips { gap: 2px; padding: 3px !important; }
        .ledger-filter-chips .btn-filter-chip { padding-left: 0.25rem; padding-right: 0.25rem; }
        .officer-violations-table tbody td::before { flex-basis: 5rem; }
    }

    /* Landscape phones: reclaim vertical space without shrinking targets. */
    @media (max-width: 767.98px) and (max-height: 500px) {
        .officer-violations-table tbody tr {
            row-gap: 0.25rem;
            padding: 0.5rem var(--ui-space-3);
        }
        .officer-violations-table tbody td:nth-child(2),
        .officer-violations-table tbody td:nth-child(3) { padding-top: 0.4rem !important; }
    }
</style>


<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function printTicket(url) {
        // iOS Safari cannot run window.print() inside a hidden iframe, so on
        // phones the ticket opens in this tab instead; it triggers the print
        // dialog itself and the Back button returns here.
        if (/Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '')) {
            window.location.href = url;
            return;
        }

        // Remove existing print iframe if it exists
        const existing = document.getElementById('print-iframe');
        if (existing) existing.remove();

        const iframe = document.createElement('iframe');
        iframe.id = 'print-iframe';
        iframe.style.display = 'none';
        iframe.src = url;
        document.body.appendChild(iframe);
        
        // Cleanup after a delay (ensuring print dialog has been handled)
        setTimeout(() => {
            if (document.getElementById('print-iframe')) {
                document.getElementById('print-iframe').remove();
            }
        }, 10000);
    }
    <?= $this->include('officer/partials/record_ticket_modal_script') ?>

    // ═══ 1-CLICK COPY TICKET ID ═════════════════════════════════
    window.copyTicketId = function(ticketId, el) {
        if (!ticketId || ticketId === 'N/A') return;
        navigator.clipboard.writeText(ticketId).then(() => {
            el.classList.add('copied');
            const originalHTML = el.innerHTML;
            el.innerHTML = `<i class="bi bi-check2 text-success me-1"></i>Copied!`;
            setTimeout(() => {
                el.innerHTML = originalHTML;
                el.classList.remove('copied');
            }, 1800);
        }).catch(() => {});
    };

    // ═══ INTERACTIVE SEARCH & FILTER CHIPS ══════════════════════
    const tableSearchInput = document.getElementById('tableSearchInput');
    const btnClearSearch = document.getElementById('btnClearSearch');
    let currentStatusFilter = <?= json_encode($statusFilter ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    // Search and status changes load server-filtered results in place. The
    // page does not reload: the table and pager are swapped in, and the query
    // string is updated for refreshes and pagination.
    let ledgerInFlight = null;

    const ledgerSwap = function(status, search) {
        const table   = document.getElementById('officerViolationTable');
        const results = document.getElementById('ledgerResults');
        const url     = new URL(window.location.href);
        const searchValue = (typeof search === 'string' ? search : (tableSearchInput?.value || '')).trim();

        if (status) {
            url.searchParams.set('status', status);
        } else {
            url.searchParams.delete('status');
        }

        if (searchValue) {
            url.searchParams.set('search', searchValue);
        } else {
            url.searchParams.delete('search');
        }

        for (const key of Array.from(url.searchParams.keys())) {
            if (key === 'page' || key === 'violations' || /^page_/i.test(key)) {
                url.searchParams.delete(key);
            }
        }

        if (!table || !results) {
            if (window.AppNavigation) window.AppNavigation.navigate(url.toString(), { skipCache: true });
            else window.location.assign(url.toString());
            return;
        }

        if (ledgerInFlight) ledgerInFlight.abort();

        const controller = new AbortController();
        ledgerInFlight   = controller;
        results.classList.add('is-updating');

        fetch(url.toString(), {
            signal: controller.signal,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function(response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.text();
            })
            .then(function(html) {
                const doc        = new DOMParser().parseFromString(html, 'text/html');
                const nextTable  = doc.getElementById('officerViolationTable');
                const nextChips  = doc.querySelector('.ledger-filter-chips');
                const nextResult = doc.getElementById('ledgerResults');

                if (!nextTable || !nextChips || !nextResult) throw new Error('no swap target');

                const chipsNow = document.querySelector('.ledger-filter-chips');
                if (chipsNow) chipsNow.replaceWith(nextChips);
                results.replaceWith(nextResult);

                /* The old chip was just replaced, so hand focus to the new
                   active one instead of dropping keyboard users at the top. */
                const activeChip = document.querySelector('.ledger-filter-chips .btn-filter-chip.active');
                if (activeChip) activeChip.focus({ preventScroll: true });

                currentStatusFilter = status;

                window.history.pushState({ ledgerStatus: status }, '', url.toString());
            })
            .catch(function(error) {
                if (error && error.name === 'AbortError') return;
                if (window.AppNavigation) window.AppNavigation.navigate(url.toString(), { skipCache: true });
                else window.location.assign(url.toString());
            })
            .finally(function() {
                if (ledgerInFlight === controller) ledgerInFlight = null;
                const fresh = document.getElementById('ledgerResults');
                if (fresh) fresh.classList.remove('is-updating');
            });
    };

    document.addEventListener('click', function(event) {
        const chip = event.target.closest && event.target.closest('.ledger-filter-chips .btn-filter-chip');
        if (!chip) return;

        event.preventDefault();
        ledgerSwap((chip.dataset.status || '').toLowerCase(), tableSearchInput?.value || '');
    });

    const updateSearchControls = () => {
        const keyword = (tableSearchInput?.value || '').toLowerCase().trim();

        if (btnClearSearch) {
            if (keyword.length > 0) {
                btnClearSearch.classList.remove('d-none');
            } else {
                btnClearSearch.classList.add('d-none');
            }
        }
    };

    let searchTimer = null;
    tableSearchInput?.addEventListener('input', function() {
        updateSearchControls();
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(function() {
            ledgerSwap(currentStatusFilter, tableSearchInput.value);
        }, 80);
    });

    if (btnClearSearch) {
        btnClearSearch.addEventListener('click', function() {
            if (tableSearchInput) {
                tableSearchInput.value = '';
                updateSearchControls();
                window.clearTimeout(searchTimer);
                ledgerSwap(currentStatusFilter, '');
                tableSearchInput.focus();
            }
        });
    }

    updateSearchControls();

    // The in-place navigator dispatches pagehide before swapping screens.
    // Cancel the debounce and any in-flight ledger fetch so the next section
    // is not queued behind a request for the screen being left.
    window.addEventListener('pagehide', function() {
        window.clearTimeout(searchTimer);
        if (ledgerInFlight) {
            ledgerInFlight.abort();
            ledgerInFlight = null;
        }
    });

    // ═══ ANIMATED COUNTERS FOR STAT CARDS ═══════════════════════
    document.querySelectorAll('.stat-counter-value').forEach(el => {
        const val = parseInt(el.textContent.replace(/[^0-9]/g, ''), 10);
        if (isNaN(val) || el.textContent.includes('₱')) return;
        let start = null;
        const target = val;
        const step = ts => {
            if (!start) start = ts;
            const p = Math.min((ts - start) / 800, 1);
            el.textContent = Math.round((1 - Math.pow(1 - p, 3)) * target);
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });

    const cancelViolationModalEl = document.getElementById('cancelViolationModal');
    const cancelViolationForm = document.getElementById('cancelViolationForm');
    if (cancelViolationModalEl && cancelViolationForm) {
        const cancelViolationModal = new bootstrap.Modal(cancelViolationModalEl);
        // Delegated: the ledger rows are replaced in place when a status chip
        // is chosen, so a handler bound to each button would go stale.
        document.addEventListener('click', function(event) {
            const btn = event.target.closest && event.target.closest('.btn-cancel-violation');
            if (!btn) return;

            const id = btn.dataset.id;
            cancelViolationForm.action = `<?= base_url('officer/cancel') ?>/${id}`;
            cancelViolationModal.show();
        });
        cancelViolationForm.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Cancelling...';
            }
        });
    }

<?= $this->include('officer/partials/edit_ticket_modal_script') ?>

    const deleteModalEl = document.getElementById('deleteViolationModal');
    const deleteForm = document.getElementById('deleteViolationForm');
    if (deleteModalEl && deleteForm) {
        const deleteModal = new bootstrap.Modal(deleteModalEl);
        document.addEventListener('click', function(event) {
            const btn = event.target.closest && event.target.closest('.btn-delete-violation');
            if (!btn) return;

            const id = btn.dataset.id;
            deleteForm.action = `<?= base_url('officer/delete') ?>/${id}`;
            deleteModal.show();
        });
        deleteForm.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Deleting...';
            }
        });
    }

    // Elevate row stacking context dynamically whenever action dropdown opens
    // Delegated so the rows surviving a chip switch keep their stacking fix.
    document.addEventListener('show.bs.dropdown', function (event) {
        const dropdownEl = event.target.closest && event.target.closest('.officer-violations-table .dropdown');
        if (!dropdownEl) return;
        const tr = dropdownEl.closest('tr');
        if (tr) {
            tr.classList.add('has-open-dropdown');
            tr.style.zIndex = '1065';
        }
    });
    document.addEventListener('hidden.bs.dropdown', function (event) {
        const dropdownEl = event.target.closest && event.target.closest('.officer-violations-table .dropdown');
        if (!dropdownEl) return;
        const tr = dropdownEl.closest('tr');
        if (tr) {
            tr.classList.remove('has-open-dropdown');
            tr.style.zIndex = '';
        }
    });

    // Auto-close open action dropdowns upon scrolling page or table container so menus never float or follow screen
    const closeOpenActionDropdowns = () => {
        document.querySelectorAll('.officer-violations-table .dropdown-menu.show').forEach(menu => {
            const toggle = menu.closest('.dropdown')?.querySelector('[data-bs-toggle="dropdown"]');
            if (toggle && typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                const instance = bootstrap.Dropdown.getInstance(toggle);
                if (instance) {
                    instance.hide();
                }
            }
        });
    };
    window.addEventListener('scroll', closeOpenActionDropdowns, { passive: true });
    document.querySelectorAll('.table-responsive').forEach(el => {
        el.addEventListener('scroll', closeOpenActionDropdowns, { passive: true });
    });

    // Subtle premium tilt interaction, consistent with admin.
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.analytics-tilt').forEach(card => {
        card.addEventListener('mousemove', (e) => {
            if (reducedMotion) return;
            const rect = card.getBoundingClientRect();
            const px = (e.clientX - rect.left) / rect.width;
            const py = (e.clientY - rect.top) / rect.height;
            const rotateY = (px - 0.5) * 4;
            const rotateX = (0.5 - py) * 4;
            card.style.transform = `perspective(900px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) translateY(-2px)`;
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });
    });

    // The centred + in the enforcer tab bar is a persistent quick action:
    // it opens the same "Record New Violation" modal as the header button,
    // so it never needs to hide while the ledger scrolls.

    // Payments are recorded at the cashier in another tab, so check the bell
    // faster while this ledger is the active screen. The in-place navigator
    // records page timers and clears them when the section is swapped.
    if (window.AppNotifications && typeof window.AppNotifications.refresh === 'function') {
        window.setInterval(function() {
            window.AppNotifications.refresh();
        }, 20000);
    }

    // Auto-open the form for validation errors or when recording another
    // violation for a prefilled violator.
    <?php if (session()->getFlashdata('error') || session()->getFlashdata('errors') || ! empty($prefillViolator)): ?>
        bootstrap.Modal.getOrCreateInstance(document.getElementById('recordViolationModal')).show();
    <?php endif; ?>


</script>
<?= $this->endSection() ?>
