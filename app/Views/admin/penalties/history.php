<?= $this->extend('layouts/admin') ?>

<?= $this->section('title') ?>Payment History - Admin<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
.ht-page{font-family:'Inter',system-ui,sans-serif;padding:1.5rem 1.75rem 2rem;background:#f8fafc;min-height:100vh;}
.ht-header{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;}
.ht-header-left{display:flex;align-items:center;gap:.85rem;}
.ht-header-icon{width:46px;height:46px;background:linear-gradient(135deg,#2563eb,#1d4ed8);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.25rem;box-shadow:0 4px 12px rgba(37,99,235,.3);flex-shrink:0;}
.ht-title{font-size:1.3rem;font-weight:800;color:#0f172a;margin:0;letter-spacing:-.02em;}
.ht-subtitle{font-size:.8rem;color:#64748b;margin:0;font-weight:500;}
.ht-header-right{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;}
.ht-header-actions{display:flex;align-items:center;justify-content:flex-end;gap:.75rem;margin-left:auto;max-width: min(100%, 570px);flex:1 1 420px;}
.ht-header-back{display:flex;align-items:center;flex:0 0 auto;}
.ht-search-wrap{position:relative;display:flex;align-items:center;}
.ht-search-icon{position:absolute;left:.9rem;color:#94a3b8;font-size:.88rem;pointer-events:none;}
.ht-search-input{padding:.55rem 2.4rem .55rem 2.25rem;border:1.5px solid #e2e8f0;border-radius:10px;background:#fff;font-size:.87rem;color:#0f172a;font-family:inherit;width:280px;transition:all .2s ease;outline:none;}
.ht-search-input:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1);}
.ht-search-input::placeholder{color:#94a3b8;}
.ht-search-input::-webkit-search-cancel-button{-webkit-appearance:none;appearance:none;}
.ht-search-clear{position:absolute;top:50%;right:.25rem;transform:translateY(-50%);width:38px;height:38px;background:none;border:none;border-radius:8px;color:#94a3b8;cursor:pointer;font-size:.9rem;padding:0;display:none;align-items:center;justify-content:center;transition:color .15s,background-color .15s;}
.ht-search-clear:hover,.ht-search-clear:focus-visible{color:#475569;background:#f1f5f9;}
.ht-search-clear.visible{display:inline-flex;}
.ht-sort-wrap{display:flex;align-items:center;gap:.45rem;flex:0 0 auto;}
.ht-sort-label{font-size:.78rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.04em;}
.ht-sort-select{padding:.55rem .6rem .55rem .7rem;border:1.5px solid #e2e8f0;border-radius:10px;background:#fff;font-size:.85rem;font-weight:600;color:#0f172a;font-family:inherit;cursor:pointer;outline:none;transition:all .2s ease;}
.ht-sort-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1);}
.ht-count-badge{display:inline-flex;align-items:center;background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;border-radius:20px;padding:.2rem .6rem;font-size:.76rem;font-weight:700;white-space:nowrap;}
.ht-more-receipts{font-size:.72rem;font-weight:700;color:#64748b;margin-left:.35rem;white-space:nowrap;}
.ht-no-receipt{font-size:.8rem;color:#94a3b8;}
.ht-btn-expand{color:#2563eb;border-color:#93c5fd;}
.ht-btn-expand:hover,.ht-btn-expand:focus-visible{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 4px 12px rgba(37,99,235,.25);}
.ht-detail-row{background:#f8fafc;}
.ht-table tbody tr.ht-detail-row[hidden]{display:none !important;}
.ht-table tbody tr.ht-detail-row{transform:none;box-shadow:none;border-bottom:1px solid #e2e8f0;}
.ht-table tbody tr.ht-detail-row:hover{transform:none;box-shadow:none;background:#f8fafc;}
.ht-table tbody tr.ht-detail-row td{padding:0 !important;}
.ht-detail-scroll{overflow-x:auto;}
.ht-detail-table{width:100%;min-width:900px;border-collapse:collapse;}
.ht-detail-table thead tr{background:#eef2f7;}
.ht-detail-table thead th{padding:.5rem .75rem;font-size:.66rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.05em;white-space:nowrap;text-align:left;}
.ht-detail-table tbody tr{border-bottom:1px solid #e9eef5;background:#fff;}
.ht-detail-table tbody tr:last-child{border-bottom:none;}
.ht-detail-table tbody td{padding:.6rem .75rem;font-size:.82rem;color:#1e293b;vertical-align:middle;}
.ht-detail-table .ht-td-actions{text-align:right;padding-right:1.25rem !important;}
.ht-btn-back{display:inline-flex;align-items:center;background:linear-gradient(135deg,#0066ff 0%,#0052cc 100%);color:#fff;border:1px solid #0066ff;border-radius:10px;padding:.55rem 1.1rem;font-size:.87rem;font-weight:600;font-family:inherit;text-decoration:none;white-space:nowrap;transition:all .2s cubic-bezier(.16,1,.3,1);box-shadow:0 2px 8px rgba(0,82,204,.24);}
.ht-btn-back:hover,.ht-btn-back:focus-visible{background:linear-gradient(135deg,#0052cc 0%,#0047b3 100%);border-color:#0047b3;color:#fff;transform:translateY(-1px);box-shadow:0 4px 14px rgba(0,82,204,.3);}
.ht-stats-strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:1rem;margin-bottom:1.25rem;}
.ht-stat-card{min-width:0;background:#fff;border:1px solid #e9eef5;border-radius:14px;padding:1rem 1.25rem;display:flex;align-items:center;gap:.85rem;box-shadow:0 1px 4px rgba(15,23,42,.04);transition:all .2s ease;}
.ht-stat-card:hover{border-color:#c7d7f7;box-shadow:0 4px 12px rgba(15,23,42,.07);transform:translateY(-1px);}
.ht-stat-card--filter{font:inherit;text-align:left;cursor:pointer;width:auto;}
.ht-stat-card--filter:hover,.ht-stat-card--filter:focus-visible{border-color:#0066ff;box-shadow:0 0 0 3px rgba(0,102,255,.12),0 4px 12px rgba(15,23,42,.07);outline:none;}
.ht-period-notice{margin:-.45rem 0 1.1rem;color:#475569;font-size:.84rem;}
.ht-period-notice a{margin-left:.5rem;color:#0066ff;font-weight:700;text-decoration:none;}
.ht-period-notice a:hover{text-decoration:underline;}
.ht-filter-modal{border:0;border-radius:16px;box-shadow:0 18px 50px rgba(15,23,42,.2);}
.ht-stat-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0;}
.ht-stat-blue{background:#eff6ff;color:#2563eb;}.ht-stat-green{background:#f0fdf4;color:#16a34a;}.ht-stat-amber{background:#fffbeb;color:#d97706;}
.ht-stat-value{font-size:1.05rem;font-weight:800;color:#0f172a;letter-spacing:-.02em;line-height:1.2;}
.ht-stat-label{font-size:.73rem;color:#64748b;font-weight:500;text-transform:uppercase;letter-spacing:.04em;}
.ht-card{background:#fff;border:1px solid #e9eef5;border-radius:16px;overflow:hidden;box-shadow:0 2px 8px rgba(15,23,42,.05);}
.ht-card-inner{overflow-x:auto;}
.ht-table{width:100%;min-width:1100px;border-collapse:collapse;font-family:'Inter',sans-serif;table-layout:auto;}
.ht-table thead tr{background:#f8fafc;border-bottom:2px solid #edf2f7;}
.ht-table thead th{padding:.85rem .75rem;font-size:.72rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap;border:none;}
.ht-th-index{padding-left:1.25rem !important;width:44px;}.ht-th-actions{text-align:right;padding-right:1.25rem !important;}
.ht-row{background:#fff;transition:all .2s cubic-bezier(.16,1,.3,1);border-bottom:1px solid #f1f5f9;}
.ht-row:last-child{border-bottom:none;}
.ht-row:hover{background:#fafbfc;transform:translateY(-1px);box-shadow:0 3px 10px rgba(15,23,42,.05);position:relative;z-index:1;}
.ht-row:hover .ht-total-badge{transform:scale(1.04);}
.ht-table tbody td{padding:.75rem .75rem;vertical-align:middle;font-size:.87rem;color:#1e293b;border:none;}
.ht-td-index{padding-left:1.25rem !important;}.ht-td-actions{text-align:right;padding-right:1.25rem !important;}
.ht-row-num{width:24px;height:24px;background:#f1f5f9;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;color:#64748b;}
.ht-date-cell{display:flex;align-items:flex-start;gap:.45rem;}
.ht-date-dot{width:7px;height:7px;background:#2563eb;border-radius:50%;margin-top:5px;flex-shrink:0;}
.ht-date-main{font-size:.85rem;font-weight:600;color:#0f172a;white-space:nowrap;}
.ht-date-time{font-size:.72rem;color:#64748b;font-weight:500;}
.ht-receipt-pill{display:inline-flex;align-items:center;gap:.3rem;background:#f0fdf4;border:1px solid #86efac;color:#15803d;border-radius:7px;padding:.22rem .55rem;font-size:.78rem;font-weight:700;letter-spacing:.02em;font-family:'ui-monospace',monospace;white-space:nowrap;cursor:pointer;user-select:none;transition:all .2s cubic-bezier(.16,1,.3,1);}
.ht-receipt-pill:hover{background:#dcfce7;border-color:#4ade80;transform:translateY(-1px);box-shadow:0 3px 10px rgba(22,163,74,.18);}
.ht-receipt-pill.copied{background:#dcfce7;border-color:#22c55e;color:#166534;}
.ht-receipt-pill--static{cursor:default;}
.ht-receipt-pill--static:hover{background:#f0fdf4;border-color:#86efac;transform:none;box-shadow:none;}
.ht-receipt-actions{display:inline-flex;align-items:center;gap:.35rem;}
.ht-btn-edit-receipt{width:44px;height:44px;min-width:44px;min-height:44px;border-radius:9px;color:#0066ff;border-color:#93c5fd;font-size:.85rem;}
.ht-btn-edit-receipt:hover,.ht-btn-edit-receipt:focus-visible{background:#0066ff;border-color:#0066ff;color:#fff;box-shadow:0 4px 12px rgba(0,102,255,.25);}
.ht-receipt-num{font-size:.78rem;}.ht-copy-ico{font-size:.68rem;opacity:.55;}
.ht-driver-name{font-size:.9rem;font-weight:700;color:#0f172a;letter-spacing:-.01em;line-height:1.3;white-space:nowrap;}
.ht-pills-row{display:flex;align-items:center;flex-wrap:wrap;gap:.25rem;margin-top:.25rem;}
.ht-plate-pill{display:inline-flex;align-items:center;gap:.25rem;background:#ffffff !important;color:#0f172a !important;border:1.5px solid #cbd5e1 !important;border-radius:6px;padding:.15rem .45rem;font-size:.72rem;font-weight:700;letter-spacing:.04em;font-family:'ui-monospace',monospace;white-space:nowrap;box-shadow:0 1px 2px rgba(15,23,42,.05);transition:all .2s ease;}
.ht-plate-pill i, .ht-plate-pill .tricycle-icon{color:#2563eb !important;}
.ht-plate-pill:hover{background:#f1f5f9 !important;border-color:#94a3b8 !important;}
.ht-dl-pill{display:inline-flex;align-items:center;gap:.25rem;background:#f8fafc;color:#0f172a;border:1.5px solid #cbd5e1;border-radius:6px;padding:.15rem .45rem;font-size:.72rem;font-weight:600;letter-spacing:.02em;white-space:nowrap;}
.ht-dl-pill i{color:#64748b;}
.ht-violations{display:flex;flex-direction:column;gap:.2rem;}
.ht-vchip{display:inline-flex;align-items:center;font-size:.8rem;color:#1e293b;font-weight:500;line-height:1.35;gap:.3rem;}
.ht-vdot{width:5px;height:5px;background:#ef4444;border-radius:50%;flex-shrink:0;}
.ht-amounts{display:flex;flex-direction:column;gap:.2rem;}
.ht-amount-line{font-size:.82rem;font-weight:600;color:#1e293b;font-family:'ui-monospace',monospace;white-space:nowrap;}
.ht-method-pill{display:inline-flex;align-items:center;gap:.3rem;background:#f8fafc;border:1px solid #e2e8f0;color:#1e293b;border-radius:7px;padding:.22rem .55rem;font-size:.78rem;font-weight:600;white-space:nowrap;}
.ht-method-pill i{color:#16a34a;}
.ht-total-badge{display:inline-block;background:#f0fdf4;border:1.5px solid #86efac;color:#15803d;border-radius:20px;padding:.22rem .65rem;font-size:.85rem;font-weight:800;font-family:'ui-monospace',monospace;white-space:nowrap;transition:transform .2s ease;}
.ht-action-group{display:flex;gap:.4rem;justify-content:flex-end;align-items:center;}
.ht-action-btn{width:44px;height:44px;min-width:44px;min-height:44px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:1rem;border:1.5px solid;cursor:pointer;background:#fff;transition:all .2s cubic-bezier(.16,1,.3,1);text-decoration:none;}
.ht-action-btn:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(15,23,42,.12);}
.ht-btn-view{color:#475569;border-color:#cbd5e1;}.ht-btn-view:hover,.ht-btn-view:focus-visible{background:#2563eb;border-color:#2563eb;color:#fff;box-shadow:0 4px 12px rgba(37,99,235,.28);}
.ht-btn-reverse{color:#dc2626;border-color:#fca5a5;}.ht-btn-reverse:hover{background:#fef2f2;border-color:#f87171;color:#b91c1c;}
.ht-btn-delete{color:#dc2626;border-color:#fca5a5;}.ht-btn-delete:hover,.ht-btn-delete:focus-visible{background:#dc2626;border-color:#dc2626;color:#fff;box-shadow:0 4px 12px rgba(220,38,38,.28);}
.ht-empty-state{text-align:center;padding:4rem 1rem;}
.ht-empty-icon{font-size:2.5rem;color:#cbd5e1;margin-bottom:.75rem;}
.ht-empty-text{font-size:1rem;font-weight:700;color:#475569;}
.ht-empty-sub{font-size:.83rem;color:#94a3b8;margin-top:.25rem;}
.ht-no-results{text-align:center;padding:3rem 1rem;color:#94a3b8;font-size:1.5rem;display:flex;flex-direction:column;align-items:center;gap:.5rem;}
.ht-no-results div{font-size:.92rem;font-weight:600;color:#64748b;}
.ht-card-footer{padding:.85rem 1.5rem;border-top:1px solid #f1f5f9;background:#fafbfc;}
.ht-modal-content{border:none;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(15,23,42,.18);}
.ht-modal-header{display:flex;align-items:center;justify-content:space-between;padding:1.2rem 1.5rem;border-bottom:1px solid #f1f5f9;background:#fff;}
.ht-modal-title-wrap{display:flex;align-items:center;gap:.75rem;}
.ht-modal-icon{width:38px;height:38px;background:#fef2f2;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#dc2626;font-size:1.1rem;}
.ht-modal-title{margin:0;font-size:1rem;font-weight:700;color:#0f172a;}
.ht-modal-close{width:32px;height:32px;border-radius:8px;border:1px solid #e2e8f0;background:#fff;color:#475569;display:flex;align-items:center;justify-content:center;font-size:.85rem;cursor:pointer;transition:all .18s ease;}
.ht-modal-close:hover{background:#f8fafc;border-color:#cbd5e1;color:#0f172a;}
.ht-modal-body{padding:1.5rem;background:#fff;}
.ht-modal-desc{font-size:.92rem;color:#334155;margin-bottom:1rem;font-weight:500;}
.ht-modal-receipt{color:#2563eb;font-weight:800;}
.ht-modal-alert{display:flex;align-items:flex-start;gap:.65rem;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:.85rem 1rem;font-size:.85rem;color:#7f1d1d;font-weight:500;}
.ht-modal-alert i{color:#dc2626;font-size:1rem;flex-shrink:0;margin-top:1px;}
.ht-modal-footer{display:flex;align-items:center;justify-content:flex-end;gap:.65rem;padding:1rem 1.5rem;border-top:1px solid #f1f5f9;background:#fafbfc;}
.ht-modal-cancel{padding:.55rem 1.25rem;border-radius:9px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;font-size:.88rem;font-weight:600;font-family:inherit;cursor:pointer;transition:all .18s ease;}
.ht-modal-cancel:hover{border-color:#cbd5e1;background:#f8fafc;color:#0f172a;}
.ht-modal-confirm{display:inline-flex;align-items:center;padding:.55rem 1.25rem;border:0;border-radius:9px;background:#dc2626;color:#fff;font-size:.88rem;font-weight:700;font-family:inherit;text-decoration:none;cursor:pointer;transition:all .2s cubic-bezier(.16,1,.3,1);box-shadow:0 2px 8px rgba(220,38,38,.3);}
.ht-modal-confirm:hover{background:#b91c1c;color:#fff;transform:translateY(-1px);box-shadow:0 4px 14px rgba(220,38,38,.35);}
@media(max-width:767px){
.ht-page{padding:1rem;}
.ht-header{flex-direction:column;align-items:flex-start;}
.ht-header-actions{width:100%;max-width:none;flex:1 1 auto;margin-left:0;}
.ht-search-input{width:100%;}
.ht-search-wrap{width:100%;}
.ht-sort-wrap{width:100%;justify-content:space-between;}
.ht-sort-select{flex:1;}
.ht-header-back{width:100%;}
.ht-btn-back{width:100%;justify-content:center;}
.ht-stats-strip{grid-template-columns:1fr;}
.ht-stat-card{min-width:unset;}
.ht-table thead{display:none !important;}
.ht-table tbody tr{display:block !important;margin-bottom:1rem !important;border:1px solid #e2e8f0 !important;border-radius:14px !important;overflow:hidden !important;box-shadow:0 2px 8px rgba(15,23,42,.05) !important;background:#fff !important;transform:none !important;}
.ht-table tbody tr.ht-detail-row{margin-bottom:.75rem !important;border-radius:0 0 14px 14px !important;box-shadow:none !important;background:#f8fafc !important;}
.ht-detail-table{min-width:0 !important;display:block !important;}
.ht-detail-table thead{display:none !important;}
.ht-detail-table tbody tr{display:block !important;margin-bottom:.75rem !important;border:1px solid #e2e8f0 !important;border-radius:10px !important;background:#fff !important;padding:.35rem .5rem;}
.ht-detail-table tbody td{display:block !important;text-align:right !important;font-size:.8rem !important;padding:.4rem .5rem !important;}
.ht-detail-table tbody td::before{content:attr(data-label);float:left;font-weight:700;font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;color:#64748b;}
.ht-detail-table tbody td.ht-td-actions::before{display:none !important;}
.ht-table tbody td{display:flex !important;justify-content:space-between !important;align-items:center !important;padding:.65rem 1rem !important;border-bottom:1px solid #f1f5f9 !important;font-size:.85rem !important;}
.ht-table tbody td:last-child{border-bottom:none !important;}
.ht-table tbody td.ht-td-index{display:none !important;}
.ht-table tbody td::before{content:attr(data-label);font-weight:700;font-size:.71rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;flex-shrink:0;margin-right:.75rem;}
.ht-td-actions{justify-content:flex-end !important;}
.ht-td-actions::before{display:none !important;}
.ht-table,.ht-table tbody{display:block !important;width:100% !important;min-width:0 !important;}
.ht-table tbody tr,.ht-table tbody td{width:100% !important;box-sizing:border-box !important;}
.ht-table tbody td{gap:.5rem 0;flex-wrap:wrap !important;justify-content:flex-end !important;text-align:right;}
.ht-table tbody td::before{max-width:45%;text-align:left;margin-right:auto !important;}
.ht-table tbody td > *{min-width:0;max-width:100%;}
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="ht-page" data-app-live>
    <div id="copyStatus" class="visually-hidden" role="status" aria-live="polite"></div>

    <!-- PAGE HEADER -->
    <div class="ht-header">
        <div class="ht-header-left">
            <div class="ht-header-icon">
                <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div>
                <h1 class="ht-title">Financial Transactions</h1>
                <p class="ht-subtitle">Payment history &amp; receipt management</p>
            </div>
        </div>
        <div class="ht-header-actions">
            <div class="ht-search-wrap">
                <label class="visually-hidden" for="searchInput">Search payment history by receipt, driver, or plate</label>
                <i class="bi bi-search ht-search-icon" aria-hidden="true"></i>
                <input type="search" id="searchInput" name="search" class="ht-search-input"
                       placeholder="Search receipt, driver, plate…"
                       autocomplete="off" aria-controls="paymentTable">
                <button type="button" class="ht-search-clear" id="clearSearch" title="Clear search" aria-label="Clear payment history search">
                    <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                </button>
            </div>
            <div class="ht-sort-wrap">
                <label class="ht-sort-label" for="sortSelect">View</label>
                <select id="sortSelect" class="ht-sort-select" aria-label="Select transaction view">
                    <option value="driver" <?= ($view_mode ?? 'grouped') === 'grouped' ? 'selected' : '' ?>>By driver</option>
                    <option value="date" <?= ($view_mode ?? 'grouped') === 'flat' ? 'selected' : '' ?>>Latest paid</option>
                </select>
            </div>
        </div>
        <div class="ht-header-back">
            <a href="<?= base_url('cashier/pending') ?>" class="ht-btn-back btn-back-electric">
                <i class="bi bi-arrow-left me-1"></i> Back to Pending
            </a>
        </div>
    </div>

    <!-- STATS STRIP -->
    <div class="ht-stats-strip">
        <div class="ht-stat-card">
            <div class="ht-stat-icon ht-stat-blue"><i class="bi bi-receipt"></i></div>
            <div>
                <div class="ht-stat-value"><?= number_format((int) ($period_stats['transactions'] ?? 0)) ?></div>
                <div class="ht-stat-label">Paid Transactions<?= $period_label ? ' · ' . esc($period_label) : '' ?></div>
            </div>
        </div>
        <div class="ht-stat-card">
            <div class="ht-stat-icon ht-stat-green"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="ht-stat-value">&#8369;<?= number_format((float) ($period_stats['revenue'] ?? 0), 2) ?></div>
                <div class="ht-stat-label">Paid Revenue<?= $period_label ? ' · ' . esc($period_label) : '' ?></div>
            </div>
        </div>
        <button type="button" class="ht-stat-card ht-stat-card--filter" data-bs-toggle="modal" data-bs-target="#historyDateFilterModal" aria-haspopup="dialog" aria-controls="historyDateFilterModal">
            <div class="ht-stat-icon ht-stat-amber"><i class="bi bi-calendar-check"></i></div>
            <div>
                <div class="ht-stat-value"><?= $period_label ? esc($period_label) : 'Choose dates' ?></div>
                <div class="ht-stat-label"><?= $period_label ? 'Click to change date filter' : 'Filter by week or month' ?></div>
            </div>
        </button>
    </div>
    <?php if ($period_label): ?>
        <div class="ht-period-notice">
            <i class="bi bi-calendar-range me-1"></i>
            Showing paid tickets for <strong><?= esc($period_label) ?></strong>.
            <a href="<?= base_url('penalties/history') ?>">Clear date filter</a>
        </div>
    <?php endif; ?>

    <div class="modal fade" id="historyDateFilterModal" tabindex="-1" aria-labelledby="historyDateFilterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="get" action="<?= base_url('penalties/history') ?>" class="modal-content ht-filter-modal">
                <input type="hidden" name="sort" value="<?= esc($sort_by ?? 'driver', 'attr') ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="historyDateFilterTitle"><i class="bi bi-calendar-week me-2 text-primary"></i>Filter Paid Transactions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="historyPeriod" class="form-label fw-semibold">Period</label>
                    <select id="historyPeriod" name="period" class="form-select mb-3">
                        <option value="year" <?= $selected_period === 'year' ? 'selected' : '' ?>>Current year (<?= esc((string) $current_year) ?>)</option>
                        <option value="week" <?= $selected_period === 'week' ? 'selected' : '' ?>>Weekdays (Monday to Friday)</option>
                        <option value="month" <?= $selected_period === 'month' ? 'selected' : '' ?>>Month</option>
                    </select>
                    <div class="history-week-field">
                        <label for="historyWeekDate" class="form-label fw-semibold">Choose any date in the week</label>
                        <input type="date" id="historyWeekDate" name="date" class="form-control" value="<?= esc($selected_date) ?>" required>
                    </div>
                    <div class="history-month-field">
                        <label for="historyMonthDate" class="form-label fw-semibold">Choose month</label>
                        <input type="month" id="historyMonthDate" name="month" class="form-control" value="<?= esc($selected_month) ?>" required>
                    </div>
                    <p class="small text-muted mt-3 mb-0">The year filter automatically follows the current calendar year.</p>
                </div>
                <div class="modal-footer">
                    <?php if ($period_label): ?>
                        <a href="<?= base_url('penalties/history') ?>" class="btn btn-outline-secondary me-auto">Clear filter</a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Apply Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TABLE CARD -->
    <div class="ht-card">
        <div class="ht-card-inner">
            <div class="table-responsive">
                <table class="ht-table" id="paymentTable">
                    <caption class="visually-hidden">Payment history</caption>
                    <?php if (($view_mode ?? 'grouped') === 'grouped'): ?>
                    <thead>
                        <tr>
                            <th class="ht-th-index">#</th>
                            <th>Driver / Vehicle</th>
                            <th>Transactions</th>
                            <th>Latest Paid</th>
                            <th>Receipts</th>
                            <th>Total Paid</th>
                            <th class="ht-th-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($groups)): ?>
                            <tr id="noDataRow">
                                <td colspan="7" class="ht-empty-state">
                                    <div class="ht-empty-icon"><i class="bi bi-inbox"></i></div>
                                    <div class="ht-empty-text">No payment history found</div>
                                    <div class="ht-empty-sub">Payments will appear here once recorded</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                                $currentPage = $pager->getCurrentPage('history');
                                $perPage = 10;
                                $gi = ($currentPage - 1) * $perPage + 1;
                            ?>
                            <?php foreach ($groups as $g): ?>
                            <?php
                                $searchParts = [$g['name'], $g['plate'], $g['license']];
                                foreach ($g['receipts'] as $groupReceipt) {
                                    $searchParts[] = $groupReceipt;
                                }
                                foreach ($g['rows'] as $groupRow) {
                                    $searchParts[] = (string) ($groupRow['driver_name'] ?? '');
                                    $searchParts[] = (string) ($groupRow['concatenated_violations'] ?? '');
                                }
                                $groupSearch = strtolower(esc(implode(' ', $searchParts)));
                                $detailId    = 'driver-detail-' . $gi;
                                $skipPlate   = in_array(strtolower($g['plate']), ['no', 'none', 'n/a', '-', ''], true);
                                $skipDl      = in_array(strtolower($g['license']), ['no', 'none', 'n/a', '-', ''], true);
                            ?>
                            <tr class="ht-row ht-driver-row" data-search="<?= $groupSearch ?>" data-detail="<?= $detailId ?>">
                                <td class="ht-td-index" data-label="#">
                                    <span class="ht-row-num"><?= $gi ?></span>
                                </td>
                                <td data-label="Driver / Vehicle">
                                    <div class="ht-driver-name"><?= esc($g['name']) ?></div>
                                    <div class="ht-pills-row">
                                        <?php if (!$skipPlate): ?>
                                            <span class="ht-plate-pill"><?= tricycle_icon() ?><?= esc($g['plate']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!$skipDl): ?>
                                            <span class="ht-dl-pill"><i class="bi bi-person-badge"></i> <?= esc($g['license']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td data-label="Transactions">
                                    <span class="ht-count-badge"><?= $g['count'] ?> <?= $g['count'] === 1 ? 'ticket' : 'tickets' ?></span>
                                </td>
                                <td data-label="Latest Paid">
                                    <div class="ht-date-cell">
                                        <div class="ht-date-dot"></div>
                                        <div>
                                            <div class="ht-date-main"><?= date('M d, Y', strtotime($g['latest_paid'])) ?></div>
                                            <div class="ht-date-time"><?= date('h:i A', strtotime($g['latest_paid'])) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Receipts">
                                    <?php if (!empty($g['receipts'])): ?>
                                        <span class="ht-receipt-pill ht-receipt-pill--static" title="Most recent receipt">
                                            <i class="bi bi-receipt"></i>
                                            <span class="ht-receipt-num"><?= esc($g['receipts'][0]) ?></span>
                                        </span>
                                        <?php if (count($g['receipts']) > 1): ?>
                                            <span class="ht-more-receipts">+<?= count($g['receipts']) - 1 ?> more</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="ht-no-receipt">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Total Paid">
                                    <span class="ht-total-badge">&#8369;<?= number_format($g['total'], 2) ?></span>
                                </td>
                                <td data-label="Actions" class="ht-td-actions">
                                    <?php if (!empty($g['violator_id'])): ?>
                                        <?php
                                            $profileQuery = ['from' => 'payment'];
                                            if (($sort_by ?? 'driver') === 'date') {
                                                $profileQuery['sort'] = 'date';
                                            }
                                            if ($pager->getCurrentPage('history') > 1) {
                                                $profileQuery['page_history'] = $pager->getCurrentPage('history');
                                            }
                                        ?>
                                        <a href="<?= base_url('penalties/violator/' . (int) $g['violator_id']) . '?' . http_build_query($profileQuery) ?>"
                                           class="ht-action-btn ht-btn-view" title="View violator record" aria-label="View violator record for <?= esc($g['name'], 'attr') ?>">
                                            <i class="bi bi-person-lines-fill"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" class="ht-action-btn ht-btn-expand btn-expand-driver" data-detail="<?= $detailId ?>"
                                            aria-expanded="false" title="View this driver's transactions" aria-label="View transactions for <?= esc($g['name'], 'attr') ?>">
                                        <i class="bi bi-chevron-down"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr class="ht-detail-row" id="<?= $detailId ?>" hidden>
                                <td colspan="7" class="ht-detail-cell">
                                    <div class="ht-detail-scroll">
                                        <table class="ht-detail-table">
                                            <thead>
                                                <tr>
                                                    <th>Date Paid</th>
                                                    <th>Official Receipt (OR) #</th>
                                                    <th>Violations</th>
                                                    <th>Amount</th>
                                                    <th>Method</th>
                                                    <th>Total Paid</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($g['rows'] as $p): ?>
                                                <?php
                                                    $totalAmt = (float)($p['total_penalty_sum'] ?? $p['penalty_amount'] ?? 0);
                                                    $rawTypes = !empty($p['concatenated_violations']) ? $p['concatenated_violations'] : ($p['violation_type'] ?? '-');
                                                    $types    = explode('||', $rawTypes);
                                                ?>
                                                <tr class="ht-detail-item">
                                                    <td data-label="Date Paid">
                                                        <div class="ht-date-cell">
                                                            <div class="ht-date-dot"></div>
                                                            <div>
                                                                <div class="ht-date-main"><?= date('M d, Y', strtotime($p['paid_date'])) ?></div>
                                                                <div class="ht-date-time"><?= date('h:i A', strtotime($p['paid_date'])) ?></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td data-label="Official Receipt (OR) #">
                                                        <div class="ht-receipt-actions">
                                                            <button type="button" class="ht-receipt-pill" title="Click to copy" aria-label="Copy receipt number <?= esc($p['receipt_number'] ?: 'N/A', 'attr') ?>" onclick="copyReceipt('<?= esc($p['receipt_number'] ?: '') ?>', this)">
                                                                <i class="bi bi-receipt" aria-hidden="true"></i>
                                                                <span class="ht-receipt-num"><?= esc($p['receipt_number'] ?: 'N/A') ?></span>
                                                                <i class="bi bi-copy ht-copy-ico" aria-hidden="true"></i>
                                                            </button>
                                                            <button type="button" class="ht-action-btn ht-btn-edit-receipt btn-edit-receipt"
                                                                    data-id="<?= (int) $p['id'] ?>"
                                                                    data-ticket="<?= esc($p['ticket_id'] ?? '', 'attr') ?>"
                                                                    data-receipt="<?= esc($p['receipt_number'] ?? '', 'attr') ?>"
                                                                    title="Edit Official Receipt (OR) Number" aria-label="Edit official receipt number">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                    <td data-label="Violations">
                                                        <div class="ht-violations">
                                                            <?php foreach ($types as $t): ?>
                                                                <?php $vName = explode('::', $t)[0]; ?>
                                                                <div class="ht-vchip"><span class="ht-vdot"></span><?= esc(trim($vName)) ?></div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </td>
                                                    <td data-label="Amount">
                                                        <div class="ht-amounts">
                                                            <?php foreach ($types as $t): ?>
                                                                <?php
                                                                    $parts = explode('::', $t);
                                                                    $vAmt  = isset($parts[1]) && $parts[1] !== '' ? (float)$parts[1] : null;
                                                                ?>
                                                                <div class="ht-amount-line"><?= $vAmt !== null ? '&#8369;' . number_format($vAmt, 2) : '&#8212;' ?></div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </td>
                                                    <td data-label="Method">
                                                        <span class="ht-method-pill">
                                                            <i class="bi bi-cash-stack"></i>
                                                            <?= esc($p['payment_method']) ?>
                                                        </span>
                                                    </td>
                                                    <td data-label="Total Paid">
                                                        <span class="ht-total-badge">&#8369;<?= number_format($totalAmt, 2) ?></span>
                                                    </td>
                                                    <td data-label="Actions" class="ht-td-actions">
                                                        <div class="ht-action-group">
                                                            <a href="<?= base_url('penalties/receipt/' . rawurlencode((string) $p['ticket_id'])) ?>"
                                                               class="ht-action-btn ht-btn-view" title="View Receipt" aria-label="View official receipt">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                            <button type="button" class="ht-action-btn ht-btn-reverse btn-reverse"
                                                                    data-id="<?= $p['id'] ?>" data-receipt="<?= esc($p['receipt_number'] ?: 'N/A', 'attr') ?>"
                                                                    title="Reverse Payment" aria-label="Reverse payment">
                                                                <i class="bi bi-arrow-counterclockwise"></i>
                                                            </button>
                                                            <button type="button" class="ht-action-btn ht-btn-delete btn-history-delete"
                                                                    data-id="<?= $p['id'] ?>" data-receipt="<?= esc($p['receipt_number'] ?: 'N/A', 'attr') ?>"
                                                                    title="Delete Paid Ticket" aria-label="Delete paid ticket">
                                                                <i class="bi bi-trash3"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                            <?php $gi++; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php else: ?>
                    <thead>
                        <tr>
                            <th class="ht-th-index">#</th>
                            <th>Date Paid</th>
                            <th>Official Receipt (OR) #</th>
                            <th>Driver / Vehicle</th>
                            <th>Violations</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Total Paid</th>
                            <th class="ht-th-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr id="noDataRow">
                                <td colspan="9" class="ht-empty-state">
                                    <div class="ht-empty-icon"><i class="bi bi-inbox"></i></div>
                                    <div class="ht-empty-text">No payment history found</div>
                                    <div class="ht-empty-sub">Payments will appear here once recorded</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                                $currentPage = $pager->getCurrentPage('history');
                                $perPage = 10;
                                $i = ($currentPage - 1) * $perPage + 1;
                            ?>
                            <?php foreach ($payments as $p): ?>
                            <?php
                                $fullName  = trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''));
                                $dName     = !empty($fullName) ? $fullName : ($p['driver_name'] ?? 'Unknown');
                                $plate     = trim($p['license_plate'] ?? '');
                                $skipPlate = in_array(strtolower($plate), ['no', 'none', 'n/a', '-', '']);
                                $dl        = trim($p['license_number'] ?? '');
                                $skipDl    = in_array(strtolower($dl), ['no', 'none', 'n/a', '-', '']);
                                $totalAmt  = (float)($p['total_penalty_sum'] ?? $p['penalty_amount'] ?? 0);
                                $rawTypes  = !empty($p['concatenated_violations']) ? $p['concatenated_violations'] : ($p['violation_type'] ?? '-');
                                $types     = explode('||', $rawTypes);
                            ?>
                            <tr class="ht-row" data-search="<?= strtolower(esc($dName . ' ' . $plate . ' ' . ($p['receipt_number'] ?? ''))) ?>">
                                <td class="ht-td-index" data-label="#">
                                    <span class="ht-row-num"><?= $i++ ?></span>
                                </td>
                                <td data-label="Date Paid">
                                    <div class="ht-date-cell">
                                        <div class="ht-date-dot"></div>
                                        <div>
                                            <div class="ht-date-main"><?= date('M d, Y', strtotime($p['paid_date'])) ?></div>
                                            <div class="ht-date-time"><?= date('h:i A', strtotime($p['paid_date'])) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Official Receipt (OR) #">
                                    <div class="ht-receipt-actions">
                                        <button type="button" class="ht-receipt-pill" title="Click to copy" aria-label="Copy receipt number <?= esc($p['receipt_number'] ?: 'N/A', 'attr') ?>" onclick="copyReceipt('<?= esc($p['receipt_number'] ?: '') ?>', this)">
                                            <i class="bi bi-receipt" aria-hidden="true"></i>
                                            <span class="ht-receipt-num"><?= esc($p['receipt_number'] ?: 'N/A') ?></span>
                                            <i class="bi bi-copy ht-copy-ico" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="ht-action-btn ht-btn-edit-receipt btn-edit-receipt"
                                                data-id="<?= (int) $p['id'] ?>"
                                                data-ticket="<?= esc($p['ticket_id'] ?? '', 'attr') ?>"
                                                data-receipt="<?= esc($p['receipt_number'] ?? '', 'attr') ?>"
                                                title="Edit Official Receipt (OR) Number" aria-label="Edit official receipt number">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    </div>
                                </td>
                                <td data-label="Driver">
                                    <div class="ht-driver-name"><?= esc($dName) ?></div>
                                    <div class="ht-pills-row">
                                        <?php if (!$skipPlate): ?>
                                            <span class="ht-plate-pill"><?= tricycle_icon() ?><?= esc($plate) ?></span>
                                        <?php endif; ?>
                                        <?php if (!$skipDl): ?>
                                            <span class="ht-dl-pill"><i class="bi bi-person-badge"></i> <?= esc($dl) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td data-label="Violations">
                                    <div class="ht-violations">
                                        <?php foreach ($types as $t): ?>
                                            <?php $vName = explode('::', $t)[0]; ?>
                                            <div class="ht-vchip"><span class="ht-vdot"></span><?= esc(trim($vName)) ?></div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td data-label="Amount">
                                    <div class="ht-amounts">
                                        <?php foreach ($types as $t): ?>
                                            <?php
                                                $parts = explode('::', $t);
                                                $vAmt  = isset($parts[1]) && $parts[1] !== '' ? (float)$parts[1] : null;
                                            ?>
                                            <div class="ht-amount-line"><?= $vAmt !== null ? '&#8369;' . number_format($vAmt, 2) : '&#8212;' ?></div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td data-label="Method">
                                    <span class="ht-method-pill">
                                        <i class="bi bi-cash-stack"></i>
                                        <?= esc($p['payment_method']) ?>
                                    </span>
                                </td>
                                <td data-label="Total Paid">
                                    <span class="ht-total-badge">&#8369;<?= number_format($totalAmt, 2) ?></span>
                                </td>
                                <td data-label="Actions" class="ht-td-actions">
                                    <div class="ht-action-group">
                                        <a href="<?= base_url('penalties/receipt/' . rawurlencode((string) $p['ticket_id'])) ?>"
                                           class="ht-action-btn ht-btn-view" title="View Receipt" aria-label="View official receipt">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button type="button" class="ht-action-btn ht-btn-reverse btn-reverse"
                                                data-id="<?= $p['id'] ?>" data-receipt="<?= esc($p['receipt_number'] ?: 'N/A', 'attr') ?>"
                                                title="Reverse Payment" aria-label="Reverse payment">
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                        </button>
                                        <button type="button" class="ht-action-btn ht-btn-delete btn-history-delete"
                                                data-id="<?= $p['id'] ?>" data-receipt="<?= esc($p['receipt_number'] ?: 'N/A', 'attr') ?>"
                                                title="Delete Paid Ticket" aria-label="Delete paid ticket">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div id="noResultsMsg" class="ht-no-results" style="display:none;">
            <i class="bi bi-search"></i>
            <div>No transactions match your search</div>
        </div>

        <div class="ht-card-footer">
            <?= $pager->links('history', 'bootstrap_pagination') ?>
        </div>
    </div>
</div>

<div class="modal fade" id="editReceiptModal" tabindex="-1" aria-labelledby="editReceiptTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editReceiptForm" method="post" class="modal-content ht-filter-modal">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title" id="editReceiptTitle"><i class="bi bi-receipt me-2 text-primary"></i>Edit Official Receipt (OR) Number</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Official Receipt (OR) numbers are independent from TCT numbers. Saving moves every ticket printed on this OR to the new number.</p>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="editReceiptTicket">Citation Ticket (TCT)</label>
                    <input type="text" class="form-control" id="editReceiptTicket" readonly>
                </div>
                <div>
                    <label class="form-label fw-semibold" for="editReceiptNumber">Official Receipt (OR) Number</label>
                    <input type="text" class="form-control font-monospace" id="editReceiptNumber" name="receipt_number" pattern="[A-Za-z]{0,6}-?[0-9]{1,18}" maxlength="18" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Official Receipt (OR) Number</button>
            </div>
        </form>
    </div>
</div>

<!-- REVERSE MODAL -->
<div class="modal fade" id="reverseModal" tabindex="-1" aria-labelledby="reverseModalTitle">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content ht-modal-content">
            <div class="ht-modal-header">
                <div class="ht-modal-title-wrap">
                    <div class="ht-modal-icon"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></div>
                    <h5 class="ht-modal-title" id="reverseModalTitle">Reverse Payment</h5>
                </div>
                <button type="button" class="ht-modal-close" data-bs-dismiss="modal" aria-label="Close reverse payment dialog">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="ht-modal-body">
                <p class="ht-modal-desc">
                    Are you sure you want to reverse payment for receipt
                    <strong id="receiptId" class="ht-modal-receipt"></strong>?
                </p>
                <div class="ht-modal-alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <span>This will set the violation status back to <strong>Pending</strong> and clear all payment data. This action cannot be undone.</span>
                </div>
            </div>
            <div class="ht-modal-footer">
                <button type="button" class="ht-modal-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="confirmReverseBtn" class="ht-modal-confirm" data-action="">
                    <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i> Confirm Reverse
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const historyPeriodSelect = document.getElementById('historyPeriod');
const historyWeekField = document.querySelector('.history-week-field');
const historyMonthField = document.querySelector('.history-month-field');
const historyWeekDate = document.getElementById('historyWeekDate');
const historyMonthDate = document.getElementById('historyMonthDate');
function updateHistoryPeriodFields() {
    const period = historyPeriodSelect.value;
    const showWeek = period === 'week';
    const showMonth = period === 'month';
    historyWeekField.hidden = !showWeek;
    historyMonthField.hidden = !showMonth;
    historyWeekDate.disabled = !showWeek;
    historyMonthDate.disabled = !showMonth;
}
historyPeriodSelect.addEventListener('change', updateHistoryPeriodFields);
updateHistoryPeriodFields();

// Payment actions post in the background and re-fetch this screen in place,
// so the shell (logo, rail, top bar) keeps its state and only the table,
// stat cards and notices change. The controller answers JSON to this header.
let paymentActionBusy = false;
async function submitPaymentAction(form) {
    if (paymentActionBusy) return;
    paymentActionBusy = true;

    let result;
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-App-Navigation': '1', 'Accept': 'application/json' },
            credentials: 'same-origin'
        });
        if (!response.ok || !(response.headers.get('content-type') || '').includes('application/json')) {
            throw new Error('Unexpected response');
        }
        result = await response.json();
    } catch (error) {
        // Network/JSON failure: the normal POST still redirects with its flash.
        paymentActionBusy = false;
        form.submit();
        return;
    }

    const target = result.redirect || window.location.href;
    if (!window.AppNavigation) {
        window.location.assign(target);
        return;
    }

    await window.AppNavigation.navigate(target, { replace: true, skipCache: true });
    paymentActionBusy = false;
    if (form.dataset.temp === '1') form.remove();

    // The in-place swap closes every Swal, so raise the outcome toast after it.
    if (window.Toast && result.message) {
        window.Toast.fire({ icon: result.success ? 'success' : 'error', title: result.message });
    }
}

// The filter form sits inside a modal, which the shared engine leaves native.
// Send it through the same in-place swap so a filter change never reloads the
// document (and never makes the logo / layout pop in again).
const historyFilterForm = document.querySelector('#historyDateFilterModal form');
if (historyFilterForm && window.AppNavigation) {
    historyFilterForm.addEventListener('submit', function (event) {
        event.preventDefault();
        const url = new URL(this.action || window.location.href, window.location.href);
        const params = new URLSearchParams();
        for (const [name, value] of new FormData(this).entries()) {
            if (value !== '') params.append(name, value);
        }
        url.search = params.toString();
        window.AppNavigation.navigate(url.href, { skipCache: true });
    });
}

const sortSelect = document.getElementById('sortSelect');
if (sortSelect) {
    sortSelect.addEventListener('change', function () {
        const url = new URL(window.location.href);
        const params = new URLSearchParams(url.search);
        // A new view starts from the first page and keeps any date filter.
        params.delete('page');
        if (this.value === 'date') {
            params.set('sort', 'date');
        } else {
            params.delete('sort');
        }
        url.search = params.toString();
        if (window.AppNavigation) {
            window.AppNavigation.navigate(url.href, { skipCache: true });
        } else {
            window.location.href = url.href;
        }
    });
}

window.copyReceipt = function(receiptNum, el) {
    if (!receiptNum || receiptNum === 'N/A') return;
    const status = document.getElementById('copyStatus');
    navigator.clipboard.writeText(receiptNum).then(() => {
        el.classList.add('copied');
        const prev = el.innerHTML;
        el.innerHTML = '<i class="bi bi-check2-circle" style="color:#16a34a;"></i> <span class="ht-receipt-num">Copied!</span>';
        if (status) status.textContent = `Receipt number ${receiptNum} copied to the clipboard.`;
        setTimeout(() => { el.innerHTML = prev; el.classList.remove('copied'); }, 1800);
    }).catch(() => {
        const ta = document.createElement('textarea');
        ta.value = receiptNum; document.body.appendChild(ta); ta.select();
        const copied = document.execCommand('copy');
        document.body.removeChild(ta);
        if (status) {
            status.textContent = copied
                ? `Receipt number ${receiptNum} copied to the clipboard.`
                : 'Could not copy the receipt number. Select it manually.';
        }
    });
};
const searchInput = document.getElementById('searchInput');
const clearBtn = document.getElementById('clearSearch');
function filterTable(kw) {
    const keyword = kw.toLowerCase().trim();
    const rows = document.querySelectorAll('.ht-row');
    let hits = 0;
    rows.forEach(row => {
        const text = (row.dataset.search || row.textContent).toLowerCase();
        const show = !keyword || text.includes(keyword);
        row.style.display = show ? '' : 'none';
        // A hidden driver also hides its expanded transaction panel.
        const detail = row.dataset.detail ? document.getElementById(row.dataset.detail) : null;
        if (detail) detail.style.display = show ? '' : 'none';
        if (show) hits++;
    });
    // Looked up per call: a background refresh replaces the card markup.
    const noResultsMsg = document.getElementById('noResultsMsg');
    if (noResultsMsg) noResultsMsg.style.display = (keyword && hits === 0) ? 'flex' : 'none';
    clearBtn.classList.toggle('visible', keyword.length > 0);
}
if (searchInput) {
    searchInput.addEventListener('input', () => filterTable(searchInput.value));
    clearBtn.addEventListener('click', () => { searchInput.value = ''; filterTable(''); searchInput.focus(); });
}
// One delegated listener covers row controls even after the table is replaced
// by a background refresh (see refreshHistoryData below).
const historyRoot = document.querySelector('.ht-page');
const reverseModal = new bootstrap.Modal(document.getElementById('reverseModal'));
const receiptIdSpan = document.getElementById('receiptId');
const confirmReverseBtn = document.getElementById('confirmReverseBtn');
const editReceiptModal = new bootstrap.Modal(document.getElementById('editReceiptModal'));
const editReceiptForm = document.getElementById('editReceiptForm');
const editReceiptTicket = document.getElementById('editReceiptTicket');
const editReceiptNumber = document.getElementById('editReceiptNumber');

historyRoot.addEventListener('click', function (event) {
    if (!event.target || !event.target.closest) return;

    const expandBtn = event.target.closest('.btn-expand-driver');
    if (expandBtn) {
        const detail = document.getElementById(expandBtn.dataset.detail);
        if (!detail) return;
        const willExpand = detail.hidden;
        detail.hidden = !willExpand;
        expandBtn.setAttribute('aria-expanded', willExpand ? 'true' : 'false');
        const icon = expandBtn.querySelector('i');
        if (icon) icon.className = willExpand ? 'bi bi-chevron-up' : 'bi bi-chevron-down';
        return;
    }

    const reverseBtn = event.target.closest('.btn-reverse');
    if (reverseBtn) {
        receiptIdSpan.textContent = reverseBtn.dataset.receipt;
        confirmReverseBtn.dataset.action = `<?= base_url('penalties/reverse') ?>/${reverseBtn.dataset.id}`;
        reverseModal.show();
        return;
    }

    const editBtn = event.target.closest('.btn-edit-receipt');
    if (editBtn) {
        editReceiptForm.action = `<?= base_url('penalties/receipt/update') ?>/${encodeURIComponent(editBtn.dataset.id)}`;
        editReceiptTicket.value = editBtn.dataset.ticket || '';
        editReceiptNumber.value = editBtn.dataset.receipt || '';
        editReceiptModal.show();
        return;
    }

    const deleteBtn = event.target.closest('.btn-history-delete');
    if (deleteBtn) {
        const id = deleteBtn.dataset.id;
        const receipt = deleteBtn.dataset.receipt || 'N/A';

        window.AppDanger({
            title: 'Delete paid ticket?',
            text: `Receipt ${receipt} and all violations on this ticket will be permanently deleted. This cannot be undone.`,
            confirmText: '<i class="bi bi-trash3 me-1"></i> Delete Ticket',
            cancelText: 'Keep Ticket'
        }).then(result => {
            if (!result.isConfirmed) return;

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `<?= base_url('penalties/delete') ?>/${encodeURIComponent(id)}`;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '<?= csrf_token() ?>';
            csrfInput.value = '<?= csrf_hash() ?>';

            const historyInput = document.createElement('input');
            historyInput.type = 'hidden';
            historyInput.name = 'return_to_history';
            historyInput.value = '1';

            form.append(csrfInput, historyInput);
            form.dataset.temp = '1';
            document.body.appendChild(form);
            submitPaymentAction(form);
        });
    }
});

if (confirmReverseBtn) {
    confirmReverseBtn.addEventListener('click', function(e) {
        e.preventDefault();
        if (!this.dataset.action) return;

        // POST (with CSRF token) instead of the old GET link.
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = this.dataset.action;

        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '<?= csrf_token() ?>';
        csrf.value = '<?= csrf_hash() ?>';

        form.appendChild(csrf);
        form.dataset.temp = '1';
        document.body.appendChild(form);
        submitPaymentAction(form);
    });
}
if (editReceiptForm) {
    editReceiptForm.addEventListener('submit', function (event) {
        event.preventDefault();
        submitPaymentAction(this);
    });
}

// New payments can land from another tab or device while this screen is open.
// Poll the current URL and replace only the figures and the table; the shell,
// search box, open detail rows and scroll position are left alone.
// Fast enough to feel live, gentle enough not to compete with clicks.
const HISTORY_REFRESH_MS = 15000;
let historyRefreshBusy = false;
let historyRefreshTimer = null;

function scheduleHistoryRefresh(delay) {
    if (historyRefreshTimer !== null) window.clearTimeout(historyRefreshTimer);
    historyRefreshTimer = window.setTimeout(async function () {
        historyRefreshTimer = null;
        await refreshHistoryData();
        if (historyRoot.isConnected) scheduleHistoryRefresh();
    }, delay === undefined ? HISTORY_REFRESH_MS : delay);
}

async function refreshHistoryData() {
    if (historyRefreshBusy || paymentActionBusy || !historyRoot.isConnected) return;
    if (document.visibilityState !== 'visible' || navigator.onLine === false) return;
    if (document.documentElement.classList.contains('app-nav-busy')) return;
    if (document.querySelector('.modal.show, .swal2-container')) return;
    // Never pull the markup out from under someone who is typing.
    const active = document.activeElement;
    if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA'
        || active.tagName === 'SELECT' || active.isContentEditable)) return;

    const fetchUrl = window.location.href;
    historyRefreshBusy = true;
    try {
        const response = await fetch(fetchUrl, {
            headers: { 'X-App-Navigation': '1', 'Accept': 'text/html' },
            credentials: 'same-origin',
            cache: 'no-store'
        });
        if (!response.ok) return;
        const html = await response.text();
        // A navigation may have replaced this screen while the poll was out.
        if (!historyRoot.isConnected || window.location.href !== fetchUrl) return;

        const nextDoc = new DOMParser().parseFromString(html, 'text/html');
        const nextCard = nextDoc.querySelector('.ht-card');
        const card = historyRoot.querySelector('.ht-card');
        const nextStats = nextDoc.querySelector('.ht-stats-strip');
        const stats = historyRoot.querySelector('.ht-stats-strip');
        const nextNotice = nextDoc.querySelector('.ht-period-notice');
        const notice = historyRoot.querySelector('.ht-period-notice');
        if (!nextCard || !card || !nextStats || !stats) return; // login/redirect page

        if (stats.innerHTML !== nextStats.innerHTML) stats.innerHTML = nextStats.innerHTML;

        if (nextNotice && notice) {
            if (notice.outerHTML !== nextNotice.outerHTML) notice.replaceWith(nextNotice);
        } else if (nextNotice) {
            stats.insertAdjacentElement('afterend', nextNotice);
        } else if (notice) {
            notice.remove();
        }

        // Nothing changed: leave the DOM untouched so a quiet poll is invisible.
        if (nextCard.innerHTML === card.innerHTML) return;

        const openDrivers = [];
        card.querySelectorAll('.ht-driver-row').forEach(function (row) {
            const detail = row.dataset.detail ? document.getElementById(row.dataset.detail) : null;
            const name = row.querySelector('.ht-driver-name');
            if (detail && !detail.hidden && name) openDrivers.push(name.textContent.trim());
        });
        const keyword = searchInput ? searchInput.value : '';
        const scrollY = window.scrollY;

        card.innerHTML = nextCard.innerHTML;

        openDrivers.forEach(function (driver) {
            const row = Array.prototype.find.call(card.querySelectorAll('.ht-driver-row'), function (candidate) {
                const name = candidate.querySelector('.ht-driver-name');
                return name && name.textContent.trim() === driver;
            });
            if (!row) return;
            const detail = row.dataset.detail ? document.getElementById(row.dataset.detail) : null;
            if (!detail) return;
            detail.hidden = false;
            const btn = row.querySelector('.btn-expand-driver');
            if (btn) {
                btn.setAttribute('aria-expanded', 'true');
                const icon = btn.querySelector('i');
                if (icon) icon.className = 'bi bi-chevron-up';
            }
        });

        if (keyword) filterTable(keyword);
        if (scrollY) window.scrollTo({ top: scrollY, behavior: 'instant' });
    } catch (error) {
        // An aborted or offline poll is harmless; the next tick retries.
    } finally {
        historyRefreshBusy = false;
    }
}

scheduleHistoryRefresh();

window.addEventListener('pagehide', function () {
    if (historyRefreshTimer !== null) {
        window.clearTimeout(historyRefreshTimer);
        historyRefreshTimer = null;
    }
});
document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') scheduleHistoryRefresh(0);
});
window.addEventListener('online', function () { scheduleHistoryRefresh(0); });
</script>
<?= $this->endSection() ?>
