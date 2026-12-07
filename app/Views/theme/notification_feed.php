<?php
    /**
     * Inner content of the admin notification dropdown.
     *
     * This partial is rendered in two places: inside notification_menu.php on a
     * full page load, and by GET notifications/feed when the shell refreshes the
     * bell after an in-place navigation or a background poll. Keep the markup
     * self-contained so both paths stay identical. Payment and cancellation
     * activity also flows through this same feed.
     *
     * @var list<array<string, mixed>> $notifications
     * @var int                        $visibleCount
     * @var string                     $countLabel
     * @var int                        $unreadCount
     * @var int                        $pendingRecoveryCount
     */
    $notifications        = $notifications ?? [];
    $visibleCount         = (int) ($visibleCount ?? 0);
    $countLabel           = (string) ($countLabel ?? '');
    $unreadCount          = (int) ($unreadCount ?? 0);
    $pendingRecoveryCount = max(0, (int) ($pendingRecoveryCount ?? 0));

    if ($unreadCount === 0 && preg_match('/^\s*(\d+)\s+unread/i', $countLabel, $matches) === 1) {
        $unreadCount = (int) $matches[1];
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

    // Facebook separates the queue into what is new and what was already read.
    // A turned-off notification belongs under Earlier even if its stored seen
    // state is stale, because it is not part of the unread filter.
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
<div class="notification-menu__head">
    <span class="notification-menu__title">Notifications</span>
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

<?php if ($pendingRecoveryCount > 0): ?>
    <a class="notification-menu__queue" href="<?= base_url('password-reset-requests') ?>">
        <span class="notification-menu__queue-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
        <span class="notification-menu__queue-copy">
            <strong>
                <?= $pendingRecoveryCount ?> password reset request<?= $pendingRecoveryCount === 1 ? '' : 's' ?>
                awaiting review
            </strong>
            <span>Open the verification queue</span>
        </span>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
    </a>
<?php endif; ?>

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
                    $category       = strtolower(trim((string) ($notification['category'] ?? $notification['type'] ?? 'system')));
                    $categoryClass  = trim((string) preg_replace('/[^a-z0-9_-]/', '', $category)) ?: 'system';
                    $meta           = app_notification_category_meta($category);
                    $label          = trim((string) ($notification['label'] ?? $meta['singular'])) ?: $meta['singular'];
                    $title          = trim((string) ($notification['title'] ?? '')) ?: $label;
                    $message        = trim((string) ($notification['message'] ?? ''));
                    $messageExcerpt = $excerpt($message, 112);
                    $occurrences    = max(0, (int) ($notification['occurrences'] ?? 0));
                    $severity       = strtolower((string) ($notification['severity'] ?? $meta['severity']));
                    if (! in_array($severity, ['info', 'warning', 'critical'], true)) {
                        $severity = 'info';
                    }
                    $icon           = trim((string) ($notification['icon'] ?? '')) ?: $meta['icon'];
                    if (preg_match('/^[a-z0-9-]{1,64}$/', $icon) !== 1) {
                        $icon = $meta['icon'];
                    }
                    $key            = trim((string) ($notification['key'] ?? ''));
                    $occurredAt     = (string) ($notification['occurred_at'] ?? '');
                    $when           = app_notification_time($occurredAt);
                    $isMuted        = ! empty($notification['is_muted']);
                    $isSeen         = ! empty($notification['is_seen']);
                    $isManualUnread = ! empty($notification['is_manual_unread']);
                    $url            = (string) ($notification['url'] ?? '#');
                    $actor          = trim((string) ($notification['name'] ?? ''));
                    [$titleLead, $titleRest] = $splitHeadline($title);
                    $avatarName     = $actor !== '' ? $actor : $titleLead;
                    $avatarInitials = $initials($avatarName);

                    $rowClasses = 'notification-menu__row notification-menu__row--' . $categoryClass . ' notification-menu__row--event';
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

                    $actionLabel = $title !== '' ? $title : $key;
                    $showLabel   = $label !== '' && $label !== $title;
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

                            <?php if ($messageExcerpt !== ''): ?>
                                <span class="notification-menu__message" title="<?= esc($message, 'attr') ?>"><?= esc($messageExcerpt) ?></span>
                            <?php endif; ?>

                            <span class="notification-menu__meta">
                                <?php if ($showLabel): ?>
                                    <span class="notification-menu__category"><?= esc($label) ?></span>
                                <?php endif; ?>
                                <?php if ($occurrences > 1): ?>
                                    <span class="notification-menu__occurrences">×<?= $occurrences ?></span>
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

                    <?php if ($key !== ''): ?>
                        <?php
                            $readAction = $isSeen ? 'unread' : 'read';
                            $readLabel  = $isSeen ? 'Mark as unread' : 'Mark as read';
                            $readIcon   = $isSeen ? 'bi-check2' : 'bi-check2-circle';
                            $readTitle  = $isSeen
                                ? 'Mark this notification as unread'
                                : 'Mark this notification as read';
                        ?>
                        <div class="dropdown notification-menu__actions">
                            <button class="notification-menu__actions-toggle"
                                    type="button"
                                    data-bs-toggle="dropdown"
                                    data-bs-auto-close="outside"
                                    aria-expanded="false"
                                    aria-haspopup="true"
                                    aria-label="Actions for notification <?= esc($actionLabel, 'attr') ?>"
                                    title="Notification actions">
                                <i class="bi bi-three-dots" aria-hidden="true"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end notification-action-menu"
                                 aria-label="Notification actions">
                                <form action="<?= base_url('notifications/action') ?>"
                                      method="post"
                                      data-notification-action="<?= esc($readAction, 'attr') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="notification_action" value="<?= esc($readAction, 'attr') ?>">
                                    <input type="hidden" name="notification_key" value="<?= esc($key, 'attr') ?>">
                                    <button type="submit" class="notification-action-menu__item" title="<?= esc($readTitle, 'attr') ?>">
                                        <i class="bi <?= esc($readIcon, 'attr') ?>" aria-hidden="true"></i>
                                        <span><?= esc($readLabel) ?></span>
                                    </button>
                                </form>
                                <form action="<?= base_url('notifications/action') ?>"
                                      method="post"
                                      data-notification-action="delete">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="notification_action" value="delete">
                                    <input type="hidden" name="notification_key" value="<?= esc($key, 'attr') ?>">
                                    <button type="submit"
                                            class="notification-action-menu__item notification-action-menu__item--danger"
                                            title="Remove this notification. The underlying record is not deleted.">
                                        <i class="bi bi-x-square" aria-hidden="true"></i>
                                        <span>Delete this notification</span>
                                    </button>
                                </form>
                                <form action="<?= base_url('notifications/action') ?>"
                                      method="post"
                                      data-notification-action="toggle">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="notification_action" value="toggle">
                                    <input type="hidden" name="notification_key" value="<?= esc($key, 'attr') ?>">
                                    <button type="submit" class="notification-action-menu__item">
                                        <i class="bi <?= $isMuted ? 'bi-bell' : 'bi-bell-slash' ?>" aria-hidden="true"></i>
                                        <span><?= $isMuted ? 'Turn on notifications' : 'Turn off notifications' ?></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <li class="notification-menu__filter-empty" data-notification-filter-empty hidden>
            <span class="notification-menu__filter-empty-icon" aria-hidden="true">
                <i class="bi bi-check2-circle"></i>
            </span>
            <strong>No unread notifications</strong>
            <span>Switch to All to see earlier updates.</span>
        </li>
    </ul>

    <a class="notification-menu__footer" href="<?= base_url('notifications') ?>">
        <span>See all notifications</span>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
    </a>
<?php else: ?>
    <div class="notification-menu__empty">
        <span class="notification-menu__check" aria-hidden="true">
            <i class="bi bi-check2"></i>
        </span>
        <div>
            <strong>You're all caught up</strong>
            <span>No notifications right now.</span>
        </div>
    </div>
<?php endif; ?>
