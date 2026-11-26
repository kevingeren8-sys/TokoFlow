{{--
    Riwayat pembayaran + form "Catat pembayaran".
    $debt: Payable atau Receivable, $action: URL untuk menyimpan pembayaran.
--}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h6 fw-bold mb-3">Riwayat Pembayaran</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle text-nowrap mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th class="text-end">Jumlah</th>
                        <th>Catatan</th>
                        <th>Dicatat oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($debt->payments as $payment)
                        <tr>
                            <td>{{ $payment->payment_date->format('d/m/Y') }}</td>
                            <td class="text-end"><x-rupiah :value="$payment->amount" /></td>
                            <td>{{ $payment->note ?? '-' }}</td>
                            <td>{{ $payment->user->name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-3">Belum ada pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($debt->isUnpaid())
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h6 fw-bold mb-3">Catat Pembayaran</h2>
            <form method="POST" action="{{ $action }}">
                @csrf
                <div class="row">
                    <div class="col-md-4">
                        <x-input name="amount" type="number" label="Jumlah bayar (Rp)" :value="$debt->remaining()"
                                 min="1" :max="$debt->remaining()" step="1"
                                 :help="'Sisa tagihan Rp '.number_format($debt->remaining(), 0, ',', '.')" required />
                    </div>
                    <div class="col-md-4">
                        <x-input name="payment_date" type="date" label="Tanggal bayar" :value="today()->toDateString()"
                                 :max="today()->toDateString()" required />
                    </div>
                    <div class="col-md-4">
                        <x-input name="note" label="Catatan (opsional)" placeholder="Misalnya: transfer BCA" />
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="bi bi-cash-coin"></i> Simpan pembayaran</button>
            </form>
        </div>
    </div>
@endif
