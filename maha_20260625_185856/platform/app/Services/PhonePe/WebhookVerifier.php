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

        if ($expectedUser === '' || $expectedPass === '') {
            return false;
        }

        // Standard PHP basic auth variables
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

        return ($authUser === $expectedUser && $authPass === $expectedPass);
    }
}
