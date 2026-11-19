@extends('layouts.app')

@section('title', $partner ? __('Ubah mitra') : __('Tambah mitra'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('partnership._tabs')

    <form method="POST" action="{{ $partner ? route('partnership.partners.update', $partner) : route('partnership.partners.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        @if ($partner)
            @method('PUT')
        @endif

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
            <div>
                <label for="name" class="text-sm font-medium">{{ __('Nama mitra') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="name" name="name" type="text" required maxlength="150" value="{{ old('name', $partner?->name) }}" class="{{ $field }}">
            </div>
            <div>
                <label for="type" class="text-sm font-medium">{{ __('Jenis mitra') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="type" name="type" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach (\App\Modules\Partnership\Models\Partner::types() as $value => $label)
                        <option value="{{ $value }}" @selected(old('type', $partner?->type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="pic_name" class="text-sm font-medium">{{ __('PIC') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="pic_name" name="pic_name" type="text" maxlength="150" value="{{ old('pic_name', $partner?->pic_name) }}" class="{{ $field }}">
            </div>
            <div>
                <label for="contact_phone" class="text-sm font-medium">{{ __('Telepon') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="contact_phone" name="contact_phone" type="text" maxlength="30" value="{{ old('contact_phone', $partner?->contact_phone) }}" class="{{ $field }}">
            </div>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="contact_email" class="text-sm font-medium">{{ __('Email') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="contact_email" name="contact_email" type="email" maxlength="150" value="{{ old('contact_email', $partner?->contact_email) }}" class="{{ $field }}">
            </div>
            @if ($partner)
                <div>
                    <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
                    <select id="status" name="status" class="{{ $field }}">
                        <option value="active" @selected(old('status', $partner->status) === 'active')>{{ __('Aktif') }}</option>
                        <option value="inactive" @selected(old('status', $partner->status) === 'inactive')>{{ __('Nonaktif') }}</option>
                    </select>
                </div>
            @endif
        </div>

        <div class="mt-4">
            <label for="address" class="text-sm font-medium">{{ __('Alamat') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <input id="address" name="address" type="text" maxlength="500" value="{{ old('address', $partner?->address) }}" class="{{ $field }}">
        </div>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ route('partnership.partners.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
