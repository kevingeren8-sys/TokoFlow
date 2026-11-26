{{-- Link ke dokumen yang menyebabkan perubahan stok --}}
@if ($movement->purchase)
    <a href="{{ route('purchases.show', $movement->purchase) }}" class="text-decoration-none">{{ $movement->purchase->number }}</a>
@elseif ($movement->sale)
    <a href="{{ route('sales.show', $movement->sale) }}" class="text-decoration-none">{{ $movement->sale->number }}</a>
@else
    -
@endif
