@php
$idColumn = $transactions ? 'order_id' : 'id';
$dateColumn = $transactions ? 'updated_at' : 'created_at';
$statusColumn = $transactions ? 'status' : 'payment_status';
$amountColumn = $transactions ? 'amount' : 'total_amount';
@endphp
<div class="order-table-wrap">
    <table class="table order-table mb-0" role="table">
        <caption class="visually-hidden">{{ $transactions ? 'Recent payment attempts' : 'Orders and payment statuses' }}</caption>
        <thead>
            <tr>
                <th scope="col">Order</th>
                <th scope="col">{{ $transactions ? 'Updated' : 'Created' }}</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr role="row">
                    <td class="order-cell" role="cell">
                        <a class="order-link" href="/orders/{{ (int) $row[$idColumn] }}">
                            {{ $row['order_number'] }}
                        </a>
                    </td>
                    <td class="date-cell" role="cell"><span class="visually-hidden">{{ $transactions ? 'Updated' : 'Created' }} </span>{{ local_date($row[$dateColumn]) }}</td>
                    <td class="status-cell" role="cell">@include('components.badge', ['status' => $row[$statusColumn]])</td>
                    <td class="text-end money amount-cell" role="cell">{{ rupiah($row[$amountColumn]) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
