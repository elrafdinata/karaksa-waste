{{-- Variabel: $roles (role yang boleh diberikan), $target (User|null), $mode ('create'|'edit') --}}
@php
    $selected = collect(old('roles', isset($target) ? $target->roles->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all();
    $primary = (int) old('primary_role_id', isset($target) ? $target->primary_role_id : 0);
    $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        <p class="font-medium">Periksa kembali isian berikut:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="text-sm font-medium">Nama lengkap <span class="text-muted">(wajib)</span></label>
        <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name', $target->name ?? '') }}" class="{{ $field }}">
    </div>

    <div>
        <label for="username" class="text-sm font-medium">Username <span class="text-muted">(wajib)</span></label>
        @if ($mode === 'create')
            <input id="username" name="username" type="text" required maxlength="50" autocomplete="off" value="{{ old('username') }}" class="{{ $field }}">
            <p class="mt-1 text-xs text-muted">Huruf kecil, angka, titik, garis bawah. Tidak dapat diubah setelah dibuat.</p>
        @else
            <input id="username" type="text" value="{{ $target->username }}" disabled class="{{ $field }} opacity-70">
        @endif
    </div>

    <div>
        <label for="email" class="text-sm font-medium">Email <span class="text-muted">(wajib)</span></label>
        <input id="email" name="email" type="email" required maxlength="255" value="{{ old('email', $target->email ?? '') }}" class="{{ $field }}">
    </div>

    <div>
        <label for="phone" class="text-sm font-medium">Telepon <span class="text-muted">(opsional)</span></label>
        <input id="phone" name="phone" type="text" maxlength="30" value="{{ old('phone', $target->phone ?? '') }}" class="{{ $field }}">
    </div>
</div>

@if ($mode === 'create')
    <div class="mt-4"
         x-data="{
            pw: '',
            gen() {
                const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                let out;
                do {
                    const arr = new Uint32Array(12);
                    crypto.getRandomValues(arr);
                    out = Array.from(arr, n => chars[n % chars.length]).join('');
                } while (!/[A-Za-z]/.test(out) || !/[0-9]/.test(out));
                this.pw = out;
            }
         }">
        <label for="password" class="text-sm font-medium">Password sementara <span class="text-muted">(wajib)</span></label>
        <div class="mt-1 flex gap-2">
            <input id="password" name="password" type="text" required autocomplete="off" x-model="pw" class="w-full rounded-xl border border-line bg-page px-3 py-2 font-mono text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <button type="button" @click="gen()" class="shrink-0 rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">Buat acak</button>
        </div>
        <p class="mt-1 text-xs text-muted">Minimal 10 karakter, mengandung huruf dan angka. Catat lalu sampaikan kepada pemilik akun.</p>
    </div>
@endif

<fieldset class="mt-4">
    <legend class="text-sm font-medium">Role <span class="text-muted">(pilih minimal satu)</span></legend>
    <div class="mt-2 grid gap-2 sm:grid-cols-2">
        @foreach ($roles as $role)
            <label class="flex items-start gap-2 rounded-xl border border-line px-3 py-2 text-sm">
                <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="mt-1" @checked(in_array($role->id, $selected, true))>
                <span>
                    {{ $role->name }}
                    @if ($role->requires_two_factor)
                        <span class="ml-1 rounded-full bg-brand-soft px-2 py-0.5 text-xs">2FA wajib</span>
                    @endif
                </span>
            </label>
        @endforeach
    </div>
</fieldset>

<div class="mt-4 sm:max-w-sm">
    <label for="primary_role_id" class="text-sm font-medium">Role utama <span class="text-muted">(menentukan dashboard awal)</span></label>
    <select id="primary_role_id" name="primary_role_id" required class="{{ $field }}">
        <option value="">— pilih —</option>
        @foreach ($roles as $role)
            <option value="{{ $role->id }}" @selected($primary === $role->id)>{{ $role->name }}</option>
        @endforeach
    </select>
    <p class="mt-1 text-xs text-muted">Harus salah satu dari role yang dicentang.</p>
</div>
