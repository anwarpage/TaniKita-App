<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->timestamp('dispatched_at')->nullable()->after('estimated_eta_minutes');
            $table->timestamp('delivered_at')->nullable()->after('dispatched_at');
            $table->unsignedSmallInteger('actual_delivery_minutes')->nullable()->after('delivered_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'dispatched_at',
                'delivered_at',
                'actual_delivery_minutes',
            ]);
        });
    }
};
