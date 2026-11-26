<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Riwayat semua perubahan stok (hanya dibaca).
class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->input('search'),
            'type' => $request->input('type'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        $movements = StockMovement::query()
            ->with(['product', 'user', 'purchase', 'sale', 'stockOut', 'stockAdjustment'])
            ->when($filters['search'], fn ($query, $search) => $query->whereHas('product', fn ($query) => $query->search($search)))
            ->when($filters['type'], fn ($query, $type) => $query->where('type', $type))
            ->when($filters['date_from'], fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'], fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('stock-movements.index', [
            'movements' => $movements,
            'filters' => $filters,
            'types' => StockMovementType::cases(),
        ]);
    }
}
