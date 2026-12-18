<?php
    // The tabs follow the URL, like the sidebar does, so a Cashier subpage
    // always highlights its own tab after a reload or an in-place navigation.
    $uri = trim((string) uri_string(), '/');
    $active = match (true) {
        $uri === 'cashier' => 'counter',
        str_starts_with($uri, 'cashier/series') || str_starts_with($uri, 'cashier/official-or') => 'series',
        default => 'counter',
    };
?>
<nav aria-label="Cashier sections">
    <ul class="nav nav-pills cashier-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link <?= $active === 'counter' ? 'active' : '' ?>"
               href="<?= base_url('cashier') ?>"
               <?= $active === 'counter' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-search me-1" aria-hidden="true"></i> Counter
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active === 'series' ? 'active' : '' ?>"
               href="<?= base_url('cashier/series') ?>"
               <?= $active === 'series' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-receipt-cutoff me-1" aria-hidden="true"></i> OR
            </a>
        </li>
    </ul>
</nav>
<style>
.cashier-tabs .nav-link {
    color: #475569;
    font-weight: 600;
    border-radius: 999px;
    padding: 0.45rem 1rem;
}
.cashier-tabs .nav-link.active {
    background: #047857;
    color: #fff;
}
:root[data-bs-theme="dark"] .cashier-tabs .nav-link {
    color: #cbd5e1;
}
:root[data-bs-theme="dark"] .cashier-tabs .nav-link.active {
    background: #059669;
    color: #fff;
}
:root[data-bs-theme="dark"] .cashier-chip {
    background: #1e293b;
    border-color: #334155;
    color: #e2e8f0;
}
:root[data-bs-theme="dark"] .cashier-total {
    color: #fbbf24;
}
:root[data-bs-theme="dark"] .cashier-ticket.is-current {
    background: #450a0a;
    border-left-color: #ef4444;
}
:root[data-bs-theme="dark"] .cashier-ticket-list label.cashier-ticket:hover {
    background: #0f172a;
}
:root[data-bs-theme="dark"] .cashier-page thead th {
    background: #0f172a;
    color: #cbd5e1;
    border-bottom-color: #1e293b;
}
</style>
