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
            $table->string('invoice_number', 50)->nullable()->unique()->after('order_number');
            $table->timestamp('invoice_issued_at')->nullable()->after('paid_at');
            $table->string('midtrans_invoice_id', 80)->nullable()->after('midtrans_transaction_id');
            $table->string('midtrans_invoice_url', 500)->nullable()->after('midtrans_invoice_id');
            $table->string('midtrans_invoice_pdf_url', 500)->nullable()->after('midtrans_invoice_url');
        });

        // Backfill invoice number untuk pesanan yang sudah ada
        DB::table('orders')
            ->whereNull('invoice_number')
            ->orderBy('id')
            ->chunkById(100, function ($orders): void {
                foreach ($orders as $order) {
                    $suffix = preg_replace('/^TK-/', '', (string) $order->order_number);
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update([
                            'invoice_number' => 'INV-'.$suffix,
                            'invoice_issued_at' => $order->created_at ?? now(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'invoice_number',
                'invoice_issued_at',
                'midtrans_invoice_id',
                'midtrans_invoice_url',
                'midtrans_invoice_pdf_url',
            ]);
        });
    }
};
