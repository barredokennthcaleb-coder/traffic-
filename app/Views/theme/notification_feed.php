<?php
    /**
     * Inner content of the notification dropdown.
     *
     * This partial is rendered in two places: inside notification_menu.php on a
     * full page load, and by GET notifications/feed when the shell refreshes the
     * bell after an in-place navigation or a background poll. Keep the markup
     * self-contained so both paths stay identical.
     *
     * @var list<array<string, mixed>> $notifications
     * @var int                        $visibleCount
     * @var string                     $countLabel
     */
    $notifications = $notifications ?? [];
    $visibleCount  = (int) ($visibleCount ?? 0);
    $countLabel    = (string) ($countLabel ?? '0 new');
?>
<div class="notification-menu__head">
    <span class="notification-menu__title">Notifications</span>
    <span class="notification-menu__count" data-notification-count><?= esc($countLabel) ?></span>
</div>

<?php if ($visibleCount > 0): ?>
    <?php
        // Avatar initials are still used for the two people-based sources.
        // Generic events get a category icon so a security alert looks like a
        // security alert instead of an anonymous profile.
        $avatarInitial = static function (string $value): string {
            if ($value === '') {
                return '';
            }

            return function_exists('mb_substr') ? mb_substr($value, 0, 1) : substr($value, 0, 1);
        };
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
        $avatarHues = [222, 262, 160, 32, 340, 190];
    ?>
    <ul class="notification-menu__list" data-notification-list>
        <?php foreach ($notifications as $notification): ?>
            <?php
                $category       = strtolower(trim((string) ($notification['category'] ?? $notification['type'] ?? 'system')));
                $categoryClass  = trim((string) preg_replace('/[^a-z0-9_-]/', '', $category)) ?: 'system';
                $isLegacy       = in_array($category, ['payment', 'cancellation'], true);
                $isCancellation = $category === 'cancellation';
                $isSecurity     = $category === 'security';
                $meta           = app_notification_category_meta($category);
                $label          = trim((string) ($notification['label'] ?? $meta['singular'])) ?: $meta['singular'];
                $title          = trim((string) ($notification['title'] ?? '')) ?: $label;
                $message        = trim((string) ($notification['message'] ?? ''));
                $messageExcerpt = $excerpt($message, 68);
                $occurrences    = max(0, (int) ($notification['occurrences'] ?? 0));
                $severity       = strtolower((string) ($notification['severity'] ?? $meta['severity']));
                if (! in_array($severity, ['info', 'warning', 'critical'], true)) {
                    $severity = 'info';
                }
                $icon           = trim((string) ($notification['icon'] ?? '')) ?: $meta['icon'];
                $key            = trim((string) ($notification['key'] ?? ''));
                $name           = trim((string) ($notification['name'] ?? '')) ?: ($isLegacy ? 'Unknown violator' : '');
                $ticket         = trim((string) ($notification['ticket'] ?? ''));
                $amount         = (float) ($notification['amount'] ?? 0);
                $offenses       = (int) ($notification['violation_count'] ?? 1);
                $reason         = trim((string) ($notification['reason'] ?? ''));
                $occurredAt     = (string) ($notification['occurred_at'] ?? '');
                $when           = app_notification_time($occurredAt);
                $isMuted        = ! empty($notification['is_muted']);
                $isSeen         = ! empty($notification['is_seen']);
                $isManualUnread = ! empty($notification['is_manual_unread']);
                $url            = (string) ($notification['url'] ?? '#');

                $reasonExcerpt = $excerpt($reason, 42);

                $initials  = '';
                $avatarHue = 0;
                if ($isLegacy) {
                    $nameParts = preg_split('/\s+/', $name) ?: [];
                    $firstPart = (string) ($nameParts[0] ?? '');
                    $lastPart  = count($nameParts) > 1 ? (string) $nameParts[count($nameParts) - 1] : '';
                    $initials  = strtoupper($avatarInitial($firstPart) . $avatarInitial($lastPart));
                    if ($initials === '') {
                        $initials = '?';
                    }
                    $avatarHue = $avatarHues[abs(crc32($key !== '' ? $key : $name)) % count($avatarHues)];
                }

                $rowClasses = 'notification-menu__row notification-menu__row--' . $categoryClass;
                if ($isMuted) {
                    $rowClasses .= ' is-muted';
                }
                if ($isSeen) {
                    $rowClasses .= ' is-seen';
                }
                if ($isManualUnread) {
                    $rowClasses .= ' is-manual-unread';
                }
                if ($isLegacy) {
                    $rowClasses .= ' notification-menu__row--person';
                } else {
                    $rowClasses .= ' notification-menu__row--event';
                }

                $actionLabel = $ticket !== '' ? $ticket : ($name !== '' ? $name : $key);
            ?>
            <li class="<?= esc($rowClasses) ?>"
                data-notification-key="<?= esc($key, 'attr') ?>"
                data-notification-seen="<?= $isSeen ? '1' : '0' ?>"
                data-notification-manual-unread="<?= $isManualUnread ? '1' : '0' ?>">
                <a class="notification-menu__item" href="<?= esc($url, 'attr') ?>">
                    <?php if ($isLegacy): ?>
                        <span class="notification-menu__icon"
                              style="--avatar-hue: <?= (int) $avatarHue ?>;"
                              aria-hidden="true"><?= esc($initials) ?></span>
                    <?php else: ?>
                        <span class="notification-menu__icon notification-menu__icon--event notification-menu__icon--<?= esc($categoryClass, 'attr') ?> notification-menu__icon--<?= esc($severity, 'attr') ?>"
                              aria-hidden="true"><i class="bi <?= esc($icon, 'attr') ?>"></i></span>
                    <?php endif; ?>
                    <span class="notification-menu__copy">
                        <span class="notification-menu__item-title<?= $isSecurity ? ' notification-menu__item-title--security' : '' ?>">
                            <?= esc($label) ?>
                            <?php if ($isMuted): ?>
                                <span class="notification-menu__state">Off</span>
                            <?php elseif (! $isSeen): ?>
                                <span class="notification-menu__unread-dot" aria-hidden="true"></span>
                            <?php endif; ?>
                        </span>
                        <span class="notification-menu__item-text<?= $isLegacy ? '' : ' notification-menu__item-text--event' ?>">
                            <?php if ($isLegacy): ?>
                                <strong><?= esc($name) ?></strong><?= $ticket !== '' ? ' · ' . esc($ticket) : '' ?>
                            <?php else: ?>
                                <strong><?= esc($title) ?></strong>
                            <?php endif; ?>
                        </span>
                        <span class="notification-menu__item-meta">
                            <?php if ($isLegacy): ?>
                                <?php if ($isCancellation): ?>
                                    <?php if ($reason !== ''): ?>
                                        <span title="<?= esc($reason, 'attr') ?>">Reason: <?= esc($reasonExcerpt) ?></span>
                                    <?php endif; ?>
                                    <?php if ($offenses > 1): ?>
                                        <span><?= esc($offenses . ' violations') ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span><?= '₱' . number_format($amount, 2) ?></span>
                                    <?php if ($offenses > 1): ?>
                                        <span><?= esc($offenses . ' violations') ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if ($messageExcerpt !== ''): ?>
                                    <span class="notification-menu__message" title="<?= esc($message, 'attr') ?>"><?= esc($messageExcerpt) ?></span>
                                <?php endif; ?>
                                <?php if ($occurrences > 1): ?>
                                    <span class="notification-menu__occurrences">×<?= $occurrences ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($when !== ''): ?>
                                <span title="<?= esc($occurredAt, 'attr') ?>"><?= esc($when) ?></span>
                            <?php endif; ?>
                        </span>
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
            <span>No new notifications right now.</span>
        </div>
    </div>
<?php endif; ?>
