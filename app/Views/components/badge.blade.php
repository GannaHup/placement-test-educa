@php
$labels = [
    'unpaid' => 'Not started',
    'success' => 'Paid',
    'pending' => 'Pending',
    'failed' => 'Failed',
];
@endphp
<span class="status status-{{ $status }}">
    <i aria-hidden="true"></i>{{ $labels[$status] ?? $status }}
</span>
