<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku')->unique()->nullable()->after('name');
            $table->integer('low_stock_threshold')->default(10)->after('quantity_in_stock');
            $table->enum('status', ['active', 'inactive', 'discontinued'])->default('active')->after('low_stock_threshold');
            $table->string('image')->nullable()->after('status');
            $table->index(['sku', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['sku', 'status']);
            $table->dropColumn(['sku', 'low_stock_threshold', 'status', 'image']);
        });
    }
};
