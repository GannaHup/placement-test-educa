@extends('layouts.app')

@section('content')
<div class="heading">
    <div>
        <p class="eyebrow">Product catalog</p>
        <h1>Products</h1>
        <p>{{ count($products) }} desk essentials available to order.</p>
    </div>
    @if ($products)
        @include('components.button', [
            'label' => 'Create order',
            'url' => '/orders/create',
            'glyph' => 'plus',
        ])
    @endif
</div>

@if (!$products)
    <section class="panel">
        @include('components.empty', [
            'heading' => 'No products available',
            'text' => 'There are no products available to order yet. Please check back later.',
            'glyph' => 'package',
            'url' => '/dashboard',
            'action' => 'Back to dashboard',
        ])
    </section>
@else
<div class="catalog">
    @foreach ($products as $product)
        <article class="product">
            <img
                src="/assets/images/catalog/{{ $product['slug'] }}.webp"
                width="720"
                height="480"
                loading="lazy"
                alt="{{ $product['name'] }}"
            >
            <div>
                <h2>{{ $product['name'] }}</h2>
                <p>{{ $product['description'] }}</p>
                <footer>
                    <strong>{{ rupiah($product['price']) }}</strong>
                    <a
                        class="product-add"
                        href="/orders/create?product={{ (int) $product['id'] }}"
                        aria-label="Order {{ $product['name'] }}"
                    >
                        @include('components.icon', ['name' => 'plus']) Order
                    </a>
                </footer>
            </div>
        </article>
    @endforeach
</div>
@endif
@endsection
