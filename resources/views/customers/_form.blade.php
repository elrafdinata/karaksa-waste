{{-- Variabel: $categories (kategori yang boleh dipilih), $customer (Customer|null), $mode ('create'|'edit') --}}
@php
    $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        <p class="font-medium">{{ __('Periksa kembali isian berikut:') }}</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-2">
    @if ($mode === 'edit')
        <div>
            <label for="member_code" class="text-sm font-medium">{{ __('Kode anggota') }}</label>
            <input id="member_code" type="text" value="{{ $customer->member_code }}" disabled class="{{ $field }} opacity-70">
            <p class="mt-1 text-xs text-muted">{{ __('Dibuat otomatis dan tidak dapat diubah.') }}</p>
        </div>
    @endif

    <div>
        <label for="name" class="text-sm font-medium">{{ __('Nama lengkap') }} <span class="text-muted">({{ __('wajib') }})</span></label>
        <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name', $customer->name ?? '') }}" class="{{ $field }}">
    </div>

    <div>
        <label for="customer_category_id" class="text-sm font-medium">{{ __('Kategori') }} <span class="text-muted">({{ __('wajib') }})</span></label>
        <select id="customer_category_id" name="customer_category_id" required class="{{ $field }}">
            <option value="">{{ __('— pilih —') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) old('customer_category_id', $customer->customer_category_id ?? 0) === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="phone" class="text-sm font-medium">{{ __('Telepon') }} <span class="text-muted">({{ __('opsional') }})</span></label>
        <input id="phone" name="phone" type="text" maxlength="30" value="{{ old('phone', $customer->phone ?? '') }}" class="{{ $field }}">
    </div>

    <div>
        <label for="joined_at" class="text-sm font-medium">{{ __('Tanggal bergabung') }} <span class="text-muted">({{ __('wajib') }})</span></label>
        <input id="joined_at" name="joined_at" type="date" required max="{{ now()->toDateString() }}"
               value="{{ old('joined_at', isset($customer) ? $customer->joined_at->toDateString() : now()->toDateString()) }}" class="{{ $field }}">
    </div>
</div>

<div class="mt-4">
    <label for="address" class="text-sm font-medium">{{ __('Alamat') }} <span class="text-muted">({{ __('opsional') }})</span></label>
    <textarea id="address" name="address" rows="3" maxlength="500" class="{{ $field }}">{{ old('address', $customer->address ?? '') }}</textarea>
    <p class="mt-1 text-xs text-muted">{{ __('Isi seperlunya saja. Hanya data minimum yang dikumpulkan.') }}</p>
</div>
