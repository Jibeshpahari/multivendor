<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignUuid('vendor_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('approved')->after('slug');
            $table->text('rejection_reason')->nullable()->after('status');
            $table->index(['vendor_id', 'status']);
            $table->index(['status', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['vendor_id', 'status']);
            $table->dropIndex(['status', 'is_active']);
            $table->dropForeign(['vendor_id']);
            $table->dropColumn(['vendor_id', 'status', 'rejection_reason']);
        });
    }
};
