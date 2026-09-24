<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/PHPMailer/Exception.php';
require_once __DIR__ . '/lib/PHPMailer/SMTP.php';
require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/SmtpManager.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

final class Mailer {
    public static function renderBody(string $template, array $subscriber): string {
        $name = !empty($subscriber['name']) ? htmlspecialchars($subscriber['name'], ENT_QUOTES, 'UTF-8') : 'Pelanggan';
        $email = htmlspecialchars($subscriber['email'] ?? '', ENT_QUOTES, 'UTF-8');
        $baseUrl = getBaseUrl();
        $token = $subscriber['unsubscribe_token'] ?? '';
        $unsubscribeUrl = "{$baseUrl}/unsubscribe.php?token={$token}";

        $replace = [
            '{{nama}}' => $name,
            '{{name}}' => $name,
            '{{email}}' => $email,
            '{{unsubscribe_url}}' => $unsubscribeUrl
        ];

        return str_replace(array_keys($replace), array_values($replace), $template);
    }

    public static function sendSingle(array $smtpConfig, string $toEmail, string $toName, string $subject, string $htmlBody): array {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $smtpConfig['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $smtpConfig['username'];
            $mail->Password = $smtpConfig['password'];
            $mail->Port = (int)$smtpConfig['port'];
            $mail->Timeout = 15;
            $mail->CharSet = 'UTF-8';

            $enc = strtolower($smtpConfig['encryption'] ?? 'tls');
            if ($enc === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($enc === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }

            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ];

            $mail->setFrom($smtpConfig['from_email'], $smtpConfig['from_name']);
            if (!empty($smtpConfig['reply_to'])) {
                $mail->addReplyTo($smtpConfig['reply_to']);
            }

            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = strip_tags($htmlBody);

            $mail->send();
            return ['success' => true, 'error' => null];
        } catch (PHPMailerException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public static function testConnection(array $smtpConfig): array {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $smtpConfig['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $smtpConfig['username'];
            $mail->Password = $smtpConfig['password'];
            $mail->Port = (int)$smtpConfig['port'];
            $mail->Timeout = 10;

            $enc = strtolower($smtpConfig['encryption'] ?? 'tls');
            if ($enc === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($enc === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }

            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ];

            if ($mail->smtpConnect()) {
                $mail->smtpClose();
                return ['success' => true, 'message' => 'Handshake & Autentikasi SMTP Berhasil!'];
            }

            $err = $mail->ErrorInfo ?: 'Gagal terhubung ke host SMTP.';
            return ['success' => false, 'message' => 'Koneksi gagal: ' . $err];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Koneksi gagal: ' . $e->getMessage()];
        }
    }

    public static function sendItemWithRotation(array $queueItem): array {
        $failedSmtpIds = [];
        $renderedBody = self::renderBody($queueItem['body_html'], [
            'name' => $queueItem['name'],
            'email' => $queueItem['email'],
            'unsubscribe_token' => $queueItem['unsubscribe_token']
        ]);

        $renderedSubject = self::renderBody($queueItem['subject'], [
            'name' => $queueItem['name'],
            'email' => $queueItem['email'],
            'unsubscribe_token' => $queueItem['unsubscribe_token']
        ]);

        while (true) {
            $smtp = SmtpManager::getAvailableSmtp($failedSmtpIds);
            if (!$smtp) {
                return [
                    'success' => false,
                    'error' => 'Semua server SMTP aktif penuh atau gagal koneksi.',
                    'smtp_id' => null,
                    'smtp_exhausted' => true
                ];
            }

            $result = self::sendSingle(
                $smtp,
                $queueItem['email'],
                $queueItem['name'] ?? '',
                $renderedSubject,
                $renderedBody
            );

            if ($result['success']) {
                SmtpManager::recordSuccess((int)$smtp['id']);
                return [
                    'success' => true,
                    'error' => null,
                    'smtp_id' => (int)$smtp['id'],
                    'smtp_title' => $smtp['title']
                ];
            } else {
                // Auto-failover: Catat error dan coba SMTP lain
                SmtpManager::recordFailure((int)$smtp['id'], (string)$result['error']);
                $failedSmtpIds[] = (int)$smtp['id'];
            }
        }
    }
}
