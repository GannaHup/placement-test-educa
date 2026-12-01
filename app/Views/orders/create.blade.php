@extends('layouts.app')

@section('content')
@php
$selectedProducts = is_array($input['products'] ?? null) ? $input['products'] : [];
@endphp
<div class="heading">
    <div>
        <a class="back" href="/orders">Orders</a>
        <h1>Create order</h1>
        <p>Select products and set their quantities.</p>
    </div>
</div>

@include('components.alert', ['error' => $error])

@if (!$products)
    <section class="panel">
        @include('components.empty', [
            'heading' => 'No products available',
            'text' => 'You can create an order once products are available. Please check back later.',
            'glyph' => 'package',
            'url' => '/orders',
            'action' => 'View orders',
        ])
    </section>
@else
<form method="post" action="/orders" class="order-form create-form" data-cart data-submit>
    @include('components.csrf')
    <input type="hidden" name="request_key" value="{{ $key }}">

    <section class="panel">
        <div class="panel-head">
            <div><h2>Choose products</h2><p>Select an item, then set your quantity.</p></div>
            <span class="section-count">{{ count($products) }} items</span>
        </div>

        @foreach ($products as $product)
            @php
                $productId = (int) $product['id'];
                $quantity = $input['quantity'][$productId] ?? 1;
            @endphp
            <div class="pick-row" data-line data-price="{{ (int) $product['price'] }}">
                <input
                    class="form-check-input"
                    id="product-{{ $productId }}"
                    type="checkbox"
                    name="products[]"
                    value="{{ $productId }}"
                    {{ in_array($productId, $selectedProducts) ? 'checked' : '' }}
                >
                <label for="product-{{ $productId }}">
                    <img alt="" width="56" height="56" src="/assets/images/catalog/{{ $product['slug'] }}.webp">
                    <span>
                        <strong>{{ $product['name'] }}</strong>
                        <small>{{ rupiah($product['price']) }}</small>
                    </span>
                </label>
                <div class="quantity">
                    <label class="visually-hidden" for="qty-{{ $productId }}">
                        Quantity for {{ $product['name'] }}
                    </label>
                    <input
                        class="form-control"
                        type="number"
                        min="1"
                        max="999"
                        step="1"
                        name="quantity[{{ $productId }}]"
                        id="qty-{{ $productId }}"
                        value="{{ is_scalar($quantity) ? $quantity : 1 }}"
                    >
                </div>
            </div>
        @endforeach
    </section>

    <aside class="panel summary">
        <h2>Order summary</h2>
        <div data-summary aria-live="polite">
            <p class="muted">Select products to see your total.</p>
        </div>
        <div class="summary-checkout">
            <div class="total">
                <span>Total</span>
                <strong data-total>Rp 0</strong>
            </div>
            <button class="btn btn-primary w-100" data-busy="Creating order…">Create order</button>
        </div>
    </aside>
</form>
@endif
@endsection
