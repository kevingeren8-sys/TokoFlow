{{-- Tabel batch FIFO yang terpakai. $usages: koleksi StockBatchUsage --}}
<div class="table-responsive">
    <table class="table table-sm align-middle text-nowrap mb-0">
        <thead>
            <tr>
                <th>Batch masuk tanggal</th>
                <th class="text-end">Jumlah diambil</th>
                <th class="text-end">Modal / unit</th>
                <th class="text-end">Nilai modal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($usages as $usage)
                <tr>
                    <td>{{ $usage->batch->received_at->format('d/m/Y') }}</td>
                    <td class="text-end">{{ $usage->quantity }}</td>
                    <td class="text-end"><x-rupiah :value="$usage->unit_cost" /></td>
                    <td class="text-end"><x-rupiah :value="$usage->quantity * $usage->unit_cost" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
