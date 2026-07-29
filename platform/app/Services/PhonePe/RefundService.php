<?php
namespace App\Services\PhonePe;

class RefundService
{
    private PhonePeClient $client;
    private PhonePeConfig $config;

    public function __construct(PhonePeClient $client, PhonePeConfig $config)
    {
        $this->client = $client;
        $this->config = $config;
    }

    /**
     * Initiate a refund on PhonePe
     */
    public function initiate(array $params, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = '/payments/v2/refund';

        // Convert amount in rupees to paise
        $amountPaise = (int)round((float)$params['amount'] * 100);

        $payload = [
            'merchantRefundId'        => $params['merchant_refund_id'],
            'originalMerchantOrderId' => $params['original_merchant_order_id'],
            'amount'                  => $amountPaise
        ];

        return $this->client->request('POST', $endpoint, $payload, $societyMerchantId, $societyId);
    }

    /**
     * Check status of a refund on PhonePe
     */
    public function getStatus(string $merchantRefundId, ?string $societyMerchantId = null, ?int $societyId = null): array
    {
        $endpoint = "/payments/v2/refund/{$merchantRefundId}/status";
        $response = $this->client->request('GET', $endpoint, [], $societyMerchantId, $societyId);

        if (!$response['success']) {
            return $response;
        }

        $resData = $response['data'] ?? [];
        $dataBlock = $resData['data'] ?? $resData;
        return [
            'success'        => true,
            'status'         => $dataBlock['state'] ?? ($dataBlock['status'] ?? 'UNKNOWN'),
            'response_code'  => $dataBlock['responseCode'] ?? ($dataBlock['code'] ?? null),
            'failure_reason' => $dataBlock['failureReason'] ?? null,
            'raw_data'       => $resData
        ];
    }
}
