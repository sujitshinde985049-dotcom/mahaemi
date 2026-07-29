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
        $endpoint = '/checkout/v2/pay';

        // Convert expiry date (Y-m-d) to milliseconds timestamp
        $expiryTimeMs = strtotime($params['valid_upto']) * 1000;

        // Convert max amount in rupees to paise
        $amountPaise = (int)round((float)$params['max_amount'] * 100);

        // Generate unique merchantOrderId for the setup transaction
        $merchantOrderId = "SETUP_" . $params['merchant_subscription_id'];

        // Redirect URL is redirect URL back to our platform
        $redirectUrl = \App\Core\App::env('APP_URL') . '/webhook/phonepe/redirect' . 
            '?merchantSubscriptionId=' . urlencode($params['merchant_subscription_id']) . 
            '&merchantOrderId=' . urlencode($merchantOrderId);

        $payload = [
            'merchantOrderId' => $merchantOrderId,
            'amount'          => 200, // PENNY_DROP requires exactly 200 paise (₹2.00)
            'expireAfter'     => 1800,
            'paymentFlow'     => [
                'type' => 'SUBSCRIPTION_CHECKOUT_SETUP',
                'merchantUrls' => [
                    'redirectUrl' => $redirectUrl
                ],
                'subscriptionDetails' => [
                    'subscriptionType'       => 'RECURRING',
                    'merchantSubscriptionId' => $params['merchant_subscription_id'],
                    'authWorkflowType'       => 'PENNY_DROP',
                    'amountType'             => ($params['subscription_type'] ?? 'FIXED') === 'VARIABLE' ? 'VARIABLE' : 'FIXED',
                    'maxAmount'              => $amountPaise,
                    'frequency'              => strtoupper($params['frequency']),
                    'productType'            => 'UPI_MANDATE',
                    'expireAt'               => $expiryTimeMs
                ]
            ]
        ];

        $response = $this->client->request('POST', $endpoint, $payload, $societyMerchantId, $societyId);

        if (!$response['success']) {
            return $response;
        }

        $resData = $response['data'] ?? [];
        $dataBlock = $resData['data'] ?? $resData;

        return [
            'success' => true,
            'subscriptionId' => $dataBlock['subscriptionId'] ?? ($dataBlock['paymentFlow']['subscriptionId'] ?? null),
            'status' => $dataBlock['state'] ?? ($dataBlock['status'] ?? 'PENDING'),
            'checkout_url' => $dataBlock['redirectUrl'] ?? null,
            'data' => $resData
        ];
    }

    /**
     * Get Subscription Status from PhonePe
     */
    public function getStatus(string $merchantSubscriptionId, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = "/checkout/v2/subscriptions/{$merchantSubscriptionId}/status";
        $response = $this->client->request('GET', $endpoint, [], $societyMerchantId, $societyId);

        if (!$response['success']) {
            return $response;
        }

        $resData = $response['data'] ?? [];
        $dataBlock = $resData['data'] ?? $resData;
        return [
            'success' => true,
            'status' => $dataBlock['state'] ?? ($dataBlock['status'] ?? 'UNKNOWN'),
            'phonepe_subscription_id' => $dataBlock['subscriptionId'] ?? null,
            'failure_reason' => $dataBlock['failureReason'] ?? null,
            'raw_data' => $resData
        ];
    }

    /**
     * Cancel a Subscription Mandate
     */
    public function cancel(string $merchantSubscriptionId, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = "/checkout/v2/subscriptions/{$merchantSubscriptionId}/cancel";
        $response = $this->client->request('POST', $endpoint, [], $societyMerchantId, $societyId);

        if (!$response['success']) {
            return $response;
        }

        $resData = $response['data'] ?? [];
        $dataBlock = $resData['data'] ?? $resData;
        return [
            'success' => true,
            'status' => $dataBlock['state'] ?? ($dataBlock['status'] ?? 'CANCELLED'),
            'raw_data' => $resData
        ];
    }
}
