{{-- Tanggal jatuh tempo + badge: merah kalau lewat, kuning kalau segera. $debt: Payable atau Receivable --}}
<span class="text-nowrap">{{ $debt->due_date->format('d/m/Y') }}</span>
@if ($debt->isOverdue())
    <span class="badge text-bg-danger">Lewat {{ (int) $debt->due_date->diffInDays(today()) }} hari</span>
@elseif ($debt->isDueSoon())
    @php $daysLeft = (int) today()->diffInDays($debt->due_date); @endphp
    <span class="badge text-bg-warning">{{ $daysLeft === 0 ? 'Hari ini' : $daysLeft.' hari lagi' }}</span>
@endif
