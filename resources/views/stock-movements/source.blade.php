{{-- Link ke dokumen yang menyebabkan perubahan stok --}}
@if ($movement->purchase)
    <a href="{{ route('purchases.show', $movement->purchase) }}" class="text-decoration-none">{{ $movement->purchase->number }}</a>
@elseif ($movement->sale)
    <a href="{{ route('sales.show', $movement->sale) }}" class="text-decoration-none">{{ $movement->sale->number }}</a>
@elseif ($movement->stockOut)
    <a href="{{ route('stock-outs.show', $movement->stockOut) }}" class="text-decoration-none">{{ $movement->stockOut->number }}</a>
@elseif ($movement->stockAdjustment)
    <a href="{{ route('stock-adjustments.show', $movement->stockAdjustment) }}" class="text-decoration-none">{{ $movement->stockAdjustment->number }}</a>
@else
    -
@endif
