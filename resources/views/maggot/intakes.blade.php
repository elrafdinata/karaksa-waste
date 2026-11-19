@extends('layouts.app')

@section('title', __('Maggot'))

@section('content')
    @php
        $credit = fn ($value) => \App\Modules\OrganicMaggot\Models\MaggotLedgerEntry::formatCredit($value);
    @endphp

    @include('maggot._tabs')

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('maggot.intakes.index') }}" class="mb-4 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode organik, nasabah, atau kode intake') }}"
               class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
            <option value="">{{ __('Semua status') }}</option>
            <option value="pending" @selected($status === 'pending')>{{ __('Menunggu verifikasi') }}</option>
            <option value="confirmed" @selected($status === 'confirmed')>{{ __('Terkonfirmasi') }}</option>
            <option value="reversed" @selected($status === 'reversed')>{{ __('Di-reversal') }}</option>
            <option value="rejected" @selected($status === 'rejected')>{{ __('Ditolak') }}</option>
            <option value="cancelled" @selected($status === 'cancelled')>{{ __('Dibatalkan') }}</option>
        </select>
        <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
    </form>

    @if ($intakes->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada intake organik yang cocok.') }}</div>
    @else
        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode organik') }}</th>
                        <th class="px-4 py-3">{{ __('Sumber') }}</th>
                        <th class="px-4 py-3">{{ __('Berat ditimbang') }}</th>
                        <th class="px-4 py-3">{{ __('Berat diterima') }}</th>
                        <th class="px-4 py-3">{{ __('Kredit') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($intakes as $o)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $o->organic_code }}</p>
                                <p class="font-mono text-xs text-muted">{{ $o->item->intake->intake_code }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @if ($o->customer)
                                    <a href="{{ route('maggot.balances.show', $o->customer) }}" class="font-medium underline">{{ $o->customer->name }}</a>
                                    <p class="font-mono text-xs text-muted">{{ $o->customer->member_code }}</p>
                                @else
                                    <p class="font-medium">{{ $o->item->intake->source_name ?: '—' }}</p>
                                    <p class="text-xs text-muted">{{ $o->item->intake->sourceTypeLabel() }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $o->item->formattedWeight() }}</td>
                            <td class="px-4 py-3 text-xs">{{ $o->accepted_weight !== null ? \App\Modules\OrganicMaggot\Models\MaggotLedgerEntry::trim($o->accepted_weight).' '.$o->item->unit : '—' }}</td>
                            <td class="px-4 py-3 font-medium">
                                @if ($o->credit_amount !== null)
                                    {{ $credit($o->credit_amount) }}
                                @elseif ($o->status === 'confirmed')
                                    <span class="text-xs font-normal text-muted">{{ __('Tanpa kredit (bukan nasabah)') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $o->status === 'confirmed' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $o->statusLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">@include('maggot._actions', ['o' => $o])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <div class="space-y-3 md:hidden">
            @foreach ($intakes as $o)
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $o->customer?->name ?? ($o->item->intake->source_name ?: '—') }}</p>
                            <p class="truncate font-mono text-xs text-muted">{{ $o->organic_code }} · {{ $o->item->intake->intake_code }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs {{ $o->status === 'confirmed' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $o->statusLabel() }}</span>
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ __('Ditimbang') }}: {{ $o->item->formattedWeight() }}</p>
                    @if ($o->accepted_weight !== null)
                        <p class="text-xs text-muted">{{ __('Diterima') }}: {{ \App\Modules\OrganicMaggot\Models\MaggotLedgerEntry::trim($o->accepted_weight).' '.$o->item->unit }}</p>
                    @endif
                    @if ($o->credit_amount !== null)
                        <p class="mt-1 text-sm font-medium">{{ $credit($o->credit_amount) }}</p>
                    @endif
                    <div class="mt-3">@include('maggot._actions', ['o' => $o])</div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $intakes->links() }}</div>
    @endif
@endsection
