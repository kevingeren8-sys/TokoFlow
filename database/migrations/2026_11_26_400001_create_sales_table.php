<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique(); // INV-YYYYMMDD-00001
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // kasir
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete(); // hanya untuk kredit
            $table->string('payment_type', 10); // tunai / kredit
            $table->unsignedBigInteger('total'); // omzet
            $table->unsignedBigInteger('paid_amount')->default(0); // uang diterima (tunai)
            $table->unsignedBigInteger('change_amount')->default(0); // kembalian
            $table->unsignedBigInteger('total_cost')->default(0); // HPP FIFO
            $table->string('status', 20)->index(); // selesai / dibatalkan
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            // Snapshot: struk lama tetap sama walaupun produk diubah nanti.
            $table->string('product_name', 150);
            $table->string('product_code', 50);
            $table->string('unit', 20);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('total_cost')->default(0); // HPP FIFO baris ini
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
