<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const ORDER_STATUSES = [
        'pending',
        'confirmed',
        'processing',
        'shipped',
        'delivered',
        'cancelled',
        'refunded',
    ];

    private const PAYMENT_STATUSES = [
        'pending',
        'authorized',
        'paid',
        'failed',
        'partially_refunded',
        'refunded',
    ];

    private const MAX_AMOUNT_MINOR = 999999999999;

    public function index(Request $request)
    {
        $title = 'Orders';
        $nav = [
            ['name' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['name' => $title],
        ];

        $searchInput = $request->input('q', '');
        $search = is_string($searchInput) ? trim($searchInput) : '';
        $status = $request->input('status');
        $paymentStatus = $request->input('payment_status');

        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(function (Builder $query) use ($like) {
                    $query->where('order_number', 'like', $like)
                        ->orWhereHas('user', function (Builder $query) use ($like) {
                            $query->where('name', 'like', $like)
                                ->orWhere('email', 'like', $like);
                        });
                });
            })
            ->when(is_string($status) && in_array($status, self::ORDER_STATUSES, true), fn (Builder $query) => $query->where('status', $status))
            ->when(is_string($paymentStatus) && in_array($paymentStatus, self::PAYMENT_STATUSES, true), fn (Builder $query) => $query->where('payment_status', $paymentStatus))
            ->latest()
            ->paginate(min(100, max(5, $request->integer('per_page', 20))))
            ->withQueryString();

        return view('admin.order.index', compact('title', 'nav', 'orders'));
    }

    public function add()
    {
        $order = new Order;

        return $this->form($order, 'Create Order');
    }

    public function edit(Order $order)
    {
        $order->load('items');

        return $this->form($order, 'Edit Order');
    }

    public function save(Request $request, ?Order $order = null)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'uuid', Rule::exists('users', 'id')->where('role', 'user')],
            'status' => ['required', Rule::in(self::ORDER_STATUSES)],
            'payment_status' => ['required', Rule::in(self::PAYMENT_STATUSES)],
            'currency' => ['required', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'discount_total' => ['required', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'tax_total' => ['required', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'shipping_total' => ['required', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'shipping_name' => ['nullable', 'string', 'max:255'],
            'shipping_phone' => ['nullable', 'string', 'max:30'],
            'shipping_address_line_1' => ['nullable', 'string', 'max:255'],
            'shipping_address_line_2' => ['nullable', 'string', 'max:255'],
            'shipping_city' => ['nullable', 'string', 'max:100'],
            'shipping_state' => ['nullable', 'string', 'max:100'],
            'shipping_postal_code' => ['nullable', 'string', 'max:20'],
            'shipping_country' => ['nullable', 'string', 'size:2'],
            'billing_name' => ['nullable', 'string', 'max:255'],
            'billing_phone' => ['nullable', 'string', 'max:30'],
            'billing_address_line_1' => ['nullable', 'string', 'max:255'],
            'billing_address_line_2' => ['nullable', 'string', 'max:255'],
            'billing_city' => ['nullable', 'string', 'max:100'],
            'billing_state' => ['nullable', 'string', 'max:100'],
            'billing_postal_code' => ['nullable', 'string', 'max:20'],
            'billing_country' => ['nullable', 'string', 'size:2'],
            'customer_note' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => [
                'nullable',
                'integer',
                'distinct',
                ...($order?->exists
                    ? [Rule::exists('order_items', 'id')->where('order_id', $order->id)]
                    : ['prohibited']),
            ],
            'items.*.product_id' => ['nullable', 'uuid', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
        ]);

        $lineTotals = [];
        $subtotalMinor = 0;
        foreach ($validated['items'] as $index => $line) {
            $unitPriceMinor = $this->toMinorUnits($line['unit_price']);
            $quantity = (int) $line['quantity'];
            if ($unitPriceMinor > intdiv(self::MAX_AMOUNT_MINOR, $quantity)) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_price" => 'The line item total is too large.',
                ]);
            }

            $lineTotal = $unitPriceMinor * $quantity;
            if ($subtotalMinor > self::MAX_AMOUNT_MINOR - $lineTotal) {
                throw ValidationException::withMessages([
                    'items' => 'The order subtotal is too large.',
                ]);
            }

            $lineTotals[$index] = $lineTotal;
            $subtotalMinor += $lineTotal;
        }

        $discountMinor = $this->toMinorUnits($validated['discount_total']);
        $taxMinor = $this->toMinorUnits($validated['tax_total']);
        $shippingMinor = $this->toMinorUnits($validated['shipping_total']);

        if ($discountMinor > $subtotalMinor) {
            throw ValidationException::withMessages([
                'discount_total' => 'The discount cannot exceed the items subtotal.',
            ]);
        }

        $grandTotalMinor = $subtotalMinor - $discountMinor + $taxMinor + $shippingMinor;
        if ($grandTotalMinor > self::MAX_AMOUNT_MINOR) {
            throw ValidationException::withMessages([
                'shipping_total' => 'The order total is too large.',
            ]);
        }

        $savedOrder = DB::transaction(function () use (
            $validated,
            $order,
            $lineTotals,
            $subtotalMinor,
            $discountMinor,
            $taxMinor,
            $shippingMinor,
            $grandTotalMinor
        ) {
            $order ??= new Order;
            if (! $order->exists) {
                $order->order_number = $this->generateOrderNumber();
            }

            $order->fill([
                'user_id' => $validated['user_id'] ?? null,
                'status' => $validated['status'],
                'payment_status' => $validated['payment_status'],
                'currency' => strtoupper($validated['currency']),
                'subtotal' => $this->fromMinorUnits($subtotalMinor),
                'discount_total' => $this->fromMinorUnits($discountMinor),
                'tax_total' => $this->fromMinorUnits($taxMinor),
                'shipping_total' => $this->fromMinorUnits($shippingMinor),
                'grand_total' => $this->fromMinorUnits($grandTotalMinor),
                'shipping_name' => $validated['shipping_name'] ?? null,
                'shipping_phone' => $validated['shipping_phone'] ?? null,
                'shipping_address_line_1' => $validated['shipping_address_line_1'] ?? null,
                'shipping_address_line_2' => $validated['shipping_address_line_2'] ?? null,
                'shipping_city' => $validated['shipping_city'] ?? null,
                'shipping_state' => $validated['shipping_state'] ?? null,
                'shipping_postal_code' => $validated['shipping_postal_code'] ?? null,
                'shipping_country' => isset($validated['shipping_country']) ? strtoupper($validated['shipping_country']) : null,
                'billing_name' => $validated['billing_name'] ?? null,
                'billing_phone' => $validated['billing_phone'] ?? null,
                'billing_address_line_1' => $validated['billing_address_line_1'] ?? null,
                'billing_address_line_2' => $validated['billing_address_line_2'] ?? null,
                'billing_city' => $validated['billing_city'] ?? null,
                'billing_state' => $validated['billing_state'] ?? null,
                'billing_postal_code' => $validated['billing_postal_code'] ?? null,
                'billing_country' => isset($validated['billing_country']) ? strtoupper($validated['billing_country']) : null,
                'customer_note' => $validated['customer_note'] ?? null,
                'placed_at' => $order->placed_at ?? now(),
            ])->save();

            $products = Product::query()
                ->whereIn('id', collect($validated['items'])->pluck('product_id')->unique())
                ->get()
                ->keyBy('id');
            $existingItems = $order->items()->get()->keyBy('id');
            $retainedItemIds = [];

            foreach ($validated['items'] as $index => $line) {
                $item = isset($line['id'])
                    ? $existingItems->get((int) $line['id'])
                    : new OrderItem;

                if (isset($line['id']) && ! $item) {
                    throw ValidationException::withMessages([
                        "items.{$index}.id" => 'This item does not belong to the selected order.',
                    ]);
                }

                $product = isset($line['product_id']) ? $products->get($line['product_id']) : null;
                if (! $product && (! $item->exists || $item->product_id !== null)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'Choose a product for this order item.',
                    ]);
                }

                if ($product && $item->exists && $item->product_id !== $product->id) {
                    $item->status = 'pending';
                    $item->shipped_at = null;
                    $item->delivered_at = null;
                }

                $itemData = [
                    'quantity' => $line['quantity'],
                    'unit_price' => $this->fromMinorUnits($this->toMinorUnits($line['unit_price'])),
                    'discount_total' => '0.00',
                    'tax_total' => '0.00',
                    'total' => $this->fromMinorUnits($lineTotals[$index]),
                ];
                if ($product) {
                    $itemData += [
                        'vendor_id' => $product->vendor_id,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'sku' => $product->sku,
                    ];
                }

                $item->fill($itemData);
                $order->items()->save($item);
                $retainedItemIds[] = $item->id;
            }

            $order->items()->whereNotIn('id', $retainedItemIds)->delete();

            return $order;
        });

        return redirect()
            ->route('admin.orders.edit', $savedOrder)
            ->with('success', 'Order saved successfully.');
    }

    private function form(Order $order, string $title)
    {
        $nav = [
            ['name' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['name' => 'Order Listing', 'url' => route('admin.orders.index')],
            ['name' => $title],
        ];
        $customers = User::query()->where('role', 'user')->orderBy('name')->get(['id', 'name', 'email']);
        $products = Product::query()->orderBy('name')->get(['id', 'name', 'sku', 'price']);
        $orderStatuses = self::ORDER_STATUSES;
        $paymentStatuses = self::PAYMENT_STATUSES;

        return view('admin.order.form', compact(
            'title',
            'nav',
            'order',
            'customers',
            'products',
            'orderStatuses',
            'paymentStatuses',
        ));
    }

    private function generateOrderNumber(): string
    {
        do {
            $orderNumber = 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (Order::query()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }

    private function toMinorUnits(string|int|float $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function fromMinorUnits(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
