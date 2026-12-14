<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->string('region', 80)->default('Kota Banjarmasin')->after('city');
            $table->decimal('latitude', 10, 7)->nullable()->after('opening_hours');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->unsignedSmallInteger('coverage_radius_km')->default(15)->after('longitude');
            $table->boolean('is_hub')->default(false)->after('coverage_radius_km');

            $table->index('region');
        });

        Schema::table('b2b_quotes', function (Blueprint $table): void {
            $table->string('quote_number', 40)->nullable()->unique()->after('id');
            $table->string('contact_email', 120)->nullable()->after('contact_phone');
            $table->unsignedBigInteger('quoted_total')->nullable()->after('status');
            $table->foreignId('responded_by')->nullable()->after('admin_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at')->nullable()->after('responded_by');
        });

        // Backfill quote_number for existing RFQ rows
        DB::table('b2b_quotes')
            ->whereNull('quote_number')
            ->orderBy('id')
            ->get()
            ->each(function (object $row): void {
                DB::table('b2b_quotes')
                    ->where('id', $row->id)
                    ->update([
                        'quote_number' => 'RFQ-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('b2b_quotes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('responded_by');
            $table->dropColumn(['quote_number', 'contact_email', 'quoted_total', 'responded_at']);
        });

        Schema::table('stores', function (Blueprint $table): void {
            $table->dropIndex(['region']);
            $table->dropColumn(['region', 'latitude', 'longitude', 'coverage_radius_km', 'is_hub']);
        });
    }
};
