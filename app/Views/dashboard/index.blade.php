@extends('layouts.app')

@section('content')
@php
$metricCards = [
    ['label' => 'Total orders', 'value' => $metrics['total']],
    ['label' => 'Paid orders', 'value' => $metrics['paid']],
    ['label' => 'Unpaid orders', 'value' => $metrics['unpaid']],
    ['label' => 'Successful payments', 'value' => rupiah($metrics['amount']), 'emphasized' => true],
];
@endphp
<div class="heading">
    <div>
        <p class="eyebrow">Workspace overview</p>
        <h1>Dashboard</h1>
        <p>A clear view of your orders and payments.</p>
    </div>
    @include('components.button', [
        'label' => 'Create order',
        'url' => '/orders/create',
        'glyph' => 'plus',
    ])
</div>

<section class="metrics" aria-label="Order totals">
    @foreach ($metricCards as $card)
        @include('components.card', $card)
    @endforeach
</section>

<div class="dashboard-body">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Payment activity</h2>
                <p>Latest payment attempts across your orders.</p>
            </div>
            <a class="section-link" href="/orders">View orders @include('components.icon', ['name' => 'chevron-right'])</a>
        </div>

        @if ($recent)
            @include('components.order-table', ['rows' => $recent, 'transactions' => true])
        @else
            @include('components.empty', [
                'heading' => 'No transactions yet',
                'text' => 'Your payments will appear here after checkout.',
                'glyph' => 'receipt',
            ])
        @endif
    </section>

    <section class="panel distribution">
        <div class="panel-head">
            <div><h2>Order status</h2><p>Across all {{ $metrics['total'] }} orders.</p></div>
        </div>

        <div class="status-overview">
            <span class="metric-title">Orders paid</span>
            <strong>{{ $metrics['paid'] }}<small> / {{ $metrics['total'] }}</small></strong>
            <div class="status-bar" aria-hidden="true">
                @foreach ($metrics['distribution'] as $status => $count)
                    <span class="segment-{{ $status }}" style="width:{{ $metrics['total'] ? $count * 100 / $metrics['total'] : 0 }}%"></span>
                @endforeach
            </div>
        </div>

        <ul class="legend">
            @foreach ($metrics['distribution'] as $status => $count)
                <li>
                    @include('components.badge', ['status' => $status])
                    <strong>{{ $count }}</strong>
                </li>
            @endforeach
        </ul>
        <p class="distribution-note">Each order is counted once, including orders with more than one payment attempt.</p>
    </section>
</div>
@endsection
