<?php

/**
 * Shared navigation state for the application shell.
 *
 * The desktop rail and the phone drawer (opened by the top hamburger) used to
 * decide "which section am I in" independently. A URL could therefore light up
 * one control on a laptop and a different one on a phone (a violator record
 * opened from Payment is the common case). Both now ask the same questions
 * here, so an in-place navigation, a back/forward step and a hard reload all
 * settle on the same highlighted destinations for every role.
 */

if (! function_exists('app_nav_uri')) {
    function app_nav_uri(): string
    {
        return trim((string) uri_string(), '/');
    }
}

if (! function_exists('app_nav_section_active')) {
    /**
     * True when $uri belongs to $section for $role.
     *
     * @param string $section dashboard|violators|reports|payments|settings|
     *                        users|violations|lookup|profile|inspections|history
     */
    function app_nav_section_active(string $section, ?string $role = ''): bool
    {
        // Views rendered outside a signed-in session (unit tests, previewed
        // templates) have no role; treat them as the driver portal branch.
        $role = (string) $role;
        $uri  = app_nav_uri();

        // A ticket opened from a violator's record belongs to the registry;
        // the same ticket opened from Payment stays under Payment. The link
        // itself carries the hint, so no session state is involved.
        $requestFrom  = (string) (service('request')->getGet('from') ?? '');
        $fromViolators = $requestFrom === 'violators';
        $fromPayment   = $requestFrom === 'payment';
        // A profile opened from Payment History stays under Payment; otherwise
        // it belongs to the Violators registry.
        $violatorProfile = strpos($uri, 'penalties/violator/') === 0 && ! $fromPayment;
        $violatorTicket  = strpos($uri, 'penalties/view/') === 0 && $fromViolators;
        $legacyList      = $uri === 'penalties/all';
        $onPayments      = $uri === 'penalties'
            || $uri === 'penalties/history'
            || (strpos($uri, 'penalties/') === 0
                && ! $violatorProfile
                && ! $violatorTicket
                && ! $legacyList);

        if ($role === 'admin') {
            switch ($section) {
                case 'dashboard':
                    return $uri === 'dashboard';
                case 'violators':
                    return $uri === 'violators'
                        || strpos($uri, 'violators/') === 0
                        || $violatorProfile
                        || $violatorTicket
                        || $legacyList;
                case 'reports':
                    return strpos($uri, 'reports') === 0;
                case 'payments':
                    return $onPayments;
                case 'settings':
                    return strpos($uri, 'violation-types') === 0;
                case 'users':
                    return strpos($uri, 'users') === 0;
                case 'inspections':
                    return strpos($uri, 'inspections') === 0;
                default:
                    return false;
            }
        }

        if ($role === 'enforcer') {
            switch ($section) {
                case 'violations':
                    return in_array($uri, ['officer', 'officer/violations'], true)
                        || strpos($uri, 'officer/violator') === 0
                        || strpos($uri, 'officer/view/') === 0;
                case 'profile':
                    return strpos($uri, 'officer/profile') === 0;
                case 'lookup':
                    return $uri === 'lookup';
                case 'inspections':
                    return strpos($uri, 'inspections') === 0;
                default:
                    return false;
            }
        }

        // Driver portal.
        switch ($section) {
            case 'dashboard':
                return $uri === 'user/dashboard';
            case 'violations':
                return strpos($uri, 'user/violation') === 0
                    || strpos($uri, 'user/view/') === 0
                    || strpos($uri, 'user/pay/') === 0;
            case 'history':
                return strpos($uri, 'user/history') === 0
                    || strpos($uri, 'user/receipt/') === 0;
            case 'lookup':
                return $uri === 'lookup';
            default:
                return false;
        }
    }
}

if (! function_exists('app_nav_page_label')) {
    /**
     * One clean label for the phone bar and the desktop breadcrumb. The raw
     * section title also carries a role suffix ("- Admin"), which used to be
     * cut off mid-word in the narrow phone bar.
     */
    function app_nav_page_label(string $title): string
    {
        $label = trim((string) preg_replace(
            '/\s+-\s+(Admin|Driver Portal|Traffic System|Traffic Officer)$/i',
            '',
            trim($title)
        ));

        return $label === '' ? 'Page' : $label;
    }
}

if (! function_exists('app_nav_primary_links')) {
    /**
     * The primary destinations for a role. On a phone these are the links in
     * the drawer opened by the top hamburger; on a laptop they are the first
     * entries in the side rail. The old bottom tab bar used the same table.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: bool}>
     */
    function app_nav_primary_links(?string $role = ''): array
    {
        // Views rendered outside a signed-in session (unit tests, previewed
        // templates) have no role; treat them as the driver portal branch.
        $role = (string) $role;

        if ($role === 'admin') {
            return [
                ['Dashboard', base_url('dashboard'), 'bi-speedometer2', app_nav_section_active('dashboard', $role)],
                ['Violators', base_url('violators'), 'bi-person-vcard', app_nav_section_active('violators', $role)],
                ['Reports', base_url('reports'), 'bi-file-earmark-bar-graph', app_nav_section_active('reports', $role)],
            ];
        }

        if ($role === 'enforcer') {
            // Lookup is the public driver portal (/lookup), so it stays out of
            // the officer's private navigation.
            return [
                ['Violations', base_url('officer/violations'), 'bi-list-ul', app_nav_section_active('violations', $role)],
                ['My Profile', base_url('officer/profile'), 'bi-person-badge', app_nav_section_active('profile', $role)],
            ];
        }

        return [
            ['Dashboard', base_url('user/dashboard'), 'bi-speedometer2', app_nav_section_active('dashboard', $role)],
            ['My Violations', base_url('user/violations'), 'bi-exclamation-triangle', app_nav_section_active('violations', $role)],
            ['History', base_url('user/history'), 'bi-clock-history', app_nav_section_active('history', $role)],
        ];
    }
}
