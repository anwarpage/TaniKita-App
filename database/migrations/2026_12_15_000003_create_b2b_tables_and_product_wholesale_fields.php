<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedSmallInteger('b2b_min_qty')->default(5)->after('is_active');
            $table->unsignedInteger('b2b_price')->nullable()->after('b2b_min_qty');
        });

        Schema::create('b2b_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('preferred_store_id')->constrained('stores')->restrictOnDelete();
            $table->string('company_name', 160);
            $table->string('business_type', 40); // cafe, restaurant, catering, warung, hotel, reseller
            $table->string('pic_name', 120);
            $table->string('pic_phone', 30);
            $table->string('tax_id', 60)->nullable();
            $table->text('business_address');
            $table->unsignedBigInteger('estimated_monthly_spend')->default(0);
            $table->string('status', 30)->default('pending'); // pending, approved, rejected, suspended
            $table->string('rejection_reason', 255)->nullable();
            $table->unsignedTinyInteger('discount_percent')->default(8);
            $table->unsignedSmallInteger('payment_term_days')->default(0); // 0 = prepaid, 7 = NET 7, 14 = NET 14
            $table->unsignedBigInteger('credit_limit')->default(0);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('b2b_quotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('b2b_profile_id')->nullable()->constrained('b2b_profiles')->nullOnDelete();
            $table->string('company_name', 160);
            $table->string('contact_name', 120);
            $table->string('contact_phone', 30);
            $table->text('items_summary');
            $table->date('requested_delivery_date')->nullable();
            $table->string('status', 30)->default('new'); // new, reviewed, quoted, closed
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('b2b_quotes');
        Schema::dropIfExists('b2b_profiles');

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['b2b_min_qty', 'b2b_price']);
        });
    }
};
