<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('order_channel', 20)->default('retail')->after('store_id'); // retail, b2b
            $table->string('delivery_service', 30)->default('scheduled')->after('fulfillment_type'); // instant, scheduled, pickup, b2b_morning
            $table->foreignId('delivery_zone_id')->nullable()->after('delivery_service')->constrained('store_delivery_zones')->nullOnDelete();
            $table->date('delivery_date')->nullable()->after('delivery_slot');
            $table->string('pickup_code', 16)->nullable()->after('delivery_date');
            $table->foreignId('b2b_profile_id')->nullable()->after('user_id')->constrained('b2b_profiles')->nullOnDelete();
            $table->string('po_number', 50)->nullable()->after('invoice_number');
            $table->unsignedSmallInteger('payment_term_days')->default(0)->after('payment_method');
            $table->timestamp('payment_due_at')->nullable()->after('payment_term_days');

            $table->index(['order_channel', 'order_status']);
            $table->index(['payment_status', 'paid_at']);
            $table->index(['store_id', 'created_at']);
            $table->index('b2b_profile_id');
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->string('subscription_code', 40)->nullable()->unique()->after('id');
            $table->string('billing_cycle', 20)->default('monthly')->after('plan_slug');
            $table->unsignedInteger('price_per_month')->default(0)->after('price_per_week');
            $table->unsignedInteger('price_per_week')->nullable()->default(0)->change();
            $table->string('delivery_slot', 60)->default('Pagi (08:00 - 11:00 WITA)')->after('delivery_day');
            $table->unsignedTinyInteger('deliveries_per_month')->default(4)->after('delivery_slot');
            $table->unsignedTinyInteger('deliveries_remaining')->default(4)->after('deliveries_per_month');
            $table->date('next_delivery_date')->nullable()->after('deliveries_remaining');
            $table->timestamp('current_period_start')->nullable()->after('next_delivery_date');
            $table->timestamp('current_period_end')->nullable()->after('current_period_start');
            $table->string('payment_status', 20)->default('unpaid')->after('status');
            $table->string('payment_method', 40)->nullable()->after('payment_status');
            $table->string('snap_token')->nullable()->after('payment_method');
            $table->string('midtrans_transaction_id')->nullable()->after('snap_token');
            $table->json('midtrans_response')->nullable()->after('midtrans_transaction_id');
            $table->timestamp('paid_at')->nullable()->after('midtrans_response');
            $table->index(['store_id', 'status']);
            $table->index('payment_status');
        });

        DB::table('subscriptions')->where('price_per_month', 0)->update([
            'price_per_month' => DB::raw('COALESCE(price_per_week, 0) * 4'),
        ]);

        Schema::create('tanibox_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->unsignedTinyInteger('sequence_number')->default(1);
            $table->date('scheduled_date');
            $table->string('status', 30)->default('scheduled'); // scheduled, preparing, out_for_delivery, delivered, skipped
            $table->timestamp('delivered_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'scheduled_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tanibox_deliveries');

        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropIndex(['store_id', 'status']);
            $table->dropIndex(['payment_status']);
            $table->dropColumn([
                'subscription_code',
                'billing_cycle',
                'price_per_month',
                'delivery_slot',
                'deliveries_per_month',
                'deliveries_remaining',
                'next_delivery_date',
                'current_period_start',
                'current_period_end',
                'payment_status',
                'payment_method',
                'snap_token',
                'midtrans_transaction_id',
                'midtrans_response',
                'paid_at',
            ]);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['order_channel', 'order_status']);
            $table->dropIndex(['payment_status', 'paid_at']);
            $table->dropIndex(['store_id', 'created_at']);
            $table->dropIndex(['b2b_profile_id']);
            $table->dropConstrainedForeignId('delivery_zone_id');
            $table->dropConstrainedForeignId('b2b_profile_id');
            $table->dropColumn([
                'order_channel',
                'delivery_service',
                'delivery_date',
                'pickup_code',
                'po_number',
                'payment_term_days',
                'payment_due_at',
            ]);
        });
    }
};
