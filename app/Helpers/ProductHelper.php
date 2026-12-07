<?php

namespace App\Helpers;

use App\Models\Product;
use Illuminate\Support\Str;

class ProductHelper
{
    public static function uniqueSlug(string $name, ?Product $product = null): string
    {
        $slug = Str::slug($name) ?: 'product';
        $candidate = $slug;
        $suffix = 1;

        while (
            Product::query()
                ->where('slug', $candidate)
                ->when($product, fn ($query) => $query->where('id', '!=', $product->getKey()))
                ->exists()
        ) {
            $candidate = $slug . '-' . $suffix++;
        }

        return $candidate;
    }
}
