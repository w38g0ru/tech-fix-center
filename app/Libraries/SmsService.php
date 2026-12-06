<?php

namespace App\Libraries;

class SmsService
{
    protected string $from = '31001';
    protected string $apiUrl = 'https://sms.aakashsms.com/sms/v3/send';

    public function send($to, string $message): array
    {
        $authToken = (string) env('SMS_AUTH_TOKEN', '');
        if ($authToken === '') {
            return [
                'status' => false,
                'message' => 'SMS delivery is not configured.',
                'code' => 'SMS_NOT_CONFIGURED',
            ];
        }

        $to = is_array($to) ? implode(',', $to) : $to;

        $payload = http_build_query([
            'auth_token' => $authToken,
            'from'       => $this->from,
            'to'         => $to,
            'text'       => $message,
        ]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $this->apiUrl,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'SmsService/1.0'
        ]);

        $rawResponse = curl_exec($ch);
        $httpCode    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errorNumber = curl_errno($ch);
        curl_close($ch);

        $logFile = WRITEPATH . 'logs/sms_errors.log';

        if ($errorNumber || $httpCode !== 200) {
            $this->logError($logFile, 'Network/HTTP error', "HTTP status {$httpCode}, cURL error {$errorNumber}");
            return [
                'status'  => false,
                'message' => 'SMS not sent',
                'code'    => 'HTTP_ERROR'
            ];
        }

        $decoded = json_decode($rawResponse, true);

        // Check if JSON decoding failed
        if (!is_array($decoded)) {
            $this->logError($logFile, 'JSON decode error', 'Provider response was not valid JSON');
            return [
                'status'  => false,
                'message' => 'Invalid SMS API response format',
                'code'    => 'JSON_DECODE_ERROR'
            ];
        }

        // AakashSMS API returns: {"error": false, "message": "...", "data": {...}}
        // Success condition: error = false
        if (($decoded['error'] ?? true) !== false) {
            $errorMessage = 'The SMS provider rejected the message.';
            $this->logError($logFile, 'SMS API error', $errorMessage);
            return [
                'status'  => false,
                'message' => $errorMessage,
                'code'    => 'SMS_API_ERROR'
            ];
        }

        // SMS sent successfully
        $successMessage = $decoded['message'] ?? 'SMS sent successfully';
        log_message('info', 'SMS API Success: ' . $successMessage);

        return [
            'status'  => true,
            'message' => $successMessage,
            'code'    => 2000,
            'data'    => $decoded['data'] ?? null
        ];
    }

    protected function logError(string $file, string $type, string $data): void
    {
        $log = '[' . date('Y-m-d H:i:s') . "] $type: $data" . PHP_EOL;
        file_put_contents($file, $log, FILE_APPEND);
    }
}
