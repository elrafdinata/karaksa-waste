@extends('layouts.app')

@section('title', __('Catat penebusan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $credit = fn ($value) => \App\Modules\OrganicMaggot\Models\MaggotLedgerEntry::formatCredit($value);
        $qty = fn ($value, $unit = 'kg') => \App\Modules\OrganicMaggot\Models\MaggotBatchMovement::formatQuantity($value, $unit);
    @endphp

    @include('maggot._tabs')

    <form method="POST" action="{{ route('maggot.redemptions.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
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
            <p class="text-sm text-muted">{{ __('Belum ada nasabah dengan saldo maggot minimal') }} {{ $minimum }} {{ __('kredit') }}.</p>
        @elseif ($stockOptions->isEmpty())
            <p class="text-sm text-muted">{{ __('Belum ada stok maggot yang tersedia. Catat panen terlebih dahulu.') }}</p>
        @else
            <div>
                <label for="customer_id" class="text-sm font-medium">{{ __('Nasabah') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="customer_id" name="customer_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((int) old('customer_id') === $customer->id)>{{ $customer->member_code }} — {{ $customer->name }} ({{ __('saldo') }} {{ $credit($customer->maggot_balance) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-4">
                <label for="source" class="text-sm font-medium">{{ __('Sumber stok') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="source" name="source" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($stockOptions as $row)
                        @php $value = $row->batch_id.'-'.$row->product_id; @endphp
                        <option value="{{ $value }}" @selected(old('source') === $value)>{{ $row->batch->batch_code }} — {{ $row->product->name }} ({{ __('tersedia') }} {{ $qty($row->balance_after, $row->unit) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-4">
                <label for="grams" class="text-sm font-medium">{{ __('Jumlah (gram)') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="grams" name="grams" type="number" required min="{{ $minimum }}" step="1" inputmode="numeric" value="{{ old('grams') }}" class="{{ $field }}">
                <p class="mt-1 text-xs text-muted">{{ __('Minimum') }} {{ $minimum }} {{ __('gram') }}. {{ __('1 kredit = 1 gram. Kredit nasabah dan stok batch berkurang sekaligus.') }}</p>
            </div>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan penebusan') }}</button>
                <a href="{{ route('maggot.redemptions.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
            </div>
        @endif
    </form>
@endsection
