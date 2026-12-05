<?php
/**
 * One-time password recovery email.
 *
 * This view is rendered by App\Libraries\RecoveryCodeService. The recipient
 * address is taken from the user's registered Gmail account, never from a
 * request field. Inline styles are used because mail clients strip <style>.
 */
$safeName    = esc($displayName);
$safeCode    = esc($code);
$safeExpires = esc($expiresText);
$safeAdmin   = esc($adminName);
$safeMinutes = (int) $minutes;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password recovery code</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background:#0b1027;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:13px;letter-spacing:1.5px;text-transform:uppercase;color:#93c5fd;font-weight:bold;">Traffic System</div>
                            <h1 style="margin:8px 0 0;font-size:22px;line-height:1.3;color:#ffffff;">Password recovery code</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Hello <?= $safeName ?>,</p>
                            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
                                An administrator reviewed your password reset request and issued a one-time recovery code for your account.
                            </p>

                            <div style="margin:0 0 20px;padding:20px;text-align:center;background:#0b1027;border-radius:12px;">
                                <div style="font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#93c5fd;font-weight:bold;margin-bottom:8px;">Your one-time code</div>
                                <div style="font-family:'Courier New',Courier,monospace;font-size:28px;line-height:1.3;letter-spacing:4px;color:#fbbf24;font-weight:bold;"><?= $safeCode ?></div>
                            </div>

                            <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#334155;">
                                This code is valid for <strong><?= $safeMinutes ?> minutes</strong> and expires at <strong><?= $safeExpires ?></strong>.
                            </p>

                            <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#334155;">
                                Open the Forgot Password page, enter your Gmail address, this code, and your new password. The code can be used only once.
                            </p>

                            <div style="margin:22px 0 0;padding:14px 16px;background:#fff7ed;border-left:4px solid #f59e0b;border-radius:6px;">
                                <p style="margin:0;font-size:13px;line-height:1.6;color:#7c2d12;">
                                    <strong>Never share this code.</strong> If you did not request a password reset, do not use it and contact the administrator immediately.
                                </p>
                            </div>

                            <p style="margin:22px 0 0;font-size:13px;line-height:1.6;color:#64748b;">
                                Issued by: <?= $safeAdmin ?><br>
                                This is an automated message. Please do not reply to this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
