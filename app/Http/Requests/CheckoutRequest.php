<?php

namespace App\Http\Requests;

use App\Enums\SalePaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    /**
     * Admin dan kasir sama-sama boleh menjalankan kasir.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Tidak ada input harga: harga selalu diambil dari database.
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],

            'payment_type' => ['required', Rule::enum(SalePaymentType::class)],
            'paid_amount' => ['nullable', 'required_if:payment_type,tunai', 'integer', 'min:0', 'max:10000000000'],
            'customer_id' => [
                'nullable',
                'required_if:payment_type,kredit',
                'integer',
                Rule::exists('customers', 'id')->where('is_active', true),
            ],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Keranjang masih kosong.',
            'paid_amount.required_if' => 'Isi uang yang dibayar pelanggan.',
            'customer_id.required_if' => 'Pilih pelanggan untuk penjualan kredit.',
            'customer_id.exists' => 'Pelanggan tidak ditemukan atau sudah nonaktif.',
        ];
    }
}
