@extends('layouts.app')

@section('content')
@php
$orderUrl = '/orders/' . (int) $order['id'];
@endphp
<div class="heading">
    <div>
        <a class="back" href="{{ $orderUrl }}">{{ $order['order_number'] }}</a>
        <h1>Checkout</h1>
        <p>Review your total and complete your payment.</p>
    </div>
</div>

<section class="panel checkout"
    @if ($payment && $payment['provider'] === 'midtrans' && $payment['checkout_open'])
        data-payment-status="{{ $orderUrl }}/payment/status"
        data-initial-status="{{ $payment['status'] }}"
        data-retry-allowed="{{ $paymentState['retry_allowed'] ? '1' : '0' }}"
        data-payment-result-url="{{ $orderUrl }}/result"
    @endif
    aria-labelledby="payment-details"
>
    <div class="checkout-context">
        <span class="state-icon tone-blue">@include('components.icon', ['name' => 'credit-card'])</span>
        <h2 id="payment-details">Payment details</h2>
        <div class="checkout-amount">
            <span>Amount due</span>
            <strong>{{ rupiah($order['total_amount']) }}</strong>
        </div>
        <dl class="checkout-meta">
            <div><dt>Order</dt><dd class="reference">{{ $order['order_number'] }}</dd></div>
            <div><dt>Status</dt><dd>@include('components.badge', ['status' => $payment['status'] ?? 'unpaid'])</dd></div>
            @if ($payment)
                <div><dt>Provider</dt><dd>{{ ucfirst($payment['provider']) }}</dd></div>
                <div class="checkout-reference"><dt>Reference</dt><dd class="reference">{{ $payment['provider_reference'] }}</dd></div>
            @endif
        </dl>
    </div>

    <div class="checkout-action">
        <p class="eyebrow">Payment</p>
        <h2>Complete your checkout</h2>
        <p class="checkout-description">Choose your payment method in the Midtrans checkout. Your order will update once payment is confirmed.</p>

        @if ($payment && $payment['checkout_open'] && $payment['provider'] !== 'midtrans')
            <p>Contact support about your existing {{ ucfirst($payment['provider']) }} checkout.</p>
        @elseif ($payment && $payment['status'] === 'failed' && $payment['checkout_open'])
            <p>Your payment failed. Confirming checkout closure before you can retry.</p>
        @elseif ($checkoutActive && !$checkoutExpired)
            <script defer src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ $clientKey }}"></script>
            <button class="btn btn-primary" data-open-snap data-snap-token="{{ $payment['checkout_token'] }}">
                Pay with Midtrans
            </button>
        @elseif ($payment && $payment['checkout_open'] && !$payment['checkout_token'])
            <p>Awaiting checkout confirmation for {{ $payment['provider_reference'] }}.</p>
            @if (!$payment['provider_transaction_id'])
                <form method="post" action="{{ $orderUrl }}/payment" data-submit>
                    @include('components.csrf')
                    <button class="btn btn-primary" data-busy="Checking checkout…">Resume checkout</button>
                </form>
            @endif
        @else
            <form method="post" action="{{ $orderUrl }}/payment" data-submit>
                @include('components.csrf')
                <button class="btn btn-primary" data-busy="Preparing checkout…">
                    {{ $checkoutExpired ? 'Check payment status' : 'Start Midtrans checkout' }}
                </button>
            </form>
        @endif
        <p class="payment-feedback" data-payment-feedback role="status" aria-live="polite"></p>
        @if ($payment)
            <a class="section-link" href="{{ $orderUrl }}/result">Check payment status @include('components.icon', ['name' => 'chevron-right'])</a>
        @endif
    </div>
</section>
@endsection
