<?php

namespace App\Services;

use App\Enums\DebtStatus;
use App\Models\Payable;
use App\Models\PayablePayment;
use App\Models\Receivable;
use App\Models\ReceivablePayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat pembayaran utang (ke supplier) dan piutang (dari pelanggan).
 * Pembayaran boleh sebagian, tapi tidak boleh melebihi sisa tagihan.
 */
class DebtPaymentService
{
    public function payPayable(Payable $payable, array $data, User $user): PayablePayment
    {
        return DB::transaction(function () use ($payable, $data, $user) {
            // Kunci baris utang supaya dua pembayaran bersamaan tidak melebihi sisa.
            $payable = Payable::lockForUpdate()->findOrFail($payable->id);

            $this->checkPayment($payable, $data, $payable->purchase->purchase_date);

            $payment = $payable->payments()->create([
                'payment_date' => $data['payment_date'],
                'amount' => $data['amount'],
                'note' => $data['note'] ?? null,
                'user_id' => $user->id,
            ]);

            $this->addPaidAmount($payable, (int) $data['amount']);

            return $payment;
        });
    }

    public function payReceivable(Receivable $receivable, array $data, User $user): ReceivablePayment
    {
        return DB::transaction(function () use ($receivable, $data, $user) {
            $receivable = Receivable::lockForUpdate()->findOrFail($receivable->id);

            $this->checkPayment($receivable, $data, $receivable->sale->created_at);

            $payment = $receivable->payments()->create([
                'payment_date' => $data['payment_date'],
                'amount' => $data['amount'],
                'note' => $data['note'] ?? null,
                'user_id' => $user->id,
            ]);

            $this->addPaidAmount($receivable, (int) $data['amount']);

            return $payment;
        });
    }

    /**
     * @param  Payable|Receivable  $debt
     */
    private function checkPayment(Model $debt, array $data, Carbon $transactionDate): void
    {
        if (! $debt->isUnpaid()) {
            throw ValidationException::withMessages([
                'amount' => 'Tagihan ini sudah '.strtolower($debt->status->label()).', tidak bisa dibayar lagi.',
            ]);
        }

        if ((int) $data['amount'] > $debt->remaining()) {
            throw ValidationException::withMessages([
                'amount' => 'Pembayaran melebihi sisa tagihan (maksimal Rp '.number_format($debt->remaining(), 0, ',', '.').').',
            ]);
        }

        if (Carbon::parse($data['payment_date'])->lt($transactionDate->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'payment_date' => 'Tanggal bayar tidak boleh sebelum tanggal transaksi ('.$transactionDate->format('d/m/Y').').',
            ]);
        }
    }

    /**
     * @param  Payable|Receivable  $debt
     */
    private function addPaidAmount(Model $debt, int $amount): void
    {
        $debt->paid_amount = $debt->paid_amount + $amount;

        if ($debt->paid_amount >= $debt->amount) {
            $debt->status = DebtStatus::Lunas;
        }

        $debt->save();
    }
}
