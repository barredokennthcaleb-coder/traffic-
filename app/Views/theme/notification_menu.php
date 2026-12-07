<?php
    /**
     * Shared notification trigger + feed shell.
     *
     * The admin bell is the shared activity feed for security, enforcement,
     * payment, cancellation and system events. A new admin event category only
     * needs a notification_events row and it will appear here. Each row can be
     * dismissed or switched off and back on without touching the underlying
     * audit record.
     *
     * The inner content lives in notification_feed.php so GET
     * notifications/feed can refresh the panel without a full page reload.
     *
     * @var string $notificationId Unique id for the trigger/menu pair.
     * @var string $triggerClass  Shell button class (desktop or mobile).
     */
    $notificationId = $notificationId ?? 'adminNotifications';
    $triggerClass   = $triggerClass ?? 'dashboard-notification';
    $menuId         = $notificationId . 'Menu';

    $notificationFeed     = app_admin_notifications(50);
    $summary              = app_admin_notification_summary($notificationFeed);
    $pendingRecoveryCount = app_recovery_pending_count();
    $unreadCount          = (int) $summary['unread_count'];
    $badgeLabel           = (string) $summary['badge'];
    $triggerLabel         = (string) $summary['aria_label'];
?>
<div class="notification-wrap"
     data-notification-id="<?= esc($notificationId, 'attr') ?>"
     data-notification-feed="<?= esc(base_url('notifications/feed'), 'attr') ?>"
     data-notification-seen-endpoint="<?= esc(base_url('notifications/seen'), 'attr') ?>"
     data-notification-csrf-name="<?= esc(csrf_token(), 'attr') ?>"
     data-notification-csrf="<?= esc(csrf_hash(), 'attr') ?>">
    <button class="<?= esc($triggerClass, 'attr') ?>"
            type="button"
            id="<?= esc($notificationId, 'attr') ?>"
            data-bs-toggle="dropdown"
            data-bs-auto-close="outside"
            data-notification-trigger
            aria-expanded="false"
            aria-haspopup="true"
            aria-controls="<?= esc($menuId, 'attr') ?>"
            aria-label="<?= esc($triggerLabel, 'attr') ?>"
            title="<?= esc($triggerLabel, 'attr') ?>">
        <i class="bi bi-bell" aria-hidden="true"></i>
        <?php if ($unreadCount > 0): ?>
            <span class="notification-badge" aria-hidden="true"><?= esc($badgeLabel) ?></span>
        <?php endif; ?>
    </button>

    <div class="dropdown-menu dropdown-menu-end notification-menu notification-menu--social notification-menu--admin"
         id="<?= esc($menuId, 'attr') ?>"
         aria-labelledby="<?= esc($notificationId, 'attr') ?>"
         data-notification-active-total="<?= (int) $summary['count'] ?>"
         data-notification-unread-total="<?= (int) $summary['unread_count'] ?>"
         data-notification-muted-total="<?= (int) $summary['muted_count'] ?>">
        <?= view('theme/notification_feed', [
            'notifications'        => $notificationFeed['items'],
            'visibleCount'         => $summary['visible_count'],
            'countLabel'           => $summary['count_label'],
            'unreadCount'          => $summary['unread_count'],
            'pendingRecoveryCount' => $pendingRecoveryCount,
        ]) ?>
    </div>
</div>
