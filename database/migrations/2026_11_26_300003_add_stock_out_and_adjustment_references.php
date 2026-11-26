<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('stock_out_id')->nullable()->after('purchase_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_adjustment_id')->nullable()->after('stock_out_id')->constrained()->restrictOnDelete();
        });

        // Batch baru dari stok opname (stok bertambah).
        Schema::table('stock_batches', function (Blueprint $table) {
            $table->foreignId('stock_adjustment_id')->nullable()->after('purchase_item_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_adjustment_id');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_adjustment_id');
            $table->dropConstrainedForeignId('stock_out_id');
        });
    }
};
