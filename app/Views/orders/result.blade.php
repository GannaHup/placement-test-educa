@extends('layouts.app')

@section('content')
@php
$status = $payment['status'] ?? 'unpaid';
$resultMessages = [
    'success' => ['circle-check', 'green', 'Payment successful', 'Your payment has been confirmed.'],
    'pending' => ['clock', 'amber', 'Payment pending', ''],
    'failed' => ['circle-x', 'red', 'Payment failed', 'You can retry checkout for this order.'],
    'unpaid' => ['receipt', 'blue', 'Payment not started', 'Start checkout from the order details.'],
];
[$resultIcon, $tone, $heading, $message] = $resultMessages[$status];
if ($status === 'failed' && !$paymentState['retry_allowed']) {
    $message = 'Confirming checkout closure before retrying.';
}
@endphp
<section class="panel result"
    @if ($payment && $payment['provider'] === 'midtrans' && $payment['checkout_open'])
        data-payment-status="/orders/{{ (int) $order['id'] }}/payment/status"
        data-initial-status="{{ $status }}"
        data-retry-allowed="{{ $paymentState['retry_allowed'] ? '1' : '0' }}"
        data-payment-result
    @endif
    aria-labelledby="result-heading"
>
    <p class="eyebrow">Payment result</p>
    <span class="state-icon tone-{{ $tone }}">@include('components.icon', ['name' => $resultIcon])</span>
    <h1 id="result-heading">{{ $heading }}</h1>
    @if ($message)
        <p>{{ $message }}</p>
    @endif
    <div class="result-receipt">
        <span class="metric-title">Order total</span>
        <strong class="result-total">{{ rupiah($order['total_amount']) }}</strong>
        <small class="reference">{{ $order['order_number'] }}</small>
    </div>

    <div class="actions">
        @if ($status === 'pending')
            @include('components.button', [
                'url' => '/orders/' . $order['id'] . '/payment',
                'label' => 'Continue payment',
            ])
        @elseif ($status === 'failed' && $paymentState['retry_allowed'])
            <form method="post" action="/orders/{{ (int) $order['id'] }}/payment" data-submit>
                @include('components.csrf')
                <button class="btn btn-primary" data-busy="Preparing checkout…">Retry payment</button>
            </form>
        @endif
        @include('components.button', [
            'url' => '/orders/' . $order['id'],
            'label' => 'Order details',
            'secondary' => $status === 'pending' || ($status === 'failed' && $paymentState['retry_allowed']),
        ])
    </div>

    <p class="payment-feedback" data-payment-feedback role="status" aria-live="polite"></p>
    <div class="result-links">
        @if ($status === 'pending')
            <a href="/orders/{{ (int) $order['id'] }}/result">Refresh status</a>
        @endif
        <a href="/dashboard">Dashboard @include('components.icon', ['name' => 'chevron-right'])</a>
    </div>
</section>
@endsection
