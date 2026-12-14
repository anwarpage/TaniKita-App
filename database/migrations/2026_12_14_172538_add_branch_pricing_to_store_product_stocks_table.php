<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('store_product_stocks', function (Blueprint $table) {
            $table->unsignedInteger('price')->nullable()->after('is_available');
            $table->boolean('is_flash_sale')->nullable()->after('price');
            $table->unsignedInteger('flash_sale_price')->nullable()->after('is_flash_sale');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_product_stocks', function (Blueprint $table) {
            $table->dropColumn(['price', 'is_flash_sale', 'flash_sale_price']);
        });
    }
};
