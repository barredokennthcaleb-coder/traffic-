<?php
/**
 * Password-changed confirmation email.
 *
 * Rendered by App\Libraries\EmailDeliveryService after a successful reset.
 * Inline styles are used because mail clients strip <style>.
 */
$safeName    = esc($displayName);
$safeChanged = esc($changedText);
$safeIp      = esc(trim((string) ($ipAddress ?? '')));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your password was changed</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background:#064e3b;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:13px;letter-spacing:1.5px;text-transform:uppercase;color:#a7f3d0;font-weight:bold;">Traffic System</div>
                            <h1 style="margin:8px 0 0;font-size:22px;line-height:1.3;color:#ffffff;">Your password was changed</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;">Hello <?= $safeName ?>,</p>
                            <p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#334155;">
                                The password for your Traffic System account was changed on
                                <strong><?= $safeChanged ?></strong>.
                            </p>

                            <div style="margin:0 0 20px;padding:16px;background:#ecfdf5;border-left:4px solid #10b981;border-radius:6px;">
                                <p style="margin:0;font-size:14px;line-height:1.6;color:#065f46;">
                                    You can now sign in with your new password. Every other device was signed out.
                                </p>
                            </div>

                            <?php if ($safeIp !== ''): ?>
                                <p style="margin:0 0 14px;font-size:13px;line-height:1.6;color:#64748b;">
                                    Request came from IP address: <?= $safeIp ?>
                                </p>
                            <?php endif; ?>

                            <div style="margin:22px 0 0;padding:14px 16px;background:#fff7ed;border-left:4px solid #f59e0b;border-radius:6px;">
                                <p style="margin:0;font-size:13px;line-height:1.6;color:#7c2d12;">
                                    <strong>Did not change your password?</strong> Contact the system administrator immediately.
                                    Do not use any recovery code you did not request.
                                </p>
                            </div>

                            <p style="margin:22px 0 0;font-size:13px;line-height:1.6;color:#64748b;">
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
