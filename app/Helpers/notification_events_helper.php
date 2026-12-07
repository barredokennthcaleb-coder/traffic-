<?php

/**
 * Generic notification events and security signals.
 *
 * Anything in the application can add an admin notification by calling
 * app_notification_event(). The helpers below wrap the common cases:
 * security-sensitive activity, system activity, violation issuance, payments
 * and cancellations. The admin feed, bell and inbox all read these rows. A
 * future admin module does not need to edit the notification views just to
 * appear.
 */

if (! function_exists('app_notification_event_cutoff')) {
    /**
     * How far back the admin event feed looks. Events are historical, so the
     * feed keeps a useful recent window instead of growing forever.
     */
    function app_notification_event_cutoff(int $days = 90): string
    {
        return date('Y-m-d H:i:s', strtotime('-' . max(1, $days) . ' days'));
    }
}

if (! function_exists('app_notification_category_meta')) {
    /**
     * Presentation metadata for a notification category.
     *
     * Keeping the labels, plural filter name, icon and colour tone here means a
     * new event category only needs one entry to get a filter chip and row
     * styling in both the bell and the full inbox.
     *
     * @return array{label:string, singular:string, icon:string, severity:string}
     */
    function app_notification_category_meta(string $category): array
    {
        $category = strtolower(trim($category));

        $catalog = [
            'payment' => [
                'label'    => 'Payments',
                'singular' => 'Payment received',
                'icon'     => 'bi-cash-coin',
                'severity' => 'info',
            ],
            'cancellation' => [
                'label'    => 'Cancellations',
                'singular' => 'Ticket cancelled',
                'icon'     => 'bi-x-circle-fill',
                'severity' => 'warning',
            ],
            'violation' => [
                'label'    => 'Violations',
                'singular' => 'Violation',
                'icon'     => 'bi-file-earmark-text-fill',
                'severity' => 'info',
            ],
            'security' => [
                'label'    => 'Security',
                'singular' => 'Security alert',
                'icon'     => 'bi-shield-exclamation',
                'severity' => 'warning',
            ],
            'system' => [
                'label'    => 'System',
                'singular' => 'System notice',
                'icon'     => 'bi-gear-fill',
                'severity' => 'info',
            ],
        ];

        if (isset($catalog[$category])) {
            return $catalog[$category];
        }

        $label = $category === '' ? 'Other' : ucfirst(str_replace(['_', '-'], ' ', $category));

        return [
            'label'    => $label,
            'singular' => 'Notification',
            'icon'     => 'bi-bell-fill',
            'severity' => 'info',
        ];
    }
}

if (! function_exists('app_notification_security_url')) {
    function app_notification_security_url(): string
    {
        return base_url('notifications?category=security');
    }
}

if (! function_exists('app_notification_system_url')) {
    function app_notification_system_url(): string
    {
        return base_url('notifications?category=system');
    }
}

if (! function_exists('app_notification_url_is_safe')) {
    /**
     * Only allow links back into this application.
     *
     * Notification rows can be raised by several modules; rejecting external,
     * javascript: and protocol-relative URLs here keeps a compromised or
     * careless caller from planting a phishing link in the admin feed.
     */
    function app_notification_url_is_safe(string $url): bool
    {
        $url = trim($url);

        if ($url === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $url) === 1) {
            return false;
        }

        // Root-relative links are internal by definition, but "//host" is not.
        if ($url[0] === '/') {
            return ! str_starts_with($url, '//');
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $base = parse_url(base_url());
        if (! is_array($base)) {
            return false;
        }

        $baseHost  = strtolower((string) ($base['host'] ?? ''));
        $eventHost = strtolower((string) ($parts['host'] ?? ''));

        if ($baseHost === '' || $eventHost === '' || $eventHost !== $baseHost) {
            return false;
        }

        $baseScheme = strtolower((string) ($base['scheme'] ?? 'http'));
        $basePort   = isset($base['port']) ? (int) $base['port'] : ($baseScheme === 'https' ? 443 : 80);
        $eventPort  = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);

        return $basePort === $eventPort;
    }
}

if (! function_exists('app_notification_event_table_exists')) {
    function app_notification_event_table_exists(): bool
    {
        static $exists = null;

        if ($exists !== null) {
            return $exists;
        }

        try {
            $exists = db_connect()->tableExists('notification_events');
        } catch (\Throwable $e) {
            log_message('error', 'Notification event table check failed: {message}', [
                'message' => $e->getMessage(),
            ]);
            $exists = false;
        }

        return $exists;
    }
}

if (! function_exists('app_notification_request_ip')) {
    function app_notification_request_ip(): string
    {
        try {
            return (string) (service('request')->getIPAddress() ?: '0.0.0.0');
        } catch (\Throwable $e) {
            return '0.0.0.0';
        }
    }
}

if (! function_exists('app_notification_request_user_agent')) {
    function app_notification_request_user_agent(): string
    {
        try {
            $agent = service('request')->getUserAgent()->getAgentString();

            return function_exists('mb_substr') ? mb_substr($agent, 0, 255) : substr($agent, 0, 255);
        } catch (\Throwable $e) {
            return '';
        }
    }
}

if (! function_exists('app_notification_request_path')) {
    function app_notification_request_path(): string
    {
        try {
            $path = (string) service('request')->getUri()->getPath();

            return '/' . ltrim($path, '/');
        } catch (\Throwable $e) {
            return '/';
        }
    }
}

if (! function_exists('app_notification_event')) {
    /**
     * Create or update one generic notification event.
     *
     * The event key is deliberately supplied by the caller so a noisy source
     * can aggregate. If the row already exists, occurrences increments (unless
     * the caller supplies an absolute count) and last_seen_at moves forward;
     * first_seen_at and the per-admin seen/dismissed key stay stable.
     *
     * @param array<string, mixed> $event
     *
     * @return array{ok:bool, id:int, key:string, occurrences:int}
     */
    function app_notification_event(array $event): array
    {
        $key = trim((string) ($event['key'] ?? $event['event_key'] ?? ''));

        if ($key === '' || strlen($key) > 80 || preg_match('/^[A-Za-z0-9._-]+$/', $key) !== 1) {
            log_message('error', 'Notification event rejected: key must be 1-80 characters of letters, numbers, dot, underscore or dash.');

            return ['ok' => false, 'id' => 0, 'key' => $key, 'occurrences' => 0];
        }

        if (! app_notification_event_table_exists()) {
            log_message('error', 'Notification event {key} was not saved because notification_events is missing.', [
                'key' => $key,
            ]);

            return ['ok' => false, 'id' => 0, 'key' => $key, 'occurrences' => 0];
        }

        $category = strtolower(trim((string) ($event['category'] ?? 'system')));
        if (preg_match('/^[a-z0-9_-]{1,32}$/', $category) !== 1) {
            $category = 'system';
        }

        $type = strtolower(trim((string) ($event['type'] ?? 'event')));
        $type = trim((string) preg_replace('/[^a-z0-9_-]+/', '-', $type), '-');
        if ($type === '') {
            $type = 'event';
        }
        $type = substr($type, 0, 64);

        $severity = strtolower(trim((string) ($event['severity'] ?? 'info')));
        if (! in_array($severity, ['info', 'warning', 'critical'], true)) {
            $severity = 'info';
        }

        $title = trim((string) ($event['title'] ?? ''));
        if ($title === '') {
            $title = app_notification_category_meta($category)['singular'];
        }
        $title = function_exists('mb_substr') ? mb_substr($title, 0, 191) : substr($title, 0, 191);

        $message = trim((string) ($event['message'] ?? ''));
        // Notifications are summaries, not log transports. Keep very long
        // caller-supplied messages from bloating the feed and its polling
        // payload while preserving the full record elsewhere.
        $message = function_exists('mb_substr') ? mb_substr($message, 0, 500) : substr($message, 0, 500);

        $url = trim((string) ($event['url'] ?? ''));
        if ($url !== '' && ! app_notification_url_is_safe($url)) {
            // Never persist a link that could redirect an admin off-site.
            log_message('error', 'Notification event {key} had an unsafe URL; it was discarded.', [
                'key' => $key,
            ]);
            $url = '';
        }

        $icon = trim((string) ($event['icon'] ?? ''));
        if ($icon !== '' && preg_match('/^[a-z0-9-]{1,64}$/', $icon) !== 1) {
            // Icons become CSS classes; never let a caller smuggle extra
            // classes or attribute-like text into that value.
            $icon = '';
        }
        $actor   = trim((string) ($event['actor'] ?? ''));
        $ip      = trim((string) ($event['ip_address'] ?? app_notification_request_ip()));
        $agent   = trim((string) ($event['user_agent'] ?? app_notification_request_user_agent()));

        $now = date('Y-m-d H:i:s');
        $occurredAt = trim((string) ($event['occurred_at'] ?? $now));
        if ($occurredAt === '' || strtotime($occurredAt) === false) {
            $occurredAt = $now;
        }

        $lastSeenAt = trim((string) ($event['last_seen_at'] ?? $occurredAt));
        if ($lastSeenAt === '' || strtotime($lastSeenAt) === false) {
            $lastSeenAt = $occurredAt;
        }

        $details = $event['details'] ?? null;
        if (is_array($details) || is_object($details)) {
            $details = json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $details = is_string($details) ? $details : null;

        $hasOccurrences = array_key_exists('occurrences', $event);
        $occurrences    = $hasOccurrences ? max(1, (int) $event['occurrences']) : null;

        $data = [
            'event_key'    => $key,
            'category'     => $category,
            'type'         => $type,
            'severity'     => $severity,
            'title'        => $title,
            'message'      => $message === '' ? null : $message,
            'url'          => $url === '' ? null : (function_exists('mb_substr') ? mb_substr($url, 0, 255) : substr($url, 0, 255)),
            'icon'         => $icon === '' ? null : (function_exists('mb_substr') ? mb_substr($icon, 0, 64) : substr($icon, 0, 64)),
            'actor'        => $actor === '' ? null : (function_exists('mb_substr') ? mb_substr($actor, 0, 191) : substr($actor, 0, 191)),
            'ip_address'   => $ip === '' ? null : (function_exists('mb_substr') ? mb_substr($ip, 0, 45) : substr($ip, 0, 45)),
            'user_agent'   => $agent === '' ? null : (function_exists('mb_substr') ? mb_substr($agent, 0, 255) : substr($agent, 0, 255)),
            'details'      => $details,
            'first_seen_at' => $occurredAt,
            'last_seen_at'  => $lastSeenAt,
            'created_at'    => $now,
            'updated_at'    => $now,
        ];

        $db = db_connect();

        try {
            $existing = $db->table('notification_events')
                ->where('event_key', $key)
                ->get(1)
                ->getRowArray();

            if ($existing) {
                $data['occurrences'] = $occurrences ?? ((int) ($existing['occurrences'] ?? 1) + 1);
                $data['first_seen_at'] = (string) ($existing['first_seen_at'] ?? $occurredAt);
                $data['created_at']    = (string) ($existing['created_at'] ?? $now);

                $db->table('notification_events')
                    ->where('id', (int) $existing['id'])
                    ->update($data);

                return [
                    'ok'          => true,
                    'id'          => (int) $existing['id'],
                    'key'         => $key,
                    'occurrences' => (int) $data['occurrences'],
                ];
            }

            $data['occurrences'] = $occurrences ?? 1;
            $db->table('notification_events')->insert($data);

            return [
                'ok'          => true,
                'id'          => (int) $db->insertID(),
                'key'         => $key,
                'occurrences' => (int) $data['occurrences'],
            ];
        } catch (\Throwable $e) {
            // The insert can lose a race with another request for the same
            // aggregate key. Retry once as an update before giving up.
            try {
                $existing = $db->table('notification_events')
                    ->where('event_key', $key)
                    ->get(1)
                    ->getRowArray();

                if ($existing) {
                    $data['occurrences'] = $occurrences ?? ((int) ($existing['occurrences'] ?? 1) + 1);
                    $data['first_seen_at'] = (string) ($existing['first_seen_at'] ?? $occurredAt);
                    $data['created_at']    = (string) ($existing['created_at'] ?? $now);

                    $db->table('notification_events')
                        ->where('id', (int) $existing['id'])
                        ->update($data);

                    return [
                        'ok'          => true,
                        'id'          => (int) $existing['id'],
                        'key'         => $key,
                        'occurrences' => (int) $data['occurrences'],
                    ];
                }
            } catch (\Throwable $retry) {
                $e = $retry;
            }

            log_message('error', 'Unable to save notification event {key}: {message}', [
                'key'     => $key,
                'message' => $e->getMessage(),
            ]);

            return ['ok' => false, 'id' => 0, 'key' => $key, 'occurrences' => 0];
        }
    }
}

if (! function_exists('app_notification_event_subject')) {
    /**
     * Build a stable aggregation fingerprint from the event details.
     *
     * @param array<string, mixed> $context
     */
    function app_notification_event_subject(string $type, string $category, array $context, string $ip, string $window): string
    {
        $subject = implode('|', [
            (string) ($context['user_id'] ?? ''),
            (string) ($context['email'] ?? ''),
            (string) ($context['subject'] ?? ''),
        ]);

        return substr(hash('sha256', $category . '|' . $type . '|' . $subject . '|' . $ip . '|' . $window), 0, 20);
    }
}

if (! function_exists('app_notification_record_security_event')) {
    /**
     * Record a security-sensitive action. Repeated instances in the same day
     * for the same subject/IP aggregate into one notification with a count.
     *
     * @param array<string, mixed> $context
     */
    function app_notification_record_security_event(
        string $type,
        string $title,
        string $message,
        array $context = [],
        string $severity = 'warning'
    ): void {
        $type = strtolower(trim((string) preg_replace('/[^a-z0-9_-]+/', '-', $type), '-')) ?: 'event';
        $type = substr($type, 0, 40);

        $ip = (string) ($context['ip'] ?? app_notification_request_ip());
        $window = (string) ($context['window'] ?? date('Ymd'));
        $fingerprint = app_notification_event_subject($type, 'security', $context, $ip, $window);
        $eventKey = (string) ($context['event_key'] ?? ('security.' . $type . '.' . $fingerprint));

        $meta = app_notification_category_meta('security');

        $event = [
            'key'        => $eventKey,
            'category'   => 'security',
            'type'       => $type,
            'severity'   => $severity,
            'title'      => $title,
            'message'    => $message,
            'url'        => (string) ($context['url'] ?? app_notification_security_url()),
            'icon'       => (string) ($context['icon'] ?? $meta['icon']),
            'actor'      => (string) ($context['actor'] ?? $context['email'] ?? session()->get('full_name') ?? ''),
            'ip_address' => $ip,
            'user_agent' => (string) ($context['user_agent'] ?? app_notification_request_user_agent()),
            'details'    => $context['details'] ?? [],
        ];

        if (array_key_exists('occurrences', $context)) {
            $event['occurrences'] = max(1, (int) $context['occurrences']);
        }

        app_notification_event($event);
    }
}

if (! function_exists('app_notification_record_system_event')) {
    /**
     * Record ordinary application activity (new account, settings change,
     * background job, etc.) without adding another hard-coded feed branch.
     *
     * @param array<string, mixed> $context
     */
    function app_notification_record_system_event(
        string $type,
        string $title,
        string $message,
        array $context = [],
        string $severity = 'info'
    ): void {
        $type = strtolower(trim((string) preg_replace('/[^a-z0-9_-]+/', '-', $type), '-')) ?: 'event';
        $type = substr($type, 0, 40);

        $ip = (string) ($context['ip'] ?? app_notification_request_ip());
        $window = (string) ($context['window'] ?? date('Ymd'));
        $fingerprint = app_notification_event_subject($type, 'system', $context, $ip, $window);
        $eventKey = (string) ($context['event_key'] ?? ('system.' . $type . '.' . $fingerprint));

        $meta = app_notification_category_meta('system');

        $event = [
            'key'        => $eventKey,
            'category'   => 'system',
            'type'       => $type,
            'severity'   => $severity,
            'title'      => $title,
            'message'    => $message,
            'url'        => (string) ($context['url'] ?? app_notification_system_url()),
            'icon'       => (string) ($context['icon'] ?? $meta['icon']),
            'actor'      => (string) ($context['actor'] ?? session()->get('full_name') ?? ''),
            'ip_address' => $ip,
            'user_agent' => (string) ($context['user_agent'] ?? app_notification_request_user_agent()),
            'details'    => $context['details'] ?? [],
        ];

        if (array_key_exists('occurrences', $context)) {
            $event['occurrences'] = max(1, (int) $context['occurrences']);
        }

        app_notification_event($event);
    }
}

if (! function_exists('app_notification_ticket_key')) {
    /**
     * Build a bounded, URL/JSON-safe event key from a ticket number or
     * violation record id.
     *
     * One key per citation issuance means several infractions produce one row
     * whose occurrence count can grow, instead of a burst of near-identical
     * rows. Operational events key on the record id as well, so a cancelled
     * TCT number that is later released and reused cannot overwrite the older
     * notification.
     */
    function app_notification_ticket_key(string $prefix, string $ticketId, int $fallbackId = 0): string
    {
        $ticketId = trim($ticketId);
        if ($ticketId === '' && $fallbackId > 0) {
            $ticketId = 'record-' . $fallbackId;
        }

        $slug = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $ticketId), '-.');
        if ($slug === '') {
            $slug = 'record-' . max(1, $fallbackId);
        }

        return substr($prefix . '.' . $slug, 0, 80);
    }
}

if (! function_exists('app_notification_record_violation_event')) {
    /**
     * Announce a newly issued citation to the admin activity feed.
     *
     * Called only after the citation transaction has committed. The helper
     * swallows its own failures so a notification problem can never make a
     * successfully recorded ticket look like a failed issuance.
     */
    function app_notification_record_violation_event(
        string $ticketId,
        int $violationId,
        string $driverName,
        int $infractionCount,
        float $totalFine,
        string $officerName,
        string $location = ''
    ): void {
        try {
            $ticketId = trim($ticketId);
            if ($ticketId === '' || $violationId <= 0) {
                return;
            }

            $infractionCount = max(1, $infractionCount);
            $totalFine       = max(0.0, $totalFine);
            $parts           = [
                $infractionCount . ' ' . ($infractionCount === 1 ? 'infraction' : 'infractions'),
                '₱' . number_format($totalFine, 2),
            ];

            if (trim($driverName) !== '') {
                $parts[] = trim($driverName);
            }
            if (trim($location) !== '') {
                $parts[] = trim($location);
            }

            app_notification_event([
                'key'        => app_notification_ticket_key('violation.record', (string) $violationId),
                'category'   => 'violation',
                'type'       => 'recorded',
                'severity'   => 'info',
                'title'      => 'New violation ticket ' . $ticketId,
                'message'    => implode(' · ', $parts),
                'url'        => base_url('penalties/view/' . $violationId),
                'icon'       => 'bi-file-earmark-text-fill',
                'actor'      => $officerName,
                'details'    => [
                    'ticket_id'    => $ticketId,
                    'violation_id' => $violationId,
                    'infractions'  => $infractionCount,
                    'total_fine'   => $totalFine,
                    'location'     => trim($location),
                ],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Unable to record violation notification: {message}', [
                'message' => $e->getMessage(),
            ]);
        }
    }
}

if (! function_exists('app_notification_record_payment_event')) {
    /**
     * Announce a settled citation. Payment rows are a reconciliation signal
     * for the admin team, so they stay in the activity centre instead of
     * disappearing into the payment history.
     */
    function app_notification_record_payment_event(
        string $ticketId,
        int $violationId,
        string $driverName,
        float $amount,
        string $method,
        string $actor
    ): void {
        try {
            $ticketId = trim($ticketId);
            if ($ticketId === '' || $violationId <= 0) {
                return;
            }

            $parts = ['₱' . number_format(max(0.0, $amount), 2)];
            if (trim($method) !== '') {
                $parts[] = 'via ' . trim($method);
            }
            if (trim($driverName) !== '') {
                $parts[] = trim($driverName);
            }

            app_notification_event([
                'key'      => app_notification_ticket_key('payment.record', (string) $violationId),
                'category' => 'payment',
                'type'     => 'received',
                'severity' => 'info',
                'title'    => 'Payment received · ' . $ticketId,
                'message'  => implode(' · ', $parts),
                'url'      => base_url('penalties/view/' . $violationId),
                'icon'     => 'bi-cash-coin',
                'actor'    => $actor,
                'details'  => [
                    'ticket_id'    => $ticketId,
                    'violation_id' => $violationId,
                    'amount'       => max(0.0, $amount),
                    'method'       => trim($method),
                ],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Unable to record payment notification: {message}', [
                'message' => $e->getMessage(),
            ]);
        }
    }
}

if (! function_exists('app_notification_record_cancellation_event')) {
    /**
     * Announce a cancelled citation. The ticket keeps its original number in
     * the message for the audit trail even though its rows move to a void id.
     */
    function app_notification_record_cancellation_event(
        string $ticketId,
        int $violationId,
        string $driverName,
        string $reason,
        string $actor
    ): void {
        try {
            $ticketId = trim($ticketId);
            if ($violationId <= 0) {
                return;
            }

            $display = $ticketId !== '' ? $ticketId : 'record #' . $violationId;
            $parts   = [];
            if (trim($reason) !== '') {
                $parts[] = trim($reason);
            }
            if (trim($driverName) !== '') {
                $parts[] = trim($driverName);
            }

            app_notification_event([
                'key'      => app_notification_ticket_key('cancellation.record', (string) $violationId),
                'category' => 'cancellation',
                'type'     => 'cancelled',
                'severity' => 'warning',
                'title'    => 'Ticket ' . $display . ' cancelled',
                'message'  => implode(' · ', $parts),
                'url'      => base_url('penalties/view/' . $violationId),
                'icon'     => 'bi-x-circle-fill',
                'actor'    => $actor,
                'details'  => [
                    'ticket_id'    => $ticketId,
                    'violation_id' => $violationId,
                    'reason'       => trim($reason),
                ],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Unable to record cancellation notification: {message}', [
                'message' => $e->getMessage(),
            ]);
        }
    }
}

if (! function_exists('app_notification_login_failure_cache_key')) {
    function app_notification_login_failure_cache_key(string $email, string $ip): string
    {
        $email = strtolower(trim($email));

        return 'security_login_fail_' . substr(hash('sha256', $email . '|' . $ip), 0, 24);
    }
}

if (! function_exists('app_notification_record_login_failure')) {
    /**
     * Count failed password sign-ins per email + IP for 15 minutes. A single
     * typo stays quiet; the third failure creates an admin security alert and
     * later failures in the same window update its count.
     */
    function app_notification_record_login_failure(string $email, ?int $userId = null, string $role = '', ?string $ip = null, ?string $userAgent = null): void
    {
        $email = strtolower(trim($email));
        $ip    = trim((string) ($ip ?? app_notification_request_ip()));
        $agent = trim((string) ($userAgent ?? app_notification_request_user_agent()));

        $cacheKey = app_notification_login_failure_cache_key($email, $ip);
        $attempts = 1;

        try {
            $cache    = \Config\Services::cache();
            $attempts = (int) ($cache->get($cacheKey) ?? 0) + 1;
            $cache->save($cacheKey, $attempts, 900);
        } catch (\Throwable $e) {
            // If the cache is unavailable we still want to surface a security
            // signal rather than fail silently. Treat it as the alert threshold.
            $attempts = 3;
            log_message('error', 'Login failure counter unavailable: {message}', [
                'message' => $e->getMessage(),
            ]);
        }

        if ($attempts < 3) {
            return;
        }

        $window = (string) intdiv(time(), 900);
        $fingerprint = substr(hash('sha256', $email . '|' . $ip), 0, 20);
        $eventKey = 'security.login-fail.' . $fingerprint . '.' . $window;

        $account = $email === '' ? 'an unknown account' : $email;
        $roleText = trim($role) === '' ? '' : ' (' . trim($role) . ')';

        app_notification_event([
            'key'            => $eventKey,
            'category'       => 'security',
            'type'           => 'login-failure',
            'severity'       => $attempts >= 5 ? 'critical' : 'warning',
            'title'          => 'Repeated sign-in failures',
            'message'        => $attempts . ' failed sign-in attempts for ' . $account . $roleText . ' from ' . $ip . '.',
            'url'            => app_notification_security_url(),
            'icon'           => 'bi-shield-lock-fill',
            'actor'          => $email === '' ? 'Unknown account' : $email,
            'ip_address'     => $ip,
            'user_agent'     => $agent,
            'occurrences'    => $attempts,
            'details'        => [
                'user_id' => $userId,
                'role'    => $role,
                'attempts' => $attempts,
                'window'   => $window,
            ],
        ]);
    }
}

if (! function_exists('app_notification_clear_login_failures')) {
    function app_notification_clear_login_failures(string $email, ?string $ip = null): void
    {
        $email = strtolower(trim($email));
        $ip    = trim((string) ($ip ?? app_notification_request_ip()));

        try {
            \Config\Services::cache()->delete(app_notification_login_failure_cache_key($email, $ip));
        } catch (\Throwable $e) {
            // A cache outage must never block a valid sign-in.
        }
    }
}

if (! function_exists('app_notification_record_blocked_admin_access')) {
    /**
     * An authenticated non-admin is deliberately probing the admin area.
     */
    function app_notification_record_blocked_admin_access(?string $uri = null): void
    {
        $session = session();
        $userId  = (int) ($session->get('id') ?? 0);

        if ($userId <= 0) {
            return;
        }

        $ip   = app_notification_request_ip();
        $name = trim((string) ($session->get('full_name') ?? ''));
        if ($name === '') {
            $name = trim((string) ($session->get('username') ?? $session->get('email') ?? ''));
        }
        if ($name === '') {
            $name = 'User #' . $userId;
        }

        $role = trim((string) ($session->get('role') ?? '')) ?: 'unknown role';
        $path = trim((string) ($uri ?? app_notification_request_path()));
        $path = '/' . ltrim($path, '/');
        $path = function_exists('mb_substr') ? mb_substr($path, 0, 180) : substr($path, 0, 180);

        $hour = (string) intdiv(time(), 3600);
        $fingerprint = substr(hash('sha256', $userId . '|' . $ip . '|' . $hour), 0, 20);

        app_notification_event([
            'key'        => 'security.admin-block.' . $fingerprint,
            'category'   => 'security',
            'type'       => 'admin-area-blocked',
            'severity'   => 'critical',
            'title'      => 'Unauthorized admin-area access',
            'message'    => $name . ' (' . $role . ') tried to open ' . $path . ' from ' . $ip . '. The request was blocked.',
            'url'        => app_notification_security_url(),
            'icon'       => 'bi-shield-exclamation',
            'actor'      => $name,
            'ip_address' => $ip,
            'user_agent' => app_notification_request_user_agent(),
            'details'    => [
                'user_id' => $userId,
                'role'    => $role,
                'path'    => $path,
                'method'  => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            ],
        ]);
    }
}

if (! function_exists('app_notification_detect_request_threat')) {
    /**
     * Look for high-signal probes only. This deliberately avoids trying to be
     * a full WAF: the job is to make the admin aware, not to block traffic.
     *
     * @return array{label:string, severity:string}|null
     */
    function app_notification_detect_request_threat(string $path, string $query = '', string $userAgent = ''): ?array
    {
        $path      = strtolower(urldecode($path));
        $query     = strtolower(urldecode(function_exists('mb_substr') ? mb_substr($query, 0, 1500) : substr($query, 0, 1500)));
        $userAgent = strtolower(function_exists('mb_substr') ? mb_substr($userAgent, 0, 300) : substr($userAgent, 0, 300));

        $hits = [];
        $severity = 'warning';

        // Configuration, source control and installer probes.
        if (preg_match('~(?:^|/)\.(?:env|git|svn|hg)(?:[./]|$)~', $path) === 1
            || str_contains($path, 'composer.lock')
            || str_contains($path, 'composer.json')
            || str_contains($path, '/etc/passwd')
            || str_contains($path, 'proc/self/environ')
            || preg_match('~(?:backup|dump|database|db)\.sql$~', $path) === 1
            || str_contains($path, 'config.php.bak')) {
            $hits[]   = 'Sensitive file probe';
            $severity = 'critical';
        }

        if (str_contains($path, 'wp-admin')
            || str_contains($path, 'wp-login')
            || str_contains($path, 'xmlrpc.php')
            || str_contains($path, 'phpmyadmin')
            || str_contains($path, 'adminer.php')
            || str_contains($path, 'cgi-bin')
            || str_contains($path, 'vendor/phpunit')) {
            $hits[] = 'Admin panel or installer probe';
        }

        if (preg_match('/union(?:\s|\+|%20)+select|information_schema|sleep\s*\(|benchmark\s*\(|or\s+1\s*=\s*1/i', $query) === 1) {
            $hits[]   = 'SQL injection probe';
            $severity = 'critical';
        }

        if (preg_match('/(?:\.\.\/|%2e%2e(?:%2f|\/))/i', $path . '?' . $query) === 1) {
            $hits[]   = 'Path traversal probe';
            $severity = 'critical';
        }

        if (preg_match('/(?:<\s*script|javascript\s*:|on(?:error|load)\s*=)/i', $query) === 1) {
            $hits[] = 'Script injection probe';
        }

        if (preg_match('/\b(?:sqlmap|nikto|nmap|masscan|acunetix|dirbuster|gobuster|wpscan|nessus|nuclei)\b/i', $userAgent) === 1) {
            $hits[] = 'Known scanner user agent';
        }

        $hits = array_values(array_unique($hits));
        if ($hits === []) {
            return null;
        }

        return [
            'label'    => implode(', ', array_slice($hits, 0, 2)),
            'severity' => $severity,
        ];
    }
}

if (! function_exists('app_notification_monitor_request')) {
    /**
     * Global security monitor hook. It only writes when a high-signal pattern
     * matched, so ordinary page loads stay a pure in-memory check.
     */
    function app_notification_monitor_request($request = null): void
    {
        try {
            $request = $request ?? service('request');

            $path  = (string) $request->getUri()->getPath();
            $query = (string) $request->getUri()->getQuery();
            $agent = (string) $request->getUserAgent()->getAgentString();
            $threat = app_notification_detect_request_threat($path, $query, $agent);

            if ($threat === null) {
                return;
            }

            $ip   = app_notification_request_ip();
            $hour = (string) intdiv(time(), 3600);
            $fingerprint = substr(hash('sha256', $ip . '|' . $hour), 0, 20);
            $path = '/' . ltrim($path, '/');
            $safePath = function_exists('mb_substr') ? mb_substr($path, 0, 180) : substr($path, 0, 180);

            app_notification_event([
                'key'        => 'security.probe.' . $fingerprint,
                'category'   => 'security',
                'type'       => 'request-probe',
                'severity'   => $threat['severity'],
                'title'      => 'Suspicious request detected',
                'message'    => $threat['label'] . ' from ' . $ip . ' to ' . $safePath . '.',
                'url'        => app_notification_security_url(),
                'icon'       => 'bi-radar',
                'actor'      => 'Web request',
                'ip_address' => $ip,
                'user_agent' => function_exists('mb_substr') ? mb_substr($agent, 0, 255) : substr($agent, 0, 255),
                'details'    => [
                    'threat'      => $threat['label'],
                    'method'      => $request->getMethod(),
                    'path'        => $safePath,
                    'query_hash'  => $query === '' ? null : hash('sha256', $query),
                    'query_length' => strlen($query),
                    'user_agent'  => function_exists('mb_substr') ? mb_substr($agent, 0, 255) : substr($agent, 0, 255),
                ],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Security monitor failed: {message}', [
                'message' => $e->getMessage(),
            ]);
        }
    }
}
