<?php
/**
 * Administrator alert for a new password-reset request.
 *
 * Contains no code and no password. It only points at the review queue so an
 * administrator can verify the requester before approving a reset.
 */
$safeAdminName = esc($adminName);
$safeRequester = esc($requesterName);
$safeEmail     = esc($requesterEmailMasked);
$safeRequested = esc($requestedText);
$safeUrl       = esc($reviewUrl);
$safeRequestId = (int) $requestId;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New password reset request</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background:#0b1027;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:13px;letter-spacing:1.5px;text-transform:uppercase;color:#93c5fd;font-weight:bold;">Traffic System</div>
                            <h1 style="margin:8px 0 0;font-size:22px;line-height:1.3;color:#ffffff;">Password reset request</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Hello <?= $safeAdminName ?>,</p>
                            <p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#334155;">
                                A password reset request is waiting for administrator review.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                                <tr>
                                    <td style="padding:16px 18px;font-size:14px;line-height:1.7;color:#334155;">
                                        <strong>Requester:</strong> <?= $safeRequester ?><br>
                                        <strong>Registered Gmail:</strong> <?= $safeEmail ?><br>
                                        <strong>Requested:</strong> <?= $safeRequested ?><br>
                                        <strong>Request ID:</strong> #<?= $safeRequestId ?>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334155;">
                                Verify the requester's identity before approving. Approval creates a one-time code
                                and sends it only to the registered Gmail address above.
                            </p>

                            <p style="margin:0 0 20px;">
                                <a href="<?= $safeUrl ?>" style="display:inline-block;background:#0b1027;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 20px;border-radius:10px;">
                                    Open the review queue
                                </a>
                            </p>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">
                                If the button does not work, open this address:<br>
                                <span style="word-break:break-all;"><?= $safeUrl ?></span>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
