<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku')->nullable()->unique()->after('brand');
            $table->decimal('price', 12, 2)->default(0)->after('sku');
            $table->decimal('compare_at_price', 12, 2)->nullable()->after('price');
            $table->text('notes')->nullable()->after('compare_at_price');
            $table->boolean('charge_tax')->default(true)->after('notes');
            $table->unsignedInteger('stock')->default(0)->after('charge_tax');
            $table->boolean('continue_selling')->default(true)->after('stock');
            $table->string('ship_type', 20)->default('physical')->after('continue_selling');
            $table->decimal('weight', 8, 2)->nullable()->after('ship_type');
            $table->string('weight_unit', 10)->default('kg')->after('weight');
            $table->decimal('length', 8, 2)->nullable()->after('weight_unit');
            $table->decimal('width', 8, 2)->nullable()->after('length');
            $table->decimal('height', 8, 2)->nullable()->after('width');
            $table->string('dimension_unit', 10)->default('cm')->after('height');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropColumn([
                'sku',
                'price',
                'compare_at_price',
                'notes',
                'charge_tax',
                'stock',
                'continue_selling',
                'ship_type',
                'weight',
                'weight_unit',
                'length',
                'width',
                'height',
                'dimension_unit',
            ]);
        });
    }
};
