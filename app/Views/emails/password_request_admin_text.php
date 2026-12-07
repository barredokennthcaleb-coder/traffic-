<?php
/**
 * Plain-text alternative for the administrator reset-request alert.
 */
$oneLine = static fn ($value): string => trim((string) preg_replace('/[\r\n]+/', ' ', (string) $value));
?>
Hello <?= $oneLine($adminName) ?>,

A password reset request is waiting for administrator review.

Requester: <?= $oneLine($requesterName) ?>

Registered Gmail: <?= $oneLine($requesterEmailMasked) ?>

Requested: <?= $oneLine($requestedText) ?>

Request ID: #<?= (int) $requestId ?>

Verify the requester's identity before approving. Approval creates a one-time code and sends it only to the registered Gmail address above.

Open the review queue: <?= $oneLine($reviewUrl) ?>

This is an automated message. Please do not reply to this email.
