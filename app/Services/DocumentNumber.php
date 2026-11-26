<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

/**
 * Membuat nomor dokumen urut per hari, misalnya BM-20261126-00001.
 * Nomor ganda tetap dicegah oleh index unique di database.
 */
class DocumentNumber
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function next(string $modelClass, string $code): string
    {
        $prefix = $code.'-'.now()->format('Ymd').'-';

        $lastNumber = $modelClass::where('number', 'like', $prefix.'%')
            ->orderByDesc('number')
            ->value('number');

        $next = $lastNumber ? ((int) substr($lastNumber, -5)) + 1 : 1;

        return $prefix.str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
