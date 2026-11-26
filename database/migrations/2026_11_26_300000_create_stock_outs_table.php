<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Barang keluar tanpa penjualan (rusak, kedaluwarsa, hilang, retur, pemakaian sendiri).
        Schema::create('stock_outs', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique(); // BK-YYYYMMDD-00001
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('reason', 30)->index();
            $table->date('out_date')->index();
            $table->unsignedBigInteger('total_cost')->default(0); // modal FIFO yang hilang (kerugian)
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_outs');
    }
};
