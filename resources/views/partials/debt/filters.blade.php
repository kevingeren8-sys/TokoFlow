{{-- Filter daftar utang/piutang. $route: nama route index, $statuses: daftar DebtStatus, $placeholder: teks pencarian --}}
<form method="GET" action="{{ route($route) }}" class="row g-2 mb-3">
    <div class="col-12 col-xl-4">
        <input type="search" name="search" value="{{ $filters['search'] }}" class="form-control"
               placeholder="{{ $placeholder }}" aria-label="Cari">
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <select name="status" class="form-select" aria-label="Status">
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
            @endforeach
            <option value="semua" @selected($filters['status'] === 'semua')>Semua status</option>
        </select>
    </div>
    <div class="col-6 col-md-4 col-xl-3">
        <select name="due" class="form-select" aria-label="Jatuh tempo">
            <option value="">Semua jatuh tempo</option>
            <option value="overdue" @selected($filters['due'] === 'overdue')>Lewat jatuh tempo</option>
            <option value="soon" @selected($filters['due'] === 'soon')>Segera jatuh tempo</option>
        </select>
    </div>
    <div class="col-12 col-md-4 col-xl-2 d-grid">
        <button type="submit" class="btn btn-outline-secondary">Terapkan</button>
    </div>
</form>
