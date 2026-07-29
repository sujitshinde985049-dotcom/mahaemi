<?php
namespace App\Services\PhonePe;

class WebhookVerifier
{
    /**
     * Validate PhonePe webhook request headers
     */
    public function validate(array $headers, string $rawBody): bool
    {
        $expectedUser = env('PHONEPE_WEBHOOK_USERNAME', '');
        $expectedPass = env('PHONEPE_WEBHOOK_PASSWORD', '');

        // 1. Try Basic Authentication first
        $authUser = $_SERVER['PHP_AUTH_USER'] ?? null;
        $authPass = $_SERVER['PHP_AUTH_PW'] ?? null;

        // CGI fallback to parse Authorization header
        if (!$authUser) {
            $authHeader = '';
            foreach ($headers as $key => $val) {
                if (strtolower($key) === 'authorization') {
                    $authHeader = $val;
                    break;
                }
            }
            if (preg_match('/Basic\s+(.*)$/i', $authHeader, $matches)) {
                $parts = explode(':', base64_decode($matches[1]), 2);
                if (count($parts) === 2) {
                    $authUser = $parts[0];
                    $authPass = $parts[1];
                }
            }
        }

        if ($expectedUser !== '' && $expectedPass !== '') {
            if ($authUser === $expectedUser && $authPass === $expectedPass) {
                return true;
            }
        }

        // 2. Try X-VERIFY checksum signature validation as fallback
        $xVerify = '';
        foreach ($headers as $key => $val) {
            if (strtolower($key) === 'x-verify') {
                $xVerify = $val;
                break;
            }
        }

        $saltKey = env('PHONEPE_SALT_KEY', env('PHONEPE_CLIENT_SECRET', ''));

        if ($xVerify !== '' && $saltKey !== '') {
            $parts = explode('###', $xVerify);
            $receivedHash = $parts[0] ?? '';
            
            // Standard check: SHA256(rawBody + saltKey)
            $expectedHash = hash('sha256', $rawBody . $saltKey);
            if (hash_equals($receivedHash, $expectedHash)) {
                return true;
            }

            // Encoded response check: SHA256(response_field + saltKey)
            $data = json_decode($rawBody, true);
            if ($data && isset($data['response']) && is_string($data['response'])) {
                $expectedHash2 = hash('sha256', $data['response'] . $saltKey);
                if (hash_equals($receivedHash, $expectedHash2)) {
                    return true;
                }
            }
        }

        // If both checks failed
        return false;
    }
}
