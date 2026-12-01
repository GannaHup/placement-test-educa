@extends('layouts.app')

@section('content')
@php
$paymentStatus = $current['status'] ?? 'unpaid';
$isPaid = $paymentStatus === 'success';
@endphp
<div class="heading">
    <div>
        <a class="back" href="/orders">Orders</a>
        <h1>Order details</h1>
        <p><span class="reference">{{ $order['order_number'] }}</span><span class="meta-separator" aria-hidden="true">·</span>{{ local_date($order['created_at']) }} WIB</p>
    </div>
    @include('components.badge', ['status' => $paymentStatus])
</div>

<div class="order-form">
    <section class="panel">
        <div class="panel-head">
            <h2>Order items</h2>
        </div>
        <div class="order-table-wrap">
            <table class="table items-table mb-0" role="table">
                <caption class="visually-hidden">Products and quantities in this order</caption>
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Qty</th>
                        <th scope="col">Unit price</th>
                        <th scope="col" class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr role="row">
                            <td class="item-name" role="cell">{{ $item['name'] }}</td>
                            <td class="item-quantity" role="cell"><span class="mobile-label">Qty </span>{{ (int) $item['quantity'] }}</td>
                            <td class="item-price" role="cell"><span class="mobile-label">Unit price </span>{{ rupiah($item['unit_price']) }}</td>
                            <td class="text-end money item-subtotal" role="cell"><span class="mobile-label">Subtotal </span>{{ rupiah($item['subtotal']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <aside class="panel summary">
        <h2>Order summary</h2>
        @include('components.badge', ['status' => $paymentStatus])
        <div class="total">
            <span>Total</span>
            <strong>{{ rupiah($order['total_amount']) }}</strong>
        </div>
        @include('components.button', [
            'label' => $isPaid ? 'View payment result' : 'Pay now',
            'url' => '/orders/' . $order['id'] . ($isPaid ? '/result' : '/payment'),
            'glyph' => 'credit-card',
        ])
    </aside>
</div>

@if ($history)
    <section class="panel mt-4">
        <div class="panel-head">
            <div><h2>Payment history</h2><p>A record of each checkout attempt.</p></div>
        </div>

        <ol class="attempt-list">
            @foreach ($history as $attempt)
                <li class="attempt">
                    <span class="attempt-marker" aria-hidden="true">@include('components.icon', ['name' => 'credit-card'])</span>
                    <div>
                        <strong class="reference">{{ $attempt['provider_reference'] }}</strong>
                        <small>{{ ucfirst($attempt['provider']) }} · {{ local_date($attempt['updated_at']) }} WIB</small>
                    </div>
                    @include('components.badge', ['status' => $attempt['status']])
                </li>
            @endforeach
        </ol>
    </section>
@endif
@endsection
