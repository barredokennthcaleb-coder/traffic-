<?php
    /**
     * Per-row notification actions menu shared by the admin and enforcer feeds.
     *
     * The shell script intercepts these forms by data-notification-action and
     * posts the endpoint the caller passes, so both roles get the same
     * read/unread, delete and turn-off/on behavior.
     *
     * @var string $actionUrl  Endpoint accepting notification_action/notification_key.
     * @var string $key        Notification key for this row.
     * @var string $actionLabel Row title used in the screen-reader label.
     * @var bool   $isSeen
     * @var bool   $isMuted
     */
    $actionUrl   = trim((string) ($actionUrl ?? ''));
    $key         = trim((string) ($key ?? ''));
    $actionLabel = trim((string) ($actionLabel ?? '')) ?: $key;
    $isSeen      = ! empty($isSeen);
    $isMuted     = ! empty($isMuted);

    $readAction = $isSeen ? 'unread' : 'read';
    $readLabel  = $isSeen ? 'Mark as unread' : 'Mark as read';
    $readIcon   = $isSeen ? 'bi-check2' : 'bi-check2-circle';
    $readTitle  = $isSeen
        ? 'Mark this notification as unread'
        : 'Mark this notification as read';
?>
<?php if ($key !== '' && $actionUrl !== ''): ?>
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
            <form action="<?= esc($actionUrl, 'attr') ?>"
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
            <form action="<?= esc($actionUrl, 'attr') ?>"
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
            <form action="<?= esc($actionUrl, 'attr') ?>"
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
