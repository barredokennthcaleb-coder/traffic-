<?php
/**
 * Plain-text alternative for the password recovery email.
 *
 * Values are stripped of line breaks so a display name can never inject
 * additional lines into the message. This view is not HTML.
 */
$oneLine = static fn ($value): string => trim((string) preg_replace('/[\r\n]+/', ' ', (string) $value));
?>
Hello <?= $oneLine($displayName) ?>,

An administrator reviewed your password reset request and issued a one-time recovery code for your account.

Your one-time code: <?= $oneLine($code) ?>

This code is valid for <?= (int) $minutes ?> minutes and expires at <?= $oneLine($expiresText) ?>.

Open the Forgot Password page, enter your Gmail address, this code, and your new password. The code can be used only once.

NEVER share this code. If you did not request a password reset, do not use it and contact the administrator immediately.

Issued by: <?= $oneLine($adminName) ?>

This is an automated message. Please do not reply to this email.
