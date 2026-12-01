<?php

namespace Orderly\Services;

use Orderly\Infrastructure\Problem;
use Orderly\Infrastructure\Transaction;
use Orderly\Repositories\OrderRepository;
use Orderly\Repositories\PaymentRepository;
use Orderly\Services\Payment\Checkout;
use Orderly\Services\Payment\CheckoutRejected;
use Orderly\Services\Payment\MidtransGateway;
use Psr\Log\LoggerInterface;

final class PaymentService
{
    private $tx;
    private $orders;
    private $payments;
    private $gateway;
    private $logger;

    public function __construct(
        Transaction $tx,
        OrderRepository $orders,
        PaymentRepository $payments,
        MidtransGateway $gateway,
        LoggerInterface $logger
    ) {
        $this->tx = $tx;
        $this->orders = $orders;
        $this->payments = $payments;
        $this->gateway = $gateway;
        $this->logger = $logger;
    }

    public function start(int $order, int $user): array
    {
        $this->orders->owned($order, $user);
        $current = $this->payments->current($order);
        if ($current && $current['provider'] === 'midtrans' && $current['checkout_open']) {
            $this->synchronize($current);
        }
        list($row, $create) = $this->tx->run(function () use ($order, $user) {
            $owned = $this->orders->owned($order, $user, true);
            $row = $this->payments->current($order);
            if ($row && $row['status'] === 'success') {
                return [$row, false];
            }
            if ($row && $row['checkout_open']) {
                if ($row['provider'] !== 'midtrans') {
                    throw new Problem('Resolve the open payment with its original provider before retrying.', 409);
                }
                if ($row['status'] === 'failed') {
                    throw new Problem('Waiting for Midtrans to close the failed checkout before retrying.', 409);
                }
                if ($row['checkout_token'] || $row['provider_transaction_id']) {
                    return [$row, false];
                }
                if ($row['lease_until'] && strtotime($row['lease_until'] . ' UTC') > time()) {
                    throw new Problem('Checkout confirmation is pending. Check payment status before retrying.', 409);
                }
            }
            $this->gateway->requireCheckoutConfiguration();
            if (!$row || !$row['checkout_open']) {
                $row = $this->payments->reserve($owned, 'midtrans');
                $row['checkout_expires_at'] = gmdate('Y-m-d H:i:s', time() + 86400);
            }
            $this->payments->update($row['id'], [
                'lease_until' => gmdate('Y-m-d H:i:s', time() + 30),
                'checkout_expires_at' => $row['checkout_expires_at'],
            ]);
            return [$row, true];
        });
        if (!$create) {
            return $row;
        }
        // A lost response retains its lease and merchant reference.
        // Recovery checks Core status and requests another token for the same order ID.
        try {
            $details = $this->gateway->create($row);
        } catch (CheckoutRejected $error) {
            $this->payments->rejectUnbound($row['id']);
            throw new Problem($error->getMessage(), 502);
        }
        $this->tx->run(function () use ($row, $details) {
            $this->orders->lockForPayment((int) $row['order_id']);
            $this->payments->update($row['id'], $details + ['lease_until' => null]);
        });
        $payment = $this->payments->byReference($row['provider_reference']);
        if ($payment['status'] === 'failed' && $payment['checkout_open']) {
            $this->synchronize($payment);
        }
        return $this->payments->byReference($row['provider_reference']);
    }

    public function status(int $order, int $user): array
    {
        $this->orders->owned($order, $user);
        $row = $this->payments->current($order);
        $pending = false;
        if ($row && $row['provider'] === 'midtrans' && $row['checkout_open']
            && $this->payments->claimProviderCheck((int) $row['id'])) {
            try {
                $this->synchronize($row);
            } catch (Problem $error) {
                $pending = true;
                $this->logger->warning('Midtrans confirmation pending', [
                    'reference' => $row['provider_reference'], 'status' => $error->getCode(),
                ]);
            }
            $row = $this->payments->current($order);
        }
        return [
            'payment' => $row,
            'status' => $row['status'] ?? 'unpaid',
            'checkout_open' => $row ? (bool) $row['checkout_open'] : false,
            'retry_allowed' => !$row || ($row['status'] !== 'success' && !$row['checkout_open']),
            'result_url' => '/orders/' . $order . '/result',
            'sync_pending' => $pending || ($row && $row['provider'] === 'midtrans' && $row['checkout_open']
                && (!$row['checkout_token'] || $row['status'] === 'failed')),
        ];
    }

    public function returnTarget(string $reference): string
    {
        $row = $this->payments->byReference($reference);
        if (!$row) {
            throw new Problem('Unknown payment reference.', 404);
        }
        return $this->gateway->resultUrl((int) $row['order_id']);
    }

    public function notify(string $body): array
    {
        $data = $this->gateway->notification($body);
        $row = $this->findPayment($data['order_id']);
        $this->gateway->validate($data, $row);
        $verified = $this->synchronize($row, $data['transaction_id'] ?? null);
        if ($verified === null) {
            throw new Problem('Waiting for Midtrans to confirm this transaction.', 503);
        }
        return ['reference' => $row['provider_reference'], 'transaction_status' => $verified['transaction_status']];
    }

    public function reconcile(string $reference): void
    {
        $this->synchronize($this->findPayment($reference));
    }

    private function synchronize(array $row, ?string $transactionId = null): ?array
    {
        $data = $this->gateway->lookup($row['provider_reference'], $transactionId ?: $row['provider_transaction_id'], $row['checkout_token']);
        if ($data === null) {
            // An unused Snap page has no Core transaction and sends no expiry webhook.
            if (Checkout::isExpired($row)) {
                $this->apply($row, ['status' => 'failed', 'closed' => true, 'transaction' => null]);
            }
            return null;
        }
        $this->gateway->validate($data, $row);
        $event = $this->gateway->map($data);
        $this->apply($row, $event);
        $current = $this->payments->byReference($row['provider_reference']);
        if ($current['status'] === 'failed' && $current['checkout_open']) {
            if (Checkout::isExpired($current)) {
                $this->apply($row, ['status' => 'failed', 'closed' => true, 'transaction' => $event['transaction']]);
            } elseif ($current['checkout_token']) {
                if (!$this->gateway->cancelSnap($current['checkout_token'])) {
                    $latest = $this->gateway->lookup($row['provider_reference'], $transactionId ?: $row['provider_transaction_id'], $row['checkout_token']);
                    if ($latest !== null) {
                        $this->gateway->validate($latest, $row);
                        $this->apply($row, $this->gateway->map($latest));
                    }
                    if ($this->payments->byReference($row['provider_reference'])['status'] !== 'success') {
                        throw new Problem('Waiting for Midtrans to close the failed checkout.', 503);
                    }
                } else {
                    $this->apply($row, ['status' => 'failed', 'closed' => true, 'transaction' => $event['transaction']]);
                }
            }
        }
        $current = $this->payments->byReference($row['provider_reference']);
        if ($current['status'] === 'success') {
            $this->closeOtherCheckout($current);
        }
        return $data;
    }

    private function closeOtherCheckout(array $paid): void
    {
        $other = $this->payments->openForOrder((int) $paid['order_id']);
        if ($other && (int) $other['id'] !== (int) $paid['id'] && $other['provider'] === 'midtrans' && $other['checkout_token']) {
            if (!$this->gateway->cancelSnap($other['checkout_token'])) {
                throw new Problem('Waiting for Midtrans to close the duplicate checkout.', 503);
            }
            $this->apply($other, ['status' => 'failed', 'closed' => true, 'transaction' => null]);
        }
    }

    private function findPayment(string $reference): array
    {
        $row = $this->payments->byReference($reference);
        if (!$row || $row['provider'] !== 'midtrans') {
            throw new Problem('Unknown Midtrans payment reference.', 404);
        }
        return $row;
    }

    private function apply(array $known, array $event): void
    {
        $this->tx->run(function () use ($known, $event) {
            $this->orders->lockForPayment((int) $known['order_id']);
            $row = $this->payments->byReference($known['provider_reference'], true);
            if ($row['status'] === 'success' || (!$row['checkout_open'] && $event['status'] !== 'success')) {
                return;
            }
            $status = $event['status'];
            if ($row['status'] === 'failed' && $status === 'pending') {
                $status = 'failed';
            }
            $values = ['status' => $status, 'checkout_open' => $event['closed'] ? 0 : 1];
            if ($event['transaction'] !== null) {
                $values['provider_transaction_id'] = $event['transaction'];
            }
            if ($event['status'] === 'success') {
                $values['paid_at'] = gmdate('Y-m-d H:i:s');
            }
            $this->payments->update($row['id'], $values);
        });
    }
}
