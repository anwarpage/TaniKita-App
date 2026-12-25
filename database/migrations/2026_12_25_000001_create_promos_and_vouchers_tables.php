<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('code', 24)->index();
            $table->string('title', 140);
            $table->string('subtitle', 255)->nullable();
            $table->string('badge_text', 80)->nullable();
            $table->string('theme_gradient', 120)->default('from-[#135031] via-[#1B6B42] to-[#237E4F]');
            $table->string('voucher_code', 40)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('priority')->default(10);
            $table->timestamps();

            $table->index(['is_active', 'priority']);
        });

        Schema::create('promo_campaign_product', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('promo_campaign_id')->constrained('promo_campaigns')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('campaign_price')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['promo_campaign_id', 'product_id']);
        });

        Schema::create('vouchers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->string('type', 20)->default('fixed'); // percent, fixed, shipping
            $table->unsignedInteger('value');
            $table->unsignedInteger('max_discount')->nullable();
            $table->unsignedInteger('min_subtotal')->default(0);
            $table->string('courier_restriction', 40)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->unsignedSmallInteger('per_user_limit')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'is_public']);
        });

        Schema::create('voucher_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedInteger('discount_amount')->default(0);
            $table->timestamps();

            $table->index(['voucher_id', 'user_id']);
            $table->unique(['voucher_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('promo_campaign_product');
        Schema::dropIfExists('promo_campaigns');
    }
};
