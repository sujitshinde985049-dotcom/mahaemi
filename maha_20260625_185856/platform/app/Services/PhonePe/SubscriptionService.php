<?php
namespace App\Services\PhonePe;

use App\Core\Logger;

class SubscriptionService
{
    private PhonePeClient $client;
    private PhonePeConfig $config;

    public function __construct(PhonePeClient $client, PhonePeConfig $config)
    {
        $this->client = $client;
        $this->config = $config;
    }

    /**
     * Create subscription mandate via PhonePe API
     */
    public function create(array $params, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = '/v3/recurring/subscription/create';

        // Convert expiry date (Y-m-d) to milliseconds timestamp
        $expiryTimeMs = strtotime($params['valid_upto']) * 1000;

        // Convert max amount in rupees to paise
        $amountPaise = (int)round((float)$params['max_amount'] * 100);

        // Redirect URL is redirect URL back to our platform
        $redirectUrl = \App\Core\App::env('APP_URL') . '/webhook/phonepe/redirect';

        $merchantId = $this->config->getMerchantId($societyMerchantId);

        $payload = [
            'merchantId'             => $merchantId,
            'merchantSubscriptionId' => $params['merchant_subscription_id'],
            'merchantUserId'         => $params['merchant_user_id'],
            'authWorkflowType'       => 'PENNY_DROP',
            'amountType'             => ($params['subscription_type'] ?? 'FIXED') === 'VARIABLE' ? 'MAX' : 'FIXED',
            'amount'                 => $amountPaise,
            'frequency'              => strtoupper($params['frequency']),
            'recurringCount'         => (int)$params['recurring_count'],
            'mobileNumber'           => $params['borrower_mobile'],
            'redirectUrl'            => $redirectUrl,
            'redirectMode'           => 'REDIRECT',
            'subscriptionExpiry'     => $expiryTimeMs,
        ];

        $response = $this->client->request('POST', $endpoint, $payload, $societyMerchantId, $societyId);

        if (!$response['success']) {
            return $response;
        }

        $resData = $response['data'];
        
        return [
            'success' => true,
            'subscriptionId' => $resData['data']['subscriptionId'] ?? null,
            'status' => $resData['data']['status'] ?? 'CREATED',
            'checkout_url' => $resData['data']['redirectUrl'] ?? null,
            'data' => $resData
        ];
    }

    /**
     * Get Subscription Status from PhonePe
     */
    public function getStatus(string $merchantSubscriptionId, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = "/v3/recurring/subscription/status/{$merchantSubscriptionId}";
        $response = $this->client->request('GET', $endpoint, [], $societyMerchantId, $societyId);

        if (!$response['success']) {
            return $response;
        }

        $resData = $response['data'];
        return [
            'success' => true,
            'status' => $resData['data']['status'] ?? 'UNKNOWN',
            'phonepe_subscription_id' => $resData['data']['subscriptionId'] ?? null,
            'failure_reason' => $resData['data']['failureReason'] ?? null,
            'raw_data' => $resData
        ];
    }

    /**
     * Cancel a Subscription Mandate
     */
    public function cancel(string $merchantSubscriptionId, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = '/v3/recurring/subscription/cancel';
        $merchantId = $this->config->getMerchantId($societyMerchantId);

        $payload = [
            'merchantId' => $merchantId,
            'merchantSubscriptionId' => $merchantSubscriptionId
        ];

        $response = $this->client->request('POST', $endpoint, $payload, $societyMerchantId, $societyId);

        if (!$response['success']) {
            return $response;
        }

        $resData = $response['data'];
        return [
            'success' => true,
            'status' => $resData['data']['status'] ?? 'CANCELLED',
            'raw_data' => $resData
        ];
    }
}
