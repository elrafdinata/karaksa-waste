@extends('layouts.app')

@section('title', __('Keuangan'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('finance._tabs')

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <p class="mb-4 text-sm text-muted">{{ __('Periode yang sudah ditutup tidak menerima transaksi kas baru, persetujuan, atau reversal. Penutupan membutuhkan bulan yang sudah berakhir, tidak ada transaksi yang menunggu persetujuan, dan rekonsiliasi yang bersih.') }}</p>

    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">{{ __('Periode') }}</th>
                    <th class="px-4 py-3">{{ __('Kas masuk') }}</th>
                    <th class="px-4 py-3">{{ __('Kas keluar') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Aksi') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($months as $m)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $m['label'] }}</p>
                            <p class="text-xs text-muted">{{ __(':count transaksi tercatat', ['count' => $m['count']]) }}@if ($m['pending'] > 0) · {{ __(':count menunggu persetujuan', ['count' => $m['pending']]) }}@endif</p>
                        </td>
                        <td class="px-4 py-3">{{ $money($m['in']) }}</td>
                        <td class="px-4 py-3">{{ $money($m['out']) }}</td>
                        <td class="px-4 py-3">
                            @if ($m['state'] === 'closed')
                                <span class="rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ __('Tertutup') }}</span>
                                <p class="mt-1 text-xs text-muted">{{ $m['row']->closed_at?->format('d/m/Y H:i') }} · {{ $m['row']->closer?->name ?: $m['row']->closer?->username ?: '—' }}</p>
                                @if ($m['row']->close_note)
                                    <p class="text-xs text-muted">{{ $m['row']->close_note }}</p>
                                @endif
                            @elseif ($m['state'] === 'ongoing')
                                <span class="rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Berjalan') }}</span>
                            @else
                                <span class="rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Belum ditutup') }}</span>
                                @if ($m['row'] && $m['row']->reopen_reason)
                                    <p class="mt-1 text-xs text-muted">{{ __('Dibuka kembali') }}: {{ $m['row']->reopen_reason }}</p>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($m['state'] === 'ready')
                                @can('finance.approve')
                                    <div x-data="{ open: false }">
                                        <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tutup periode') }}</button>
                                        <form method="POST" action="{{ route('finance.periods.close', $m['period']) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                              onsubmit="return confirm(@js(__('Tutup periode ini? Transaksi kas pada periode ini akan terkunci.')))">
                                            @csrf
                                            <input type="text" name="note" maxlength="500" placeholder="{{ __('Catatan (opsional)') }}" class="{{ $input }}">
                                            <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Tutup') }}</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endcan
                            @elseif ($m['state'] === 'closed')
                                @can('settings.administer')
                                    <div x-data="{ open: false }">
                                        <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Buka kembali') }}</button>
                                        <form method="POST" action="{{ route('finance.periods.reopen', $m['period']) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                              onsubmit="return confirm(@js(__('Buka kembali periode ini? Transaksi pada periode ini dapat berubah lagi.')))">
                                            @csrf
                                            <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan (wajib)') }}" class="{{ $input }}">
                                            <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endcan
                            @else
                                <span class="text-xs text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
