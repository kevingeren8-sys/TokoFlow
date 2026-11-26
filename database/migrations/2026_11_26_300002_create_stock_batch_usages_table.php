<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catatan batch mana saja yang diambil (FIFO) oleh barang keluar, stok opname, dan nanti penjualan.
        Schema::create('stock_batch_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_batch_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_cost');
            $table->foreignId('stock_out_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('stock_adjustment_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_batch_usages');
    }
};
