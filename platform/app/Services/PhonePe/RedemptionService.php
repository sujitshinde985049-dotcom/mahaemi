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
        $endpoint = '/checkout/v2/subscriptions/notify';

        // Convert amount in rupees to paise
        $amountPaise = (int)round((float)$params['amount'] * 100);

        $autoDebit = isset($params['auto_debit']) ? (bool)$params['auto_debit'] : $this->config->isAutoDebitEnabled();

        $payload = [
            'merchantOrderId' => $params['merchant_transaction_id'],
            'amount'          => $amountPaise,
            'paymentFlow'     => [
                'type'                    => 'SUBSCRIPTION_CHECKOUT_REDEMPTION',
                'merchantSubscriptionId' => $params['merchant_subscription_id'],
                'redemptionRetryStrategy' => 'STANDARD',
                'autoDebit'               => $autoDebit
            ]
        ];

        return $this->client->request('POST', $endpoint, $payload, $societyMerchantId, $societyId);
    }

    /**
     * Execute actual debit (Redemption)
     */
    public function execute(array $params, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = '/checkout/v2/subscriptions/redeem';

        $payload = [
            'merchantOrderId' => $params['merchant_transaction_id']
        ];

        return $this->client->request('POST', $endpoint, $payload, $societyMerchantId, $societyId);
    }

    /**
     * Check the status of a redemption/debit transaction
     */
    public function getStatus(string $merchantTransactionId, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = "/checkout/v2/order/{$merchantTransactionId}/status";
        $response = $this->client->request('GET', $endpoint, [], $societyMerchantId, $societyId);

        if (!$response['success']) {
            return $response;
        }

        $resData = $response['data'] ?? [];
        $dataBlock = $resData['data'] ?? $resData;
        return [
            'success' => true,
            'status' => $dataBlock['state'] ?? ($dataBlock['status'] ?? 'UNKNOWN'),
            'phonepe_transaction_id' => $dataBlock['transactionId'] ?? ($dataBlock['phonepeTransactionId'] ?? null),
            'failure_reason' => $dataBlock['failureReason'] ?? null,
            'response_code' => $dataBlock['responseCode'] ?? ($dataBlock['code'] ?? null),
            'raw_data' => $resData
        ];
    }
}
