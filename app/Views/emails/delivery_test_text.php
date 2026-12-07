<?php
/**
 * Plain-text alternative for the password recovery email test message.
 */
$oneLine = static fn ($value): string => trim((string) preg_replace('/[\r\n]+/', ' ', (string) $value));
?>
Traffic System - Password recovery email test

Password recovery email is working.

This test message was sent by the Traffic System password recovery email settings page.
If you can read it, password recovery codes can be delivered to users.

Sender: <?= $oneLine($fromEmail) ?>

Sent at: <?= $oneLine($sentAt) ?>

This is an automated message. Please do not reply to this email.
