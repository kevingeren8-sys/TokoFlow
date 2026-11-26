<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique(); // barcode kemasan atau kode otomatis TF0001
            $table->string('name', 150)->index();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('unit', 20);
            $table->unsignedBigInteger('selling_price'); // Rupiah, tanpa desimal
            $table->unsignedInteger('min_stock')->default(0);
            $table->integer('stock')->default(0); // hanya diubah lewat StockService (Tahap 3+)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
