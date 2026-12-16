@extends('Admin.layout.app')

@push('css')
    <style>
        .table thead th {
            padding: 12px !important;
        }
    </style>
@endpush


@section('content')
    @php
        $formItems = old('items');
        if ($formItems === null) {
            $formItems = $order->exists
                ? $order->items->map(fn ($item) => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                ])->all()
                : [[]];
        }
    @endphp

    <form method="POST" action="{{ route('admin.orders.save', $order->exists ? $order : null) }}" id="order-form">
        @csrf
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card p-4 mb-3">
                    <h2 class="fs-6 fw-semibold mb-3">Order details</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="order-number">Order number</label>
                            <input class="form-control" id="order-number" value="{{ $order->order_number ?? 'Assigned when saved' }}"
                                readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="user-id">Customer</label>
                            <select class="form-select" name="user_id" id="user-id">
                                <option value="">Guest customer</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" @selected(old('user_id', $order->user_id) === $customer->id)>
                                        {{ $customer->name }} ({{ $customer->email }})
                                    </option>
                                @endforeach
                            </select>
                            @error('user_id')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="status">Order status</label>
                            <select class="form-select" name="status" id="status" required>
                                @foreach ($orderStatuses as $status)
                                    <option value="{{ $status }}" @selected(old('status', $order->status ?? 'pending') === $status)>
                                        {{ str($status)->replace('_', ' ')->title() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('status')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="payment-status">Payment status</label>
                            <select class="form-select" name="payment_status" id="payment-status" required>
                                @foreach ($paymentStatuses as $status)
                                    <option value="{{ $status }}" @selected(old('payment_status', $order->payment_status ?? 'pending') === $status)>
                                        {{ str($status)->replace('_', ' ')->title() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('payment_status')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="currency">Currency</label>
                            <input class="form-control text-uppercase" name="currency" id="currency" maxlength="3"
                                value="{{ old('currency', $order->currency ?? 'INR') }}" required>
                            @error('currency')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="card p-4 mb-3">
                    <h2 class="fs-6 fw-semibold mb-3">Items</h2>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th style="width: 110px">Quantity</th>
                                    <th style="width: 150px">Unit price</th>
                                    <th style="width: 120px">Line total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="order-items">
                                @foreach ($formItems as $index => $item)
                                    <tr data-order-item>
                                        <td>
                                            @if (!empty($item['id']))
                                                <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item['id'] }}">
                                            @endif
                                            <select class="form-select" name="items[{{ $index }}][product_id]" data-product
                                                @if (empty($item['id']) || !empty($item['product_id'])) required @endif>
                                                <option value="">Choose product</option>
                                                @if (!empty($item['id']) && empty($item['product_id']))
                                                    <option value="" selected>Deleted product: {{ $item['product_name'] ?? 'Product unavailable' }}</option>
                                                @endif
                                                @foreach ($products as $product)
                                                    <option value="{{ $product->id }}" data-price="{{ $product->price }}"
                                                        @selected(($item['product_id'] ?? '') === $product->id)>
                                                        {{ $product->name }}{{ $product->sku ? ' — ' . $product->sku : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error("items.$index.product_id")<div class="text-danger small">{{ $message }}</div>@enderror
                                        </td>
                                        <td>
                                            <input class="form-control" type="number" min="1" max="100000"
                                                name="items[{{ $index }}][quantity]" value="{{ old("items.$index.quantity", $item['quantity'] ?? 1) }}"
                                                data-quantity required>
                                            @error("items.$index.quantity")<div class="text-danger small">{{ $message }}</div>@enderror
                                        </td>
                                        <td>
                                            <input class="form-control" type="number" min="0" step="0.01"
                                                name="items[{{ $index }}][unit_price]" value="{{ old("items.$index.unit_price", $item['unit_price'] ?? '') }}"
                                                data-unit-price required>
                                            @error("items.$index.unit_price")<div class="text-danger small">{{ $message }}</div>@enderror
                                        </td>
                                        <td class="text-nowrap" data-line-total>0.00</td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-danger" type="button" data-remove-item aria-label="Remove item">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('items')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    <button class="btn btn-sm btn-outline-primary align-self-start" type="button" id="add-order-item">
                        <i class="fa-solid fa-plus me-1"></i>Add item
                    </button>
                    <div class="text-end mt-3">
                        <div>Items subtotal: <strong id="items-subtotal">0.00</strong></div>
                    </div>
                </div>

                <div class="card p-4 mb-3">
                    <h2 class="fs-6 fw-semibold mb-3">Shipping address</h2>
                    <div class="row g-3">
                        @foreach ([
                            'shipping_name' => ['Name', 'text', 6],
                            'shipping_phone' => ['Phone', 'text', 6],
                            'shipping_address_line_1' => ['Address line 1', 'text', 6],
                            'shipping_address_line_2' => ['Address line 2', 'text', 6],
                            'shipping_city' => ['City', 'text', 4],
                            'shipping_state' => ['State / Province', 'text', 4],
                            'shipping_postal_code' => ['Postal code', 'text', 4],
                            'shipping_country' => ['Country code', 'text', 4],
                        ] as $field => [$label, $type, $width])
                            <div class="col-md-{{ $width }}">
                                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                <input class="form-control" type="{{ $type }}" name="{{ $field }}" id="{{ $field }}"
                                    value="{{ old($field, $order->{$field}) }}" @if (str_ends_with($field, 'country')) maxlength="2" @endif>
                                @error($field)<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card p-4 mb-3">
                    <h2 class="fs-6 fw-semibold mb-3">Billing address</h2>
                    <div class="row g-3">
                        @foreach ([
                            'billing_name' => ['Name', 6],
                            'billing_phone' => ['Phone', 6],
                            'billing_address_line_1' => ['Address line 1', 6],
                            'billing_address_line_2' => ['Address line 2', 6],
                            'billing_city' => ['City', 4],
                            'billing_state' => ['State / Province', 4],
                            'billing_postal_code' => ['Postal code', 4],
                            'billing_country' => ['Country code', 4],
                        ] as $field => [$label, $width])
                            <div class="col-md-{{ $width }}">
                                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                <input class="form-control" name="{{ $field }}" id="{{ $field }}"
                                    value="{{ old($field, $order->{$field}) }}" @if (str_ends_with($field, 'country')) maxlength="2" @endif>
                                @error($field)<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card p-4 mb-3">
                    <label class="form-label" for="customer-note">Customer note</label>
                    <textarea class="form-control" name="customer_note" id="customer-note" rows="3">{{ old('customer_note', $order->customer_note) }}</textarea>
                    @error('customer_note')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card p-4">
                    <h2 class="fs-6 fw-semibold mb-3">Totals</h2>
                    @foreach ([
                        'discount_total' => 'Discount',
                        'tax_total' => 'Tax',
                        'shipping_total' => 'Shipping',
                    ] as $field => $label)
                        <div class="mb-3">
                            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                            <input class="form-control" type="number" min="0" step="0.01" name="{{ $field }}"
                                id="{{ $field }}" value="{{ old($field, $order->{$field} ?? '0.00') }}" data-adjustment required>
                            @error($field)<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <span>Order total</span>
                        <strong id="order-total">0.00</strong>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Save Order</button>
                    <a class="btn btn-link mt-2" href="{{ route('admin.orders.index') }}">Cancel</a>
                </div>
            </div>
        </div>
    </form>

    <template id="order-item-template">
        <tr data-order-item>
            <td>
                <select class="form-select" name="items[__INDEX__][product_id]" data-product required>
                    <option value="">Choose product</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" data-price="{{ $product->price }}">
                            {{ $product->name }}{{ $product->sku ? ' — ' . $product->sku : '' }}
                        </option>
                    @endforeach
                </select>
            </td>
            <td><input class="form-control" type="number" min="1" max="100000"
                    name="items[__INDEX__][quantity]" value="1" data-quantity required></td>
            <td><input class="form-control" type="number" min="0" step="0.01"
                    name="items[__INDEX__][unit_price]" data-unit-price required></td>
            <td class="text-nowrap" data-line-total>0.00</td>
            <td><button class="btn btn-sm btn-outline-danger" type="button" data-remove-item aria-label="Remove item">
                    <i class="fa-solid fa-trash"></i>
                </button></td>
        </tr>
    </template>
@endsection

@push('js')
    <script>
        (() => {
            const rows = document.getElementById('order-items');
            const template = document.getElementById('order-item-template');
            let nextIndex = {{ count($formItems) }};

            const amount = (value) => {
                const parsed = Number.parseFloat(value);
                return Number.isFinite(parsed) ? parsed : 0;
            };

            document.getElementById('currency').addEventListener('input', (event) => {
                event.target.value = event.target.value.toUpperCase();
            });

            function updateTotals() {
                let subtotal = 0;
                rows.querySelectorAll('[data-order-item]').forEach((row) => {
                    const quantity = amount(row.querySelector('[data-quantity]').value);
                    const price = amount(row.querySelector('[data-unit-price]').value);
                    const lineTotal = quantity * price;
                    subtotal += lineTotal;
                    row.querySelector('[data-line-total]').textContent = lineTotal.toFixed(2);
                });

                document.getElementById('items-subtotal').textContent = subtotal.toFixed(2);
                const discount = amount(document.getElementById('discount_total').value);
                const tax = amount(document.getElementById('tax_total').value);
                const shipping = amount(document.getElementById('shipping_total').value);
                document.getElementById('order-total').textContent =
                    Math.max(0, subtotal - discount + tax + shipping).toFixed(2);
            }

            document.getElementById('add-order-item').addEventListener('click', () => {
                const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
                rows.insertAdjacentHTML('beforeend', html);
                updateTotals();
            });

            rows.addEventListener('change', (event) => {
                if (event.target.matches('[data-product]')) {
                    const selected = event.target.selectedOptions[0];
                    const priceInput = event.target.closest('[data-order-item]').querySelector('[data-unit-price]');
                    priceInput.value = selected.dataset.price || '';
                }
                updateTotals();
            });

            rows.addEventListener('input', updateTotals);
            rows.addEventListener('click', (event) => {
                const removeButton = event.target.closest('[data-remove-item]');
                if (removeButton) {
                    removeButton.closest('[data-order-item]').remove();
                    updateTotals();
                }
            });

            document.querySelectorAll('[data-adjustment]').forEach((input) => {
                input.addEventListener('input', updateTotals);
            });

            updateTotals();
        })();
    </script>
@endpush
