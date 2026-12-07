<?php
    /**
     * Enforcer notification trigger + live feed shell.
     *
     * This mirrors the admin bell's contract with the shell's notification
     * script (feed/seen endpoints, CSRF and the same menu hooks) but reads the
     * officer feed instead. It is rendered in both the desktop header and the
     * phone top bar; the shell keeps both copies in sync.
     *
     * @var string $notificationId Unique id for the trigger/menu pair.
     * @var string $triggerClass   Shell button class (desktop or mobile).
     */
    $notificationId = $notificationId ?? 'officerNotifications';
    $triggerClass   = $triggerClass ?? 'dashboard-notification';
    $menuId         = $notificationId . 'Menu';

    $notificationFeed = app_officer_notifications((int) (session()->get('id') ?? 0), 50);
    $summary          = app_officer_notification_summary($notificationFeed);
    $signature        = app_officer_notification_signature($notificationFeed['items']);
    $unreadCount      = (int) $summary['unread_count'];
    $badgeLabel       = (string) $summary['badge'];
    $triggerLabel     = (string) $summary['aria_label'];
?>
<div class="notification-wrap officer-notification-wrap"
     data-notification-id="<?= esc($notificationId, 'attr') ?>"
     data-notification-scope="officer"
     data-notification-feed="<?= esc(base_url('officer/notifications/feed'), 'attr') ?>"
     data-notification-seen-endpoint="<?= esc(base_url('officer/notifications/seen'), 'attr') ?>"
     data-notification-csrf-name="<?= esc(csrf_token(), 'attr') ?>"
     data-notification-csrf="<?= esc(csrf_hash(), 'attr') ?>">
    <button class="<?= esc($triggerClass, 'attr') ?> officer-notification-trigger<?= $unreadCount > 0 ? ' has-unread' : '' ?>"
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

    <div class="dropdown-menu dropdown-menu-end notification-menu notification-menu--social notification-menu--officer officer-notification-menu"
         id="<?= esc($menuId, 'attr') ?>"
         aria-labelledby="<?= esc($notificationId, 'attr') ?>"
         data-notification-active-total="<?= (int) $summary['count'] ?>"
         data-notification-unread-total="<?= (int) $summary['unread_count'] ?>"
         data-notification-muted-total="<?= (int) $summary['muted_count'] ?>"
         data-notification-signature="<?= esc($signature, 'attr') ?>">
        <?= view('officer/partials/notifications_feed', [
            'notifications' => $notificationFeed['items'],
            'summary'       => $summary,
        ]) ?>
    </div>
</div>
