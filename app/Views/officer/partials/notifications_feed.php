<?php
    /**
     * Inner content of the enforcer notification dropdown.
     *
     * Rendered on the initial page load and again by
     * GET officer/notifications/feed, so the markup must stay self-contained.
     * The shell's notification script owns seen/unread counts and replaces
     * this block when the panel is closed.
     *
     * @var list<array<string, mixed>> $notifications
     * @var array<string, mixed>       $summary
     */
    $notifications = $notifications ?? [];
    $summary       = $summary ?? [];
    $countLabel    = (string) ($summary['count_label'] ?? 'Nothing new');
    $unreadCount   = max(0, (int) ($summary['unread_count'] ?? 0));
    $visibleCount  = max(0, (int) ($summary['visible_count'] ?? 0));
    $paymentCount  = max(0, (int) (($summary['category_counts']['payment'] ?? 0)));
    $warningCount  = max(0, (int) (($summary['category_counts']['offense'] ?? 0)));

    $criticalWarnings = 0;
    foreach ($notifications as $notificationRow) {
        if (($notificationRow['category'] ?? '') === 'offense' && ($notificationRow['severity'] ?? '') === 'critical') {
            $criticalWarnings++;
        }
    }

    $excerpt = static function (string $value, int $limit): string {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $length = function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
        if ($length <= $limit) {
            return $value;
        }

        return function_exists('mb_substr')
            ? mb_substr($value, 0, $limit - 3) . '...'
            : substr($value, 0, $limit - 3) . '...';
    };

    $initials = static function (string $name): string {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        if ($name === '') {
            return '';
        }

        $words = preg_split('/\s+/u', $name) ?: [];
        $pick = static function (string $value): string {
            if ($value === '') {
                return '';
            }

            return function_exists('mb_substr') ? mb_substr($value, 0, 1) : substr($value, 0, 1);
        };

        $first  = $pick($words[0] ?? '');
        $second = $pick($words[1] ?? '');
        if ($second === '') {
            $second = $pick(function_exists('mb_substr') ? mb_substr($words[0] ?? '', 1) : substr($words[0] ?? '', 1));
        }

        $value = $first . $second;

        return function_exists('mb_strtoupper') ? mb_strtoupper($value) : strtoupper($value);
    };

    $splitHeadline = static function (string $title): array {
        $parts = preg_split('/\s+·\s+/u', $title, 2);

        if (! is_array($parts) || $parts === []) {
            return [$title, ''];
        }

        return [trim((string) ($parts[0] ?? '')), trim((string) ($parts[1] ?? ''))];
    };

    $groups = [
        'new'     => ['label' => 'New', 'items' => []],
        'earlier' => ['label' => 'Earlier', 'items' => []],
    ];

    foreach ($notifications as $notification) {
        $isNew = empty($notification['is_seen']) && empty($notification['is_muted']);
        $groups[$isNew ? 'new' : 'earlier']['items'][] = $notification;
    }

    $hasNotifications = $groups['new']['items'] !== [] || $groups['earlier']['items'] !== [];
    $unreadLabel      = $unreadCount > 0 ? $unreadCount . ' unread' : 'Nothing new';
?>
<div class="notification-menu__head officer-notif__head">
    <div class="officer-notif__heading">
        <span class="notification-menu__title">Notifications</span>
        <span class="officer-notif__live" title="Payment and repeat-offender alerts update automatically">
            <span class="officer-notif__live-dot" aria-hidden="true"></span>
            Live
        </span>
    </div>
    <span class="notification-menu__count" data-notification-count><?= esc($unreadLabel) ?></span>
</div>

<div class="notification-menu__tabs" role="group" aria-label="Filter notifications">
    <button class="notification-menu__tab is-active"
            type="button"
            data-notification-filter="all"
            aria-pressed="true"
            aria-label="All notifications, <?= (int) $visibleCount ?> total">All</button>
    <button class="notification-menu__tab"
            type="button"
            data-notification-filter="unread"
            aria-pressed="false"
            aria-label="Unread notifications, <?= (int) $unreadCount ?> unread">Unread</button>
</div>

<div class="officer-notif__summary" role="group" aria-label="Notification summary">
    <span class="officer-notif__stat officer-notif__stat--payment<?= $paymentCount === 0 ? ' is-empty' : '' ?>">
        <i class="bi bi-cash-coin" aria-hidden="true"></i>
        <span class="officer-notif__stat-copy">
            <strong><?= (int) $paymentCount ?></strong>
            <span>payment<?= $paymentCount === 1 ? '' : 's' ?></span>
        </span>
    </span>
    <span class="officer-notif__stat officer-notif__stat--warning<?= $warningCount === 0 ? ' is-empty' : '' ?><?= $criticalWarnings > 0 ? ' has-critical' : '' ?>">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <span class="officer-notif__stat-copy">
            <strong><?= (int) $warningCount ?></strong>
            <span>warning<?= $warningCount === 1 ? '' : 's' ?></span>
        </span>
    </span>
</div>

<?php if ($hasNotifications): ?>
    <ul class="notification-menu__list" data-notification-list>
        <?php foreach ($groups as $groupKey => $group): ?>
            <?php if ($group['items'] === []) {
                continue;
            } ?>
            <li class="notification-menu__group"
                data-notification-group="<?= esc($groupKey, 'attr') ?>">
                <span><?= esc($group['label']) ?></span>
            </li>

            <?php foreach ($group['items'] as $notification): ?>
                <?php
                    $category      = strtolower(trim((string) ($notification['category'] ?? 'offense')));
                    $categoryClass = trim((string) preg_replace('/[^a-z0-9_-]/', '', $category)) ?: 'offense';
                    $severity      = strtolower((string) ($notification['severity'] ?? 'info'));
                    if (! in_array($severity, ['info', 'warning', 'critical'], true)) {
                        $severity = 'info';
                    }

                    $label      = trim((string) ($notification['label'] ?? 'Notification'));
                    $title      = trim((string) ($notification['title'] ?? $label));
                    $message    = trim((string) ($notification['message'] ?? ''));
                    $messageCut = $excerpt($message, 112);
                    $occurredAt = (string) ($notification['occurred_at'] ?? '');
                    $when       = app_notification_time($occurredAt);

                    $icon = trim((string) ($notification['icon'] ?? 'bi-bell-fill'));
                    if (preg_match('/^[a-z0-9-]{1,64}$/', $icon) !== 1) {
                        $icon = 'bi-bell-fill';
                    }

                    $key            = trim((string) ($notification['key'] ?? ''));
                    $isMuted        = ! empty($notification['is_muted']);
                    $isSeen         = ! empty($notification['is_seen']);
                    $isManualUnread = ! empty($notification['is_manual_unread']);
                    $url            = (string) ($notification['url'] ?? '#');
                    if ($url === '' || ! app_notification_url_is_safe($url)) {
                        $url = base_url('officer/violations');
                    }

                    $actor = trim((string) ($notification['actor'] ?? $notification['name'] ?? ''));
                    [$titleLead, $titleRest] = $splitHeadline($title);
                    $avatarName     = $actor !== '' ? $actor : $titleLead;
                    $avatarInitials = $initials($avatarName);

                    $rowClasses = 'notification-menu__row notification-menu__row--' . $categoryClass . ' notification-menu__row--event';
                    if ($categoryClass === 'offense') {
                        $rowClasses .= ' notification-menu__row--warning';
                    }
                    if ($severity === 'critical') {
                        $rowClasses .= ' is-critical';
                    }
                    if ($isMuted) {
                        $rowClasses .= ' is-muted';
                    }
                    if ($isSeen) {
                        $rowClasses .= ' is-seen';
                    }
                    if ($isManualUnread) {
                        $rowClasses .= ' is-manual-unread';
                    }

                    $showLabel = $label !== '' && $label !== $title;
                ?>
                <li class="<?= esc($rowClasses) ?>"
                    data-notification-key="<?= esc($key, 'attr') ?>"
                    data-notification-group="<?= esc($groupKey, 'attr') ?>"
                    data-notification-seen="<?= $isSeen ? '1' : '0' ?>"
                    data-notification-new="<?= ! $isSeen && ! $isMuted ? '1' : '0' ?>"
                    data-notification-manual-unread="<?= $isManualUnread ? '1' : '0' ?>">
                    <a class="notification-menu__item" href="<?= esc($url, 'attr') ?>">
                        <span class="notification-menu__avatar notification-menu__avatar--<?= esc($categoryClass, 'attr') ?>" aria-hidden="true">
                            <?php if ($avatarInitials !== ''): ?>
                                <span class="notification-menu__avatar-initials"><?= esc($avatarInitials) ?></span>
                            <?php else: ?>
                                <i class="bi <?= esc($icon, 'attr') ?>"></i>
                            <?php endif; ?>
                            <span class="notification-menu__reaction notification-menu__reaction--<?= esc($categoryClass, 'attr') ?>">
                                <i class="bi <?= esc($icon, 'attr') ?>"></i>
                            </span>
                        </span>

                        <span class="notification-menu__copy">
                            <span class="notification-menu__headline">
                                <strong><?= esc($titleLead) ?></strong><?php if ($titleRest !== ''): ?>
                                    <span class="notification-menu__headline-rest"><?= esc($titleRest) ?></span>
                                <?php endif; ?>
                            </span>

                            <?php if ($messageCut !== ''): ?>
                                <span class="notification-menu__message" title="<?= esc($message, 'attr') ?>"><?= esc($messageCut) ?></span>
                            <?php endif; ?>

                            <span class="notification-menu__meta">
                                <?php if ($showLabel): ?>
                                    <span class="notification-menu__category"><?= esc($label) ?></span>
                                <?php endif; ?>
                                <?php if ($when !== ''): ?>
                                    <span title="<?= esc($occurredAt, 'attr') ?>"><?= esc($when) ?></span>
                                <?php endif; ?>
                            </span>
                        </span>

                        <span class="notification-menu__trailing" data-notification-unread-slot>
                            <?php if ($isMuted): ?>
                                <span class="notification-menu__state">Off</span>
                            <?php elseif (! $isSeen): ?>
                                <span class="notification-menu__unread-dot" aria-hidden="true"></span>
                            <?php endif; ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <li class="notification-menu__filter-empty" data-notification-filter-empty hidden>
            <span class="notification-menu__filter-empty-icon" aria-hidden="true">
                <i class="bi bi-check2-circle"></i>
            </span>
            <strong>No unread alerts</strong>
            <span>Switch to All to see earlier payments and warnings.</span>
        </li>
    </ul>

    <div class="notification-menu__footer notification-menu__footer--split officer-notif__footer">
        <span class="officer-notif__footer-note">
            <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
            Live updates
        </span>
        <a class="officer-notif__footer-link" href="<?= base_url('officer/violations') ?>">
            See all citations
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
        </a>
    </div>
<?php else: ?>
    <div class="notification-menu__empty officer-notif__empty">
        <span class="notification-menu__check" aria-hidden="true">
            <i class="bi bi-check2"></i>
        </span>
        <div>
            <strong>You're all caught up</strong>
            <span>Payments and repeat-offender alerts will appear here as they happen.</span>
        </div>
    </div>
<?php endif; ?>
