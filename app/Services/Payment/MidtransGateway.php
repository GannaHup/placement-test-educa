<?php

namespace Orderly\Services\Payment;

use Orderly\Infrastructure\Problem;
use Orderly\Lib\Http\HttpClient;

final class MidtransGateway
{
    private $http;
    private $config;
    private $appUrl;

    public function __construct(HttpClient $http, array $config, string $appUrl)
    {
        $this->http = $http;
        $this->config = $config;
        $this->appUrl = rtrim($appUrl, '/');
    }

    private function requireServerKey(): void
    {
        if (strpos($this->config['server_key'], 'SB-') !== 0) {
            throw new Problem('Configure the Midtrans Sandbox Server Key before checking payments.', 503);
        }
    }

    public function requireCheckoutConfiguration(): void
    {
        $this->requireServerKey();
        if (strpos($this->config['client_key'], 'SB-') !== 0) {
            throw new Problem('Configure the Midtrans Sandbox Client Key before starting checkout.', 503);
        }
        $url = $this->config['notification_url'];
        $parts = parse_url($url);
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
            || ($parts['path'] ?? '') !== '/webhooks/payment'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']))) {
            throw new Problem('MIDTRANS_NOTIFICATION_URL must be the public HTTPS webhook endpoint.', 503);
        }
    }

    public function resultUrl(int $order): string
    {
        return $this->appUrl . '/orders/' . $order . '/result';
    }

    private function headers(): array
    {
        $this->requireServerKey();
        return [
            'Authorization: Basic ' . base64_encode($this->config['server_key'] . ':'),
            'Content-Type: application/json',
            'Accept: application/json',
        ];
    }

    public function create(array $payment): array
    {
        $this->requireCheckoutConfiguration();
        $headers = $this->headers();
        if ($this->config['notification_url'] !== '') {
            $headers[] = 'X-Override-Notification: ' . $this->config['notification_url'];
        }
        $created = new \DateTimeImmutable($payment['created_at'], new \DateTimeZone('UTC'));
        $body = [
            'transaction_details' => ['order_id' => $payment['provider_reference'], 'gross_amount' => (int) $payment['amount']],
            'credit_card' => ['secure' => true],
            'page_expiry' => ['duration' => 24, 'unit' => 'hours'],
            'expiry' => ['start_time' => $created->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('Y-m-d H:i:s O'),
                'duration' => 24, 'unit' => 'hours'],
            'callbacks' => ['finish' => $this->resultUrl((int) $payment['order_id'])],
        ];
        list($code, $data) = $this->http->request(
            'POST', $this->config['snap_url'] . '/snap/v1/transactions', $headers, json_encode($body)
        );
        if (in_array($code, [400, 401, 402, 403, 413, 422], true)) {
            throw new CheckoutRejected('Midtrans rejected checkout (HTTP ' . $code . '). Check the Sandbox configuration.');
        }
        if (!in_array($code, [200, 201], true) || !is_string($data['token'] ?? null)
            || !preg_match('/^[A-Za-z0-9_-]{1,255}$/D', $data['token'])) {
            throw new Problem('Unable to confirm checkout creation with Midtrans. Check payment status before retrying.', 502);
        }
        return ['checkout_token' => $data['token'], 'checkout_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/'
            . rawurlencode($data['token']), 'checkout_expires_at' => gmdate('Y-m-d H:i:s', time() + 86400)];
    }

    private function coreStatus(string $identifier): ?array
    {
        list($code, $data) = $this->http->request(
            'GET', $this->config['api_url'] . '/v2/' . rawurlencode($identifier) . '/status', $this->headers()
        );
        if (is_array($data) && (string) ($data['status_code'] ?? '') === '404' && in_array($code, [200, 404], true)) {
            return null;
        }
        if ($code !== 200 || !is_array($data)) {
            throw new Problem('Unable to confirm payment with Midtrans.', 502);
        }
        return $data;
    }

    private function integerAmount($amount): ?string
    {
        if (!(is_int($amount) || is_float($amount) || is_string($amount))
            || !preg_match('/^([1-9][0-9]*)(?:\.0+)?$/D', (string) $amount, $match)) {
            return null;
        }
        return $match[1];
    }

    public function lookup(string $reference, ?string $transactionId = null, ?string $snapToken = null): ?array
    {
        $remapped = null;
        foreach (array_unique([$reference, $transactionId]) as $identifier) {
            if ($identifier === null) {
                continue;
            }
            $data = $this->coreStatus($identifier);
            if ($data === null) {
                continue;
            }
            if (($data['order_id'] ?? null) === $reference) {
                return $data;
            }
            // DANA can expose its transaction ID as order_id in the Core response.
            if (($data['payment_type'] ?? null) !== 'dana' || !is_string($data['transaction_id'] ?? null)
                || $data['transaction_id'] === '' || ($data['order_id'] ?? null) !== $data['transaction_id']) {
                throw new Problem('Unable to confirm payment with Midtrans.', 502);
            }
            $remapped = $data;
            break;
        }
        if (!$snapToken) {
            if ($remapped !== null) {
                throw new Problem('Waiting for the Snap session to confirm this payment.', 503);
            }
            return null;
        }

        list($code, $snap) = $this->http->request('GET',
            $this->config['snap_url'] . '/snap/v1/transactions/' . rawurlencode($snapToken) . '/status',
            ['Accept: application/json']);
        if ($code === 404 || ($code === 200 && is_array($snap) && (string) ($snap['status_code'] ?? '') === '404')) {
            if ($remapped !== null) {
                throw new Problem('Waiting for the Snap session to confirm this payment.', 503);
            }
            return null;
        }
        if ($code !== 200 || !is_array($snap) || !is_string($snap['token'] ?? null)
            || !hash_equals($snapToken, $snap['token']) || ($snap['order_id'] ?? null) !== $reference
            || !is_string($snap['transaction_id'] ?? null) || $snap['transaction_id'] === ''
            || strlen($snap['transaction_id']) > 100) {
            throw new Problem('Unable to verify the Midtrans Snap session.', 502);
        }
        $core = $remapped !== null && $remapped['transaction_id'] === $snap['transaction_id']
            ? $remapped : $this->coreStatus($snap['transaction_id']);
        if ($core === null) {
            throw new Problem('Waiting for Midtrans to confirm this transaction.', 503);
        }
        if (($core['transaction_id'] ?? null) !== $snap['transaction_id']
            || !is_string($snap['merchant_id'] ?? null) || $snap['merchant_id'] === ''
            || ($core['merchant_id'] ?? null) !== $snap['merchant_id']
            || $this->integerAmount($snap['gross_amount'] ?? null) === null
            || $this->integerAmount($core['gross_amount'] ?? null) !== $this->integerAmount($snap['gross_amount'])
            || ($snap['currency'] ?? null) !== 'IDR' || ($core['currency'] ?? null) !== 'IDR'
            || ($core['payment_type'] ?? null) !== ($snap['payment_type'] ?? null)) {
            throw new Problem('Midtrans transaction does not match its Snap session.', 422);
        }
        if (($core['order_id'] ?? null) !== $reference) {
            if (($core['payment_type'] ?? null) !== 'dana' || ($core['order_id'] ?? null) !== $core['transaction_id']) {
                throw new Problem('Midtrans transaction does not match this order.', 422);
            }
            // The stored token binds the merchant reference to the authenticated Core transaction.
            $core['order_id'] = $reference;
        }
        return $core;
    }

    public function cancelSnap(string $token): bool
    {
        $this->requireServerKey();
        // Scoped Sandbox keys require HTTP Basic authentication, like token creation.
        list($code, $data) = $this->http->request(
            'POST', $this->config['snap_url'] . '/snap/v1/transactions/' . rawurlencode($token) . '/cancel',
            $this->headers(),
            '{}'
        );
        if ($code === 200 && is_string($data['canceled_at'] ?? null)) {
            return true;
        }
        if (is_array($data) && in_array('token already canceled', $data['error_messages'] ?? [], true)) {
            return true;
        }
        if (is_array($data) && in_array('Transaction is on progress', $data['error_messages'] ?? [], true)) {
            return false;
        }
        throw new Problem('Waiting for Midtrans to confirm checkout closure.', 503);
    }

    public function notification(string $body): array
    {
        $this->requireServerKey();
        $secret = $this->config['signature_secret_key'] ?? '';
        if ($secret === '') {
            throw new Problem('Configure the Midtrans Sandbox Signature Secret Key before receiving webhooks.', 503);
        }
        $payload = json_decode($body, true);
        if (!is_array($payload)) {
            throw new Problem('Invalid JSON notification.', 400);
        }
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (!is_string($payload[$field] ?? null)) {
                throw new Problem('Invalid Midtrans notification.', 400);
            }
        }
        $expected = hash('sha512', $payload['order_id'] . $payload['status_code']
            . $payload['gross_amount'] . $secret);
        if (!hash_equals($expected, $payload['signature_key'])) {
            throw new Problem('Invalid Midtrans signature.', 403);
        }
        if (isset($payload['transaction_id']) && (!is_string($payload['transaction_id'])
            || $payload['transaction_id'] === '' || strlen($payload['transaction_id']) > 100)) {
            throw new Problem('Invalid Midtrans transaction identifier.', 400);
        }
        return $payload;
    }

    public function validate(array $data, array $payment): void
    {
        $amount = $this->integerAmount($data['gross_amount'] ?? null);
        if (($data['order_id'] ?? null) !== $payment['provider_reference']
            || (isset($data['currency']) && $data['currency'] !== 'IDR')
            || $amount === null || $amount !== (string) $payment['amount']) {
            throw new Problem('Midtrans payment details do not match this order.');
        }
    }

    public function map(array $data): array
    {
        $type = $data['transaction_status'] ?? '';
        $fraud = strtolower($data['fraud_status'] ?? '');
        $status = 'pending';
        if ($type === 'settlement' || ($type === 'capture' && $fraud === 'accept')) {
            $status = 'success';
        } elseif (in_array($type, ['deny', 'cancel', 'expire', 'failure'], true) || $fraud === 'deny') {
            $status = 'failed';
        } elseif (!in_array($type, ['pending', 'capture', 'authorize'], true)) {
            throw new Problem('Unsupported Midtrans transaction status.', 422);
        }
        $transaction = $data['transaction_id'] ?? null;
        if (!is_string($transaction) || $transaction === '' || strlen($transaction) > 100) {
            throw new Problem('Invalid Midtrans transaction identifier.');
        }
        return ['status' => $status, 'transaction' => $transaction,
            'closed' => $status === 'success' || in_array($type, ['cancel', 'expire'], true)];
    }
}
