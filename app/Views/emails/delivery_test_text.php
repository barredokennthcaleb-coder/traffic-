<?php
/**
 * Plain-text alternative for the Email Delivery test message.
 */
$oneLine = static fn ($value): string => trim((string) preg_replace('/[\r\n]+/', ' ', (string) $value));
?>
Traffic System - Email delivery test

Email delivery is working.

This test message was sent by the Traffic System email delivery settings page.
If you can read it, password recovery codes can be delivered to users.

Sender: <?= $oneLine($fromEmail) ?>

Sent at: <?= $oneLine($sentAt) ?>

This is an automated message. Please do not reply to this email.
