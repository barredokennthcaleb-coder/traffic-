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
     *                        users|violations|lookup|profile|inspections|history|
     *                        password_requests|email_delivery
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
                case 'password_requests':
                    return strpos($uri, 'password-reset-requests') === 0;
                case 'email_delivery':
                    return strpos($uri, 'email-delivery') === 0;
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
    function app_notification_apply_action(string $ticket, string $action): array
    {
        $ticket = trim($ticket);

        if ($ticket === '' || ! in_array($action, ['delete', 'toggle', 'unread', 'read'], true)) {
            return ['ok' => false, 'muted' => false, 'deleted' => false, 'unread' => false, 'message' => 'Invalid notification action.'];
        }

        $state   = app_notification_state();
        $muted   = in_array($ticket, $state['muted'], true);
        $unread  = in_array($ticket, $state['unread'], true);
        $deleted = false;

        if ($action === 'delete') {
            if (! in_array($ticket, $state['dismissed'], true)) {
                $state['dismissed'][] = $ticket;
            }
            $state['muted'] = array_values(array_filter(
                $state['muted'],
                static fn ($value) => $value !== $ticket
            ));
            $state['seen'] = array_values(array_filter(
                $state['seen'],
                static fn ($value) => $value !== $ticket
            ));
            $state['unread'] = array_values(array_filter(
                $state['unread'],
                static fn ($value) => $value !== $ticket
            ));
            $muted   = false;
            $unread  = false;
            $deleted = true;
            $message = 'Notification removed.';
        } elseif ($action === 'unread') {
            if (! in_array($ticket, $state['unread'], true)) {
                $state['unread'][] = $ticket;
            }
            $state['seen'] = array_values(array_filter(
                $state['seen'],
                static fn ($value) => $value !== $ticket
            ));
            $unread  = true;
            $message = 'Notification marked as unread.';
        } elseif ($action === 'read') {
            $state['unread'] = array_values(array_filter(
                $state['unread'],
                static fn ($value) => $value !== $ticket
            ));
            if (! in_array($ticket, $state['seen'], true)) {
                $state['seen'][] = $ticket;
            }
            $unread  = false;
            $message = 'Notification marked as read.';
        } elseif ($muted) {
            $state['muted'] = array_values(array_filter(
                $state['muted'],
                static fn ($value) => $value !== $ticket
            ));
            $muted   = false;
            $message = 'Notification turned on.';
        } else {
            $state['muted'][] = $ticket;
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
     * Resolve the unread count for the current notification feed.
     *
     * Opening the bell or the full inbox marks every current notification as
     * seen. That is deliberately broader than the rows that fit in the
     * dropdown: a long feed must not leave a badge stuck above zero. "Seen"
     * only controls the unread badge and unread styling; the record stays in
     * the inbox until the admin deletes it.
     *
     * The stored list is replaced on every call so it stays bounded when paid
     * tickets and old cancellations leave the feed. Items the admin explicitly
     * marked unread are kept unread until they are marked read.
     *
     * @return array{ok:bool, marked:int, message:string}
     */
    function app_notification_mark_seen(): array
    {
        $state  = app_notification_state();
        $keys   = [];
        $cutoff = date('Y-m-d H:i:s', strtotime('-30 days'));

        try {
            $db = db_connect();

            $pendingBuilder = $db->table('violations')
                ->select('ticket_id')
                ->where('status', 'Pending');

            $cancelBuilder = $db->table('violations')
                ->select('ticket_id')
                ->where('status', 'Cancelled')
                ->where('updated_at >=', $cutoff);

            if ($state['dismissed'] !== []) {
                $pendingBuilder->whereNotIn('ticket_id', $state['dismissed']);
                $cancelBuilder->whereNotIn('ticket_id', $state['dismissed']);
            }

            $rows = array_merge(
                $pendingBuilder->groupBy('ticket_id')->get()->getResultArray(),
                $cancelBuilder->groupBy('ticket_id')->get()->getResultArray()
            );

            foreach ($rows as $row) {
                $key = trim((string) ($row['ticket_id'] ?? ''));
                if ($key !== '') {
                    $keys[$key] = true;
                }
            }

            // Generic events use their event_key in the same per-admin
            // dismissed/muted/seen lists as ticket ids.
            if (app_notification_event_table_exists()) {
                $eventBuilder = $db->table('notification_events')
                    ->select('event_key')
                    ->where('last_seen_at >=', app_notification_event_cutoff());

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
                ? 'Notifications: nothing new'
                : 'Notifications: ' . implode(', ', $parts),
        ];
    }
}

if (! function_exists('app_admin_notifications')) {
    /**
     * Admin notification feed for the header bell and the full notifications
     * page.
     *
     * Three kinds of source feed the panel:
     *  - citations still waiting to be paid (live, one row per ticket);
     *  - tickets cancelled in the field (the voided history rows keep the
     *    reason and the moment the cancellation was written);
     *  - generic notification_events rows emitted by any module, including the
     *    security monitor (failed sign-ins, blocked admin access, scanner
     *    probes and account-safety changes).
     *
     * All are normalised into the same item shape so the dropdown, its action
     * menu and the "See all notifications" page can treat them the same way.
     * Dismissed items are hidden; turned-off items stay visible (dimmed) so they
     * can be switched back on without losing the record.
     *
     * "Unread" is the number of active items that have not been marked seen by
     * opening the bell or the inbox. It is what the badge shows, and it can be
     * smaller than the total active count.
     *
     * @return array{count:int, unread_count:int, visible_count:int, muted_count:int, security_count:int, security_unread_count:int, items:list<array<string, mixed>>}
     */
    function app_admin_notifications(int $limit = 20): array
    {
        static $cache = [];

        $limit = max(1, $limit);
        if (isset($cache[$limit])) {
            return $cache[$limit];
        }

        $feed = [
            'count'                 => 0,
            'unread_count'          => 0,
            'visible_count'         => 0,
            'muted_count'           => 0,
            'security_count'        => 0,
            'security_unread_count' => 0,
            'items'                 => [],
        ];

        try {
            $state        = app_notification_state();
            $dismissed    = $state['dismissed'];
            $muted        = $state['muted'];
            $seen         = $state['seen'];
            $manualUnread = $state['unread'];
            $db           = db_connect();
            $cutoff    = date('Y-m-d H:i:s', strtotime('-30 days'));
            $eventCutoff = app_notification_event_cutoff();

            $countDistinct = static function ($builder): int {
                $row = $builder->select('COUNT(DISTINCT ticket_id) AS cnt', false)->get()->getRow();

                return $row ? (int) $row->cnt : 0;
            };

            // --- Payment notifications -------------------------------------
            $paymentVisibleBuilder = $db->table('violations')->where('status', 'Pending');
            if ($dismissed !== []) {
                $paymentVisibleBuilder->whereNotIn('ticket_id', $dismissed);
            }
            $paymentVisible = $countDistinct($paymentVisibleBuilder);

            $paymentMuted = 0;
            if ($paymentVisible > 0 && $muted !== []) {
                $mutedBuilder = $db->table('violations')
                    ->where('status', 'Pending')
                    ->whereIn('ticket_id', $muted);

                if ($dismissed !== []) {
                    $mutedBuilder->whereNotIn('ticket_id', $dismissed);
                }

                $paymentMuted = $countDistinct($mutedBuilder);
            }

            // --- Cancellation notifications --------------------------------
            $cancelVisibleBuilder = $db->table('violations')
                ->where('status', 'Cancelled')
                ->where('updated_at >=', $cutoff);
            if ($dismissed !== []) {
                $cancelVisibleBuilder->whereNotIn('ticket_id', $dismissed);
            }
            $cancelVisible = $countDistinct($cancelVisibleBuilder);

            $cancelMuted = 0;
            if ($cancelVisible > 0 && $muted !== []) {
                $mutedBuilder = $db->table('violations')
                    ->where('status', 'Cancelled')
                    ->where('updated_at >=', $cutoff)
                    ->whereIn('ticket_id', $muted);

                if ($dismissed !== []) {
                    $mutedBuilder->whereNotIn('ticket_id', $dismissed);
                }

                $cancelMuted = $countDistinct($mutedBuilder);
            }

            // Unread rows exclude turned-off items as well as dismissed and
            // already-seen ones. The SQL exclusion list is shared by all
            // sources so an event key can never be counted twice.
            $unreadExcluded = array_values(array_unique(array_merge($dismissed, $muted, $seen)));

            $paymentUnread = 0;
            if ($paymentVisible > 0) {
                $unreadBuilder = $db->table('violations')->where('status', 'Pending');
                if ($unreadExcluded !== []) {
                    $unreadBuilder->whereNotIn('ticket_id', $unreadExcluded);
                }
                $paymentUnread = $countDistinct($unreadBuilder);
            }

            $cancelUnread = 0;
            if ($cancelVisible > 0) {
                $unreadBuilder = $db->table('violations')
                    ->where('status', 'Cancelled')
                    ->where('updated_at >=', $cutoff);
                if ($unreadExcluded !== []) {
                    $unreadBuilder->whereNotIn('ticket_id', $unreadExcluded);
                }
                $cancelUnread = $countDistinct($unreadBuilder);
            }

            // --- Generic notification events ------------------------------
            $eventVisible        = 0;
            $eventMuted          = 0;
            $eventUnread         = 0;
            $securityVisible     = 0;
            $securityUnread      = 0;

            if (app_notification_event_table_exists()) {
                $eventCount = static function (callable $configure) use ($db, $eventCutoff, $dismissed): int {
                    $builder = $db->table('notification_events')
                        ->where('last_seen_at >=', $eventCutoff);

                    if ($dismissed !== []) {
                        $builder->whereNotIn('event_key', $dismissed);
                    }

                    $configure($builder);

                    return (int) $builder->countAllResults();
                };

                $eventVisible = $eventCount(static function ($builder): void {
                    // All active event categories.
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
            }

            $feed['visible_count']         = $paymentVisible + $cancelVisible + $eventVisible;
            $feed['muted_count']           = $paymentMuted + $cancelMuted + $eventMuted;
            $feed['count']                 = max(0, $feed['visible_count'] - $feed['muted_count']);
            $feed['unread_count']          = $paymentUnread + $cancelUnread + $eventUnread;
            $feed['security_count']        = $securityVisible;
            $feed['security_unread_count'] = $securityUnread;

            $displayName = static function (array $row): string {
                $full = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
                if ($full !== '') {
                    return $full;
                }

                $fallback = trim((string) ($row['driver_name'] ?? ''));

                return $fallback !== '' ? $fallback : 'Unknown violator';
            };

            $items = [];
            $paymentMeta = app_notification_category_meta('payment');
            $cancelMeta  = app_notification_category_meta('cancellation');

            // Pending payments: one notification per ticket, not per offence.
            if ($paymentVisible > 0) {
                $itemsBuilder = $db->table('violations')
                    ->select('MIN(id) AS id, ticket_id, MAX(first_name) AS first_name, MAX(last_name) AS last_name, MAX(driver_name) AS driver_name, MAX(violation_date) AS violation_date, SUM(penalty_amount) AS total_amount, COUNT(*) AS violation_count', false)
                    ->where('status', 'Pending');

                if ($dismissed !== []) {
                    $itemsBuilder->whereNotIn('ticket_id', $dismissed);
                }

                $rows = $itemsBuilder
                    ->groupBy('ticket_id')
                    ->orderBy('violation_date', 'DESC')
                    ->limit($limit)
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $key = trim((string) ($row['ticket_id'] ?? ''));
                    if ($key === '') {
                        continue;
                    }

                    $isManualUnread = in_array($key, $manualUnread, true);

                    $items[] = [
                        'key'             => $key,
                        'category'        => 'payment',
                        'type'            => 'payment',
                        'label'           => $paymentMeta['singular'],
                        'event'           => false,
                        'id'              => (int) ($row['id'] ?? 0),
                        'ticket'          => tct_display_ticket_id($key),
                        'name'            => $displayName($row),
                        'amount'          => (float) ($row['total_amount'] ?? 0),
                        'violation_count' => (int) ($row['violation_count'] ?? 1),
                        'reason'          => '',
                        'message'         => '',
                        'title'           => $paymentMeta['singular'],
                        'icon'            => $paymentMeta['icon'],
                        'severity'        => $paymentMeta['severity'],
                        'occurrences'     => 1,
                        'occurred_at'     => (string) ($row['violation_date'] ?? ''),
                        'url'             => base_url('penalties/view/' . (int) ($row['id'] ?? 0)),
                        'is_muted'        => in_array($key, $muted, true),
                        'is_seen'         => in_array($key, $seen, true) && ! $isManualUnread,
                        'is_manual_unread' => $isManualUnread,
                    ];
                }
            }

            // Cancellations: the voided ticket id groups all offences from one
            // cancellation into a single notification. The printed number is
            // shown without the internal "-V<row>" suffix.
            if ($cancelVisible > 0) {
                $cancelBuilder = $db->table('violations v')
                    ->select('MIN(v.id) AS id, v.ticket_id, MAX(v.first_name) AS first_name, MAX(v.last_name) AS last_name, MAX(v.driver_name) AS driver_name, MAX(v.violation_date) AS violation_date, MAX(v.updated_at) AS cancelled_at, MAX(v.remarks) AS remarks, COUNT(*) AS violation_count', false)
                    ->where('v.status', 'Cancelled')
                    ->where('v.updated_at >=', $cutoff);

                if ($dismissed !== []) {
                    $cancelBuilder->whereNotIn('v.ticket_id', $dismissed);
                }

                $rows = $cancelBuilder
                    ->groupBy('v.ticket_id')
                    ->orderBy('cancelled_at', 'DESC')
                    ->limit($limit)
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $key = trim((string) ($row['ticket_id'] ?? ''));
                    if ($key === '') {
                        continue;
                    }

                    $isManualUnread = in_array($key, $manualUnread, true);

                    $items[] = [
                        'key'             => $key,
                        'category'        => 'cancellation',
                        'type'            => 'cancellation',
                        'label'           => $cancelMeta['singular'],
                        'event'           => false,
                        'id'              => (int) ($row['id'] ?? 0),
                        'ticket'          => tct_display_ticket_id($key),
                        'name'            => $displayName($row),
                        'amount'          => 0.0,
                        'violation_count' => (int) ($row['violation_count'] ?? 1),
                        'reason'          => trim((string) ($row['remarks'] ?? '')),
                        'message'         => '',
                        'title'           => $cancelMeta['singular'],
                        'icon'            => $cancelMeta['icon'],
                        'severity'        => $cancelMeta['severity'],
                        'occurrences'     => 1,
                        'occurred_at'     => (string) ($row['cancelled_at'] ?? ''),
                        'url'             => base_url('penalties/view/' . (int) ($row['id'] ?? 0)) . '#cancellation-details',
                        'is_muted'        => in_array($key, $muted, true),
                        'is_seen'         => in_array($key, $seen, true) && ! $isManualUnread,
                        'is_manual_unread' => $isManualUnread,
                    ];
                }
            }

            // Generic events: each row is already a notification. The event
            // key is the same key the per-admin state file uses.
            if ($eventVisible > 0) {
                $eventBuilder = $db->table('notification_events')
                    ->where('last_seen_at >=', $eventCutoff);

                if ($dismissed !== []) {
                    $eventBuilder->whereNotIn('event_key', $dismissed);
                }

                $rows = $eventBuilder
                    ->orderBy('last_seen_at', 'DESC')
                    ->limit($limit)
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
                    if ($eventUrl === '') {
                        $eventUrl = base_url('notifications?category=' . rawurlencode($category));
                    }

                    $items[] = [
                        'key'             => $key,
                        'category'        => $category,
                        'type'            => (string) ($row['type'] ?? 'event'),
                        'label'           => $meta['singular'],
                        'event'           => true,
                        'id'              => (int) ($row['id'] ?? 0),
                        'ticket'          => '',
                        'name'            => trim((string) ($row['actor'] ?? '')),
                        'amount'          => 0.0,
                        'violation_count' => 0,
                        'reason'          => '',
                        'message'         => trim((string) ($row['message'] ?? '')),
                        'title'           => trim((string) ($row['title'] ?? '')) ?: $meta['singular'],
                        'icon'            => trim((string) ($row['icon'] ?? '')) ?: $meta['icon'],
                        'severity'        => (string) ($row['severity'] ?? $meta['severity']),
                        'occurrences'     => max(1, (int) ($row['occurrences'] ?? 1)),
                        'occurred_at'     => (string) ($row['last_seen_at'] ?? ''),
                        'url'             => $eventUrl,
                        'is_muted'        => in_array($key, $muted, true),
                        'is_seen'         => in_array($key, $seen, true) && ! $isManualUnread,
                        'is_manual_unread' => $isManualUnread,
                    ];
                }
            }

            // Newest activity first. Keys break ties so the order is stable
            // when a cancelled ticket and its reissued number share a
            // timestamp.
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

        return $cache[$limit] = $feed;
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
