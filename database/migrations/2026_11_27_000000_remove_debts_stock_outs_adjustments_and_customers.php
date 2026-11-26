<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyederhanakan aplikasi: fitur utang & piutang, pelanggan, barang keluar, dan stok opname dihapus.
 * Penjualan jadi tunai saja dan barang masuk jadi lunas saja.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Utang & piutang
        Schema::dropIfExists('payable_payments');
        Schema::dropIfExists('receivable_payments');
        Schema::dropIfExists('payables');
        Schema::dropIfExists('receivables');

        // Riwayat pemakaian batch dan riwayat stok dari barang keluar / stok opname ikut dihapus.
        DB::table('stock_batch_usages')->whereNull('sale_item_id')->delete();
        DB::table('stock_movements')->whereIn('type', ['stock_out', 'adjustment'])->delete();

        Schema::table('stock_batch_usages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_out_id');
            $table->dropConstrainedForeignId('stock_adjustment_id');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_out_id');
            $table->dropConstrainedForeignId('stock_adjustment_id');
        });

        // Batch hasil stok opname tetap ada (stoknya nyata), hanya tautannya yang dilepas.
        Schema::table('stock_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_adjustment_id');
        });

        // Penjualan kredit lama dianggap sudah dibayar pas, karena sekarang semua penjualan tunai.
        DB::table('sales')->where('payment_type', 'kredit')->update([
            'paid_amount' => DB::raw('total'),
            'change_amount' => 0,
        ]);

        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn('payment_type');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn('payment_type');
        });

        Schema::dropIfExists('customers');
        Schema::dropIfExists('stock_outs');
        Schema::dropIfExists('stock_adjustments');
    }

    /**
     * Mengembalikan struktur tabel dan kolom (datanya tidak bisa kembali).
     */
    public function down(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->index();
            $table->string('phone', 20)->nullable();
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('stock_outs', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('reason', 30)->index();
            $table->date('out_date')->index();
            $table->unsignedBigInteger('total_cost')->default(0);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('system_stock');
            $table->unsignedInteger('counted_stock');
            $table->integer('difference');
            $table->unsignedBigInteger('unit_cost')->nullable();
            $table->unsignedBigInteger('total_cost')->default(0);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->string('payment_type', 10)->default('lunas');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('payment_type', 10)->default('tunai');
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::table('stock_batches', function (Blueprint $table) {
            $table->foreignId('stock_adjustment_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('stock_out_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('stock_adjustment_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::table('stock_batch_usages', function (Blueprint $table) {
            $table->foreignId('stock_out_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('stock_adjustment_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::create('payables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->date('due_date')->index();
            $table->string('status', 20)->index();
            $table->timestamps();
        });

        Schema::create('receivables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('sale_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->date('due_date')->index();
            $table->string('status', 20)->index();
            $table->timestamps();
        });

        foreach (['payable', 'receivable'] as $kind) {
            Schema::create("{$kind}_payments", function (Blueprint $table) use ($kind) {
                $table->id();
                $table->foreignId("{$kind}_id")->constrained()->restrictOnDelete();
                $table->date('payment_date');
                $table->unsignedBigInteger('amount');
                $table->string('note')->nullable();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->timestamps();
            });
        }
    }
};
