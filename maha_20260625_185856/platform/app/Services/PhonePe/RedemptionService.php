<?php
namespace App\Services\PhonePe;

class RedemptionService
{
    private PhonePeClient $client;
    private PhonePeConfig $config;

    public function __construct(PhonePeClient $client, PhonePeConfig $config)
    {
        $this->client = $client;
        $this->config = $config;
    }

    /**
     * Send pre-notification (Notify Redemption) before executing debit
     * PhonePe requires this at least 24 hours prior to standard UPI AutoPay debit.
     */
    public function notify(array $params, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = '/v1/recurring/redemption/notify';
        $merchantId = $this->config->getMerchantId($societyMerchantId);

        // Convert amount in rupees to paise
        $amountPaise = (int)round((float)$params['amount'] * 100);

        // notifyAt is a millisecond timestamp of when to notify the customer.
        // Usually, we set it to current time or due date minus 24h. We will send it immediately.
        $notifyAtMs = time() * 1000; 

        $payload = [
            'merchantId' => $merchantId,
            'merchantSubscriptionId' => $params['merchant_subscription_id'],
            'merchantTransactionId' => $params['merchant_transaction_id'],
            'transactionAmount' => $amountPaise,
            'notifyAt' => $notifyAtMs
        ];

        return $this->client->request('POST', $endpoint, $payload, $societyMerchantId, $societyId);
    }

    /**
     * Execute actual debit (Redemption)
     */
    public function execute(array $params, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = '/v1/recurring/redemption/execute';
        $merchantId = $this->config->getMerchantId($societyMerchantId);

        $amountPaise = (int)round((float)$params['amount'] * 100);

        $payload = [
            'merchantId' => $merchantId,
            'merchantSubscriptionId' => $params['merchant_subscription_id'],
            'merchantTransactionId' => $params['merchant_transaction_id'],
            'transactionAmount' => $amountPaise
        ];

        return $this->client->request('POST', $endpoint, $payload, $societyMerchantId, $societyId);
    }

    /**
     * Check the status of a redemption/debit transaction
     */
    public function getStatus(string $merchantTransactionId, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = "/v1/recurring/redemption/status/{$merchantTransactionId}";
        $response = $this->client->request('GET', $endpoint, [], $societyMerchantId, $societyId);

        if (!$response['success']) {
            return $response;
        }

        $resData = $response['data'];
        return [
            'success' => true,
            'status' => $resData['data']['state'] ?? 'UNKNOWN',
            'phonepe_transaction_id' => $resData['data']['transactionId'] ?? null,
            'failure_reason' => $resData['data']['failureReason'] ?? null,
            'response_code' => $resData['data']['responseCode'] ?? null,
            'raw_data' => $resData
        ];
    }
}
