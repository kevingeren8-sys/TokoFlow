<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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

            'paid_amount' => ['required', 'integer', 'min:0', 'max:10000000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Keranjang masih kosong.',
            'paid_amount.required' => 'Isi uang yang dibayar pelanggan.',
        ];
    }
}
