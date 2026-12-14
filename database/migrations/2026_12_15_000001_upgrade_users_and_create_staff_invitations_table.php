<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('role');
            $table->foreignId('assigned_store_id')
                ->nullable()
                ->after('is_active')
                ->constrained('stores')
                ->nullOnDelete();
            $table->index(['role', 'is_active']);
        });

        DB::table('users')
            ->where('role', 'admin')
            ->update(['role' => 'super_admin']);

        Schema::create('staff_invitations', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 160)->index();
            $table->string('name', 120);
            $table->string('role', 40);
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->string('token', 64)->unique();
            $table->foreignId('invited_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_invitations');

        DB::table('users')
            ->where('role', 'super_admin')
            ->update(['role' => 'admin']);

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role', 'is_active']);
            $table->dropConstrainedForeignId('assigned_store_id');
            $table->dropColumn('is_active');
        });
    }
};
