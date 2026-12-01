<?php

namespace Orderly\Services\Payment;

final class Checkout
{
    public static function isExpired(array $payment): bool
    {
        return $payment['provider'] === 'midtrans' && !empty($payment['checkout_expires_at'])
            && strtotime($payment['checkout_expires_at'] . ' UTC') + 60 <= time();
    }
}
