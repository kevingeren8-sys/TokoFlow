<?php

namespace App\Http\Controllers;

use App\Enums\DebtStatus;
use App\Http\Requests\StoreDebtPaymentRequest;
use App\Models\Payable;
use App\Services\DebtPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// Utang toko ke supplier (dari barang masuk tempo).
class PayableController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status', DebtStatus::BelumLunas->value),
            'due' => $request->input('due'),
        ];

        $payables = Payable::query()
            ->with(['supplier', 'purchase'])
            ->when($filters['status'] !== 'semua', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['due'] === 'overdue', fn ($query) => $query->overdue())
            ->when($filters['due'] === 'soon', fn ($query) => $query->dueSoon())
            ->when($filters['search'], function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereHas('supplier', fn ($query) => $query->whereLike('name', "%{$search}%"))
                        ->orWhereHas('purchase', fn ($query) => $query->whereLike('number', "%{$search}%"));
                });
            })
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('payables.index', [
            'payables' => $payables,
            'filters' => $filters,
            'statuses' => [DebtStatus::BelumLunas, DebtStatus::Lunas],
            'summary' => [
                'remaining' => (int) Payable::unpaid()->sum(DB::raw('amount - paid_amount')),
                'unpaid_count' => Payable::unpaid()->count(),
                'overdue_remaining' => (int) Payable::overdue()->sum(DB::raw('amount - paid_amount')),
                'overdue_count' => Payable::overdue()->count(),
            ],
        ]);
    }

    public function show(Payable $payable): View
    {
        $payable->load(['supplier', 'purchase', 'payments.user']);

        return view('payables.show', compact('payable'));
    }

    public function storePayment(StoreDebtPaymentRequest $request, Payable $payable, DebtPaymentService $paymentService): RedirectResponse
    {
        $paymentService->payPayable($payable, $request->validated(), $request->user());

        $message = $payable->fresh()->isUnpaid()
            ? 'Pembayaran berhasil dicatat.'
            : 'Pembayaran berhasil dicatat. Utang sudah lunas.';

        return redirect()->route('payables.show', $payable)->with('success', $message);
    }
}
