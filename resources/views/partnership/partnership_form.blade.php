@extends('layouts.app')

@section('title', $partnership ? __('Ubah perjanjian') : __('Tambah perjanjian'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('partnership._tabs')

    <form method="POST" action="{{ $partnership ? route('partnership.partnerships.update', $partnership) : route('partnership.partnerships.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        @if ($partnership)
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

        <div>
            <label for="partner_id" class="text-sm font-medium">{{ __('Mitra') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            @if ($partnership)
                <p class="mt-1 text-sm">{{ $partnership->partner->name }} <span class="font-mono text-xs text-muted">{{ $partnership->partnership_code }}</span></p>
            @else
                <select id="partner_id" name="partner_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($partners as $p)
                        <option value="{{ $p->id }}" @selected((int) old('partner_id') === $p->id)>{{ $p->name }} ({{ $p->partner_code }})</option>
                    @endforeach
                </select>
            @endif
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="module" class="text-sm font-medium">{{ __('Modul tujuan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="module" name="module" required class="{{ $field }}">
                    @foreach (\App\Modules\Partnership\Models\Partnership::modules() as $value => $label)
                        <option value="{{ $value }}" @selected(old('module', $partnership?->module ?? 'umum') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="support_type" class="text-sm font-medium">{{ __('Jenis dukungan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="support_type" name="support_type" required class="{{ $field }}">
                    @foreach (\App\Modules\Partnership\Models\Partnership::supportTypes() as $value => $label)
                        <option value="{{ $value }}" @selected(old('support_type', $partnership?->support_type ?? 'uang') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="start_date" class="text-sm font-medium">{{ __('Tanggal mulai') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="start_date" name="start_date" type="date" required value="{{ old('start_date', $partnership?->start_date?->toDateString() ?? now()->toDateString()) }}" class="{{ $field }}">
            </div>
            <div>
                <label for="end_date" class="text-sm font-medium">{{ __('Tanggal berakhir') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $partnership?->end_date?->toDateString()) }}" class="{{ $field }}">
            </div>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="agreement_number" class="text-sm font-medium">{{ __('Nomor perjanjian') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="agreement_number" name="agreement_number" type="text" maxlength="100" value="{{ old('agreement_number', $partnership?->agreement_number) }}" class="{{ $field }}">
            </div>
            <div>
                <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
                <select id="status" name="status" class="{{ $field }}">
                    @foreach (\App\Modules\Partnership\Models\Partnership::statuses() as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $partnership?->status ?? 'active') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4">
            <label for="agreement_summary" class="text-sm font-medium">{{ __('Ringkasan perjanjian') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <input id="agreement_summary" name="agreement_summary" type="text" maxlength="2000" value="{{ old('agreement_summary', $partnership?->agreement_summary) }}" class="{{ $field }}">
        </div>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ route('partnership.partnerships.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
