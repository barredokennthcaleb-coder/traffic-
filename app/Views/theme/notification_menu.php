<?php
    /**
     * Shared notification trigger + empty-state menu.
     *
     * The admin area does not have a notifications table yet, so the menu must
     * not pretend there are unread items. It opens as a real control, states
     * that there is nothing new, and offers the two money screens that admins
     * check most often. When a notification source is added later, only this
     * partial needs to grow the list.
     *
     * @var string $notificationId Unique id for the trigger/menu pair.
     * @var string $triggerClass  Shell button class (desktop or mobile).
     */
    $notificationId = $notificationId ?? 'adminNotifications';
    $triggerClass   = $triggerClass ?? 'dashboard-notification';
    $menuId         = $notificationId . 'Menu';
?>
<div class="notification-wrap">
    <button class="<?= esc($triggerClass, 'attr') ?>"
            type="button"
            id="<?= esc($notificationId, 'attr') ?>"
            data-bs-toggle="dropdown"
            data-bs-auto-close="true"
            aria-expanded="false"
            aria-haspopup="true"
            aria-controls="<?= esc($menuId, 'attr') ?>"
            aria-label="Notifications"
            title="Notifications">
        <i class="bi bi-bell" aria-hidden="true"></i>
    </button>

    <div class="dropdown-menu dropdown-menu-end notification-menu"
         id="<?= esc($menuId, 'attr') ?>"
         aria-labelledby="<?= esc($notificationId, 'attr') ?>">
        <div class="notification-menu__head">
            <span class="notification-menu__title">Notifications</span>
            <span class="notification-menu__count">0 new</span>
        </div>

        <div class="notification-menu__empty">
            <span class="notification-menu__check" aria-hidden="true">
                <i class="bi bi-check2"></i>
            </span>
            <div>
                <strong>You're all caught up</strong>
                <span>No new alerts right now.</span>
            </div>
        </div>

        <div class="notification-menu__links" role="group" aria-label="Quick links">
            <a href="<?= base_url('penalties') ?>">
                <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                <span>Review pending payments</span>
                <i class="bi bi-chevron-right notification-menu__chevron" aria-hidden="true"></i>
            </a>
            <a href="<?= base_url('penalties/history') ?>">
                <i class="bi bi-receipt" aria-hidden="true"></i>
                <span>Open payment history</span>
                <i class="bi bi-chevron-right notification-menu__chevron" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</div>
