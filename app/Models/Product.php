<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class Product extends Model
{

    use HasUuids;

    protected $primaryKey = 'id';

    protected $guarded = [];


    public function uniqueIds(): array
    {
        return ['id'];
    }

    #[Override]
    public function getRouteKeyName()
    {
        return 'id';
    }

    public function productMedia(): HasMany
    {
        return $this->hasMany(ProductMedia::class, 'product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
