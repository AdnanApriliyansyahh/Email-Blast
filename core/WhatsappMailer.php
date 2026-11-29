<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/SubscriberManager.php';
require_once __DIR__ . '/WaGatewayManager.php';

final class WhatsappMailer {
    public static function processSpintax(string $text): string {
        $pattern = '/\{([^{}]+)\}/';
        while (preg_match($pattern, $text)) {
            $text = (string)preg_replace_callback($pattern, static function (array $matches): string {
                $parts = explode('|', $matches[1]);
                return $parts[array_rand($parts)];
            }, $text);
        }
        return $text;
    }

    public static function renderMessage(string $template, array $subscriber): string {
        $name = !empty($subscriber['name']) ? trim((string)$subscriber['name']) : 'Pelanggan';
        $email = trim((string)($subscriber['email'] ?? ''));
        $phone = trim((string)($subscriber['phone'] ?? ''));
        $baseUrl = getBaseUrl();
        $token = $subscriber['unsubscribe_token'] ?? '';
        $unsubscribeUrl = "{$baseUrl}/unsubscribe.php?token={$token}";

        $replace = [
            '{{nama}}' => $name,
            '{{name}}' => $name,
            '{{phone}}' => $phone,
            '{{whatsapp}}' => $phone,
            '{{email}}' => $email,
            '{{unsubscribe_url}}' => $unsubscribeUrl
        ];

        $merged = str_replace(array_keys($replace), array_values($replace), $template);
        return self::processSpintax($merged);
    }

    public static function sendSingle(
        array $gateway,
        string $rawPhone,
        string $message,
        string $mediaType = 'none',
        ?string $mediaUrl = null
    ): array {
        $phone = SubscriberManager::normalizePhone($rawPhone);
        if (!$phone) {
            return ['success' => false, 'error' => 'Format nomor WhatsApp tidak valid: ' . $rawPhone];
        }

        if (!function_exists('curl_init')) {
            return ['success' => false, 'error' => 'Ekstensi PHP cURL tidak aktif di server ini.'];
        }

        $provider = strtolower(trim($gateway['provider'] ?? 'fonnte'));
        $mediaUrl = ($mediaType !== 'none' && !empty($mediaUrl)) ? trim($mediaUrl) : null;

        try {
            return match ($provider) {
                'fonnte' => self::sendViaFonnte($gateway, $phone, $message, $mediaUrl),
                'wablas' => self::sendViaWablas($gateway, $phone, $message, $mediaType, $mediaUrl),
                'waha'   => self::sendViaWaha($gateway, $phone, $message, $mediaType, $mediaUrl),
                'gowa'   => self::sendViaGowa($gateway, $phone, $message, $mediaType, $mediaUrl),
                'meta'   => self::sendViaMeta($gateway, $phone, $message, $mediaType, $mediaUrl),
                default  => self::sendViaCustom($gateway, $phone, $message, $mediaType, $mediaUrl),
            };
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Exception Gateway WA: ' . $e->getMessage()];
        }
    }

    private static function sendViaFonnte(array $gateway, string $phone, string $message, ?string $mediaUrl): array {
        $url = !empty($gateway['api_url']) ? trim($gateway['api_url']) : 'https://api.fonnte.com/send';
        $token = trim($gateway['api_token'] ?? '');

        $postFields = [
            'target' => $phone,
            'message' => $message,
            'countryCode' => '62'
        ];
        if (!empty($mediaUrl)) {
            $postFields['url'] = $mediaUrl;
        }

        $headers = [
            'Authorization: ' . $token
        ];

        $res = self::httpRequest($url, $headers, $postFields, false);
        if (!$res['ok']) {
            return ['success' => false, 'error' => $res['error']];
        }

        $json = json_decode($res['body'], true);
        if (is_array($json)) {
            if (isset($json['status']) && $json['status'] === false) {
                $reason = $json['reason'] ?? ($json['message'] ?? 'Fonnte menolak pengiriman.');
                return ['success' => false, 'error' => 'Fonnte: ' . (is_string($reason) ? $reason : json_encode($reason))];
            }
            return ['success' => true, 'error' => null];
        }

        return ['success' => true, 'error' => null];
    }

    private static function sendViaWablas(array $gateway, string $phone, string $message, string $mediaType, ?string $mediaUrl): array {
        $baseUrl = !empty($gateway['api_url']) ? rtrim(trim($gateway['api_url']), '/') : 'https://pati.wablas.com/api/send-message';
        $token = trim($gateway['api_token'] ?? '');
        $secret = trim($gateway['extra_config'] ?? '');
        $authHeader = $secret !== '' && !str_contains($token, '.') ? "{$token}.{$secret}" : $token;

        $postFields = [
            'phone' => $phone,
            'message' => $message
        ];

        $targetUrl = $baseUrl;
        if (!empty($mediaUrl)) {
            if ($mediaType === 'image') {
                if (str_ends_with($targetUrl, '/send-message')) {
                    $targetUrl = substr($targetUrl, 0, -13) . '/send-image';
                }
                $postFields['image'] = $mediaUrl;
                $postFields['caption'] = $message;
            } elseif ($mediaType === 'document') {
                if (str_ends_with($targetUrl, '/send-message')) {
                    $targetUrl = substr($targetUrl, 0, -13) . '/send-document';
                }
                $postFields['document'] = $mediaUrl;
            }
        }

        $headers = [
            'Authorization: ' . $authHeader
        ];

        $res = self::httpRequest($targetUrl, $headers, $postFields, false);
        if (!$res['ok']) {
            return ['success' => false, 'error' => $res['error']];
        }

        $json = json_decode($res['body'], true);
        if (is_array($json) && isset($json['status']) && $json['status'] === false) {
            return ['success' => false, 'error' => 'Wablas: ' . ($json['message'] ?? 'Pengiriman gagal')];
        }

        return ['success' => true, 'error' => null];
    }

    private static function sendViaWaha(array $gateway, string $phone, string $message, string $mediaType, ?string $mediaUrl): array {
        $rawUrl = rtrim(trim($gateway['api_url']), '/');
        $session = !empty($gateway['sender_number']) ? trim($gateway['sender_number']) : 'default';
        $chatId = str_contains($phone, '@') ? $phone : ($phone . '@c.us');
        $token = trim($gateway['api_token'] ?? '');

        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($token !== '') {
            $headers[] = 'X-Api-Key: ' . $token;
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $baseUrl = preg_replace('#/api/(sendText|sendImage|sendFile)$#i', '', $rawUrl);

        if (!empty($mediaUrl) && $mediaType === 'image') {
            $endpoint = $baseUrl . '/api/sendImage';
            $payload = [
                'session' => $session,
                'chatId' => $chatId,
                'file' => ['url' => $mediaUrl],
                'caption' => $message
            ];
        } elseif (!empty($mediaUrl) && $mediaType === 'document') {
            $endpoint = $baseUrl . '/api/sendFile';
            $payload = [
                'session' => $session,
                'chatId' => $chatId,
                'file' => ['url' => $mediaUrl],
                'caption' => $message
            ];
        } else {
            $endpoint = $baseUrl . '/api/sendText';
            $payload = [
                'session' => $session,
                'chatId' => $chatId,
                'text' => $message
            ];
        }

        $res = self::httpRequest($endpoint, $headers, $payload, true);
        if (!$res['ok']) {
            return ['success' => false, 'error' => 'WAHA: ' . $res['error']];
        }
        return ['success' => true, 'error' => null];
    }

    private static function sendViaGowa(array $gateway, string $phone, string $message, string $mediaType, ?string $mediaUrl): array {
        $rawUrl = rtrim(trim($gateway['api_url']), '/');
        $baseUrl = preg_replace('#/send/(message|image|file)$#i', '', $rawUrl);
        $token = trim($gateway['api_token'] ?? '');

        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($token !== '') {
            if (str_contains($token, ':')) {
                $headers[] = 'Authorization: Basic ' . base64_encode($token);
            } else {
                $headers[] = 'Authorization: Bearer ' . $token;
            }
        }

        $payload = [
            'phone' => $phone . '@s.whatsapp.net',
            'message' => $message
        ];

        $endpoint = $baseUrl . '/send/message';
        if (!empty($mediaUrl)) {
            $payload['caption'] = $message;
            if ($mediaType === 'image') {
                $endpoint = $baseUrl . '/send/image';
                $payload['image_url'] = $mediaUrl;
            } elseif ($mediaType === 'document') {
                $endpoint = $baseUrl . '/send/file';
                $payload['file_url'] = $mediaUrl;
            }
        }

        $res = self::httpRequest($endpoint, $headers, $payload, true);
        if (!$res['ok']) {
            return ['success' => false, 'error' => 'Go-WA: ' . $res['error']];
        }
        return ['success' => true, 'error' => null];
    }

    private static function sendViaMeta(array $gateway, string $phone, string $message, string $mediaType, ?string $mediaUrl): array {
        $phoneId = trim($gateway['sender_number'] ?? '');
        $rawUrl = trim($gateway['api_url'] ?? '');

        if ($rawUrl === '' || $rawUrl === 'https://graph.facebook.com') {
            if ($phoneId === '') {
                return ['success' => false, 'error' => 'Meta Cloud API memerlukan Phone Number ID pada kolom Nomor / ID Pengirim.'];
            }
            $endpoint = "https://graph.facebook.com/v20.0/{$phoneId}/messages";
        } else {
            $endpoint = str_replace('{{phone_number_id}}', $phoneId, $rawUrl);
        }

        $token = trim($gateway['api_token'] ?? '');
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token
        ];

        if (!empty($mediaUrl) && $mediaType === 'image') {
            $payload = [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $phone,
                'type' => 'image',
                'image' => [
                    'link' => $mediaUrl,
                    'caption' => $message
                ]
            ];
        } elseif (!empty($mediaUrl) && $mediaType === 'document') {
            $payload = [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $phone,
                'type' => 'document',
                'document' => [
                    'link' => $mediaUrl,
                    'caption' => $message
                ]
            ];
        } else {
            $payload = [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $phone,
                'type' => 'text',
                'text' => [
                    'preview_url' => true,
                    'body' => $message
                ]
            ];
        }

        $res = self::httpRequest($endpoint, $headers, $payload, true);
        if (!$res['ok']) {
            return ['success' => false, 'error' => 'Meta API: ' . $res['error']];
        }
        return ['success' => true, 'error' => null];
    }

    private static function sendViaCustom(array $gateway, string $phone, string $message, string $mediaType, ?string $mediaUrl): array {
        $endpoint = trim($gateway['api_url']);
        $token = trim($gateway['api_token'] ?? '');
        $sender = trim($gateway['sender_number'] ?? '');
        $template = trim($gateway['extra_config'] ?? '');

        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
            $headers[] = 'X-Api-Key: ' . $token;
        }

        if ($template !== '' && str_starts_with($template, '{')) {
            $renderedJson = str_replace(
                ['{{phone}}', '{{message}}', '{{media_url}}', '{{media_type}}', '{{sender}}', '{{token}}'],
                [
                    addslashes($phone),
                    addslashes($message),
                    addslashes((string)$mediaUrl),
                    addslashes($mediaType),
                    addslashes($sender),
                    addslashes($token)
                ],
                $template
            );
            $decoded = json_decode($renderedJson, true);
            $payload = is_array($decoded) ? $decoded : [
                'phone' => $phone,
                'target' => $phone,
                'message' => $message,
                'text' => $message,
                'media_url' => $mediaUrl,
                'sender' => $sender
            ];
        } else {
            $payload = [
                'phone' => $phone,
                'target' => $phone,
                'number' => $phone,
                'message' => $message,
                'text' => $message,
                'media_type' => $mediaType,
                'media_url' => $mediaUrl,
                'url' => $mediaUrl,
                'sender' => $sender
            ];
        }

        $res = self::httpRequest($endpoint, $headers, $payload, true);
        if (!$res['ok']) {
            return ['success' => false, 'error' => 'Custom Gateway: ' . $res['error']];
        }
        return ['success' => true, 'error' => null];
    }

    private static function httpRequest(string $url, array $headers, array $payload, bool $asJson): array {
        $ch = curl_init();
        $postData = $asJson ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : http_build_query($payload);

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ]);

        $responseBody = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($responseBody === false) {
            return ['ok' => false, 'http_code' => $httpCode, 'body' => '', 'error' => 'cURL Error: ' . $curlErr];
        }

        if ($httpCode >= 400 || $httpCode === 0) {
            $shortBody = mb_substr(trim((string)$responseBody), 0, 220);
            return [
                'ok' => false,
                'http_code' => $httpCode,
                'body' => (string)$responseBody,
                'error' => "HTTP {$httpCode}" . ($shortBody !== '' ? " - {$shortBody}" : '')
            ];
        }

        return [
            'ok' => true,
            'http_code' => $httpCode,
            'body' => (string)$responseBody,
            'error' => null
        ];
    }

    public static function sendItemWithRotation(array $queueItem): array {
        $failedGatewayIds = [];
        $renderedMessage = self::renderMessage($queueItem['message_text'], [
            'name' => $queueItem['name'] ?? '',
            'phone' => $queueItem['phone'] ?? '',
            'email' => $queueItem['email'] ?? '',
            'unsubscribe_token' => $queueItem['unsubscribe_token'] ?? ''
        ]);

        $mediaType = $queueItem['media_type'] ?? 'none';
        $mediaUrl = !empty($queueItem['media_url']) ? $queueItem['media_url'] : null;

        while (true) {
            $gateway = WaGatewayManager::getAvailableGateway($failedGatewayIds);
            if (!$gateway) {
                return [
                    'success' => false,
                    'error' => 'Semua Gateway WhatsApp aktif telah mencapai kuota harian atau gagal.',
                    'gateway_id' => null,
                    'gateway_exhausted' => true
                ];
            }

            $result = self::sendSingle(
                $gateway,
                (string)$queueItem['phone'],
                $renderedMessage,
                $mediaType,
                $mediaUrl
            );

            if ($result['success']) {
                WaGatewayManager::recordSuccess((int)$gateway['id']);
                return [
                    'success' => true,
                    'error' => null,
                    'gateway_id' => (int)$gateway['id'],
                    'gateway_title' => $gateway['title']
                ];
            } else {
                WaGatewayManager::recordFailure((int)$gateway['id'], (string)$result['error']);
                $failedGatewayIds[] = (int)$gateway['id'];
            }
        }
    }
}
