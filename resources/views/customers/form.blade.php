{{-- Form yang sama dipakai untuk tambah dan edit pelanggan --}}
<div class="row">
    <div class="col-md-6">
        <x-input name="name" label="Nama pelanggan" :value="$customer->name ?? null" required />
    </div>
    <div class="col-md-6">
        <x-input name="phone" label="Nomor HP" type="tel" :value="$customer->phone ?? null" />
    </div>
    <div class="col-12">
        <x-input name="address" label="Alamat" :value="$customer->address ?? null" />
    </div>
    <div class="col-12 mb-3">
        <label for="notes" class="form-label">Catatan</label>
        <textarea id="notes" name="notes" rows="2" @class(['form-control', 'is-invalid' => $errors->has('notes')])>{{ old('notes', $customer->notes ?? null) }}</textarea>
        @error('notes')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                   @checked(old('is_active', $customer->is_active ?? true))>
            <label class="form-check-label" for="is_active">Pelanggan aktif (bisa dipilih untuk penjualan kredit)</label>
        </div>
    </div>
</div>
