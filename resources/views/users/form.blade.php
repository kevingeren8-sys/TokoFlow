{{-- Form yang sama dipakai untuk tambah dan edit user --}}
@php
    $roleOptions = [];
    foreach ($roles as $role) {
        $roleOptions[$role->value] = $role->label();
    }
    $isEdit = isset($user);
@endphp

<div class="row">
    <div class="col-md-6">
        <x-input name="name" label="Nama" :value="$user->name ?? null" required />
    </div>
    <div class="col-md-6">
        <x-input name="username" label="Username" :value="$user->username ?? null"
                 help="Huruf kecil, angka, - dan _. Dipakai untuk login." required />
    </div>
    <div class="col-md-6">
        <x-select name="role" label="Role" :options="$roleOptions" :selected="$user->role->value ?? 'kasir'" />
    </div>
    <div class="col-md-6 d-flex align-items-center">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input @error('is_active') is-invalid @enderror" type="checkbox" role="switch"
                   id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))>
            <label class="form-check-label" for="is_active">Akun aktif (boleh login)</label>
            @error('is_active')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<hr>

<div class="row">
    <div class="col-md-6">
        <x-input name="password" type="password" :label="$isEdit ? 'Password baru' : 'Password'" autocomplete="new-password"
                 :help="$isEdit ? 'Kosongkan kalau password tidak diganti.' : 'Minimal 8 karakter.'" :required="! $isEdit" />
    </div>
    <div class="col-md-6">
        <x-input name="password_confirmation" type="password" label="Ulangi password" autocomplete="new-password" :required="! $isEdit" />
    </div>
</div>
