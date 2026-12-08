<?php
/**
 * Iranian SMS Service for LeydiLand (لیدیلند)
 * Supports:
 * - Sandbox Mode (active by default when no API key is set; logs to sms_logs & returns preview OTP in local/test mode)
 * - Kavenegar (کاوه نگار)
 * - Melipayamak (ملی پیامک)
 * - FarazSMS / IPPanel (فراز اس ام اس)
 * Uses PHP stream_context_create (works with or without php_curl).
 */

class SmsService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function getProvider(): string
    {
        return $this->db->getSetting('sms_provider', 'sandbox');
    }

    public function sendOtp(string $mobile, string $code): array
    {
        $message = "لیدی‌لند (LeydiLand_866)\nکد تایید ورود شما: {$code}\nاعتبار کد: ۲ دقیقه";
        $provider = $this->getProvider();
        $apiKey = trim($this->db->getSetting('sms_api_key', ''));
        $patternCode = trim($this->db->getSetting('sms_otp_pattern', ''));

        if ($provider === 'sandbox' || $apiKey === '') {
            $this->logSms($mobile, 'otp', $message, 'sandbox', 'simulated', 'Sandbox mode active');
            return [
                'ok' => true,
                'sandbox' => true,
                'demo_code' => $code,
                'message' => 'کد تایید ارسال شد (حالت تست پیامک)',
            ];
        }

        if ($provider === 'kavenegar') {
            $res = $patternCode !== ''
                ? $this->httpGet("https://api.kavenegar.com/v1/" . urlencode($apiKey) . "/verify/lookup.json?" . http_build_query([
                    'receptor' => $mobile,
                    'token' => $code,
                    'template' => $patternCode,
                ]))
                : $this->httpGet("https://api.kavenegar.com/v1/" . urlencode($apiKey) . "/sms/send.json?" . http_build_query([
                    'receptor' => $mobile,
                    'sender' => $this->db->getSetting('sms_sender', ''),
                    'message' => $message,
                ]));
            $this->logSms($mobile, 'otp', $message, 'kavenegar', $res['ok'] ? 'sent' : 'failed', $res['body']);
            return ['ok' => $res['ok'], 'sandbox' => false, 'message' => $res['ok'] ? 'کد تایید پیامک شد' : 'خطا در ارسال پیامک'];
        }

        if ($provider === 'melipayamak') {
            $res = $this->httpPostJson('https://console.melipayamak.com/api/send/simple/' . urlencode($apiKey), [
                'from' => $this->db->getSetting('sms_sender', ''),
                'to' => $mobile,
                'text' => $message,
            ]);
            $this->logSms($mobile, 'otp', $message, 'melipayamak', $res['ok'] ? 'sent' : 'failed', $res['body']);
            return ['ok' => $res['ok'], 'sandbox' => false, 'message' => $res['ok'] ? 'کد تایید پیامک شد' : 'خطا در ارسال پیامک'];
        }

        if ($provider === 'farazsms') {
            $res = $this->httpPostJson('https://api2.ippanel.com/api/v1/sms/send/webservice/single', [
                'recipient' => [$mobile],
                'sender' => $this->db->getSetting('sms_sender', ''),
                'message' => $message,
            ], ['apikey: ' . $apiKey]);
            $this->logSms($mobile, 'otp', $message, 'farazsms', $res['ok'] ? 'sent' : 'failed', $res['body']);
            return ['ok' => $res['ok'], 'sandbox' => false, 'message' => $res['ok'] ? 'کد تایید پیامک شد' : 'خطا در ارسال پیامک'];
        }

        $this->logSms($mobile, 'otp', $message, $provider, 'simulated', 'Fallback');
        return ['ok' => true, 'sandbox' => true, 'demo_code' => $code, 'message' => 'کد تایید ارسال شد'];
    }

    public function sendAdminAlert(string $purpose, string $message): bool
    {
        $rawAdmins = $this->db->getSetting('admin_alert_mobiles', DEFAULT_ADMIN_MOBILE);
        $mobiles = array_filter(array_map('normalizeMobile', preg_split('/[\s,،]+/', $rawAdmins) ?: []));
        if (!$mobiles) {
            $mobiles = [DEFAULT_ADMIN_MOBILE];
        }

        $provider = $this->getProvider();
        $apiKey = trim($this->db->getSetting('sms_api_key', ''));
        $anySuccess = false;

        foreach ($mobiles as $mobile) {
            if (!isValidIranMobile($mobile)) continue;

            if ($provider === 'sandbox' || $apiKey === '') {
                $this->logSms($mobile, $purpose, $message, 'sandbox', 'simulated', 'Admin alert logged in sandbox');
                $anySuccess = true;
                continue;
            }

            if ($provider === 'kavenegar') {
                $res = $this->httpGet("https://api.kavenegar.com/v1/" . urlencode($apiKey) . "/sms/send.json?" . http_build_query([
                    'receptor' => $mobile,
                    'sender' => $this->db->getSetting('sms_sender', ''),
                    'message' => $message,
                ]));
                $this->logSms($mobile, $purpose, $message, 'kavenegar', $res['ok'] ? 'sent' : 'failed', $res['body']);
                $anySuccess = $anySuccess || $res['ok'];
            } elseif ($provider === 'melipayamak') {
                $res = $this->httpPostJson('https://console.melipayamak.com/api/send/simple/' . urlencode($apiKey), [
                    'from' => $this->db->getSetting('sms_sender', ''),
                    'to' => $mobile,
                    'text' => $message,
                ]);
                $this->logSms($mobile, $purpose, $message, 'melipayamak', $res['ok'] ? 'sent' : 'failed', $res['body']);
                $anySuccess = $anySuccess || $res['ok'];
            } elseif ($provider === 'farazsms') {
                $res = $this->httpPostJson('https://api2.ippanel.com/api/v1/sms/send/webservice/single', [
                    'recipient' => [$mobile],
                    'sender' => $this->db->getSetting('sms_sender', ''),
                    'message' => $message,
                ], ['apikey: ' . $apiKey]);
                $this->logSms($mobile, $purpose, $message, 'farazsms', $res['ok'] ? 'sent' : 'failed', $res['body']);
                $anySuccess = $anySuccess || $res['ok'];
            }
        }
        return $anySuccess;
    }

    public function sendCustomerOrderSms(string $mobile, string $orderCode, int $totalAmount): void
    {
        $msg = "لیدی‌لند | سفارش {$orderCode} به مبلغ " . number_format($totalAmount) . " تومان ثبت شد. ارسال ظرف ۲ تا ۴ روز کاری انجام می‌شود.";
        $provider = $this->getProvider();
        $apiKey = trim($this->db->getSetting('sms_api_key', ''));
        if ($provider === 'sandbox' || $apiKey === '') {
            $this->logSms($mobile, 'customer_order', $msg, 'sandbox', 'simulated', 'Sandbox customer confirmation');
            return;
        }
        if ($provider === 'kavenegar') {
            $res = $this->httpGet("https://api.kavenegar.com/v1/" . urlencode($apiKey) . "/sms/send.json?" . http_build_query([
                'receptor' => $mobile,
                'sender' => $this->db->getSetting('sms_sender', ''),
                'message' => $msg,
            ]));
            $this->logSms($mobile, 'customer_order', $msg, 'kavenegar', $res['ok'] ? 'sent' : 'failed', $res['body']);
        }
    }

    private function logSms(string $recipient, string $purpose, string $message, string $provider, string $status, string $response): void
    {
        $this->db->insert('sms_logs', [
            'recipient' => $recipient,
            'purpose' => $purpose,
            'message' => $message,
            'provider' => $provider,
            'status' => $status,
            'provider_response' => mb_substr($response, 0, 500, 'UTF-8'),
        ]);
    }

    private function httpGet(string $url): array
    {
        $ctx = stream_context_create([
            'http' => ['method' => 'GET', 'timeout' => 8, 'ignore_errors' => true],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        return ['ok' => $body !== false, 'body' => $body !== false ? $body : 'Connection error'];
    }

    private function httpPostJson(string $url, array $payload, array $extraHeaders = []): array
    {
        $headers = array_merge(['Content-Type: application/json', 'Accept: application/json'], $extraHeaders);
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'timeout' => 8,
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        return ['ok' => $body !== false, 'body' => $body !== false ? $body : 'Connection error'];
    }
}
