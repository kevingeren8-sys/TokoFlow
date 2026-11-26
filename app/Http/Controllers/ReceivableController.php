<?php

namespace App\Http\Controllers;

use App\Enums\DebtStatus;
use App\Http\Requests\StoreDebtPaymentRequest;
use App\Models\Receivable;
use App\Services\DebtPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// Piutang pelanggan ke toko (dari penjualan kredit).
class ReceivableController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status', DebtStatus::BelumLunas->value),
            'due' => $request->input('due'),
        ];

        $receivables = Receivable::query()
            ->with(['customer', 'sale'])
            ->when($filters['status'] !== 'semua', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['due'] === 'overdue', fn ($query) => $query->overdue())
            ->when($filters['due'] === 'soon', fn ($query) => $query->dueSoon())
            ->when($filters['search'], function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereHas('customer', fn ($query) => $query->whereLike('name', "%{$search}%"))
                        ->orWhereHas('sale', fn ($query) => $query->whereLike('number', "%{$search}%"));
                });
            })
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('receivables.index', [
            'receivables' => $receivables,
            'filters' => $filters,
            'statuses' => DebtStatus::cases(),
            'summary' => [
                'remaining' => (int) Receivable::unpaid()->sum(DB::raw('amount - paid_amount')),
                'unpaid_count' => Receivable::unpaid()->count(),
                'overdue_remaining' => (int) Receivable::overdue()->sum(DB::raw('amount - paid_amount')),
                'overdue_count' => Receivable::overdue()->count(),
            ],
        ]);
    }

    public function show(Receivable $receivable): View
    {
        $receivable->load(['customer', 'sale', 'payments.user']);

        return view('receivables.show', compact('receivable'));
    }

    public function storePayment(StoreDebtPaymentRequest $request, Receivable $receivable, DebtPaymentService $paymentService): RedirectResponse
    {
        $paymentService->payReceivable($receivable, $request->validated(), $request->user());

        $message = $receivable->fresh()->isUnpaid()
            ? 'Pembayaran berhasil dicatat.'
            : 'Pembayaran berhasil dicatat. Piutang sudah lunas.';

        return redirect()->route('receivables.show', $receivable)->with('success', $message);
    }
}
