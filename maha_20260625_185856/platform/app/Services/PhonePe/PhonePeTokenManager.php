<?php
namespace App\Services\PhonePe;

use App\Core\Logger;

class PhonePeTokenManager
{
    private PhonePeConfig $config;
    private string $cacheFile;

    public function __construct(PhonePeConfig $config)
    {
        $this->config = $config;
        $this->cacheFile = STORAGE_PATH . '/cache/phonepe_token.json';
    }

    /**
     * Get a valid access token, fetching a new one if cached is expired
     */
    public function getAccessToken(): string
    {
        $cached = $this->loadFromCache();
        if ($cached && isset($cached['access_token']) && isset($cached['expires_at'])) {
            // Buffer of 60 seconds
            if ($cached['expires_at'] > (time() + 60)) {
                return $cached['access_token'];
            }
        }

        return $this->fetchNewToken();
    }

    /**
     * Load token from JSON cache file
     */
    private function loadFromCache(): ?array
    {
        if (file_exists($this->cacheFile)) {
            $data = file_get_contents($this->cacheFile);
            if ($data) {
                return json_decode($data, true);
            }
        }
        return null;
    }

    /**
     * Save token details to JSON cache file
     */
    private function saveToCache(string $token, int $expiresIn): void
    {
        $dir = dirname($this->cacheFile);
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }

        $data = [
            'access_token' => $token,
            'expires_at' => time() + $expiresIn
        ];

        file_put_contents($this->cacheFile, json_encode($data));
    }

    /**
     * Request new token via oauth endpoint
     */
    private function fetchNewToken(): string
    {
        $url = $this->config->getTokenUrl();
        $clientId = $this->config->getClientId();
        $clientSecret = $this->config->getClientSecret();
        $version = $this->config->getClientVersion();

        $postFields = http_build_query([
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'client_version' => $version,
            'grant_type' => 'client_credentials'
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, !$this->config->isUAT());

        $startTime = microtime(true);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $duration = (int)((microtime(true) - $startTime) * 1000);
        curl_close($ch);

        // Log OAuth API call
        \App\Models\ApiLog::create([
            'direction' => 'outgoing',
            'service' => 'phonepe_oauth',
            'endpoint' => $url,
            'method' => 'POST',
            'request_headers' => json_encode(['Content-Type' => 'application/x-www-form-urlencoded']),
            'request_body' => 'client_id=' . $clientId . '&grant_type=client_credentials&client_version=' . $version,
            'response_code' => $httpCode,
            'response_body' => $response,
            'duration_ms' => $duration,
            'is_success' => $httpCode === 200,
            'error_message' => $error ?: null
        ]);

        if ($httpCode !== 200 || !$response) {
            Logger::log('error', "PhonePe OAuth token request failed. HTTP code: {$httpCode}. Error: {$error}");
            throw new \Exception("OAuth failure. HTTP code: {$httpCode}. Error: " . ($error ?: $response));
        }

        $data = json_decode($response, true);
        if (!isset($data['access_token'])) {
            Logger::log('error', "OAuth token not found in response: " . $response);
            throw new \Exception("Access token missing in response.");
        }

        // Standard token expiry defaults to 3600 seconds if not provided
        $expiresIn = (int)($data['expires_in'] ?? 3600);

        $this->saveToCache($data['access_token'], $expiresIn);

        return $data['access_token'];
    }
}
