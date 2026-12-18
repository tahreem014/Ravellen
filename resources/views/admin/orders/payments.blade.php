@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h5 class="mb-0">{{ $title }}</h5>
        <span class="text-muted small">Easypaisa screenshots sent by customers at checkout</span>
    </div>

    <div class="row g-3">
        @forelse ($orders as $order)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="admin-card card h-100">
                    <a href="{{ $order->payment_screenshot_url }}" target="_blank" rel="noopener">
                        <img src="{{ $order->payment_screenshot_url }}" alt="Payment screenshot for {{ $order->tracking_number }}"
                             class="card-img-top" style="height:220px;object-fit:cover;">
                    </a>
                    <div class="card-body">
                        <div class="fw-semibold">{{ $order->tracking_number }}</div>
                        <div class="small text-muted">{{ $order->user?->name ?? $order->shipping_name }}</div>
                        <div class="small text-muted">{{ $order->order_date?->format('d M Y H:i') }}</div>
                        <div class="mt-2">
                            PKR {{ number_format($order->initialPaymentAmount()) }}
                            <span class="badge bg-{{ $order->payment_status === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($order->payment_status) }}</span>
                        </div>
                        @if ($order->isAwaitingInitialPayment())
                            <div class="d-flex gap-2 mt-2">
                                <form method="POST" action="{{ route('admin.orders.confirm-payment', $order->id) }}">@csrf
                                    <button class="btn btn-sm btn-success">Confirm payment</button>
                                </form>
                                <form method="POST" action="{{ route('admin.orders.reject-payment', $order->id) }}" onsubmit="return confirm('Reject this payment and cancel the order?')">@csrf
                                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                            </div>
                        @endif
                        <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-sm btn-outline-primary mt-2">View order</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="admin-card card"><div class="card-body text-center text-muted">No payment screenshots yet.</div></div></div>
        @endforelse
    </div>

    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
