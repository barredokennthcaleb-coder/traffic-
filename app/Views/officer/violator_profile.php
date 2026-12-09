<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?><?= esc($title ?? 'Violator Records') ?> - Traffic System<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4 vp-page" style="font-family: 'Inter', system-ui, sans-serif;">

    <!-- TOP HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3 no-print violator-page-head">
        <div class="d-flex align-items-center gap-3 violator-head-main">
            <a href="<?= base_url('officer/violations') ?>" class="btn btn-outline-secondary btn-sm rounded-3 px-3 shadow-sm violator-back-btn btn-back-electric">
                <i class="bi bi-arrow-left me-1"></i> Back to Violations
            </a>
            <h4 class="mb-0 fw-bold d-flex align-items-center gap-2 violator-page-title" style="color: #0f172a;">
                <i class="bi bi-person-lines-fill text-primary"></i> Violator Records
            </h4>
        </div>
    </div>

    <!-- PRINT ONLY HEADER -->
    <div class="print-header d-none text-center mb-4">
        <h3 class="fw-bold mb-0">CITY TRAFFIC MANAGEMENT OFFICE (CTRAMO)</h3>
        <h5 class="text-secondary mb-1">Kabankalan City, Negros Occidental</h5>
        <h4 class="fw-bold mt-2">OFFICIAL VIOLATOR APPREHENSION &amp; OFFENSE RECORD</h4>
        <p class="small text-muted">Generated on <?= date('F d, Y h:i A') ?></p>
        <hr style="border-top: 2px solid #000;">
    </div>

    <!-- ═══ PROFILE HERO — the same banner the admin violator profile wears,
         carrying this violator's standing: outcome dot, badge and money HUD ═══ -->
    <?php
        // The friendly record route (officer/violator/{driver}) still renders
        // this view without the dossier summary; keep it working.
        $summary           = $summary ?? [];
        $vehicles          = $vehicles ?? [];
        $violatorId        = (int) ($violatorId ?? ($violator['id'] ?? 0));
        $editTicket        = $editTicket ?? null;
        $ticketInfractions = $ticketInfractions ?? [];

        // ── Dossier identity ─────────────────────────────────────────────
        // The model supplies this page the same dossier as the administrator's
        // violator view: person, live tickets and associated vehicles.
        $fullName = trim((string) ($violator['driver_name'] ?? ''));

        if ($fullName === '') {
            $fullName = trim(implode(' ', array_filter([
                $violator['first_name'] ?? '',
                $violator['middle_name'] ?? '',
                $violator['last_name'] ?? '',
            ], static fn ($part) => trim((string) $part) !== '')));
        }

        if ($fullName === '') {
            $fullName = 'Unknown Violator';
        }

        $isPlaceholder = static fn ($value): bool => \App\Libraries\ViolatorIdentity::isPlaceholder((string) $value);
        $license = trim((string) ($violator['license_number'] ?? ''));
        $plate   = trim((string) ($violator['license_plate'] ?? ''));
        $vehicle = trim((string) ($violator['vehicle_type'] ?? ''));
        $mtop    = trim((string) ($violator['mtop_number'] ?? ''));
        $address = trim((string) ($violator['address'] ?? ''));

        // Photo state for this violator: the stored filename only renders when
        // the file is actually on disk, otherwise the initials wordmark stands
        // in. Upload controls appear only for a registered violator.
        $photoViolatorId = (int) ($violatorId ?? ($violator['id'] ?? 0));
        $photoFile       = trim((string) ($violator['profile_image'] ?? ''));
        $hasPhoto        = $photoFile !== '' && is_file(FCPATH . 'uploads/violators/' . $photoFile);
        $photoUrl        = $hasPhoto ? base_url('uploads/violators/' . $photoFile) : '';

        // Two letters (first + last name), matching the ledger rows.
        $heroWords = array_values(array_filter(preg_split('/\s+/', $fullName) ?: []));
        if ($heroWords === []) {
            $heroInitials = 'VS';
        } elseif (count($heroWords) === 1) {
            $heroInitials = mb_strtoupper(mb_substr($heroWords[0], 0, 2));
        } else {
            $heroInitials = mb_strtoupper(
                mb_substr($heroWords[0], 0, 1)
                . mb_substr($heroWords[count($heroWords) - 1], 0, 1)
            );
        }

        // ── Outcome summary ──────────────────────────────────────────────
        // The hero, the dot and the money line are organized around this
        // person's standing on record — Pending, Settled or Cancelled — and
        // read the same totals the Ticket History below shows.
        if ($summary === []) {
            // Friendly record route: rebuild the figures from its history.
            $summary = [
                'attempt_count'          => count($tickets ?? []),
                'cancelled_ticket_count' => 0,
                'pending_ticket_count'   => (int) ($violator['pending_tickets'] ?? 0),
                'paid_ticket_count'      => (int) ($violator['paid_tickets'] ?? 0),
                'infraction_count'       => (int) ($violator['total_infractions'] ?? 0),
                'total_fines'            => (float) ($violator['total_fines'] ?? 0),
                'total_paid'             => (float) ($violator['paid_fines'] ?? 0),
                'balance'                => (float) ($violator['pending_fines'] ?? 0),
                'last_violation_at'      => $violator['last_violation_at'] ?? null,
            ];
        }

        $assessed        = (float) ($summary['total_fines'] ?? 0);
        $balance         = (float) ($summary['balance'] ?? 0);
        $paidTotal       = (float) ($summary['total_paid'] ?? 0);
        $ticketCount     = count($tickets ?? []);
        $infractionCount = (int) ($summary['infraction_count'] ?? 0);
        $sanctionCount   = (int) ($summary['attempt_count'] ?? 0);
        $onlyCancelled   = $ticketCount === 0 && (int) ($summary['cancelled_ticket_count'] ?? 0) > 0;

        $anyOpen     = ((int) ($summary['pending_ticket_count'] ?? 0)) > 0 || $balance > 0;
        $anySettled  = ((int) ($summary['paid_ticket_count'] ?? 0)) > 0 || $paidTotal > 0;
        $outcomeTone = $anyOpen ? 'pending' : ($anySettled ? 'paid' : 'cancelled');

        $outcomeLabel    = $outcomeTone === 'paid' ? 'Settled' : ($outcomeTone === 'cancelled' ? 'Cancelled' : 'Pending');
        $outcomeHeadline = match ($outcomeTone) {
            'paid'      => 'ALL CITATIONS SETTLED',
            'cancelled' => 'CITATIONS CANCELLED',
            default     => 'PENDING SETTLEMENT',
        };
        $moneyValue = $outcomeTone === 'paid' ? $paidTotal : ($outcomeTone === 'cancelled' ? 0.0 : $balance);
        $moneyLabel = $outcomeTone === 'paid' ? 'settled in full' : ($outcomeTone === 'cancelled' ? 'nothing due' : 'outstanding');

        // Newest citation (tickets are sorted newest first) feeds the "last
        // apprehension" line with a real date and place.
        $lastTicket   = $tickets[0] ?? null;
        $lastDate     = !empty($summary['last_violation_at'])
            ? date('M d, Y', strtotime((string) $summary['last_violation_at']))
            : (!empty($lastTicket['violation_date']) ? date('M d, Y', strtotime((string) $lastTicket['violation_date'])) : '—');
        $lastLocation = trim((string) ($lastTicket['location'] ?? ''));

        // Read the sanction count before the hero so the bar itself can carry
        // the escalated state (3rd sanction or later) for the hover colour.
        $heroSanctionCount = $sanctionCount;

        // The hero markup below reads the person's standing from the dossier
        // summary, so keep the fields it expects in one place.
        $violator['name']            = $fullName;
        $violator['attempts']        = $sanctionCount;
        $violator['sanction_record'] = sanction_label($sanctionCount);
        $violator['total_fines']     = $assessed;
        $violator['pending_fines']   = $balance;
        $violator['paid_fines']      = $paidTotal;
        $violator['total_tickets']   = $ticketCount;
        $violator['total_infractions'] = $infractionCount;
        $violator['pending_tickets'] = (int) ($summary['pending_ticket_count'] ?? 0);
        $violator['paid_tickets']    = (int) ($summary['paid_ticket_count'] ?? 0);

        // Empty placeholders read as missing data, not as a licence or plate.
        if ($isPlaceholder($license)) {
            $violator['license_number'] = '';
        }
        if ($isPlaceholder($plate)) {
            $violator['license_plate'] = '';
        }
        if ($isPlaceholder($vehicle)) {
            $violator['vehicle_type'] = '';
        }
        if ($isPlaceholder($mtop)) {
            $violator['mtop_number'] = '';
        }
    ?>
    <div class="vp-hero premium-reveal<?= $heroSanctionCount >= 3 ? ' is-third-sanction' : '' ?>" style="--reveal-delay:0s;">
        <div class="vp-hero-orb vp-hero-orb-1"></div>
        <div class="vp-hero-orb vp-hero-orb-2"></div>
        <div class="vp-hero-orb vp-hero-orb-3"></div>
        <div class="vp-hero-content">

            <!-- Photo: the uploaded picture, or the initials wordmark -->
            <div class="vp-hero-avatar-wrap" title="<?= $photoViolatorId > 0 ? 'Click or tap to change the photo' : 'Violator photo' ?>">
                <div class="vp-avatar-display" id="violatorAvatarDisplay">
                    <?php if ($hasPhoto): ?>
                        <img src="<?= esc($photoUrl) ?>" alt="Violator photo" class="vp-avatar-img" id="violatorAvatarImg">
                    <?php else: ?>
                        <span class="vp-avatar-initials" id="violatorAvatarInitials"><?= esc($heroInitials) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($photoViolatorId > 0): ?>
                    <label for="violatorPhotoInput" class="vp-avatar-overlay" title="Upload photo">
                        <i class="bi bi-camera-fill"></i><span>Change</span>
                    </label>
                    <div class="vp-avatar-spinner d-none" id="violatorPhotoSpinner">
                        <div class="spinner-border text-light" style="width:1.6rem;height:1.6rem;" role="status"><span class="visually-hidden">Uploading...</span></div>
                    </div>
                <?php endif; ?>
                <span class="vp-outcome-dot vp-outcome-dot--<?= esc($outcomeTone) ?>" title="<?= esc($outcomeLabel) ?>"></span>
            </div>

            <!-- Identity -->
            <div class="vp-hero-info">
                <div class="vp-hero-eyebrow">
                    <span class="vp-hero-eyebrow-rule" aria-hidden="true"></span>
                    <span>Violator Record</span>
                    <span class="vp-hero-eyebrow-dot" aria-hidden="true">&middot;</span>
                    <span>Apprehension History</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h2 class="vp-hero-name mb-0"><?= esc($violator['name']) ?></h2>
                    <?php if (!empty($violator['license_plate']) && !in_array(strtolower(trim($violator['license_plate'])), ['no', 'none', 'n/a', '-'])): ?>
                        <span class="vp-hero-plate"><?= tricycle_icon('me-1') ?><?= esc(strtoupper($violator['license_plate'])) ?></span>
                    <?php endif; ?>
                    <span class="vp-hero-outcome vp-hero-outcome--<?= esc($outcomeTone) ?>">
                        <?php if ($outcomeTone === 'paid'): ?><i class="bi bi-check-circle-fill me-1"></i>
                        <?php elseif ($outcomeTone === 'cancelled'): ?><i class="bi bi-x-circle-fill me-1"></i>
                        <?php else: ?><i class="bi bi-hourglass-split me-1"></i><?php endif; ?>
                        <?= esc($outcomeLabel) ?>
                    </span>
                </div>
                <div class="vp-hero-meta">
                    <?php
                        $sanctionAttempts = (int) ($violator['attempts'] ?? $violator['total_tickets'] ?? 0);
                        // One offense per apprehension; the shared helper only
                        // supplies the ordinal.
                        $offenseRecord = str_replace('Sanction', 'Offense', $violator['sanction_record'] ?? sanction_label($sanctionAttempts));
                    ?>
                    <?php if ($sanctionAttempts > 0): ?>
                    <span class="badge sanction-level <?= $sanctionAttempts >= 3 ? 'sanction-level--third' : ($sanctionAttempts === 2 ? 'sanction-level--second' : 'sanction-level--first') ?> rounded-pill px-3 py-1 fw-bold" style="font-size: 0.78rem;" title="One offense per apprehension on record">                                        <?php if ($sanctionAttempts >= 3): ?><span class="sanction-badge-icon" aria-hidden="true">!</span><?php endif; ?><i class="bi bi-patch-check me-1"></i><?= esc($offenseRecord) ?></span>
                    <?php endif; ?>
                    <?php if ($sanctionAttempts >= 2): ?>
                        <?php
                            // Second offense is the last warning; the third puts
                            // the license at risk, matching the admin dossier.
                            $warningText  = $sanctionAttempts >= 3 ? 'License at risk' : 'Last warning';
                            $warningTitle = $sanctionAttempts >= 3
                                ? sprintf('%s on record — one offense per apprehension; the three-strike rule can revoke the driver\'s license.', $offenseRecord)
                                : 'Second offense on record — the next violation can put the driver\'s license in danger.';
                        ?>
                        <span class="sanction-warning" tabindex="0" title="<?= esc($warningTitle, 'attr') ?>">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i><?= esc($warningText) ?><span class="sanction-exclaim" aria-hidden="true">!</span>
                        </span>
                    <?php endif; ?>
                    <?php // Licence, vehicle, MTOP and address live in the Identity Details panel only. ?>
                </div>
            </div>

            <!-- Outcome HUD: what the record stands at right now -->
            <div class="vp-hero-hud vp-hero-hud--<?= esc($outcomeTone) ?> ms-lg-auto me-lg-3">
                <div class="vp-hud-status vp-hud-status--<?= esc($outcomeTone) ?>">
                    <span class="vp-radar-dot vp-radar-dot--<?= esc($outcomeTone) ?>"></span>
                    <span class="fw-bold"><?= esc($outcomeHeadline) ?></span>
                </div>
                <div class="vp-hud-money">
                    <i class="bi bi-cash-coin me-1"></i>
                    <span class="font-monospace fw-bold">&#8369;<?= number_format($moneyValue, 2) ?></span>
                    <small class="ms-1"><?= esc($moneyLabel) ?></small>
                </div>
                <div class="vp-hud-last">
                    <i class="bi bi-clock-history me-1"></i>
                    Last apprehension &middot; <?= esc($lastDate) ?><?= $lastLocation !== '' ? ' &middot; ' . esc($lastLocation) : '' ?>
                </div>
            </div>

            <!-- Photo actions -->
            <?php if ($photoViolatorId > 0): ?>
                <div class="vp-hero-upload">
                    <form id="violatorPhotoForm" action="<?= base_url('officer/violator/' . $photoViolatorId . '/photo') ?>" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="file" id="violatorPhotoInput" name="profile_photo" class="d-none" accept="image/png,image/jpeg,image/jpg,image/webp">
                    </form>
                    <div class="d-flex flex-wrap align-items-center gap-2 justify-content-start justify-content-md-end">
                        <label class="vp-btn-upload" for="violatorPhotoInput">
                            <i class="bi bi-camera-fill me-1"></i><span><?= $hasPhoto ? 'Change Photo' : 'Add Photo' ?></span>
                        </label>
                        <button type="button" class="vp-btn-remove <?= $hasPhoto ? '' : 'd-none' ?>" id="btnRemoveViolatorPhoto" title="Remove violator photo">
                            <i class="bi bi-trash3 me-1"></i>Remove
                        </button>
                    </div>
                    <small class="vp-hero-hint">JPG, PNG, WEBP &middot; Max 10MB</small>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <style>
    /* ── PROFILE HERO ──
       The same banner language as the admin violator profile: blue gradient,
       floating orbs, a circular portrait with an outcome dot, the identity
       block, an outcome HUD and the photo actions. */
    .vp-hero { position:relative; overflow:hidden; border-radius:20px; padding:1.9rem 2rem; margin-bottom:1rem; background:linear-gradient(135deg,#1e3a8a 0%,#3b82f6 50%,#0066ff 100%); box-shadow:0 12px 32px rgba(30, 58, 138,.25); border:1px solid rgba(255,255,255,.15); isolation:isolate; }
    .vp-hero::before {
        content:'';
        position:absolute;
        inset:0;
        z-index:0;
        pointer-events:none;
        /* A faint dot matrix fades across the banner, matching the officer
           profile's texture. The mask keeps the HUD on a calm surface. */
        background:radial-gradient(circle at 1px 1px, rgba(255,255,255,.13) 1px, transparent 0) 0 0 / 22px 22px;
        -webkit-mask-image:linear-gradient(90deg, #000 0%, rgba(0,0,0,.35) 62%, transparent 100%);
        mask-image:linear-gradient(90deg, #000 0%, rgba(0,0,0,.35) 62%, transparent 100%);
    }
    .vp-hero-content { position:relative; z-index:2; display:flex; flex-wrap:wrap; align-items:center; gap:1.35rem; }
    .vp-hero-eyebrow {
        display:flex;
        align-items:center;
        flex-wrap:wrap;
        gap:.55rem;
        margin-bottom:.5rem;
        color:rgba(255,255,255,.78);
        font-size:.68rem;
        font-weight:700;
        letter-spacing:.14em;
        text-transform:uppercase;
    }
    .vp-hero-eyebrow-rule {
        width:22px;
        height:2px;
        border-radius:2px;
        background:#93c5fd;
        box-shadow:0 0 8px rgba(147,197,253,.7);
    }
    .vp-hero-eyebrow-dot { color:rgba(255,255,255,.45); }

    .vp-hero-avatar-wrap { position:relative; width:104px; height:104px; flex-shrink:0; border-radius:50%; }
    .vp-avatar-display { width:100%; height:100%; border-radius:50%; overflow:hidden; position:relative; background:rgba(255,255,255,.12); }
    .vp-avatar-img { width:100%; height:100%; border-radius:50%; object-fit:cover; border:4px solid rgba(255,255,255,.4); box-shadow:0 8px 28px rgba(0,0,0,.3); display:block; }
    .vp-avatar-initials { width:100%; height:100%; border-radius:50%; border:4px solid rgba(255,255,255,.4); box-shadow:0 8px 28px rgba(0,0,0,.3); background:rgba(255,255,255,.18); backdrop-filter:blur(8px); display:flex; align-items:center; justify-content:center; font-size:2.4rem; font-weight:800; color:#fff; letter-spacing:-1px; }
    .vp-avatar-overlay { position:absolute; inset:0; border-radius:50%; background:rgba(15,23,42,.68); backdrop-filter:blur(3px); display:flex; flex-direction:column; align-items:center; justify-content:center; color:#fff; font-size:.72rem; font-weight:700; opacity:0; pointer-events:none; transition:opacity .22s ease; cursor:pointer; z-index:3; text-transform:uppercase; letter-spacing:.05em; }
    .vp-hero-avatar-wrap:hover .vp-avatar-overlay { opacity:1; pointer-events:auto; }
    .vp-avatar-spinner { position:absolute; inset:0; border-radius:50%; background:rgba(15,23,42,.78); backdrop-filter:blur(4px); display:flex; align-items:center; justify-content:center; z-index:4; }
    .vp-outcome-dot { position:absolute; bottom:4px; right:4px; width:18px; height:18px; border-radius:50%; border:3px solid #fff; z-index:5; }
    .vp-outcome-dot--paid { background:#4ade80; box-shadow:0 0 10px rgba(74,222,128,.85); }
    .vp-outcome-dot--pending { background:#ef4444; box-shadow:0 0 10px rgba(239,68,68,.85); }
    .vp-outcome-dot--cancelled { background:#94a3b8; }

    .vp-hero-info { min-width:0; flex:1 1 320px; }
    .vp-hero-name { font-size:1.55rem; font-weight:800; color:#fff; letter-spacing:-.035em; line-height:1.15; text-shadow:0 2px 14px rgba(8,30,80,.35); }
    .vp-hero-plate { display:inline-flex; align-items:center; background:#fff; color:#0052cc; font-weight:800; font-size:.78rem; letter-spacing:.04em; padding:.32rem .7rem; border-radius:999px; box-shadow:0 2px 8px rgba(0,0,0,.18); font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; }
    .vp-hero-outcome { display:inline-flex; align-items:center; font-size:.73rem; font-weight:700; padding:.3rem .75rem; border-radius:20px; letter-spacing:.03em; text-transform:uppercase; }
    .vp-hero-outcome--paid { background:rgba(4,47,34,.55); border:1px solid rgba(167,243,208,.45); color:#a7f3d0; }
    .vp-hero-outcome--pending { background:rgba(127,29,29,.55); border:1px solid rgba(254,202,202,.55); color:#fecaca; }
    .vp-hero-outcome--cancelled { background:rgba(15,23,42,.5); border:1px solid rgba(203,213,225,.4); color:#e2e8f0; }
    .vp-hero-meta { display:flex; flex-wrap:wrap; gap:.45rem; color:rgba(255,255,255,.86); font-size:.8rem; margin-top:.5rem; }
    /* Plain detail lines read as glass chips; the sanction badge and warning
       keep their own, more assertive treatments. */
    .vp-hero-meta > span { display:inline-flex; align-items:center; min-width:0; }
    .vp-hero-meta > span:not(.badge):not(.sanction-warning) {
        gap:.35rem;
        padding:.28rem .65rem;
        border-radius:999px;
        background:rgba(255,255,255,.1);
        border:1px solid rgba(255,255,255,.16);
        line-height:1.2;
    }
    .vp-hero-meta i { opacity:.85; }

    .vp-hero-hud { position:relative; overflow:hidden; background:rgba(15,23,42,.45); backdrop-filter:blur(12px); border:1px solid rgba(255,255,255,.18); border-radius:16px; padding:.8rem 1.3rem; display:flex; flex-direction:column; gap:.4rem; box-shadow:0 8px 24px rgba(0,0,0,.2); min-width:0; }
    .vp-hero-hud::before {
        content:'';
        position:absolute;
        top:0;
        left:0;
        right:0;
        height:2px;
        pointer-events:none;
    }
    .vp-hero-hud--paid::before { background:linear-gradient(90deg,#4ade80,rgba(74,222,128,0)); }
    .vp-hero-hud--pending::before { background:linear-gradient(90deg,#f87171,rgba(248,113,113,0)); }
    .vp-hero-hud--cancelled::before { background:linear-gradient(90deg,#94a3b8,rgba(148,163,184,0)); }
    .vp-hud-status { display:inline-flex; align-items:center; gap:.45rem; font-size:.72rem; letter-spacing:.06em; text-transform:uppercase; }
    .vp-hud-status--paid { color:#4ade80; }
    .vp-hud-status--pending { color:#fca5a5; }
    .vp-hud-status--cancelled { color:#cbd5e1; }
    .vp-radar-dot { width:9px; height:9px; border-radius:50%; flex-shrink:0; }
    .vp-radar-dot--paid { background:#4ade80; box-shadow:0 0 0 0 rgba(74,222,128,.7); animation:vpRadar 1.8s infinite; }
    .vp-radar-dot--pending { background:#ef4444; box-shadow:0 0 0 0 rgba(239,68,68,.7); animation:vpRadarPending 1.8s infinite; }
    .vp-radar-dot--cancelled { background:#94a3b8; }
    @keyframes vpRadar { 0%{transform:scale(.95);box-shadow:0 0 0 0 rgba(74,222,128,.7)} 70%{transform:scale(1.1);box-shadow:0 0 0 8px rgba(74,222,128,0)} 100%{transform:scale(.95);box-shadow:0 0 0 0 rgba(74,222,128,0)} }
    @keyframes vpRadarPending { 0%{transform:scale(.95);box-shadow:0 0 0 0 rgba(239,68,68,.7)} 70%{transform:scale(1.1);box-shadow:0 0 0 8px rgba(239,68,68,0)} 100%{transform:scale(.95);box-shadow:0 0 0 0 rgba(239,68,68,0)} }
    .vp-hud-money { color:#fff; font-size:.95rem; display:flex; align-items:baseline; }
    .vp-hud-money small { color:rgba(255,255,255,.75); font-size:.72rem; }
    .vp-hud-last { color:rgba(255,255,255,.78); font-size:.72rem; display:flex; align-items:center; flex-wrap:wrap; }

    .vp-hero-upload { display:flex; flex-direction:column; align-items:flex-start; }
    .vp-btn-upload { display:inline-flex; align-items:center; background:rgba(255,255,255,.2); backdrop-filter:blur(6px); border:1px solid rgba(255,255,255,.38); color:#fff; font-size:.85rem; font-weight:600; border-radius:12px; padding:.55rem 1.15rem; cursor:pointer; transition:all .22s ease; white-space:nowrap; box-shadow:0 4px 14px rgba(0,0,0,.15); margin:0; }
    .vp-btn-upload:hover { background:rgba(255,255,255,.32); transform:translateY(-2px); box-shadow:0 6px 20px rgba(0,0,0,.22); }
    .vp-btn-remove { display:inline-flex; align-items:center; background:rgba(239,68,68,.22); backdrop-filter:blur(6px); border:1px solid rgba(239,68,68,.45); color:#fee2e2; font-size:.85rem; font-weight:600; border-radius:12px; padding:.55rem 1rem; cursor:pointer; transition:all .22s ease; box-shadow:0 4px 14px rgba(239,68,68,.15); }
    .vp-btn-remove:hover { background:rgba(239,68,68,.45); color:#fff; transform:translateY(-2px); box-shadow:0 6px 20px rgba(239,68,68,.25); }
    .vp-hero-hint { display:block; text-align:left; margin-top:.35rem; color:rgba(255,255,255,.55); font-size:.72rem; }

    .vp-hero-orb { position:absolute; border-radius:50%; pointer-events:none; z-index:1; filter:blur(55px); opacity:.38; }
    .vp-hero-orb-1 { width:240px; height:240px; background:#60a5fa; top:-70px; right:8%; animation:vpOrbFloat 14s ease-in-out infinite alternate; }
    .vp-hero-orb-2 { width:160px; height:160px; background:#93c5fd; bottom:-55px; right:28%; animation:vpOrbFloat 18s ease-in-out infinite alternate-reverse; }
    .vp-hero-orb-3 { width:120px; height:120px; background:#93c5fd; top:20%; right:4%; animation:vpOrbFloat 11s ease-in-out infinite alternate; }
    @keyframes vpOrbFloat { from { transform:translate(0,0); } to { transform:translate(18px,14px); } }

    /* ── OUTCOME STRIP — the three numbers behind the banner ──────────────── */
    .vp-outcome-card { background:#fff; border:1px solid #f1f5f9; border-radius:16px; box-shadow:0 3px 12px rgba(15,23,42,.05); padding:.9rem 1rem; display:flex; align-items:center; gap:.85rem; height:100%; }
    .vp-outcome-icon { width:46px; height:46px; border-radius:12px; flex-shrink:0; display:inline-flex; align-items:center; justify-content:center; }
    .vp-outcome-icon--pending { background:#fee2e2; color:#b91c1c; }
    .vp-outcome-icon--paid { background:#dcfce7; color:#15803d; }
    .vp-outcome-icon--cancelled { background:#f1f5f9; color:#475569; }
    .vp-outcome-icon--info { background:#dbeafe; color:#0052cc; }
    .vp-outcome-label { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:#52627a; }
    .vp-outcome-value { display:block; font-size:1.05rem; font-weight:800; color:#0b1730; line-height:1.3; }
    .vp-outcome-value--pending { color:#b91c1c; }
    .vp-outcome-value--paid { color:#15803d; }
    .vp-outcome-value--cancelled { color:#475569; }
    .vp-outcome-sub { display:block; font-size:.72rem; color:#52627a; margin-top:.1rem; overflow-wrap:anywhere; }

    /* ── RESPONSIVE — same steps as the admin profile's banner ── */
    @media (max-width: 991px) {
        /* The HUD drops below the identity and spans the banner, so the
           outcome stays on screen without squeezing the name on a tablet. */
        .vp-hero-content { align-items:stretch; }
        .vp-hero-hud { width:100%; margin:.75rem 0 0 0 !important; flex-direction:row; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:.75rem; }
        .vp-hero-upload { width:100%; margin-top:.5rem; }
        .vp-hero-upload .d-flex { width:100%; justify-content:flex-start !important; }
        .vp-hero-hint { text-align:left; }
    }
    @media (max-width: 768px) {
        .vp-hero { padding:1.5rem 1.2rem; border-radius:18px; }
        .vp-hero-content { flex-direction:column; align-items:flex-start; gap:1.1rem; }
        /* In column direction the desktop flex-basis (320px) would become a
           minimum height and leave an empty gap under the name. */
        .vp-hero-info { flex:0 0 auto; width:100%; }
        .vp-hero-avatar-wrap { width:90px; height:90px; }
        .vp-avatar-initials { font-size:2rem; }
        .vp-hero-name { font-size:1.35rem; }
        .vp-hero-meta { font-size:.8rem; gap:.3rem .75rem; }
        .vp-hero-upload .d-flex { width:100%; }
        .vp-hero-upload .vp-btn-upload,
        .vp-hero-upload .vp-btn-remove { flex:1 1 auto; justify-content:center; min-height:44px; }
    }
    @media (max-width: 576px) {
        /* The HUD stacks on narrow phones; the money line stays the loud part. */
        .vp-hero-hud { flex-direction:column; align-items:flex-start; gap:.4rem; padding:.75rem 1rem; }
    }

    /* ── PRINT: paper has no gradient, so flatten the banner ── */
    @media print {
        .vp-hero { background:#fff !important; border:1px solid #94a3b8 !important; box-shadow:none !important; border-radius:0 !important; padding:10px 0 !important; margin-bottom:0 !important; }
        .vp-hero-orb,
        .vp-hero::before,
        .vp-hero-hud::before,
        .vp-outcome-dot,
        .vp-avatar-overlay,
        .vp-hero-upload,
        .vp-avatar-spinner,
        .vp-radar-dot,
        #violatorPhotoForm { display:none !important; }
        .vp-hero-name,
        .vp-hero-meta,
        .vp-hero-meta *,
        .vp-hero-plate,
        .vp-hero-outcome,
        .vp-hero-outcome *,
        .vp-hud-status,
        .vp-hud-status *,
        .vp-hud-money,
        .vp-hud-money *,
        .vp-hud-last,
        .vp-hud-last *,
        .vp-avatar-initials {
            color:#0f172a !important;
        }
        .vp-hero-outcome,
        .vp-hero-hud,
        .vp-hero-plate {
            background:#fff !important;
            border:1px solid #0f172a !important;
            border-radius:6px !important;
            box-shadow:none !important;
        }
        .vp-outcome-card { border:1px solid #cbd5e1 !important; box-shadow:none !important; }
    }
    </style>

    <style>
    /* ── DOSSIER LAYOUT ─────────────────────────────────────────────────────
       The administrator's violator view arrangement: Ticket History on the
       left with one card per citation, and the vehicle and identity panels on
       the right. The enforcer record reads the same way, with the officer's
       own edit / cancel / delete tools on each pending ticket. */
    .vp-page { --vp-ink:#0b1730; --vp-line:#dbe5f1; --vp-green-dark:#047857; }

    .vp-section-card { background:#fff; border:1px solid var(--vp-line); border-radius:14px; box-shadow:0 3px 12px rgba(15,23,42,.045); overflow:hidden; }
    .vp-section-head { display:flex; align-items:flex-start; justify-content:space-between; gap:.75rem; padding:1rem 1.15rem; border-bottom:1px solid #eaf0f7; background:linear-gradient(180deg,#fff,#fbfdff); }
    .vp-section-title { font-weight:800; color:var(--vp-ink); font-size:1rem; }
    .vp-section-title i { color:#0066cc; }
    .vp-section-sub { font-size:.82rem; color:#52627a; margin-top:.16rem; }
    .vp-count-badge { background:#eff6ff; border:1px solid #bfdbfe; color:#174ea6; font-size:.78rem; font-weight:800; border-radius:999px; padding:.28rem .7rem; white-space:nowrap; }

    .vp-status-dot { width:7px; height:7px; border-radius:50%; background:#ef4444; box-shadow:0 0 6px rgba(239,68,68,.6); animation:vpPulse 2s infinite ease-in-out; }

    .vp-ticket-list { padding:.85rem; display:flex; flex-direction:column; gap:.75rem; }
    .vp-ticket { border:1px solid #e1e9f2; border-radius:12px; padding:.9rem 1rem; background:#fff; position:relative; transition:border-color .18s ease, box-shadow .18s ease; }
    .vp-ticket:hover { border-color:#b9d5ff; box-shadow:0 4px 14px rgba(15,23,42,.06); }
    .vp-ticket::before { content:''; position:absolute; left:0; top:12px; bottom:12px; width:3px; border-radius:0 3px 3px 0; background:#ef4444; }
    .vp-ticket--paid::before { background:#10b981; }
    .vp-ticket--cancelled::before { background:#ef4444; }
    .vp-ticket-head { display:flex; align-items:center; justify-content:space-between; gap:.6rem; flex-wrap:wrap; }
    .vp-ticket-id { display:inline-flex; align-items:center; gap:.4rem; background:#eff6ff; border:1px solid #bfdbfe; color:#0052cc; border-radius:8px; padding:.3rem .6rem; font-size:.84rem; font-weight:800; cursor:pointer; font-variant-numeric:tabular-nums; transition:background .18s ease, border-color .18s ease; }
    .vp-ticket-id:hover { background:#dbeafe; border-color:#93c5fd; }
    .vp-ticket-id i:last-child { opacity:.55; font-size:.68rem; }
    .vp-ticket-status { display:inline-flex; align-items:center; gap:4px; font-size:.73rem; font-weight:800; border-radius:999px; padding:.28rem .65rem; text-transform:uppercase; letter-spacing:.04em; }
    .vp-ticket-status--pending { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
    .vp-ticket-status--paid { background:#ecfccb; color:#3f6212; border:1px solid #84cc16; }
    .vp-ticket-status--cancelled { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
    .vp-ticket-date { font-size:.8rem; color:#475569; font-weight:650; white-space:nowrap; }
    .vp-ticket-date i { margin-right:.2rem; color:#0066cc; }
    .vp-ticket-meta { display:flex; flex-wrap:wrap; gap:.3rem .9rem; margin-top:.48rem; font-size:.8rem; color:#475569; }
    .vp-ticket-meta i { color:#64748b; }
    .vp-ticket-enforcer { display:inline-flex; align-items:center; gap:.35rem; background:#eff6ff; border:1px solid #93c5fd; color:#0052cc; border-radius:999px; padding:.2rem .62rem; font-weight:700; }
    .vp-ticket-meta .vp-ticket-enforcer i { color:#0066ff; }
    .vp-ticket-enforcer-label { font-size:.68rem; font-weight:900; text-transform:uppercase; letter-spacing:.05em; opacity:.8; }
    .vp-ticket-receipt { display:inline-flex; align-items:center; gap:5px; padding:.2rem .62rem; border-radius:999px; background:#eff6ff; border:1px solid #bfdbfe; color:#5b21b6; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.8rem; line-height:1.2; white-space:nowrap; }
    .vp-ticket-meta .vp-ticket-receipt i { font-size:.78rem; color:#0066ff; }
    .vp-ticket-receipt-label { font-family:'Inter',system-ui,sans-serif; font-size:.7rem; font-weight:700; letter-spacing:.03em; text-transform:uppercase; color:#0066ff; }
    .vp-ticket-receipt-value { font-weight:700; letter-spacing:.02em; font-variant-numeric:tabular-nums; }

    .vp-infraction-table { margin-top:.6rem; border-top:1px dashed #e2e8f0; }
    .vp-infraction-row { display:flex; justify-content:space-between; align-items:center; gap:.75rem; padding:.48rem 0; border-bottom:1px dashed #e7edf5; font-size:.86rem; }
    .vp-infraction-row:last-child { border-bottom:none; }
    .vp-infraction-name { color:#17243a; font-weight:650; display:flex; align-items:center; gap:.45rem; flex-wrap:wrap; }
    .vp-infraction-dot { width:5px; height:5px; border-radius:50%; background:#ef4444; flex-shrink:0; }
    .vp-infraction-state { font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; padding:.16rem .4rem; border-radius:5px; }
    .vp-infraction-state--pending { background:#fee2e2; color:#991b1b; }
    .vp-infraction-state--paid { background:#ecfccb; color:#3f6212; }
    .vp-infraction-state--cancelled { background:#fef2f2; color:#b91c1c; }
    .vp-infraction-amount { min-width:92px; text-align:right; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:.84rem; font-weight:800; color:#1e293b; white-space:nowrap; font-variant-numeric:tabular-nums; }

    .vp-ticket-foot { display:flex; align-items:flex-end; justify-content:space-between; gap:.75rem; flex-wrap:wrap; margin-top:.65rem; padding-top:.6rem; border-top:1px solid #f1f5f9; }
    .vp-ticket-totals { display:flex; gap:1rem; flex-wrap:wrap; }
    .vp-ticket-totals > div + div { padding-left:1rem; border-left:1px solid #eef2f7; }
    .vp-total-label { display:block; font-size:.7rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:#52627a; }
    .vp-total-value { font-size:.86rem; font-weight:900; color:#1e293b; font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-variant-numeric:tabular-nums; }
    .vp-total-value--paid { color:var(--vp-green-dark); }
    .vp-total-value--balance { color:#b91c1c; }
    .vp-total-value--clear { color:var(--text-subtle, #5c6b80); }

    .vp-ticket-actions { display:flex; flex-wrap:wrap; align-items:center; gap:.35rem; }
    .vp-ticket-foot .vp-ticket-actions { padding-left:.8rem; border-left:1px solid #eef2f7; }
    .vp-action { width:40px; height:40px; border-radius:9px; border:1.5px solid #d1dbe8; background:#fff; color:#334155; display:inline-flex; align-items:center; justify-content:center; font-size:.9rem; text-decoration:none; transition:all .18s ease; padding:0; }
    .vp-action:hover { transform:translateY(-1px); box-shadow:0 3px 8px rgba(15,23,42,.12); }
    .vp-action--view { background:#eff6ff; border-color:#bfdbfe; color:#0052cc; }
    .vp-action--view:hover { background:#0052cc; border-color:#0052cc; color:#fff; }
    .vp-action--print { background:#f8fafc; border-color:#cbd5e1; color:#334155; }
    .vp-action--print:hover { background:#334155; border-color:#334155; color:#fff; }
    .vp-action--edit { background:#fffbeb; border-color:#fde68a; color:#b45309; }
    .vp-action--edit:hover { background:#b45309; border-color:#b45309; color:#fff; }
    /* Cancel voids a ticket but keeps it on the record. */
    .vp-action--cancel { background:#fffbeb; border-color:#fde68a; color:#b45309; }
    .vp-action--cancel:hover { background:#b45309; border-color:#b45309; color:#fff; }
    /* Delete is the only irreversible action on the row, so it reads red at rest. */
    .vp-action--delete { background:#fff1f2; border-color:#fecdd3; color:#be123c; }
    .vp-action--delete:hover { background:#be123c; border-color:#be123c; color:#fff; }
    .vp-ticket-notes { margin-top:.55rem; padding-top:.5rem; border-top:1px dashed #e2e8f0; font-size:.8rem; color:#475569; }

    .vp-empty { padding:2.5rem 1rem; text-align:center; }
    .vp-empty-icon { width:54px; height:54px; border-radius:50%; background:#f1f5f9; border:1.5px solid #e2e8f0; color:var(--text-subtle, #5c6b80); display:inline-flex; align-items:center; justify-content:center; font-size:1.4rem; margin-bottom:.65rem; }
    .vp-empty-title { font-weight:800; color:var(--vp-ink); }
    .vp-empty-sub { color:#52627a; font-size:.86rem; }
    .vp-empty .btn { background:linear-gradient(135deg,#0875ff,#0052cc); border-color:#0052cc; box-shadow:0 2px 8px rgba(0,102,255,.2); }
    .vp-empty .btn:hover { background:#0047b3; border-color:#0047b3; }

    .vp-side-empty { padding:1.4rem 1rem; text-align:center; color:#52627a; font-size:.86rem; display:flex; flex-direction:column; gap:.4rem; align-items:center; }
    .vp-side-empty i { font-size:1.4rem; color:#cbd5e1; }
    .vp-side-empty-hint { max-width:24ch; font-size:.74rem; color:var(--text-subtle, #64748b); line-height:1.4; }
    .vp-vehicle-list { padding:.85rem; display:flex; flex-direction:column; gap:.5rem; }
    .vp-vehicle { display:flex; align-items:center; justify-content:space-between; gap:.6rem; padding:.55rem .65rem; border:1px solid #eef2f7; border-radius:9px; background:#f8fafc; }
    .vp-vehicle-id { display:flex; flex-direction:column; gap:.25rem; min-width:0; }
    .vp-vehicle-label { font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:#52627a; }
    .vp-vehicle-plate { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-weight:900; font-size:.85rem; color:#0f172a; letter-spacing:.06em; background:#fff; border:1.5px solid #cbd5e1; border-radius:5px; padding:.12rem .45rem; }
    .vp-vehicle-meta { display:flex; flex-direction:column; align-items:flex-end; font-size:.76rem; color:#52627a; }

    .vp-detail-list { padding:.65rem 1rem .9rem; }
    .vp-detail-row { display:flex; justify-content:space-between; align-items:center; gap:.75rem; padding:.58rem 0; border-bottom:1px dashed #e7edf5; font-size:.84rem; }
    .vp-detail-row:last-child { border-bottom:none; }
    .vp-detail-missing { display:inline-flex; align-items:center; gap:.25rem; padding:.15rem .5rem; border-radius:999px; background:#fffbeb; border:1px solid #fde68a; color:#b45309; font-size:.72rem; font-weight:700; }
    .vp-detail-label { color:#52627a; font-weight:700; font-size:.78rem; }
    .vp-detail-value { color:#1e293b; font-weight:650; text-align:right; word-break:break-word; font-variant-numeric:tabular-nums; }

    /* ── DARK THEME ── */
    :root[data-bs-theme="dark"] .vp-page { --vp-ink: #f8fafc; --vp-line: #334155; --vp-green-dark: #a3e635; }
    :root[data-bs-theme="dark"] .vp-ticket-status--paid,
    :root[data-bs-theme="dark"] .vp-infraction-state--paid { background: rgba(132, 204, 22, .16); border-color: rgba(163, 230, 53, .42); color: #bef264; }
    :root[data-bs-theme="dark"] .vp-ticket-date,
    :root[data-bs-theme="dark"] .vp-ticket-meta,
    :root[data-bs-theme="dark"] .vp-infraction-name,
    :root[data-bs-theme="dark"] .vp-infraction-amount,
    :root[data-bs-theme="dark"] .vp-total-value,
    :root[data-bs-theme="dark"] .vp-detail-value,
    :root[data-bs-theme="dark"] .vp-vehicle-meta { color: #e2e8f0; }
    :root[data-bs-theme="dark"] .vp-section-card,
    :root[data-bs-theme="dark"] .vp-ticket { background: #111b2f; border-color: #334155; }
    :root[data-bs-theme="dark"] .vp-section-head { background: linear-gradient(180deg, #172033, #111b2f); border-color: #334155; }
    :root[data-bs-theme="dark"] .vp-section-sub,
    :root[data-bs-theme="dark"] .vp-total-label,
    :root[data-bs-theme="dark"] .vp-detail-label,
    :root[data-bs-theme="dark"] .vp-empty-sub,
    :root[data-bs-theme="dark"] .vp-side-empty,
    :root[data-bs-theme="dark"] .vp-ticket-notes,
    :root[data-bs-theme="dark"] .vp-side-empty-hint { color: #94a3b8; }
    :root[data-bs-theme="dark"] .vp-detail-missing { background: rgba(251, 146, 60, .12); border-color: rgba(251, 146, 60, .35); color: #fdba74; }
    :root[data-bs-theme="dark"] .vp-section-title,
    :root[data-bs-theme="dark"] .vp-empty-title { color: #f8fafc; }
    :root[data-bs-theme="dark"] .vp-ticket-meta i { color: #94a3b8; }
    :root[data-bs-theme="dark"] .vp-ticket-enforcer { background: #172554; border-color: #0047b3; color: #93c5fd; }
    :root[data-bs-theme="dark"] .vp-ticket-meta .vp-ticket-enforcer i { color: #60a5fa; }
    :root[data-bs-theme="dark"] .vp-ticket-receipt { background: rgba(139, 92, 246, .15); border-color: rgba(129, 140, 248, .4); color: #bfdbfe; }
    :root[data-bs-theme="dark"] .vp-ticket-receipt-label { color: #93c5fd; }
    :root[data-bs-theme="dark"] .vp-ticket-id,
    :root[data-bs-theme="dark"] .vp-count-badge { background: #172554; border-color: #1d4ed8; color: #bfdbfe; }
    :root[data-bs-theme="dark"] .vp-ticket-id:hover { background: #1e3a8a; border-color: #3b82f6; }
    :root[data-bs-theme="dark"] .vp-ticket { box-shadow: none; }
    :root[data-bs-theme="dark"] .vp-ticket:hover { border-color: #475569; box-shadow: 0 4px 14px rgba(0, 0, 0, .28); }
    :root[data-bs-theme="dark"] .vp-infraction-table,
    :root[data-bs-theme="dark"] .vp-infraction-row,
    :root[data-bs-theme="dark"] .vp-ticket-foot,
    :root[data-bs-theme="dark"] .vp-ticket-foot .vp-ticket-actions,
    :root[data-bs-theme="dark"] .vp-detail-row,
    :root[data-bs-theme="dark"] .vp-ticket-notes { border-color: #334155; }
    :root[data-bs-theme="dark"] .vp-total-value--balance { color: #fca5a5; }
    :root[data-bs-theme="dark"] .vp-action { background: #1e293b; border-color: #475569; color: #e2e8f0; }
    :root[data-bs-theme="dark"] .vp-action--view { background: rgba(37, 99, 235, .18); border-color: rgba(96, 165, 250, .4); color: #93c5fd; }
    :root[data-bs-theme="dark"] .vp-action--print { background: #1e293b; border-color: #475569; color: #cbd5e1; }
    :root[data-bs-theme="dark"] .vp-action--edit,
    :root[data-bs-theme="dark"] .vp-action--cancel { background: rgba(245, 158, 11, .14); border-color: rgba(251, 191, 36, .35); color: #fcd34d; }
    :root[data-bs-theme="dark"] .vp-action--delete { background: rgba(190, 18, 60, .16); border-color: rgba(244, 63, 94, .4); color: #fda4af; }
    :root[data-bs-theme="dark"] .vp-vehicle { background: #172033; border-color: #334155; }
    :root[data-bs-theme="dark"] .vp-vehicle-plate { background: #0f172a; border-color: #475569; color: #f8fafc; }
    :root[data-bs-theme="dark"] .vp-vehicle-label { color: #94a3b8; }
    :root[data-bs-theme="dark"] .vp-empty-icon { background: #1e293b; border-color: #334155; color: #94a3b8; }

    /* ── PHONE: tickets stack as cards, tools move below the figures ── */
    @media (max-width: 768px) {
        .vp-ticket-head { align-items:flex-start; flex-direction:column; }
        .vp-ticket-foot { flex-direction:column; align-items:stretch; }
        .vp-ticket-actions { justify-content:flex-end; }
        .vp-ticket-foot .vp-ticket-actions { padding-left:0; border-left:0; padding-top:.55rem; border-top:1px solid #eef2f7; }
        .vp-action { width:40px; height:40px; font-size:.9rem; }
    }
    @media (max-width: 480px) {
        .vp-section-head { padding:.9rem; }
        .vp-section-sub { font-size:.78rem; }
        .vp-ticket { padding:.8rem .85rem; }
        .vp-ticket-totals { gap:.65rem; }
        .vp-ticket-totals > div + div { padding-left:.65rem; }
        .vp-infraction-amount { min-width:0; }
    }
    @media print {
        .vp-section-card { box-shadow:none !important; }
    }
    </style>

    <div class="row g-3">
        <!-- TICKET HISTORY -->
        <div class="col-lg-8">
            <div class="vp-section-card premium-reveal" style="--reveal-delay:.08s;">
                <div class="vp-section-head">
                    <div>
                        <div class="vp-section-title"><i class="bi bi-clock-history me-2"></i>Ticket History</div>
                        <div class="vp-section-sub">Only live citations are listed.</div>
                    </div>
                    <span class="vp-count-badge" title="Live tickets and the offenses listed on them">
                        <?= number_format($ticketCount) ?> ticket<?= $ticketCount === 1 ? '' : 's' ?>
                        &middot; <?= number_format($infractionCount) ?> infraction<?= $infractionCount === 1 ? '' : 's' ?>
                    </span>
                </div>

                <?php if (empty($tickets)): ?>
                    <div class="vp-empty">
                        <div class="vp-empty-icon"><i class="bi bi-inbox"></i></div>
                        <div class="vp-empty-title"><?= $onlyCancelled ? 'No active citations' : 'No tickets recorded' ?></div>
                        <div class="vp-empty-sub">
                            <?= $onlyCancelled
                                ? 'Every citation on this record was cancelled and is kept only in the audit trail.'
                                : 'This violator has no linked citation yet.' ?>
                        </div>
                        <a href="<?= base_url('officer/violations?violator_id=' . (int) $violatorId) ?>" class="btn btn-dark btn-sm mt-3">
                            <i class="bi bi-plus-circle me-1"></i><?= $onlyCancelled ? 'Record a new violation' : 'Record first violation' ?>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="vp-ticket-list">
                        <?php foreach ($tickets as $ticket): ?>
                            <?php
                                $ticketStatus = (string) ($ticket['status'] ?? 'Pending');
                                $isPaid       = $ticketStatus === 'Paid';
                                $isCancelled  = $ticketStatus === 'Cancelled';
                                $ticketClass  = $isPaid ? 'paid' : ($isCancelled ? 'cancelled' : 'pending');
                                // Editing, cancelling and deleting only apply to this
                                // officer's own pending tickets; viewing and printing
                                // stay available for every citation on record.
                                $isOwnTicket = (int) ($ticket['officer_id'] ?? 0) === (int) session('id');
                                $ticketHref  = base_url('officer/view/' . (int) $ticket['id'])
                                    . '?from=violator-profile&violator=' . (int) ($violatorId ?? 0);
                                $viewUrl  = $ticketHref . '&format=tct';
                                $printUrl = $ticketHref . '&print=1';
                            ?>
                            <div class="vp-ticket vp-ticket--<?= esc($ticketClass) ?>">
                                <div class="vp-ticket-head">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <button type="button" class="vp-ticket-id font-monospace"
                                                onclick="copyTicket('<?= esc($ticket['ticket_id'], 'js') ?>', this)"
                                                title="Copy ticket ID">
                                            <i class="bi bi-ticket-perforated"></i><?= esc($ticket['ticket_id']) ?>
                                            <i class="bi bi-clipboard"></i>
                                        </button>
                                        <?php if ($isPaid): ?>
                                            <span class="vp-ticket-status vp-ticket-status--paid"><i class="bi bi-check-circle-fill"></i>Paid</span>
                                        <?php elseif ($isCancelled): ?>
                                            <span class="vp-ticket-status vp-ticket-status--cancelled"><i class="bi bi-x-circle-fill"></i>Cancelled</span>
                                        <?php else: ?>
                                            <span class="vp-ticket-status vp-ticket-status--pending"><span class="vp-status-dot"></span>Pending</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="vp-ticket-date">
                                        <i class="bi bi-calendar3"></i>
                                        <?= ! empty($ticket['violation_date']) ? date('M d, Y · h:i A', strtotime((string) $ticket['violation_date'])) : '—' ?>
                                    </div>
                                </div>

                                <div class="vp-ticket-meta">
                                    <span><i class="bi bi-geo-alt me-1"></i><?= esc(($ticket['location'] ?? '') !== '' ? $ticket['location'] : 'Location not recorded') ?></span>
                                    <span class="vp-ticket-enforcer" title="Enforcer who recorded this ticket">
                                        <i class="bi bi-shield-check"></i>
                                        <span class="vp-ticket-enforcer-label">Enforcer:</span>
                                        <?= esc(($ticket['officer_name'] ?? '') !== '' ? $ticket['officer_name'] : 'Not recorded') ?>
                                    </span>
                                    <?php if (! empty($ticket['receipt_number'])): ?>
                                        <span class="vp-ticket-receipt" title="Official Receipt (OR) number">
                                            <i class="bi bi-receipt"></i>
                                            <span class="vp-ticket-receipt-label">OR No.</span>
                                            <span class="vp-ticket-receipt-value"><?= esc($ticket['receipt_number']) ?></span>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($isPaid && ! empty($ticket['paid_date'])): ?>
                                        <span><i class="bi bi-check2 me-1"></i>Paid <?= date('M d, Y', strtotime((string) $ticket['paid_date'])) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="vp-infraction-table">
                                    <?php foreach ($ticket['violations'] as $infraction): ?>
                                        <?php $infractionStatus = (string) ($infraction['status'] ?? $ticketStatus); ?>
                                        <div class="vp-infraction-row">
                                            <div class="vp-infraction-name">
                                                <span class="vp-infraction-dot"></span>
                                                <?= esc($infraction['type']) ?>
                                                <span class="vp-infraction-state vp-infraction-state--<?= esc(strtolower($infractionStatus)) ?>"><?= esc($infractionStatus) ?></span>
                                            </div>
                                            <div class="vp-infraction-amount">₱<?= number_format((float) $infraction['amount'], 2) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="vp-ticket-foot">
                                    <div class="vp-ticket-totals">
                                        <div>
                                            <span class="vp-total-label">Ticket total</span>
                                            <span class="vp-total-value">₱<?= number_format((float) $ticket['total_amount'], 2) ?></span>
                                        </div>
                                        <div>
                                            <span class="vp-total-label">Paid</span>
                                            <span class="vp-total-value vp-total-value--paid">₱<?= number_format((float) ($ticket['paid_amount'] ?? 0), 2) ?></span>
                                        </div>
                                        <div>
                                            <span class="vp-total-label">Balance</span>
                                            <span class="vp-total-value <?= (float) ($ticket['balance'] ?? 0) > 0 ? 'vp-total-value--balance' : 'vp-total-value--clear' ?>">₱<?= number_format((float) ($ticket['balance'] ?? 0), 2) ?></span>
                                        </div>
                                    </div>

                                    <div class="vp-ticket-actions no-print">
                                        <a href="<?= esc($viewUrl) ?>" class="vp-action vp-action--view"
                                           title="View citation" aria-label="View citation <?= esc($ticket['ticket_id'], 'attr') ?>">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="<?= esc($printUrl) ?>" class="vp-action vp-action--print"
                                           title="Print ticket in this tab" aria-label="Print ticket <?= esc($ticket['ticket_id'], 'attr') ?>">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <?php if ($ticketStatus === 'Pending' && $isOwnTicket): ?>
                                            <a href="<?= base_url('officer/violator-profile/' . (int) ($violatorId ?? 0) . '?edit_ticket=' . (int) $ticket['id']) ?>"
                                               class="vp-action vp-action--edit"
                                               title="Edit citation" aria-label="Edit citation <?= esc($ticket['ticket_id'], 'attr') ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="vp-action vp-action--cancel btn-cancel-ticket"
                                                    data-id="<?= (int) $ticket['id'] ?>"
                                                    title="Cancel ticket"
                                                    aria-label="Cancel ticket <?= esc($ticket['ticket_id'], 'attr') ?>">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                            <button type="button" class="vp-action vp-action--delete btn-delete-ticket"
                                                    data-id="<?= (int) $ticket['id'] ?>"
                                                    data-ticket="<?= esc($ticket['ticket_id'], 'attr') ?>"
                                                    title="Delete this ticket"
                                                    aria-label="Delete ticket <?= esc($ticket['ticket_id'], 'attr') ?>">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if (! empty($ticket['notes'])): ?>
                                    <div class="vp-ticket-notes"><i class="bi bi-sticky me-1"></i><?= esc($ticket['notes']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- SIDE PANEL -->
        <div class="col-lg-4">
            <div class="vp-section-card premium-reveal mb-3" style="--reveal-delay:.12s;">
                <div class="vp-section-head">
                    <div>
                        <div class="vp-section-title"><?= tricycle_icon('me-2') ?>Associated Vehicles</div>
                        <div class="vp-section-sub">Plates seen across this violator's live tickets.</div>
                    </div>
                </div>
                <?php if (empty($vehicles)): ?>
                    <div class="vp-side-empty">
                        <?= tricycle_icon() ?>
                        <span>No vehicle plate recorded.</span>
                        <small class="vp-side-empty-hint">Plates are picked up automatically from each ticket.</small>
                    </div>
                <?php else: ?>
                    <div class="vp-vehicle-list">
                        <?php foreach ($vehicles as $vehicleRow): ?>
                            <div class="vp-vehicle">
                                <div class="vp-vehicle-id">
                                    <span class="vp-vehicle-label">Plate no.</span>
                                    <div class="vp-vehicle-plate"><?= esc($vehicleRow['plate']) ?></div>
                                </div>
                                <div class="vp-vehicle-meta">
                                    <span><?= (int) $vehicleRow['count'] ?> ticket<?= (int) $vehicleRow['count'] === 1 ? '' : 's' ?></span>
                                    <?php if (! empty($vehicleRow['last_seen'])): ?>
                                        <span>Last seen <?= date('M d, Y', strtotime((string) $vehicleRow['last_seen'])) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="vp-section-card premium-reveal" style="--reveal-delay:.16s;">
                <div class="vp-section-head">
                    <div>
                        <div class="vp-section-title"><i class="bi bi-info-circle me-2"></i>Identity Details</div>
                        <div class="vp-section-sub">Matching uses license, then name + plate.</div>
                    </div>
                </div>
                <div class="vp-detail-list">
                    <div class="vp-detail-row">
                        <span class="vp-detail-label">Full name</span>
                        <span class="vp-detail-value"><?= esc($fullName) ?></span>
                    </div>
                    <div class="vp-detail-row">
                        <span class="vp-detail-label">License no.</span>
                        <?php if ($license !== '' && ! $isPlaceholder($license)): ?>
                            <span class="vp-detail-value"><?= esc($license) ?></span>
                        <?php else: ?>
                            <span class="vp-detail-missing"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>Not provided</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($vehicle !== '' && ! $isPlaceholder($vehicle)): ?>
                    <div class="vp-detail-row">
                        <span class="vp-detail-label">Vehicle</span>
                        <span class="vp-detail-value"><?= esc($vehicle) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($mtop !== '' && ! $isPlaceholder($mtop)): ?>
                    <div class="vp-detail-row">
                        <span class="vp-detail-label">MTOP no.</span>
                        <span class="vp-detail-value font-monospace"><?= esc(strtoupper($mtop)) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="vp-detail-row">
                        <span class="vp-detail-label">Address</span>
                        <?php if ($address !== ''): ?>
                            <span class="vp-detail-value"><?= esc($address) ?></span>
                        <?php else: ?>
                            <span class="vp-detail-missing"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>Not provided</span>
                        <?php endif; ?>
                    </div>
                    <div class="vp-detail-row">
                        <span class="vp-detail-label">Owner</span>
                        <?php if (! empty($violator['owner_name'])): ?>
                            <span class="vp-detail-value"><?= esc($violator['owner_name']) ?></span>
                        <?php else: ?>
                            <span class="vp-detail-missing"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>Not provided</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Ticket Modal -->
<div class="modal fade" id="cancelTicketModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Cancel Ticket</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="cancelTicketForm" method="POST">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <p class="fw-bold mb-2">Cancel this citation ticket?</p>
                    <p class="text-muted small mb-0"><i class="bi bi-info-circle me-1"></i>All pending infractions printed on the ticket are removed together. This cannot be undone.</p>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">Keep Ticket</button>
                    <button type="submit" class="btn btn-danger px-4 shadow-sm">Confirm Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Deleting is confirmed in a warning dialog instead of a modal, so only the
     CSRF-protected form that posts the deletion is kept here. -->
<form id="deleteTicketForm" method="POST" class="d-none"><?= csrf_field() ?></form>

<?= $this->include('officer/partials/tct_field_options') ?>
<?= $this->include('officer/partials/edit_ticket_modal') ?>

<style>
@media (max-width: 575.98px) {
    /* Header + records title: one item per row instead of three-line wraps. */
    .violator-page-head {
        gap: 0.75rem !important;
    }
    .violator-head-main {
        flex-wrap: wrap;
        width: 100%;
    }
    .violator-back-btn {
        white-space: nowrap;
    }
    .violator-page-title {
        font-size: 1.05rem;
    }
    .violator-page-head > .d-flex.gap-2,
    .violator-page-head > .d-flex.gap-2 .btn {
        width: 100%;
    }
}
@media print {
    .no-print, .sidebar, .navbar, .ht-header, .btn, .breadcrumb, #sidebar-wrapper {
        display: none !important;
    }
    .print-header {
        display: block !important;
    }
    body, .main-content, .container-fluid {
        background: #fff !important;
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
    }
    .card {
        border: 1px solid #ccc !important;
        box-shadow: none !important;
    }
}

:root[data-bs-theme="dark"] .violator-page-title {
    color: #f8fafc !important;
}
.sanction-level {
    border: 1px solid transparent;
    transition: color .18s ease, background-color .18s ease, border-color .18s ease, box-shadow .18s ease;
}
.sanction-level--first {
    background: #d1fae5;
    border-color: #a7f3d0;
    color: #047857;
}
.sanction-level--second {
    background: #fef3c7;
    border-color: #fde68a;
    color: #a16207;
}
.sanction-level--third {
    background: #fef2f2;
    border-color: #fecaca;
    color: #991b1b;
    box-shadow: 0 0 0 4px rgba(220, 38, 38, .10);
}
/* The 3rd-sanction badge leads with a solid red exclamation mark, so the
   escalation is read before the words are. */
.sanction-badge-icon { display: none; }
.sanction-level--third .sanction-badge-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    margin-right: .4rem;
    border-radius: 50%;
    background: #dc2626;
    color: #ffffff;
    font-size: .78rem;
    font-weight: 900;
    line-height: 1;
    box-shadow: 0 0 0 3px rgba(220, 38, 38, .16);
    transform-origin: center;
    animation: sanctionBadgeBeat 1.35s ease-in-out infinite;
}
/* Heartbeat on the mark itself: two soft beats per cycle, so the 3rd-sanction
   badge reads as alive without the whole card moving. */
@keyframes sanctionBadgeBeat {
    0%, 26%, 58%, 100% { scale: 1;    box-shadow: 0 0 0 3px rgba(220, 38, 38, .16); }
    12%                 { scale: 1.18; box-shadow: 0 0 0 6px rgba(220, 38, 38, .10); }
    40%                 { scale: 1.12; box-shadow: 0 0 0 5px rgba(220, 38, 38, .12); }
}
.sanction-level--third .bi-patch-check { display: none; }
/* 3rd sanction or worse: the record is red on screen at rest, so the
   escalation is visible without hovering. Hover adds a heartbeat pulse. */
.vp-hero.is-third-sanction {
    background: linear-gradient(135deg, #7f1d1d 0%, #dc2626 50%, #b91c1c 100%);
    border-color: rgba(254, 202, 202, .5);
    box-shadow: 0 12px 32px rgba(185, 28, 28, .32);
    transition: border-color .28s ease, box-shadow .28s ease;
}
.vp-hero.is-third-sanction .sanction-level--third {
    background: #fef2f2;
    border-color: #fecaca;
    color: #991b1b;
    box-shadow: 0 0 0 4px rgba(220, 38, 38, .12), 0 4px 14px rgba(69, 10, 10, .28);
}
/* The detail line carries the license, plate and address: on the red hero it
   goes full white and a step heavier so the labels stay readable. */
.vp-hero.is-third-sanction .vp-hero-meta {
    color: #ffffff;
    font-weight: 600;
    font-size: .9rem;
}
.vp-hero.is-third-sanction .vp-hero-meta i { opacity: 1; }
.vp-hero.is-third-sanction .vp-hero-plate { color: #b91c1c; }
.vp-hero.is-third-sanction .vp-hero-outcome {
    background: rgba(69, 10, 10, .55);
    border-color: rgba(254, 202, 202, .6);
    color: #fecaca;
}
.vp-hero.is-third-sanction .vp-hero-orb-2 { background: rgba(248, 113, 113, .45); }

/* The heartbeat belongs to the warning sign only: the license-at-risk chip
   beats gently, and nothing else on the hero moves. */
.sanction-warning {
    transform-origin: center;
    animation: sanctionChipBeat 1.35s ease-in-out infinite;
}
@keyframes sanctionChipBeat {
    0%, 26%, 58%, 100% { scale: 1; }
    12%                { scale: 1.07; }
    40%                { scale: 1.04; }
}

/* Exclamation closes the wording, so it reads as part of the label. */
.sanction-exclaim {
    display: none;
    margin-left: .22rem;
    font-weight: 900;
    font-size: 1.15em;
    line-height: 1;
}
.sanction-warning .sanction-exclaim {
    display: inline-block;
    color: #ffffff;
}

/* No hover state for the escalated hero. The card is already red and its
   glow already beats, so pointing at it or dragging across it must not
   change anything (an earlier hover animation collided with .premium-reveal
   and collapsed the card). */
/* Reduced motion: keep the red state, drop the beats and the easing. */
@media (prefers-reduced-motion: reduce) {
    .vp-hero.is-third-sanction { transition: none; }
    .vp-hero.is-third-sanction .sanction-level { transition: none; }
    .sanction-warning { animation: none; }
    .sanction-level--third .sanction-badge-icon { animation: none; }
}
:root[data-bs-theme="dark"] .sanction-level--first {
    background: rgba(52, 211, 153, .14);
    border-color: rgba(52, 211, 153, .32);
    color: #6ee7b7;
}
:root[data-bs-theme="dark"] .sanction-level--second {
    background: rgba(245, 158, 11, .13);
    border-color: rgba(251, 191, 36, .28);
    color: #fcd34d;
}
:root[data-bs-theme="dark"] .sanction-level--third {
    background: rgba(248, 113, 113, .13);
    border-color: rgba(248, 113, 113, .3);
    color: #fca5a5;
}
/* Three sanctions take the license, so the second one carries a warning sign:
   the record says out loud that the next apprehension is the last. */
.sanction-warning {
    display: inline-flex;
    align-items: center;
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .02em;
    padding: .28rem .65rem;
    border-radius: 999px;
    background: #dc2626;
    border: 1px solid #991b1b;
    color: #ffffff;
    white-space: nowrap;
    cursor: help;
    box-shadow: 0 2px 10px rgba(220, 38, 38, .45);
    transition: background-color .16s ease, border-color .16s ease, transform .16s ease, box-shadow .16s ease;
}
.sanction-warning:hover,
.sanction-warning:focus-visible {
    background: #b91c1c;
    border-color: #7f1d1d;
    color: #ffffff;
    transform: translateY(-1px) scale(1.05);
    box-shadow: 0 6px 18px rgba(220, 38, 38, .65);
    outline: 2px solid rgba(255, 255, 255, .65);
    outline-offset: 1px;
}
.sanction-warning i {
    transition: transform .16s ease;
}
.sanction-warning:hover i,
.sanction-warning:focus-visible i {
    animation: sanctionWarnNudge .5s ease;
}
@keyframes sanctionWarnNudge {
    0%, 100% { transform: rotate(0deg); }
    25% { transform: rotate(-14deg); }
    60% { transform: rotate(12deg); }
}
/* The hero banner is blue in both themes, so the warning keeps a solid red
   fill with white letters instead of a tint that would sink into it. */
:root[data-bs-theme="dark"] .sanction-warning {
    background: #dc2626;
    border-color: #991b1b;
    color: #ffffff;
}
:root[data-bs-theme="dark"] .sanction-warning:hover,
:root[data-bs-theme="dark"] .sanction-warning:focus-visible {
    background: #b91c1c;
    border-color: #7f1d1d;
    color: #ffffff;
}

    /* The citation ticket in the edit modal, styled exactly as it is on the
       ledger so the form looks the same wherever it is opened. */
<?= $this->include('officer/partials/tct_ticket_styles') ?>
</style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window.copyTicket = function (ticketId, el) {
    if (!ticketId) return;
    navigator.clipboard.writeText(ticketId).then(function () {
        const original = el.innerHTML;
        el.innerHTML = '<i class="bi bi-check2"></i>Copied!';
        setTimeout(function () { el.innerHTML = original; }, 1500);
    }).catch(function () {});
};

(function () {
    const cancelModalEl = document.getElementById('cancelTicketModal');
    const cancelForm    = document.getElementById('cancelTicketForm');
    if (cancelModalEl && cancelForm) {
        const cancelModal = new bootstrap.Modal(cancelModalEl);
        document.querySelectorAll('.btn-cancel-ticket').forEach(btn => {
            btn.addEventListener('click', function () {
                cancelForm.action = `<?= base_url('officer/cancel') ?>/${this.dataset.id}`;
                cancelModal.show();
            });
        });
        cancelForm.addEventListener('submit', function () {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Cancelling...';
            }
        });
    }

    // Deleting a ticket is permanent, so it asks in the same warning dialog the
    // rest of the system uses, with the icon and the confirm button in red so
    // the destructive answer is the one that looks dangerous.
    const deleteForm = document.getElementById('deleteTicketForm');

    if (deleteForm) {
        document.querySelectorAll('.btn-delete-ticket').forEach(btn => {
            btn.addEventListener('click', function () {
                const ticketId = this.dataset.ticket || ('#' + this.dataset.id);
                const action   = `<?= base_url('officer/delete') ?>/${this.dataset.id}`;

                const ask = window.AppDanger
                    ? window.AppDanger({
                        title: 'Delete this ticket?',
                        html: 'Ticket <strong>' + ticketId + '</strong> and all of its infractions will be removed from the records.<br><span class="swal-danger-note"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> This action cannot be undone.</span>',
                        confirmText: '<i class="bi bi-trash3 me-1"></i> Delete',
                        cancelText: 'Cancel'
                    })
                    : Promise.resolve({ isConfirmed: window.confirm('Delete ticket ' + ticketId + '? This cannot be undone.') });

                ask.then(function (result) {
                    if (!result || !result.isConfirmed) return;
                    deleteForm.action = action;
                    deleteForm.submit();
                });
            });
        });
    }
})();
</script>
<script>
<?= $this->include('officer/partials/edit_ticket_modal_script') ?>
</script>
<script>
/* Violator photo: upload, live preview, remove — mirrors the officer profile
   photo flow so both pages behave the same way. */
(function () {
    const form = document.getElementById('violatorPhotoForm');
    if (!form) return;

    const input     = document.getElementById('violatorPhotoInput');
    const display   = document.getElementById('violatorAvatarDisplay');
    const spinner   = document.getElementById('violatorPhotoSpinner');
    const btnRemove = document.getElementById('btnRemoveViolatorPhoto');

    const fallbackInitials = <?= json_encode($heroInitials) ?>;
    const removeUrl        = <?= json_encode(base_url('officer/violator/' . $photoViolatorId . '/photo/remove')) ?>;

    function showToast(icon, title) {
        if (window.Swal) {
            Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true, icon: icon, title: title });
        }
    }

    function showError(title, text) {
        if (window.Swal) {
            Swal.fire({ icon: 'error', title: title, text: text, confirmButtonColor: '#0066ff' });
        } else {
            window.alert(text);
        }
    }

    function refreshCsrf(data) {
        if (!data.csrf_token || !data.csrf_hash) return;
        document.querySelectorAll('input[name="' + data.csrf_token + '"]').forEach(function (field) {
            field.value = data.csrf_hash;
        });
    }

    function setInitials(text) {
        const span = document.createElement('span');
        span.id = 'violatorAvatarInitials';
        span.className = 'vp-avatar-initials';
        span.textContent = text;
        display.replaceChildren(span);
    }

    if (input) {
        input.addEventListener('change', async function () {
            const file = this.files && this.files[0];
            if (!file) return;

            const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!validTypes.includes((file.type || '').toLowerCase())) {
                showError('Unsupported Image Format', 'Please choose a valid JPG, PNG, or WEBP photo.');
                this.value = '';
                return;
            }

            if (file.size > 10 * 1024 * 1024) {
                showError('File Too Large', 'Photo must be under 10MB.');
                this.value = '';
                return;
            }

            const previousHTML = display.innerHTML;
            const previewUrl   = URL.createObjectURL(file);
            display.innerHTML  = '<img src="' + previewUrl + '" alt="Photo preview" id="violatorAvatarImg" class="vp-avatar-img">';
            if (spinner) spinner.classList.remove('d-none');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form)
                });
                const data = await response.json().catch(function () { return {}; });

                if (response.ok && data.status === 'success') {
                    display.innerHTML = '<img src="' + data.photo_url + '?t=' + Date.now() + '" alt="Violator photo" id="violatorAvatarImg" class="vp-avatar-img">';
                    if (btnRemove) btnRemove.classList.remove('d-none');
                    refreshCsrf(data);
                    showToast('success', data.message || 'Violator photo updated.');
                } else {
                    throw new Error(data.message || 'Could not save the photo.');
                }
            } catch (err) {
                display.innerHTML = previousHTML;
                showError('Upload Failed', err.message || 'Failed to upload the photo. Please try again.');
            } finally {
                if (spinner) spinner.classList.add('d-none');
                input.value = '';
                URL.revokeObjectURL(previewUrl);
            }
        });
    }

    if (btnRemove) {
        btnRemove.addEventListener('click', function () {
            const ask = window.AppDanger
                ? window.AppDanger({
                    title: 'Remove this photo?',
                    html: 'The photo will be deleted and the record falls back to its initials.<br><span class="swal-danger-note"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> This cannot be undone.</span>',
                    confirmText: '<i class="bi bi-trash3 me-1"></i> Remove',
                    cancelText: 'Keep photo'
                })
                : Promise.resolve({ isConfirmed: window.confirm('Remove this violator photo?') });

            ask.then(async function (result) {
                if (!result || !result.isConfirmed) return;

                if (spinner) spinner.classList.remove('d-none');

                try {
                    const body      = new FormData();
                    const csrfInput = form.querySelector('input[type="hidden"]');
                    if (csrfInput) body.append(csrfInput.name, csrfInput.value);

                    const response = await fetch(removeUrl, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: body
                    });
                    const data = await response.json().catch(function () { return {}; });

                    if (response.ok && data.status === 'success') {
                        setInitials(data.initials || fallbackInitials);
                        btnRemove.classList.add('d-none');
                        refreshCsrf(data);
                        showToast('success', data.message || 'Violator photo removed.');
                    } else {
                        throw new Error(data.message || 'Could not remove the photo.');
                    }
                } catch (err) {
                    showError('Error', err.message || 'Failed to remove the photo.');
                } finally {
                    if (spinner) spinner.classList.add('d-none');
                }
            });
        });
    }
})();

</script>
<?= $this->endSection() ?>
