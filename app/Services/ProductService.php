<?php

namespace App\Services;

use App\Helpers\ProductHelper;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function save(array $data, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($data, $product): Product {
            $data['slug'] = ProductHelper::uniqueSlug($data['name'], $product);

            if ($product) {
                $product->update($data);

                return $product->refresh();
            }

            return Product::create($data);
        });
    }
}
