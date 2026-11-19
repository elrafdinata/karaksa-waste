@extends('layouts.app')

@section('title', $withdrawal->request_code)

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $isRequester = auth()->id() === $withdrawal->requested_by;
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('bank._tabs')

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <a href="{{ route('bank.withdrawals.index') }}" class="text-sm underline">{{ __('Kembali ke daftar') }}</a>

    <div class="mt-3 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-serif text-xl font-semibold">{{ $withdrawal->request_code }}</h2>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $withdrawal->status === 'paid' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $withdrawal->statusLabel() }}</span>
        </div>

        <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <p class="text-xs text-muted">{{ __('Nasabah') }}</p>
                <a href="{{ route('bank.balances.show', $withdrawal->customer) }}" class="font-medium underline">{{ $withdrawal->customer->name }}</a>
                <p class="font-mono text-xs text-muted">{{ $withdrawal->customer->member_code }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Jumlah') }}</p>
                <p class="font-serif text-xl font-semibold">{{ $money($withdrawal->amount) }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Diminta') }}</p>
                <p class="font-medium">{{ $withdrawal->requested_at->format('d/m/Y H:i') }}</p>
                <p class="text-xs text-muted">{{ $withdrawal->requester?->name ?? '—' }}</p>
            </div>

            @if ($withdrawal->status === 'pending' || $withdrawal->status === 'approved' || $withdrawal->status === 'paid')
                @if ($withdrawal->review_note)
                    <div>
                        <p class="text-xs text-muted">{{ __('Catatan') }}</p>
                        <p class="font-medium">{{ $withdrawal->review_note }}</p>
                    </div>
                @endif
            @endif

            @if ($withdrawal->reviewed_at && in_array($withdrawal->status, ['approved', 'paid'], true))
                <div>
                    <p class="text-xs text-muted">{{ __('Disetujui oleh') }}</p>
                    <p class="font-medium">{{ $withdrawal->reviewer?->name ?? '—' }}</p>
                    <p class="text-xs text-muted">{{ $withdrawal->reviewed_at->format('d/m/Y H:i') }}</p>
                </div>
            @endif

            @if (in_array($withdrawal->status, ['rejected', 'cancelled'], true))
                <div>
                    <p class="text-xs text-muted">{{ $withdrawal->status === 'rejected' ? __('Ditolak oleh') : __('Dibatalkan oleh') }}</p>
                    <p class="font-medium">{{ $withdrawal->reviewer?->name ?? '—' }}</p>
                    <p class="text-xs text-muted">{{ $withdrawal->reviewed_at?->format('d/m/Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">{{ __('Alasan') }}</p>
                    <p class="font-medium">{{ $withdrawal->review_note }}</p>
                </div>
            @endif

            @if ($withdrawal->status === 'paid')
                <div>
                    <p class="text-xs text-muted">{{ __('Dibayar') }}</p>
                    <p class="font-medium">{{ $withdrawal->paid_at->format('d/m/Y H:i') }}</p>
                    <p class="text-xs text-muted">{{ $withdrawal->payout?->payer?->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">{{ __('Referensi pembayaran') }}</p>
                    <p class="font-medium">{{ $withdrawal->payment_reference }}</p>
                </div>
            @endif
        </div>

        @if (in_array($withdrawal->status, ['pending', 'approved'], true))
            <div class="mt-5 space-y-3 border-t border-line pt-4">
                @if ($isRequester)
                    <p class="text-xs text-muted">{{ __('Anda pembuat permintaan ini. Persetujuan dan pembayaran harus dilakukan oleh orang lain.') }}</p>
                @endif

                @if ($withdrawal->status === 'pending' && ! $isRequester)
                    @can('waste_bank.approve')
                        <form method="POST" action="{{ route('bank.withdrawals.approve', $withdrawal) }}"
                              onsubmit="return confirm(@js(__('Setujui permintaan penarikan ini?')))">
                            @csrf
                            <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Setujui') }}</button>
                        </form>
                    @endcan
                @endif

                @if ($withdrawal->status === 'approved' && ! $isRequester)
                    @can('waste_bank.approve')
                        <form method="POST" action="{{ route('bank.withdrawals.pay', $withdrawal) }}" class="flex flex-wrap gap-2"
                              onsubmit="return confirm(@js(__('Tandai sudah dibayar? Saldo nasabah akan berkurang.')))">
                            @csrf
                            <input type="text" name="payment_reference" required maxlength="100" placeholder="{{ __('Referensi pembayaran (wajib), mis. nomor kuitansi') }}" class="{{ $input }}">
                            <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Tandai dibayar') }}</button>
                        </form>
                    @endcan
                @endif

                @if ($withdrawal->status === 'pending')
                    @can('waste_bank.reject')
                        <form method="POST" action="{{ route('bank.withdrawals.reject', $withdrawal) }}" class="flex flex-wrap gap-2">
                            @csrf
                            <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan penolakan (wajib)') }}" class="{{ $input }}">
                            <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tolak') }}</button>
                        </form>
                    @endcan
                @endif

                @can('waste_bank.edit')
                    <form method="POST" action="{{ route('bank.withdrawals.cancel', $withdrawal) }}" class="flex flex-wrap gap-2">
                        @csrf
                        <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                        <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan permintaan') }}</button>
                    </form>
                @endcan
            </div>
        @endif
    </div>
@endsection
