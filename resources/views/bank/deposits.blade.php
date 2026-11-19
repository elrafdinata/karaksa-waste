@extends('layouts.app')

@section('title', __('Bank Sampah'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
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

    <form method="GET" action="{{ route('bank.deposits.index') }}" class="mb-4 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode setoran, nasabah, atau kode intake') }}"
               class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
            <option value="">{{ __('Semua status') }}</option>
            <option value="pending" @selected($status === 'pending')>{{ __('Menunggu verifikasi') }}</option>
            <option value="verified" @selected($status === 'verified')>{{ __('Terverifikasi') }}</option>
            <option value="reversed" @selected($status === 'reversed')>{{ __('Di-reversal') }}</option>
            <option value="cancelled" @selected($status === 'cancelled')>{{ __('Dibatalkan') }}</option>
        </select>
        <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
    </form>

    @if ($deposits->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada setoran yang cocok.') }}</div>
    @else
        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode setoran') }}</th>
                        <th class="px-4 py-3">{{ __('Nasabah') }}</th>
                        <th class="px-4 py-3">{{ __('Material') }}</th>
                        <th class="px-4 py-3">{{ __('Nilai') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($deposits as $d)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $d->deposit_code }}</p>
                                @can('sorting.view')
                                    <a href="{{ route('sorting.show', $d->item->intake) }}" class="font-mono text-xs text-muted underline">{{ $d->item->intake->intake_code }}</a>
                                @else
                                    <span class="font-mono text-xs text-muted">{{ $d->item->intake->intake_code }}</span>
                                @endcan
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('bank.balances.show', $d->customer) }}" class="font-medium underline">{{ $d->customer->name }}</a>
                                <p class="font-mono text-xs text-muted">{{ $d->customer->member_code }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $d->item->category->name }} · {{ $d->item->formattedWeight() }}</td>
                            <td class="px-4 py-3 font-medium">
                                @if ($d->amount !== null)
                                    {{ $money($d->amount) }}
                                @else
                                    <span class="text-xs font-normal text-muted">{{ __('Tarif belum diatur') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $d->status === 'verified' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $d->statusLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @include('bank._verify', ['d' => $d])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <div class="space-y-3 md:hidden">
            @foreach ($deposits as $d)
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $d->customer->name }}</p>
                            <p class="truncate font-mono text-xs text-muted">{{ $d->deposit_code }} · {{ $d->item->intake->intake_code }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs {{ $d->status === 'verified' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $d->statusLabel() }}</span>
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ $d->item->category->name }} · {{ $d->item->formattedWeight() }}</p>
                    <p class="mt-1 text-sm font-medium">
                        @if ($d->amount !== null)
                            {{ $money($d->amount) }}
                        @else
                            <span class="text-xs font-normal text-muted">{{ __('Tarif belum diatur') }}</span>
                        @endif
                    </p>
                    <div class="mt-3">@include('bank._verify', ['d' => $d])</div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $deposits->links() }}</div>
    @endif
@endsection
