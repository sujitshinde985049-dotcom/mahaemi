<?php
namespace App\Services\PhonePe;

use App\Core\App;
use App\Core\Logger;

/**
 * PhonePe Environment Configuration
 * Switches between UAT and Production automatically
 */
class PhonePeConfig
{
    private string $env;

    public function __construct()
    {
        $this->env = App::env('PHONEPE_ENV', 'uat');
    }

    public function isProduction(): bool
    {
        return $this->env === 'production';
    }

    public function isUAT(): bool
    {
        return $this->env === 'uat';
    }

    public function getBaseUrl(): string
    {
        return $this->isProduction()
            ? App::env('PHONEPE_PROD_BASE_URL')
            : App::env('PHONEPE_UAT_BASE_URL');
    }

    public function getTokenUrl(): string
    {
        return $this->isProduction()
            ? App::env('PHONEPE_PROD_TOKEN_URL')
            : App::env('PHONEPE_UAT_TOKEN_URL');
    }

    public function getClientId(): string
    {
        return trim(App::env('PHONEPE_CLIENT_ID', ''));
    }

    public function getClientVersion(): string
    {
        return trim(App::env('PHONEPE_CLIENT_VERSION', '1'));
    }

    public function getClientSecret(): string
    {
        return trim(App::env('PHONEPE_CLIENT_SECRET', ''));
    }

    public function getTestMID(): string
    {
        return trim(App::env('PHONEPE_TEST_MID', ''));
    }

    /**
     * Get the merchant ID to use in API calls
     * PhonePe requires the End Merchant MID for mandates in BOTH Production and UAT.
     */
    public function getMerchantId(?string $societyMerchantId = null): string
    {
        if ($this->isProduction() && !empty($societyMerchantId)) {
            return trim($societyMerchantId);
        }
        return $this->getTestMID();
    }

    public function getWebhookUsername(): string
    {
        return App::env('PHONEPE_WEBHOOK_USERNAME', '');
    }

    public function getWebhookPassword(): string
    {
        return App::env('PHONEPE_WEBHOOK_PASSWORD', '');
    }

    public function isAutoDebitEnabled(): bool
    {
        return App::env('PHONEPE_AUTO_DEBIT', 'false') === 'true';
    }
}

