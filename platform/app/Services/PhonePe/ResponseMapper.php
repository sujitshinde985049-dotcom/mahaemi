<?php
namespace App\Services\PhonePe;

class ResponseMapper
{
    /**
     * Map PhonePe Subscription State to local Mandate status
     */
    public static function mapSubscriptionStatus(string $phonepeState): string
    {
        $state = strtoupper(trim($phonepeState));
        
        $mapping = [
            'CREATED' => 'CREATED',
            'PENDING' => 'PENDING',
            'ACTIVE' => 'ACTIVE',
            'PAUSED' => 'PAUSED',
            'REVOKED' => 'REVOKED',
            'CANCELLED' => 'CANCELLED',
            'EXPIRED' => 'EXPIRED',
            'FAILED' => 'FAILED',
            'DECLINED' => 'DECLINED',
            'COMPLETED' => 'ACTIVE'
        ];

        return $mapping[$state] ?? 'PENDING';
    }

    /**
     * Map PhonePe Redemption Payment State to local Transaction status
     */
    public static function mapPaymentStatus(string $phonepeState): string
    {
        $state = strtoupper(trim($phonepeState));

        $mapping = [
            'COMPLETED' => 'success',
            'SUCCESS' => 'success',
            'FAILED' => 'failed',
            'PAYMENT_ERROR' => 'failed',
            'PENDING' => 'processing',
            'PROCESSING' => 'processing',
            'TIMED_OUT' => 'failed',
            'ABORTED' => 'cancelled',
            'NOTIFICATION_IN_PROGRESS' => 'notify_sent',
            'NOTIFICATION_SUCCESS' => 'notify_sent',
            'NOTIFICATION_SUCCESSFUL' => 'notify_sent',
            'NOTIFICATION_FAILED' => 'notify_failed'
        ];

        return $mapping[$state] ?? 'processing';
    }

    /**
     * Map PhonePe Redemption Payment State to EMI schedule status
     */
    public static function mapEmiScheduleStatus(string $phonepeState): string
    {
        $status = self::mapPaymentStatus($phonepeState);
        
        if ($status === 'success') {
            return 'paid';
        }
        if ($status === 'failed') {
            return 'failed';
        }
        return 'collection_initiated';
    }
}
