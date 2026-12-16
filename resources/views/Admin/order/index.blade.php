@extends('Admin.layout.app')

@section('content')
    <div class="card filter-option-card p-3 mb-3">
        <form action="{{ route('admin.orders.index') }}" method="GET" autocomplete="off">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="order-search">Search orders</label>
                    <input class="form-control" id="order-search" name="q" value="{{ request('q') }}"
                        placeholder="Order number or customer">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="order-status">Order status</label>
                    <select class="form-select" id="order-status" name="status">
                        <option value="">All statuses</option>
                        @foreach (['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>
                                {{ str($status)->replace('_', ' ')->title() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="payment-status">Payment status</label>
                    <select class="form-select" id="payment-status" name="payment_status">
                        <option value="">All payment statuses</option>
                        @foreach (['pending', 'authorized', 'paid', 'failed', 'partially_refunded', 'refunded'] as $status)
                            <option value="{{ $status }}" @selected(request('payment_status') === $status)>
                                {{ str($status)->replace('_', ' ')->title() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-secondary bg-secondary-gradient btn-sm" type="submit">
                        <i class="fa-solid fa-filter me-1"></i>Filter
                    </button>
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.orders.index') }}">Clear</a>
                </div>
            </div>
        </form>
    </div>

    <div class="card p-3">
        <div class="card-header py-3 px-0 pt-0 d-flex justify-content-end">
            <a href="{{ route('admin.orders.add') }}" class="btn btn-primary bg-primary-gradient btn-sm">
                <i class="fa-solid fa-plus me-1"></i>Add Order
            </a>
        </div>

        <div class="card-body px-0 py-3">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Placed</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.orders.edit', $order) }}" class="fw-semibold">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td>{{ $order->user?->name ?? 'Guest customer' }}</td>
                                <td>{{ $order->items_count }}</td>
                                <td>{{ $order->currency }} {{ number_format((float) $order->grand_total, 2) }}</td>
                                <td>{{ str($order->status)->replace('_', ' ')->title() }}</td>
                                <td>{{ str($order->payment_status)->replace('_', ' ')->title() }}</td>
                                <td>{{ $order->placed_at?->format('d M Y, H:i') ?? $order->created_at?->format('d M Y, H:i') }}</td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary"
                                        href="{{ route('admin.orders.edit', $order) }}">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No orders found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer py-3">
            @include('admin.layout.components.pagination', ['items' => $orders])
        </div>
    </div>
@endsection
