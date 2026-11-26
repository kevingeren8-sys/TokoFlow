<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu batch = satu kelompok barang dengan harga modal yang sama (FIFO).
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->constrained()->restrictOnDelete(); // kosong untuk stok opname
            $table->unsignedBigInteger('unit_cost');
            $table->unsignedInteger('initial_quantity');
            $table->unsignedInteger('remaining');
            $table->date('received_at');
            $table->timestamps();

            $table->index(['product_id', 'remaining']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_batches');
    }
};
