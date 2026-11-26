<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stok opname: stok sistem disamakan dengan hasil hitung fisik.
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique(); // SO-YYYYMMDD-00001
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('system_stock');
            $table->unsignedInteger('counted_stock');
            $table->integer('difference'); // positif = stok bertambah, negatif = berkurang
            $table->unsignedBigInteger('unit_cost')->nullable(); // modal batch baru (hanya kalau bertambah)
            $table->unsignedBigInteger('total_cost')->default(0); // nilai modal dari selisih
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
