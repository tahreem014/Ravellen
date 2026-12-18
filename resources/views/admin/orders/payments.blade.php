@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h5 class="mb-0">{{ $title }}</h5>
        <span class="text-muted small">Easypaisa screenshots sent by customers at checkout</span>
    </div>

    <div class="admin-card card">
        <div class="table-responsive">
            <table class="table table-stack align-middle mb-0">
                <thead>
                    <tr>
                        <th>Screenshot</th>
                        <th>Tracking #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Amount (PKR)</th>
                        <th>Payment</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td data-label="Screenshot">
                                <a href="{{ $order->payment_screenshot_url }}" target="_blank" rel="noopener">
                                    <img src="{{ $order->payment_screenshot_url }}" alt="Payment screenshot for {{ $order->tracking_number }}"
                                         class="rounded border" style="width:64px;height:64px;object-fit:cover;">
                                </a>
                            </td>
                            <td class="stack-title">{{ $order->tracking_number ?? '—' }}</td>
                            <td data-label="Customer">{{ $order->user?->name ?? $order->shipping_name }}</td>
                            <td data-label="Date">{{ $order->order_date?->format('M j, Y H:i') }}</td>
                            <td data-label="Amount (PKR)">{{ number_format($order->initialPaymentAmount()) }}</td>
                            <td data-label="Payment"><span class="badge bg-{{ $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'failed' ? 'danger' : 'warning') }}">{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</span></td>
                            <td class="text-end stack-actions">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    @if ($order->isAwaitingInitialPayment())
                                        <form method="POST" action="{{ route('admin.orders.confirm-payment', $order->id) }}">@csrf
                                            <button class="btn btn-sm btn-success">Confirm</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.orders.reject-payment', $order->id) }}" onsubmit="return confirm('Reject this payment and cancel the order?')">@csrf
                                            <button class="btn btn-sm btn-outline-danger">Reject</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-sm btn-outline-secondary"><i class="ri-eye-line"></i> View</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No payment screenshots yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
