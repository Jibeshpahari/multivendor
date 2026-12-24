<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $this->user()?->role === 'admin' && (!$product || $product->exists);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'charge_tax' => $this->boolean('charge_tax'),
            'continue_selling' => $this->boolean('continue_selling'),
        ]);
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $ignoreId = $product?->id ?? $this->input('product_id');

        return [
            'product_id' => ['nullable', 'uuid', 'exists:products,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'brand' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'charge_tax' => ['boolean'],
            'stock' => ['required', 'integer', 'min:0'],
            'continue_selling' => ['boolean'],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->ignore($ignoreId),
            ],
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where(fn($query) => $query
                    ->where('status', 'approved')
                    ->where('is_active', true)),
            ],
            'vendor_id' => ['required', Rule::exists('users', 'id')->where('role', 'vendor')],
            'ship_type' => ['required', Rule::in(['physical', 'digital'])],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'weight_unit' => ['nullable', 'string', 'max:10'],
            'length' => ['nullable', 'numeric', 'min:0'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'dimension_unit' => ['nullable', 'string', 'max:10'],
            'status' => ['required', Rule::in(['draft', 'pending_approval', 'active'])],
        ];
    }
}
