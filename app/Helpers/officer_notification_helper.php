<?php

/**
 * Live notification feed for an enforcer's own citation ledger.
 *
 * The admin bell reads notification_events, which is an audit trail. An
 * enforcer needs a narrower, live answer to two questions:
 *
 *   - did a violator I cited officially settle a ticket?
 *   - has one of my violators reached a repeat-offense warning level?
 *
 * Both answers are derived from the violations table on every request instead
 * of being copied into events. A payment alert therefore exists exactly while
 * its ticket is Paid: reversing the payment or cancelling the ticket removes
 * the alert, and a fresh payment under a new timestamp becomes a fresh alert.
 */

if (! function_exists('app_officer_notification_window_days')) {
    /**
     * How far back the officer feed looks. Payments and sanction changes older
     * than this are history, not something the bell should keep announcing.
     */
    function app_officer_notification_window_days(): int
    {
        return 30;
    }
}

if (! function_exists('app_officer_notification_threshold')) {
    /**
     * Three sanctions on record (one per apprehension) is the three-strike
     * mark used by the violator ledger and profile warning sign.
     */
    function app_officer_notification_threshold(): int
    {
        return 3;
    }
}

if (! function_exists('app_officer_notification_summary')) {
    /**
     * Presentation values shared by the server-rendered bell and its JSON
     * refresher, so the badge, pill and screen-reader label cannot drift.
     *
     * @param array{count:int, unread_count?:int, visible_count?:int, muted_count?:int, category_counts?:array<string,int>, items?:list<array<string,mixed>>} $feed
     *
     * @return array{count:int, unread_count:int, visible_count:int, muted_count:int, category_counts:array<string,int>, badge:string, count_label:string, aria_label:string}
     */
    function app_officer_notification_summary(array $feed): array
    {
        $count        = max(0, (int) ($feed['count'] ?? 0));
        $unread       = max(0, min((int) ($feed['unread_count'] ?? 0), $count));
        $visibleCount = max($count, (int) ($feed['visible_count'] ?? $count));
        $mutedCount   = max(0, (int) ($feed['muted_count'] ?? 0));

        $countLabel = $unread === 0
            ? 'Nothing new'
            : $unread . ' unread';

        $ariaLabel = $unread === 0
            ? 'Officer notifications: nothing new'
            : 'Officer notifications: ' . $unread . ' unread';

        return [
            'count'           => $count,
            'unread_count'    => $unread,
            'visible_count'   => $visibleCount,
            'muted_count'     => $mutedCount,
            'category_counts' => $feed['category_counts'] ?? [],
            'badge'           => $unread > 99 ? '99+' : (string) $unread,
            'count_label'     => $countLabel,
            'aria_label'      => $ariaLabel,
        ];
    }
}

if (! function_exists('app_officer_notification_signature')) {
    /**
     * Stable fingerprint of a rendered feed. The shell only swaps an open
     * officer panel when this changes, so a poll cannot tear the panel out
     * from under a reader just because a 30-second refresh happened.
     *
     * @param list<array<string, mixed>> $items
     */
    function app_officer_notification_signature(array $items): string
    {
        $parts = [];

        foreach ($items as $item) {
            $parts[] = implode('|', [
                (string) ($item['key'] ?? ''),
                (string) ($item['label'] ?? ''),
                (string) ($item['title'] ?? ''),
                (string) ($item['message'] ?? ''),
                (string) ($item['severity'] ?? ''),
                (string) ($item['occurred_at'] ?? ''),
                (string) ($item['url'] ?? ''),
            ]);
        }

        return sha1(implode("\n", $parts));
    }
}

if (! function_exists('app_officer_notifications')) {
    /**
     * Build the officer notification feed from live citation rows.
     *
     * Payment items are scoped to the signed-in enforcer's own tickets.
     * Warning items cover every violator this enforcer has cited, but the
     * sanction count itself is record-wide and excludes cancelled tickets,
     * matching the ledger's existing three-strike calculation.
     *
     * @return array{count:int, unread_count:int, visible_count:int, muted_count:int, category_counts:array<string,int>, items:list<array<string,mixed>>}
     */
    function app_officer_notifications(int $officerId, int $limit = 50, bool $refresh = false): array
    {
        static $cache = [];

        $limit     = max(1, min(100, $limit));
        $officerId = max(0, $officerId);
        $cacheKey  = $officerId . ':' . $limit;

        if (! $refresh && isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $feed = [
            'count'           => 0,
            'unread_count'    => 0,
            'visible_count'   => 0,
            'muted_count'     => 0,
            'category_counts' => ['payment' => 0, 'offense' => 0],
            'items'           => [],
        ];

        if ($officerId === 0) {
            return $cache[$cacheKey] = $feed;
        }

        $windowDays  = app_officer_notification_window_days();
        $windowStart = strtotime('-' . $windowDays . ' days');
        $cutoff      = date('Y-m-d H:i:s', $windowStart ?: time());
        $threshold   = app_officer_notification_threshold();

        $dismissed    = [];
        $muted        = [];
        $seen         = [];
        $manualUnread = [];

        $items = [];

        try {
            $state        = app_notification_state();
            $dismissed    = array_fill_keys($state['dismissed'], true);
            $muted        = array_fill_keys($state['muted'], true);
            $seen         = array_fill_keys($state['seen'], true);
            $manualUnread = array_fill_keys($state['unread'], true);

            $db = db_connect();

            // ── Payments recorded for this enforcer's tickets ──────────────
            // One ticket can carry several infraction rows; group by ticket so
            // a single settlement reads as one notification with the ticket's
            // total, not one alert per offense line.
            $paymentRows = $db->table('violations v')
                ->select(
                    'v.ticket_id, MAX(v.id) AS violation_id, MAX(v.violator_id) AS violator_id, '
                    . 'MAX(v.paid_date) AS paid_at, MAX(v.payment_method) AS payment_method, '
                    . 'MAX(v.receipt_number) AS receipt_number, SUM(v.penalty_amount) AS paid_total, '
                    . 'MAX(v.driver_name) AS ticket_driver_name, MAX(tr.driver_name) AS violator_driver_name, '
                    . 'MAX(tr.first_name) AS first_name, MAX(tr.middle_name) AS middle_name, '
                    . 'MAX(tr.last_name) AS last_name',
                    false
                )
                ->join('violators tr', 'tr.id = v.violator_id', 'left')
                ->where('v.officer_id', $officerId)
                ->where('v.status', 'Paid')
                ->where('v.paid_date IS NOT NULL', null, false)
                ->where('v.paid_date >=', $cutoff)
                ->groupBy('v.ticket_id')
                ->orderBy('paid_at', 'DESC')
                ->limit(max(10, $limit))
                ->get()
                ->getResultArray();

            foreach ($paymentRows as $row) {
                $paidAt       = trim((string) ($row['paid_at'] ?? ''));
                $paidAtStamp  = $paidAt !== '' ? strtotime($paidAt) : false;
                $violationId  = (int) ($row['violation_id'] ?? 0);
                $ticketId     = trim((string) ($row['ticket_id'] ?? ''));
                $violatorId   = (int) ($row['violator_id'] ?? 0);

                if ($paidAtStamp === false || $paidAtStamp < $windowStart) {
                    continue;
                }

                $name = \App\Libraries\ViolatorIdentity::shortName(
                    (string) ($row['first_name'] ?? ''),
                    (string) ($row['middle_name'] ?? ''),
                    (string) ($row['last_name'] ?? ''),
                    trim((string) ($row['violator_driver_name'] ?? '')) ?: trim((string) ($row['ticket_driver_name'] ?? ''))
                );
                if ($name === '') {
                    $name = 'Unknown violator';
                }

                $amount  = (float) ($row['paid_total'] ?? 0);
                $method  = trim((string) ($row['payment_method'] ?? ''));
                $receipt = trim((string) ($row['receipt_number'] ?? ''));

                $meta = ['₱' . number_format($amount, 2)];
                if ($method !== '') {
                    $meta[] = 'via ' . $method;
                }
                if ($receipt !== '') {
                    $meta[] = 'OR ' . $receipt;
                }

                $target = $violatorId > 0
                    ? base_url('officer/violator-profile/' . $violatorId)
                    : ($violationId > 0 ? base_url('officer/view/' . $violationId) : base_url('officer/violations?status=paid'));

                // The paid timestamp is part of the key: a reversed and later
                // re-paid ticket is a new event, not the old one turned back on.
                $key = substr(
                    app_notification_ticket_key('officer.payment', $ticketId, $violationId)
                        . '.' . substr(sha1($paidAt), 0, 8),
                    0,
                    80
                );

                $items[] = [
                    'key'               => $key,
                    'category'          => 'payment',
                    'label'             => 'Payment received',
                    'actor'             => $name,
                    'title'             => $name . ' · ' . ($ticketId !== '' ? $ticketId : 'Record #' . $violationId),
                    'message'           => implode(' · ', $meta),
                    'icon'              => 'bi-cash-coin',
                    'severity'          => 'info',
                    'occurrences'       => 1,
                    'occurred_at'       => $paidAt,
                    'url'               => $target,
                    'is_seen'           => false,
                    'is_manual_unread'  => false,
                    'is_muted'          => false,
                ];
            }

            // ── Repeat-offender warnings ────────────────────────────────────
            // Only violators this enforcer has cited belong in this bell, but
            // the sanction total follows the whole record, exactly like the
            // ledger's "sanction_ticket_count" warning sign.
            $violatorIds = [];
            $ownerRows = $db->table('violations')
                ->select('violator_id')
                ->where('officer_id', $officerId)
                ->where('status !=', 'Cancelled')
                ->where('violator_id IS NOT NULL', null, false)
                ->groupBy('violator_id')
                ->get()
                ->getResultArray();

            foreach ($ownerRows as $ownerRow) {
                $violatorId = (int) ($ownerRow['violator_id'] ?? 0);
                if ($violatorId > 0) {
                    $violatorIds[$violatorId] = $violatorId;
                }
            }

            if ($violatorIds !== []) {
                $warningRows = $db->table('violations v')
                    ->select(
                        'v.violator_id, COUNT(DISTINCT v.ticket_id) AS sanction_count, '
                        . 'MAX(COALESCE(v.violation_date, v.created_at)) AS last_at, '
                        . 'MAX(v.driver_name) AS ticket_driver_name, MAX(tr.driver_name) AS violator_driver_name, '
                        . 'MAX(tr.first_name) AS first_name, MAX(tr.middle_name) AS middle_name, '
                        . 'MAX(tr.last_name) AS last_name',
                        false
                    )
                    ->join('violators tr', 'tr.id = v.violator_id', 'left')
                    ->where('v.status !=', 'Cancelled')
                    ->where('v.violator_id IS NOT NULL', null, false)
                    ->whereIn('v.violator_id', array_values($violatorIds))
                    ->groupBy('v.violator_id')
                    ->having('COUNT(DISTINCT v.ticket_id) >=', 2, false)
                    ->orderBy('last_at', 'DESC')
                    ->limit(max(10, $limit))
                    ->get()
                    ->getResultArray();

                foreach ($warningRows as $row) {
                    $violatorId = (int) ($row['violator_id'] ?? 0);
                    $sanctions  = (int) ($row['sanction_count'] ?? 0);
                    $lastAt     = trim((string) ($row['last_at'] ?? ''));
                    $lastStamp  = $lastAt !== '' ? strtotime($lastAt) : false;

                    if ($violatorId === 0 || $sanctions < 2 || $lastStamp === false || $lastStamp < $windowStart) {
                        continue;
                    }

                    $name = \App\Libraries\ViolatorIdentity::shortName(
                        (string) ($row['first_name'] ?? ''),
                        (string) ($row['middle_name'] ?? ''),
                        (string) ($row['last_name'] ?? ''),
                        trim((string) ($row['violator_driver_name'] ?? '')) ?: trim((string) ($row['ticket_driver_name'] ?? ''))
                    );
                    if ($name === '') {
                        $name = 'Unknown violator';
                    }

                    $critical = $sanctions >= $threshold;

                    // Including the last apprehension date in the key makes a
                    // new threshold crossing a new unread alert, while the
                    // same record stays settled once it has been read.
                    $key = substr(
                        'officer.offense.violator-' . $violatorId
                            . '-sanction-' . $sanctions
                            . '-' . substr(sha1($lastAt), 0, 6),
                        0,
                        80
                    );

                    $items[] = [
                        'key'              => $key,
                        'category'         => 'offense',
                        'label'            => $critical ? 'License revocation warning' : 'Repeat offender warning',
                        'actor'            => $name,
                        'title'            => $name . ' · ' . sanction_label($sanctions),
                        'message'          => $critical
                            ? 'Three-strike threshold reached. Review this violator before the next apprehension; the license may be revoked.'
                            : 'One more sanction reaches the three-strike mark. The next apprehension may put this license at risk.',
                        'icon'             => 'bi-exclamation-triangle-fill',
                        'severity'         => $critical ? 'critical' : 'warning',
                        'occurrences'      => 1,
                        'occurred_at'      => $lastAt,
                        'url'              => base_url('officer/violator-profile/' . $violatorId),
                        'is_seen'          => false,
                        'is_manual_unread' => false,
                        'is_muted'         => false,
                    ];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Unable to build officer notifications: {message}', [
                'message' => $e->getMessage(),
            ]);
        }

        usort($items, static function (array $a, array $b): int {
            return strcmp((string) ($b['occurred_at'] ?? ''), (string) ($a['occurred_at'] ?? ''));
        });

        $items = array_slice($items, 0, $limit);

        $visibleItems = [];
        foreach ($items as $item) {
            $key = (string) ($item['key'] ?? '');
            if ($key === '' || isset($dismissed[$key])) {
                continue;
            }

            $item['is_muted']         = isset($muted[$key]);
            $item['is_manual_unread'] = isset($manualUnread[$key]);
            $item['is_seen']          = isset($seen[$key]) && ! $item['is_manual_unread'];

            // An explicit "mark unread" stays unread until it is marked read;
            // it is not in the seen list, so is_seen is already false.
            $item['notification_unread'] = ! $item['is_seen'];

            $category = (string) ($item['category'] ?? 'offense');
            $feed['category_counts'][$category] = (int) ($feed['category_counts'][$category] ?? 0) + 1;
            $feed['visible_count']++;

            if ($item['is_muted']) {
                $feed['muted_count']++;
            } else {
                $feed['count']++;
                if ($item['notification_unread']) {
                    $feed['unread_count']++;
                }
            }

            $visibleItems[] = $item;
        }

        $feed['items'] = $visibleItems;

        return $cache[$cacheKey] = $feed;
    }
}

if (! function_exists('app_officer_notification_mark_seen')) {
    /**
     * Mark every notification currently in the officer feed as read.
     *
     * Explicit "mark as unread" choices are preserved, and keys that have left
     * the live feed are pruned so the per-user state file stays bounded.
     *
     * @return array{ok:bool, marked:int, message:string}
     */
    function app_officer_notification_mark_seen(int $officerId): array
    {
        // Force a fresh read: a page render earlier in this request may have
        // cached the same feed before the state file changed.
        $feed = app_officer_notifications($officerId, 100, true);
        $keys = array_values(array_filter(array_map(
            static fn (array $item): string => (string) ($item['key'] ?? ''),
            $feed['items']
        )));

        $state = app_notification_state(true);

        $state['unread'] = array_values(array_intersect($state['unread'], $keys));
        $state['seen']   = array_values(array_diff($keys, $state['unread']));
        $marked          = count($state['seen']);

        if (! app_notification_state_save($state)) {
            return ['ok' => false, 'marked' => 0, 'message' => 'Could not save the notification setting.'];
        }

        app_notification_state(true);

        return ['ok' => true, 'marked' => $marked, 'message' => 'Notifications marked as read.'];
    }
}
