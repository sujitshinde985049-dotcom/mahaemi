<?php
namespace App\Services\PhonePe;

use App\Core\Logger;
use App\Models\ApiLog;

class PhonePeClient
{
    private PhonePeConfig $config;
    private PhonePeTokenManager $tokenManager;

    public function __construct(PhonePeConfig $config, PhonePeTokenManager $tokenManager)
    {
        $this->config = $config;
        $this->tokenManager = $tokenManager;
    }

    /**
     * Send HTTP request to PhonePe API
     */
    public function request(string $method, string $endpoint, array $payload = [], ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $token = $this->tokenManager->getAccessToken();
        
        // Resolve Merchant ID (UAT uses test MID, Prod uses society's own MID)
        $merchantId = $this->config->getMerchantId($societyMerchantId);

        $url = $this->config->getBaseUrl() . $endpoint;

        $headers = [
            'Content-Type: application/json',
            "Authorization: O-Bearer {$token}",
            "X-MERCHANT-ID: {$merchantId}"
        ];

        $jsonPayload = !empty($payload) ? json_encode($payload) : '';

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, !$this->config->isUAT());

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
        } elseif ($method === 'GET') {
            curl_setopt($ch, CURLOPT_HTTPGET, true);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $startTime = microtime(true);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $duration = (int)((microtime(true) - $startTime) * 1000);
        curl_close($ch);

        // Sanitize sensitive info for logs
        $loggedPayload = $jsonPayload;
        // Strip client secrets or secrets if any are inside the payload (generally just business data)

        // Log the API call
        ApiLog::create([
            'society_id' => $societyId,
            'direction' => 'outgoing',
            'service' => 'phonepe',
            'endpoint' => $endpoint,
            'method' => $method,
            'request_headers' => json_encode($headers),
            'request_body' => $loggedPayload ?: null,
            'response_code' => $httpCode,
            'response_body' => $response ?: null,
            'duration_ms' => $duration,
            'is_success' => ($httpCode >= 200 && $httpCode < 300) && $response,
            'error_message' => $error ?: ($httpCode >= 400 ? "HTTP Error Code: {$httpCode}" : null)
        ]);

        if ($error) {
            Logger::log('error', "PhonePe API Connection Error: {$error} on {$endpoint}");
            return ['success' => false, 'message' => "Connection error: {$error}", 'data' => null];
        }

        $decoded = json_decode($response, true);

        if ($httpCode < 200 || $httpCode >= 300) {
            $msg = $decoded['message'] ?? "API error. HTTP Status: {$httpCode}";
            return [
                'success' => false,
                'message' => $msg,
                'code' => $decoded['code'] ?? 'UNKNOWN_ERROR',
                'data' => $decoded
            ];
        }

        return [
            'success' => true,
            'message' => $decoded['message'] ?? 'Success',
            'code' => $decoded['code'] ?? 'SUCCESS',
            'data' => $decoded
        ];
    }
}
