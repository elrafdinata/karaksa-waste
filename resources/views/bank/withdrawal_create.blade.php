@extends('layouts.app')

@section('title', __('Catat permintaan penarikan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
    @endphp

    @include('bank._tabs')

    <form method="POST" action="{{ route('bank.withdrawals.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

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

        @if ($customers->isEmpty())
            <p class="text-sm text-muted">{{ __('Belum ada nasabah dengan saldo tersedia minimal') }} {{ $money($minimum) }}.</p>
        @else
            <div>
                <label for="customer_id" class="text-sm font-medium">{{ __('Nasabah') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="customer_id" name="customer_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((int) old('customer_id') === $customer->id)>{{ $customer->member_code }} — {{ $customer->name }} ({{ __('tersedia') }} {{ $money($customer->available_amount) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-4">
                <label for="amount" class="text-sm font-medium">{{ __('Jumlah penarikan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="amount" name="amount" type="number" required min="{{ $minimum }}" step="1" inputmode="numeric" value="{{ old('amount') }}" class="{{ $field }}">
                <p class="mt-1 text-xs text-muted">{{ __('Minimum') }} {{ $money($minimum) }}. {{ __('Saldo belum berkurang sampai permintaan dibayar.') }}</p>
            </div>

            <div class="mt-4">
                <label for="note" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <textarea id="note" name="note" rows="2" maxlength="500" class="{{ $field }}">{{ old('note') }}</textarea>
            </div>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan permintaan') }}</button>
                <a href="{{ route('bank.withdrawals.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
            </div>
        @endif
    </form>
@endsection
