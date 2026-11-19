@extends('layouts.app')

@section('title', __('Jadikan sumber dana'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('finance._tabs')

    <form method="POST" action="{{ route('finance.funds.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf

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

        @if ($supports->isEmpty())
            <p class="text-sm text-muted">{{ __('Belum ada dukungan uang yang sudah masuk buku kas dan belum menjadi sumber dana. Catat dukungan di menu Kemitraan, lalu Catat ke kas.') }}</p>
        @else
            <div>
                <label for="partner_support_id" class="text-sm font-medium">{{ __('Dukungan uang') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="partner_support_id" name="partner_support_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($supports as $s)
                        <option value="{{ $s->id }}" @selected((int) old('partner_support_id') === $s->id)>{{ $s->support_code }} — {{ $s->partnership->partner->name }} — {{ $money($s->amount) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2" x-data="{ restricted: @js(old('restricted', '1')) }">
                <div class="sm:col-span-2">
                    <label for="name" class="text-sm font-medium">{{ __('Nama sumber dana') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="name" name="name" type="text" required maxlength="150" value="{{ old('name') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="restricted" class="text-sm font-medium">{{ __('Jenis dana') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <select id="restricted" name="restricted" required x-model="restricted" class="{{ $field }}">
                        <option value="1">{{ __('Terikat') }}</option>
                        <option value="0">{{ __('Bebas') }}</option>
                    </select>
                </div>
                <div x-show="restricted === '1'">
                    <label for="transfer_allowed" class="text-sm font-medium">{{ __('Perjanjian mengizinkan mutasi sisa dana?') }}</label>
                    <select id="transfer_allowed" name="transfer_allowed" class="{{ $field }}">
                        <option value="0" @selected(old('transfer_allowed', '0') === '0')>{{ __('Tidak') }}</option>
                        <option value="1" @selected(old('transfer_allowed') === '1')>{{ __('Ya') }}</option>
                    </select>
                </div>
                <div>
                    <label for="agreement_number" class="text-sm font-medium">{{ __('Nomor perjanjian') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <input id="agreement_number" name="agreement_number" type="text" maxlength="100" value="{{ old('agreement_number') }}" class="{{ $field }}">
                </div>
                <div class="sm:col-span-2" x-show="restricted === '1'">
                    <label for="restriction_terms" class="text-sm font-medium">{{ __('Syarat keterikatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <input id="restriction_terms" name="restriction_terms" type="text" maxlength="2000" value="{{ old('restriction_terms') }}" class="{{ $field }}">
                </div>
            </div>

            <p class="mt-3 text-xs text-muted">{{ __('Nominal dana mengikuti dukungan dan kasnya sudah tercatat. Ini bukan pendapatan baru.') }}</p>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                <a href="{{ route('finance.funds.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
            </div>
        @endif
    </form>
@endsection
