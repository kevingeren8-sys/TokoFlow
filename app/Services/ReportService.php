<?php

namespace App\Services;

use App\Enums\SalePaymentType;
use App\Enums\StockOutReason;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Angka untuk dashboard dan laporan.
 * Penjualan yang di-void (dibatalkan) tidak pernah dihitung.
 *
 * Omzet = yang dibayar pelanggan (sales.total), HPP = modal FIFO (sales.total_cost),
 * estimasi laba kotor = omzet - HPP.
 */
class ReportService
{
    /**
     * Ringkasan untuk satu rentang tanggal (dari dan sampai ikut dihitung).
     */
    public function summary(Carbon $from, Carbon $to): array
    {
        $totals = $this->completedSales($from, $to)
            ->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(total), 0) as omzet, COALESCE(SUM(total_cost), 0) as hpp')
            ->first();

        $omzet = (int) $totals->omzet;
        $hpp = (int) $totals->hpp;
        $profit = $omzet - $hpp;

        return [
            'sales_count' => (int) $totals->sales_count,
            'omzet' => $omzet,
            'hpp' => $hpp,
            'profit' => $profit,
            'margin' => $omzet > 0 ? round($profit / $omzet * 100, 1) : 0,
            'stock_out_loss' => (int) $this->stockOuts($from, $to)->sum('total_cost'),
        ];
    }

    /**
     * Total per hari. Hari tanpa penjualan tetap ada dengan nilai 0.
     *
     * @return array<int, array{date: Carbon, sales_count: int, omzet: int, hpp: int, profit: int}>
     */
    public function dailyTotals(Carbon $from, Carbon $to): array
    {
        $rows = $this->completedSales($from, $to)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as sales_count, SUM(total) as omzet, SUM(total_cost) as hpp')
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy(fn ($row) => substr((string) $row->day, 0, 10));

        $days = [];
        for ($date = $from->copy()->startOfDay(); $date->lte($to); $date->addDay()) {
            $row = $rows->get($date->toDateString());
            $omzet = (int) ($row->omzet ?? 0);
            $hpp = (int) ($row->hpp ?? 0);

            $days[] = [
                'date' => $date->copy(),
                'sales_count' => (int) ($row->sales_count ?? 0),
                'omzet' => $omzet,
                'hpp' => $hpp,
                'profit' => $omzet - $hpp,
            ];
        }

        return $days;
    }

    /**
     * Produk terlaris menurut jumlah terjual.
     *
     * @return Collection<int, array{product: Product|null, name: string, unit: string, quantity: int, omzet: int, hpp: int, profit: int}>
     */
    public function bestSellers(Carbon $from, Carbon $to, int $limit = 10): Collection
    {
        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereIn('sales.id', $this->completedSales($from, $to)->select('id'))
            ->selectRaw('sale_items.product_id, SUM(sale_items.quantity) as quantity, SUM(sale_items.subtotal) as omzet, SUM(sale_items.total_cost) as hpp')
            ->groupBy('sale_items.product_id')
            ->orderByDesc('quantity')
            ->orderByDesc('omzet')
            ->limit($limit)
            ->get();

        $products = Product::whereIn('id', $rows->pluck('product_id'))->get()->keyBy('id');

        return $rows->map(function ($row) use ($products) {
            $product = $products->get($row->product_id);

            return [
                'product' => $product,
                'name' => $product?->name ?? 'Produk #'.$row->product_id,
                'unit' => $product?->unit ?? '',
                'quantity' => (int) $row->quantity,
                'omzet' => (int) $row->omzet,
                'hpp' => (int) $row->hpp,
                'profit' => (int) $row->omzet - (int) $row->hpp,
            ];
        });
    }

    /**
     * Omzet per jenis pembayaran (tunai / kredit).
     *
     * @return array<int, array{type: SalePaymentType, sales_count: int, omzet: int}>
     */
    public function salesByPaymentType(Carbon $from, Carbon $to): array
    {
        $rows = $this->completedSales($from, $to)
            ->selectRaw('payment_type, COUNT(*) as sales_count, SUM(total) as omzet')
            ->groupBy('payment_type')
            ->get()
            ->keyBy(fn ($row) => $row->getRawOriginal('payment_type'));

        return collect(SalePaymentType::cases())->map(fn (SalePaymentType $type) => [
            'type' => $type,
            'sales_count' => (int) ($rows->get($type->value)->sales_count ?? 0),
            'omzet' => (int) ($rows->get($type->value)->omzet ?? 0),
        ])->all();
    }

    /**
     * Kerugian barang keluar (modal FIFO) per alasan.
     *
     * @return array<int, array{reason: StockOutReason, quantity: int, loss: int}>
     */
    public function stockOutLossByReason(Carbon $from, Carbon $to): array
    {
        $rows = $this->stockOuts($from, $to)
            ->selectRaw('reason, SUM(quantity) as quantity, SUM(total_cost) as loss')
            ->groupBy('reason')
            ->get()
            ->keyBy(fn ($row) => $row->getRawOriginal('reason'));

        return collect(StockOutReason::cases())->map(fn (StockOutReason $reason) => [
            'reason' => $reason,
            'quantity' => (int) ($rows->get($reason->value)->quantity ?? 0),
            'loss' => (int) ($rows->get($reason->value)->loss ?? 0),
        ])->all();
    }

    /**
     * Penjualan seorang kasir hari ini (untuk dashboard kasir, tanpa HPP/laba).
     */
    public function cashierToday(User $user): array
    {
        $totals = $this->completedSales(today(), today())
            ->where('user_id', $user->id)
            ->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(total), 0) as omzet')
            ->first();

        return [
            'sales_count' => (int) $totals->sales_count,
            'omzet' => (int) $totals->omzet,
        ];
    }

    private function completedSales(Carbon $from, Carbon $to): Builder
    {
        return Sale::query()
            ->completed()
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }

    private function stockOuts(Carbon $from, Carbon $to): Builder
    {
        return StockOut::query()
            ->whereDate('out_date', '>=', $from->toDateString())
            ->whereDate('out_date', '<=', $to->toDateString());
    }
}
