<?php

namespace App\Libraries;

class SMSGatewayHub
{
    private string $apiUrl = 'https://www.smsgatewayhub.com/api/mt/SendSMS';

    public function sendOtp(string $mobile, string $otp): array
    {
        $apiKey = trim((string) env('SMSGATEWAYHUB_API_KEY'));
        $senderId = trim((string) env('SMSGATEWAYHUB_SENDER_ID'));
        $entityId = trim((string) env('SMSGATEWAYHUB_ENTITY_ID'));
        $templateId = trim((string) env('SMSGATEWAYHUB_TEMPLATE_ID'));
        $route = trim((string) env('SMSGATEWAYHUB_ROUTE', '1'));
        $channel = trim((string) env('SMSGATEWAYHUB_CHANNEL', 'OTP'));

        if (
            $apiKey === '' ||
            $senderId === '' ||
            $entityId === '' ||
            $templateId === ''
        ) {
            return [
                'success' => false,
                'message' => 'SMSGatewayHub configuration is incomplete.'
            ];
        }

        // Accept a 10-digit Indian mobile number.
        $mobile = preg_replace('/\D/', '', $mobile);

        if (strlen($mobile) === 10) {
            $mobile = '91' . $mobile;
        }

        if (!preg_match('/^91[6-9]\d{9}$/', $mobile)) {
            return [
                'success' => false,
                'message' => 'Invalid Indian mobile number.'
            ];
        }

        if (!preg_match('/^\d{6}$/', $otp)) {
            return [
                'success' => false,
                'message' => 'Invalid OTP format.'
            ];
        }

        // This text must match your approved DLT template.
        $message = "Your Ajobmart verification OTP is {$otp}. It is valid for 10 minutes. Do not share this OTP with anyone. Visit https://ajobmart.com - Ajobmart";

        $params = [
            'APIKey'       => $apiKey,
            'senderid'     => $senderId,
            'channel'      => $channel,
            'DCS'          => '0',
            'flashsms'     => '0',
            'number'       => $mobile,
            'text'         => $message,
            'route'        => $route,
            'EntityId'     => $entityId,
            'dlttemplateid'=> $templateId,
        ];

        $ch = curl_init($this->apiUrl);

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/x-www-form-urlencoded'
            ],
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($response === false) {
            log_message('error', 'SMSGatewayHub cURL error: ' . $curlError);

            return [
                'success' => false,
                'message' => 'Unable to connect to SMS gateway.'
            ];
        }

        $result = json_decode($response, true);

        if (!is_array($result)) {
            log_message('error', 'Invalid SMSGatewayHub response. HTTP: ' . $httpCode);

            return [
                'success' => false,
                'message' => 'Invalid response from SMS gateway.'
            ];
        }

        if ((string) ($result['ErrorCode'] ?? '') === '000') {
            return [
                'success' => true,
                'job_id' => $result['JobId'] ?? null,
                'message' => 'OTP request accepted by SMS gateway.'
            ];
        }

        log_message(
            'error',
            'SMSGatewayHub error: ' .
            ($result['ErrorCode'] ?? 'Unknown') . ' - ' .
            ($result['ErrorMessage'] ?? 'No error message')
        );

        return [
            'success' => false,
            'message' => $result['ErrorMessage'] ?? 'OTP sending failed.',
            'error_code' => $result['ErrorCode'] ?? null
        ];
    }
}
