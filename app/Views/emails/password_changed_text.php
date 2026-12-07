<?php
/**
 * Plain-text alternative for the password-changed confirmation.
 */
$oneLine = static fn ($value): string => trim((string) preg_replace('/[\r\n]+/', ' ', (string) $value));
$ipLine  = trim((string) ($ipAddress ?? '')) !== ''
    ? "\nRequest came from IP address: " . $oneLine($ipAddress)
    : '';
?>
Hello <?= $oneLine($displayName) ?>,

The password for your Traffic System account was changed on <?= $oneLine($changedText) ?>.

You can now sign in with your new password. Every other device was signed out.<?= $ipLine ?>

Did not change your password? Contact the system administrator immediately.
Do not use any recovery code you did not request.

This is an automated message. Please do not reply to this email.
