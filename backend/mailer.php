<?php
require_once __DIR__ . '/lib/PHPMailer/Exception.php';
require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailerException;

function getMailConfig(): array {
    static $config = null;
    if ($config === null) {
        $path = __DIR__ . '/mail_config.php';
        $config = file_exists($path) ? (array)(require $path) : [];
    }
    return $config;
}

function isSmtpConfigured(): bool {
    $cfg = getMailConfig();
    return !empty($cfg['host']) && !empty($cfg['username']) && !empty($cfg['password']);
}

function sendAcademyEmail(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody = ''): array {
    $cfg = getMailConfig();

    if (!isSmtpConfigured()) {
        return [
            'sent'       => false,
            'configured' => false,
            'error'      => 'SMTP credentials are not configured in backend/mail_config.php.',
        ];
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = (string)$cfg['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = (string)$cfg['username'];
        $mail->Password   = str_replace(' ', '', (string)$cfg['password']);
        $mail->Port       = (int)($cfg['port'] ?? 587);
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 15;

        $enc = strtolower((string)($cfg['encryption'] ?? 'tls'));
        if ($enc === 'ssl' || $enc === 'smtps') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $fromEmail = !empty($cfg['from_email']) ? (string)$cfg['from_email'] : (string)$cfg['username'];
        // Gmail requires From address to match authenticated account or verified alias
        if (stripos((string)$cfg['host'], 'gmail.com') !== false && !empty($cfg['username'])) {
            $fromEmail = (string)$cfg['username'];
        }
        $fromName = (string)($cfg['from_name'] ?? 'Kickstart');

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($toEmail, $toName !== '' ? $toName : $toEmail);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $textBody !== '' ? $textBody : strip_tags($htmlBody);

        $mail->send();
        return ['sent' => true, 'configured' => true, 'error' => ''];
    } catch (MailerException $e) {
        return [
            'sent'       => false,
            'configured' => true,
            'error'      => $mail->ErrorInfo ?: $e->getMessage(),
        ];
    } catch (Throwable $e) {
        return [
            'sent'       => false,
            'configured' => true,
            'error'      => $e->getMessage(),
        ];
    }
}

function sendPasswordResetEmail(string $toEmail, string $toName, string $resetUrl): array {
    $safeName = htmlspecialchars($toName !== '' ? $toName : 'Player', ENT_QUOTES, 'UTF-8');
    $safeUrl  = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

    $subject = 'Reset Your Kickstart Password';

    $htmlBody = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#12050b;font-family:'Segoe UI',Arial,sans-serif;color:#f5eef2;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;background:#12050b;">
    <tr>
      <td align="center">
        <table role="presentation" width="540" cellspacing="0" cellpadding="0" style="max-width:540px;width:100%;background:#1f0a14;border:1px solid rgba(243,178,51,0.35);border-radius:16px;overflow:hidden;">
          <tr>
            <td style="background:linear-gradient(135deg,#681333,#4a0d24);padding:24px 28px;border-bottom:2px solid #f3b233;">
              <div style="font-size:20px;font-weight:800;color:#ffffff;letter-spacing:0.4px;">
                Kickstart <span style="color:#f3b233;">Football Academy</span>
              </div>
              <div style="font-size:11px;font-weight:700;color:#2dd4bf;letter-spacing:1.4px;margin-top:4px;text-transform:uppercase;">
                LEARN / PRACTICE / IMPROVE
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <h2 style="margin:0 0 12px;font-size:20px;color:#ffffff;">Password Reset Request</h2>
              <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#e2d4dc;">
                Hi <strong>{$safeName}</strong>,
              </p>
              <p style="margin:0 0 22px;font-size:14px;line-height:1.6;color:#e2d4dc;">
                We received a request to reset the password for your Kickstart account. Click the button below to choose a new password:
              </p>
              <div style="text-align:center;margin:26px 0;">
                <a href="{$safeUrl}" style="display:inline-block;padding:13px 28px;background:linear-gradient(135deg,#f3b233,#d99416);color:#1a060e;font-weight:800;font-size:14px;text-decoration:none;border-radius:999px;">
                  Reset My Password
                </a>
              </div>
              <p style="margin:0 0 14px;font-size:12.5px;line-height:1.6;color:#b89fac;">
                This link will expire in <strong>15 minutes</strong> and can only be used once. If you did not request a password reset, you can safely ignore this email.
              </p>
              <p style="margin:0;font-size:11.5px;line-height:1.5;color:#8c7280;word-break:break-all;">
                If the button doesn't work, copy and paste this link:<br>
                <a href="{$safeUrl}" style="color:#f3b233;">{$safeUrl}</a>
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

    $textBody = "Hi {$toName},\n\n"
        . "We received a request to reset your Kickstart password.\n"
        . "Open the link below within 15 minutes to set a new password:\n\n"
        . "{$resetUrl}\n\n"
        . "If you did not request this, you can safely ignore this email.\n";

    return sendAcademyEmail($toEmail, $toName, $subject, $htmlBody, $textBody);
}
