@extends('layouts.app')

@section('content')
@php
$statusLabels = [
    '' => 'All statuses',
    'unpaid' => 'Not started',
    'pending' => 'Pending',
    'success' => 'Paid',
    'failed' => 'Failed',
];
@endphp
<div class="heading">
    <div>
        <p class="eyebrow">Order history</p>
        <h1>Orders</h1>
        <p>Track your orders, from checkout to confirmation.</p>
    </div>
    @include('components.button', [
        'label' => 'Create order',
        'url' => '/orders/create',
        'glyph' => 'plus',
    ])
</div>

<section class="panel">
    <div class="panel-head">
        <div class="section-title"><h2>{{ $status ? $statusLabels[$status] . ' orders' : 'All orders' }}</h2><span class="section-count">{{ $count }}</span></div>
        <form method="get" class="filter">
            <label class="visually-hidden" for="status">Payment status</label>
            <select class="form-select" id="status" name="status">
                @foreach ($statusLabels as $value => $label)
                    <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-light">Filter</button>
        </form>
    </div>

    @if ($rows)
        @include('components.order-table', ['rows' => $rows, 'transactions' => false])
    @else
        @include('components.empty', [
            'heading' => 'No orders found',
            'text' => $status ? 'Try another payment status.' : 'Create your first order from the product catalog.',
        ])
    @endif

    @include('components.pagination', compact('page', 'pages', 'status'))
</section>
@endsection
