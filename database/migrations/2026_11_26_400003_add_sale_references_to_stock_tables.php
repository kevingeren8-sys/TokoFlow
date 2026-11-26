<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Batch mana yang dipakai baris penjualan (dipakai lagi saat void).
        Schema::table('stock_batch_usages', function (Blueprint $table) {
            $table->foreignId('sale_item_id')->nullable()->after('unit_cost')->constrained()->restrictOnDelete();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('sale_id')->nullable()->after('purchase_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sale_id');
        });

        Schema::table('stock_batch_usages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sale_item_id');
        });
    }
};
