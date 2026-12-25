<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('courier_provider', 40)->default('taniexpress')->after('delivery_service');
            $table->string('courier_service_name', 80)->nullable()->after('courier_provider');
            $table->unsignedSmallInteger('estimated_eta_minutes')->nullable()->after('courier_service_name');
            $table->json('ml_pricing_snapshot')->nullable()->after('estimated_eta_minutes');
            $table->foreignId('voucher_id')->nullable()->after('discount_amount')->constrained('vouchers')->nullOnDelete();
            $table->string('voucher_code', 40)->nullable()->after('voucher_id');
            $table->unsignedInteger('voucher_discount')->default(0)->after('voucher_code');

            $table->index('courier_provider');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['courier_provider']);
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropColumn([
                'courier_provider',
                'courier_service_name',
                'estimated_eta_minutes',
                'ml_pricing_snapshot',
                'voucher_code',
                'voucher_discount',
            ]);
        });
    }
};
