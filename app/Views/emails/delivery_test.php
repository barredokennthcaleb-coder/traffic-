<?php
/**
 * Test message for the Password Recovery Email settings page.
 *
 * Inline styles are used because mail clients strip <style>.
 */
$safeFrom = esc($fromEmail);
$safeTime = esc($sentAt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password recovery email test</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background:#0b1027;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:13px;letter-spacing:1.5px;text-transform:uppercase;color:#93c5fd;font-weight:bold;">Traffic System</div>
                            <h1 style="margin:8px 0 0;font-size:22px;line-height:1.3;color:#ffffff;">Password recovery email test</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <div style="margin:0 0 20px;padding:18px;text-align:center;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;">
                                <div style="font-size:32px;line-height:1;margin-bottom:8px;">&#9989;</div>
                                <div style="font-size:16px;font-weight:bold;color:#047857;">Password recovery email is working</div>
                            </div>

                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#334155;">
                                This test message was sent by the Traffic System password recovery email settings page.
                                If you can read it, password recovery codes can be delivered to users.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;font-size:14px;color:#334155;">
                                <tr>
                                    <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Sender</td>
                                    <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;text-align:right;font-weight:bold;"><?= $safeFrom ?></td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;color:#64748b;">Sent at</td>
                                    <td style="padding:8px 0;text-align:right;font-weight:bold;"><?= $safeTime ?></td>
                                </tr>
                            </table>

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
