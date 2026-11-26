<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class ReportRequest extends FormRequest
{
    public const MAX_DAYS = 366;

    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }

    public function messages(): array
    {
        return [
            'to.after_or_equal' => 'Tanggal "sampai" tidak boleh sebelum tanggal "dari".',
        ];
    }

    /**
     * Rentang laporan paling lama 1 tahun supaya grafik dan query tetap ringan.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->fromDate()->diffInDays($this->toDate()) >= self::MAX_DAYS) {
                    $validator->errors()->add('to', 'Rentang laporan paling lama 1 tahun.');
                }
            },
        ];
    }

    /**
     * Bawaan: awal bulan ini.
     */
    public function fromDate(): Carbon
    {
        return $this->filled('from') ? Carbon::parse($this->input('from'))->startOfDay() : today()->startOfMonth();
    }

    /**
     * Bawaan: hari ini.
     */
    public function toDate(): Carbon
    {
        return $this->filled('to') ? Carbon::parse($this->input('to'))->startOfDay() : today();
    }
}
