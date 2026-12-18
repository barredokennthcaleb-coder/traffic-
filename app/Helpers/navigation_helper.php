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
     * @param string $section dashboard|violators|reports|payments|cashier|settings|
     *                        users|violations|lookup|profile|inspections|history|
     *                        support_contact|backup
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
        $fromCashier   = $requestFrom === 'cashier';
        // A profile opened from Payment History stays under Payment; otherwise
        // it belongs to the Violators registry.
        $violatorProfile = strpos($uri, 'penalties/violator/') === 0 && ! $fromPayment;
        $violatorTicket  = strpos($uri, 'penalties/view/') === 0 && $fromViolators;
        $cashierTicket   = strpos($uri, 'penalties/view/') === 0 && $fromCashier;
        $legacyList      = $uri === 'penalties/all';
        $onPayments      = $uri === 'penalties'
            || $uri === 'penalties/history'
            || (strpos($uri, 'penalties/') === 0
                && ! $violatorProfile
                && ! $violatorTicket
                && ! $cashierTicket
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
                case 'cashier':
                    return $uri === 'cashier' || str_starts_with($uri, 'cashier/') || $cashierTicket;
                case 'payments':
                    return $onPayments;
                case 'settings':
                    return strpos($uri, 'violation-types') === 0;
                case 'users':
                    return strpos($uri, 'users') === 0;
                case 'support_contact':
                    return strpos($uri, 'settings/support-contact') === 0;
                case 'backup':
                    return strpos($uri, 'settings/backup') === 0;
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

if (! function_exists('app_notification_state_file')) {
    /**
     * Per-admin notification preferences live outside the database so the
     * system can remember "deleted" and "turned off" choices without adding a
     * schema migration. The file only contains ticket ids and two lists.
     */
    function app_notification_state_file(): string
    {
        $userId = (int) (session()->get('id') ?? 0);

        return WRITEPATH . 'notifications' . DIRECTORY_SEPARATOR . 'admin-' . $userId . '.json';
    }
}

if (! function_exists('app_notification_state')) {
    /**
     * @return array{dismissed:list<string>, muted:list<string>, seen:list<string>, unread:list<string>}
     */
    function app_notification_state(bool $refresh = false): array
    {
        static $state = null;

        if ($state !== null && ! $refresh) {
            return $state;
        }

        $state = ['dismissed' => [], 'muted' => [], 'seen' => [], 'unread' => []];
        $file  = app_notification_state_file();

        if (! is_file($file)) {
            return $state;
        }

        $raw     = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($decoded)) {
            return $state;
        }

        $clean = static function ($values): array {
            if (! is_array($values)) {
                return [];
            }

            $values = array_map('strval', $values);
            $values = array_filter($values, static fn ($value) => trim($value) !== '');

            return array_values(array_unique($values));
        };

        $state['dismissed'] = $clean($decoded['dismissed'] ?? []);
        $state['muted']     = $clean($decoded['muted'] ?? []);
        $state['seen']      = $clean($decoded['seen'] ?? []);
        $state['unread']    = $clean($decoded['unread'] ?? []);

        return $state;
    }
}

if (! function_exists('app_notification_state_save')) {
    /**
     * @param array{dismissed:list<string>, muted:list<string>, seen:list<string>, unread:list<string>} $state
     */
    function app_notification_state_save(array $state): bool
    {
        $file = app_notification_state_file();
        $dir  = dirname($file);

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return false;
        }

        $payload = [
            'dismissed' => array_values(array_unique(array_map('strval', $state['dismissed'] ?? []))),
            'muted'     => array_values(array_unique(array_map('strval', $state['muted'] ?? []))),
            'seen'      => array_values(array_unique(array_map('strval', $state['seen'] ?? []))),
            'unread'    => array_values(array_unique(array_map('strval', $state['unread'] ?? []))),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return is_string($json) && @file_put_contents($file, $json, LOCK_EX) !== false;
    }
}

if (! function_exists('app_notification_apply_action')) {
    /**
     * Delete (dismiss) one notification, switch it off/on, or mark it
     * unread/read.
     *
     * @return array{ok:bool, muted:bool, deleted:bool, unread:bool, message:string}
     */
    function app_notification_apply_action(string $key, string $action): array
    {
        $key = trim($key);

        if ($key === '' || ! in_array($action, ['delete', 'toggle', 'unread', 'read'], true)) {
            return ['ok' => false, 'muted' => false, 'deleted' => false, 'unread' => false, 'message' => 'Invalid notification action.'];
        }

        $state   = app_notification_state();
        $muted   = in_array($key, $state['muted'], true);
        $unread  = in_array($key, $state['unread'], true);
        $deleted = false;

        if ($action === 'delete') {
            if (! in_array($key, $state['dismissed'], true)) {
                $state['dismissed'][] = $key;
            }
            $state['muted'] = array_values(array_filter(
                $state['muted'],
                static fn ($value) => $value !== $key
            ));
            $state['seen'] = array_values(array_filter(
                $state['seen'],
                static fn ($value) => $value !== $key
            ));
            $state['unread'] = array_values(array_filter(
                $state['unread'],
                static fn ($value) => $value !== $key
            ));
            $muted   = false;
            $unread  = false;
            $deleted = true;
            $message = 'Notification removed.';
        } elseif ($action === 'unread') {
            if (! in_array($key, $state['unread'], true)) {
                $state['unread'][] = $key;
            }
            $state['seen'] = array_values(array_filter(
                $state['seen'],
                static fn ($value) => $value !== $key
            ));
            $unread  = true;
            $message = 'Notification marked as unread.';
        } elseif ($action === 'read') {
            $state['unread'] = array_values(array_filter(
                $state['unread'],
                static fn ($value) => $value !== $key
            ));
            if (! in_array($key, $state['seen'], true)) {
                $state['seen'][] = $key;
            }
            $unread  = false;
            $message = 'Notification marked as read.';
        } elseif ($muted) {
            $state['muted'] = array_values(array_filter(
                $state['muted'],
                static fn ($value) => $value !== $key
            ));
            $muted   = false;
            $message = 'Notification turned on.';
        } else {
            $state['muted'][] = $key;
            $muted            = true;
            $message          = 'Notification turned off.';
        }

        if (! app_notification_state_save($state)) {
            return ['ok' => false, 'muted' => false, 'deleted' => false, 'unread' => $unread, 'message' => 'Could not save the notification setting.'];
        }

        // Let any later code in this request read the saved state instead of
        // the in-memory copy from before the change.
        app_notification_state(true);

        return ['ok' => true, 'muted' => $muted, 'deleted' => $deleted, 'unread' => $unread, 'message' => $message];
    }
}

if (! function_exists('app_notification_mark_seen')) {
    /**
     * Resolve the unread count for the current admin activity feed.
     *
     * Opening the bell or the full inbox marks every current notification as
     * seen. That is deliberately broader than the rows that fit in the
     * dropdown: a long feed must not leave a badge stuck above zero. "Seen"
     * only controls the unread badge and unread styling; the record stays in
     * the inbox until the admin deletes it.
     *
     * The stored list is replaced on every call so it stays bounded when old
     * events leave the feed. Items the admin explicitly marked unread are kept
     * unread until they are marked read.
     *
     * @return array{ok:bool, marked:int, message:string}
     */
    function app_notification_mark_seen(): array
    {
        $state = app_notification_state();
        $keys  = [];

        try {
            $db = db_connect();

            // Every admin-visible event category participates in the badge,
            // including enforcement activity.
            if (app_notification_event_table_exists()) {
                $eventBuilder = $db->table('notification_events')
                    ->select('event_key')
                    ->where('last_seen_at >=', app_notification_event_cutoff());

                app_notification_exclude_retired($eventBuilder);

                if ($state['dismissed'] !== []) {
                    $eventBuilder->whereNotIn('event_key', $state['dismissed']);
                }

                foreach ($eventBuilder->get()->getResultArray() as $eventRow) {
                    $eventKey = trim((string) ($eventRow['event_key'] ?? ''));
                    if ($eventKey !== '') {
                        $keys[$eventKey] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Unable to mark admin notifications as seen: {message}', [
                'message' => $e->getMessage(),
            ]);

            return ['ok' => false, 'marked' => 0, 'message' => 'Could not update the notification count.'];
        }

        $activeKeys = array_keys($keys);

        // Preserve explicit "mark as unread" choices when the bell or inbox
        // opens. Prune keys that are no longer in the active feed so the
        // preference file does not grow forever.
        $state['unread'] = array_values(array_intersect($state['unread'], $activeKeys));
        $state['seen']   = array_values(array_diff($activeKeys, $state['unread']));
        $marked          = count($state['seen']);

        if (! app_notification_state_save($state)) {
            return ['ok' => false, 'marked' => 0, 'message' => 'Could not save the notification setting.'];
        }

        // Drop the in-request state cache before the feed is rebuilt.
        app_notification_state(true);

        return ['ok' => true, 'marked' => $marked, 'message' => 'Notifications marked as read.'];
    }
}

if (! function_exists('app_admin_notification_summary')) {
    /**
     * Presentation values shared by the server-rendered bell and its JSON
     * refresher. Keeping the badge, pill and screen-reader label together stops
     * the three from drifting apart after an action or a background refresh.
     *
     * @param array{count:int, unread_count?:int, visible_count:int, muted_count:int, security_count?:int, security_unread_count?:int, items:list<array<string, mixed>>} $feed
     *
     * @return array{count:int, unread_count:int, visible_count:int, muted_count:int, security_count:int, security_unread_count:int, badge:string, count_label:string, aria_label:string}
     */
    function app_admin_notification_summary(array $feed): array
    {
        $active  = max(0, (int) ($feed['count'] ?? 0));
        $unread  = min($active, max(0, (int) ($feed['unread_count'] ?? $active)));
        $visible = max(0, (int) ($feed['visible_count'] ?? 0));
        $muted   = max(0, (int) ($feed['muted_count'] ?? 0));
        $security         = max(0, (int) ($feed['security_count'] ?? 0));
        $securityUnread   = min($security, max(0, (int) ($feed['security_unread_count'] ?? 0)));

        $parts = [];
        if ($unread > 0) {
            $parts[] = $unread . ' unread';
        }
        if ($muted > 0) {
            $parts[] = $muted . ' turned off';
        }

        return [
            'count'          => $active,
            'unread_count'   => $unread,
            'visible_count'  => $visible,
            'muted_count'    => $muted,
            'security_count' => $security,
            'security_unread_count' => $securityUnread,
            'badge'          => $unread > 99 ? '99+' : (string) $unread,
            'count_label'    => $unread . ' unread',
            'aria_label'     => $parts === []
                ? 'Admin notifications: nothing new'
                : 'Admin notifications: ' . implode(', ', $parts),
        ];
    }
}

if (! function_exists('app_notification_retired_event_types')) {
    /**
     * Event types no longer delivered in the admin feed.
     *
     * Password reset/recovery rows and payment receipts now live elsewhere.
     * Their rows stay in the audit table until they age out; excluding them
     * keeps the bell, badge and inbox clean in the meantime.
     */
    function app_notification_retired_event_types(): array
    {
        return [
            'password-reset-request',
            'recovery-code-generated',
            'recovery-code',
            'master-recovery',
            'recovery-rate-limit',
            'received',
        ];
    }
}

if (! function_exists('app_notification_exclude_retired')) {
    /**
     * @param \CodeIgniter\Database\BaseBuilder $builder
     */
    function app_notification_exclude_retired($builder): void
    {
        $builder->whereNotIn('type', app_notification_retired_event_types());
    }
}

if (! function_exists('app_admin_notifications')) {
    /**
     * Admin activity feed for the header bell and the full notifications page.
     *
     * Security, enforcement, cancellation and system events all live in one
     * feed. Dismissed items are hidden; turned-off items stay visible
     * (dimmed) so they can be switched back on without losing the record.
     *
     * "Unread" is the number of active items that have not been marked seen by
     * opening the bell or the inbox. It is what the badge shows, and it can be
     * smaller than the total active count.
     *
     * @return array{count:int, unread_count:int, visible_count:int, muted_count:int, security_count:int, security_unread_count:int, category_counts:array<string,int>, items:list<array<string, mixed>>}
     */
    function app_admin_notifications(int $limit = 20, ?string $category = null, int $offset = 0): array
    {
        static $cache = [];

        $limit  = max(1, min(200, $limit));
        $offset = max(0, $offset);
        $category = $category === null ? null : strtolower(trim($category));
        if ($category !== null && preg_match('/^[a-z0-9_-]{1,32}$/', $category) !== 1) {
            $category = null;
        }

        $cacheKey = $limit . '|' . ($category ?? '') . '|' . $offset;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $feed = [
            'count'                 => 0,
            'unread_count'          => 0,
            'visible_count'         => 0,
            'muted_count'           => 0,
            'security_count'        => 0,
            'security_unread_count' => 0,
            'category_counts'       => [],
            'items'                 => [],
        ];

        try {
            $state          = app_notification_state();
            $dismissed      = $state['dismissed'];
            $muted          = $state['muted'];
            $seen           = $state['seen'];
            $manualUnread   = $state['unread'];
            $db             = db_connect();
            $eventCutoff    = app_notification_event_cutoff();
            $unreadExcluded = array_values(array_unique(array_merge($dismissed, $muted, $seen)));

            $eventVisible    = 0;
            $eventMuted      = 0;
            $eventUnread     = 0;
            $securityVisible = 0;
            $securityUnread  = 0;

            if (app_notification_event_table_exists()) {
                $eventCount = static function (callable $configure) use ($db, $eventCutoff, $dismissed): int {
                    $builder = $db->table('notification_events')
                        ->where('last_seen_at >=', $eventCutoff);

                    app_notification_exclude_retired($builder);

                    if ($dismissed !== []) {
                        $builder->whereNotIn('event_key', $dismissed);
                    }

                    $configure($builder);

                    return (int) $builder->countAllResults();
                };

                $eventVisible = $eventCount(static function ($builder): void {
                    // All admin event categories.
                });

                if ($muted !== []) {
                    $eventMuted = $eventCount(static function ($builder) use ($muted): void {
                        $builder->whereIn('event_key', $muted);
                    });
                }

                $eventUnread = $eventCount(static function ($builder) use ($unreadExcluded): void {
                    if ($unreadExcluded !== []) {
                        $builder->whereNotIn('event_key', $unreadExcluded);
                    }
                });

                $securityVisible = $eventCount(static function ($builder): void {
                    $builder->where('category', 'security');
                });

                $securityUnread = $eventCount(static function ($builder) use ($unreadExcluded): void {
                    $builder->where('category', 'security');
                    if ($unreadExcluded !== []) {
                        $builder->whereNotIn('event_key', $unreadExcluded);
                    }
                });

                // Counts per filter chip come from the whole 90-day window, not
                // from the rows that happen to fit on the current page.
                $countBuilder = $db->table('notification_events')
                    ->select('category, COUNT(*) AS total', false)
                    ->where('last_seen_at >=', $eventCutoff);

                app_notification_exclude_retired($countBuilder);

                if ($dismissed !== []) {
                    $countBuilder->whereNotIn('event_key', $dismissed);
                }

                foreach ($countBuilder->groupBy('category')->get()->getResultArray() as $countRow) {
                    $countCategory = strtolower(trim((string) ($countRow['category'] ?? 'system')));
                    if ($countCategory === '') {
                        $countCategory = 'system';
                    }
                    $feed['category_counts'][$countCategory] = max(0, (int) ($countRow['total'] ?? 0));
                }
            }

            $feed['visible_count']         = $eventVisible;
            $feed['muted_count']           = $eventMuted;
            $feed['count']                 = max(0, $eventVisible - $eventMuted);
            $feed['unread_count']          = $eventUnread;
            $feed['security_count']        = $securityVisible;
            $feed['security_unread_count'] = $securityUnread;

            $items = [];

            if ($eventVisible > 0) {
                $eventBuilder = $db->table('notification_events')
                    ->where('last_seen_at >=', $eventCutoff);

                app_notification_exclude_retired($eventBuilder);

                if ($dismissed !== []) {
                    $eventBuilder->whereNotIn('event_key', $dismissed);
                }

                if ($category !== null) {
                    $eventBuilder->where('category', $category);
                }

                $rows = $eventBuilder
                    ->orderBy('last_seen_at', 'DESC')
                    ->limit($limit, $offset)
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $key = trim((string) ($row['event_key'] ?? ''));
                    if ($key === '') {
                        continue;
                    }

                    $category       = strtolower(trim((string) ($row['category'] ?? 'system')));
                    $meta           = app_notification_category_meta($category);
                    $isManualUnread = in_array($key, $manualUnread, true);
                    $eventUrl       = trim((string) ($row['url'] ?? ''));
                    if ($eventUrl !== '' && ! app_notification_url_is_safe($eventUrl)) {
                        // Old rows written before URL validation existed must
                        // not become an off-site redirect in this feed either.
                        $eventUrl = '';
                    }
                    if ($eventUrl === '') {
                        $eventUrl = base_url('notifications?category=' . rawurlencode($category));
                    }

                    $items[] = [
                        'key'              => $key,
                        'category'         => $category,
                        'type'             => (string) ($row['type'] ?? 'event'),
                        'label'            => $meta['singular'],
                        'event'            => true,
                        'id'               => (int) ($row['id'] ?? 0),
                        'ticket'           => '',
                        'name'             => trim((string) ($row['actor'] ?? '')),
                        'amount'           => 0.0,
                        'violation_count'  => 0,
                        'reason'           => '',
                        'message'          => trim((string) ($row['message'] ?? '')),
                        'title'            => trim((string) ($row['title'] ?? '')) ?: $meta['singular'],
                        'icon'             => trim((string) ($row['icon'] ?? '')) ?: $meta['icon'],
                        'severity'         => (string) ($row['severity'] ?? $meta['severity']),
                        'occurrences'      => max(1, (int) ($row['occurrences'] ?? 1)),
                        'occurred_at'      => (string) ($row['last_seen_at'] ?? ''),
                        'url'              => $eventUrl,
                        'is_muted'         => in_array($key, $muted, true),
                        'is_seen'          => in_array($key, $seen, true) && ! $isManualUnread,
                        'is_manual_unread' => $isManualUnread,
                    ];
                }
            }

            // Newest activity first. Keys break ties so the order is stable
            // when two events share a timestamp.
            usort($items, static function (array $a, array $b): int {
                $left  = strtotime((string) ($a['occurred_at'] ?? '')) ?: 0;
                $right = strtotime((string) ($b['occurred_at'] ?? '')) ?: 0;

                if ($left === $right) {
                    return strcmp((string) ($b['key'] ?? ''), (string) ($a['key'] ?? ''));
                }

                return $right <=> $left;
            });

            $feed['items'] = array_slice($items, 0, $limit);
        } catch (\Throwable $e) {
            // The shell must still render if the notification source is
            // unavailable; an empty bell is better than a broken page.
            log_message('error', 'Unable to build admin notification feed: {message}', [
                'message' => $e->getMessage(),
            ]);
        }

        return $cache[$cacheKey] = $feed;
    }
}

if (! function_exists('app_notification_time')) {
    /**
     * Short relative time used in the notification list ("5m", "3h", "2d").
     */
    function app_notification_time(?string $datetime): string
    {
        if ($datetime === null || trim($datetime) === '') {
            return '';
        }

        $timestamp = strtotime($datetime);
        if ($timestamp === false) {
            return '';
        }

        $seconds = max(0, time() - $timestamp);
        if ($seconds < 60) {
            return 'Just now';
        }
        if ($seconds < 3600) {
            return (string) floor($seconds / 60) . 'm';
        }
        if ($seconds < 86400) {
            return (string) floor($seconds / 3600) . 'h';
        }
        if ($seconds < 604800) {
            return (string) floor($seconds / 86400) . 'd';
        }

        return date('M j', $timestamp);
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
                ['Cashier', base_url('cashier'), 'bi-cash-coin', app_nav_section_active('cashier', $role)],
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
