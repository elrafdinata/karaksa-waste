@extends('layouts.app')

@section('title', __('Residu'))

@section('content')
    @php
        $weight = fn ($value) => \App\Modules\Residue\Models\ResidualRecord::formatWeight($value);
    @endphp

    @include('residue._notice')

    <form method="GET" action="{{ route('residue.index') }}" class="mb-4 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode residu, kode intake, atau sumber') }}"
               class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
            <option value="">{{ __('Semua status') }}</option>
            <option value="pending" @selected($status === 'pending')>{{ __('Menunggu verifikasi') }}</option>
            <option value="stored" @selected($status === 'stored')>{{ __('Tersimpan') }}</option>
            <option value="cancelled" @selected($status === 'cancelled')>{{ __('Dibatalkan') }}</option>
        </select>
        <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
    </form>

    @if ($records->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada catatan residu yang cocok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode residu') }}</th>
                        <th class="px-4 py-3">{{ __('Sumber') }}</th>
                        <th class="px-4 py-3">{{ __('Berat ditimbang') }}</th>
                        <th class="px-4 py-3">{{ __('Sisa residu') }}</th>
                        <th class="px-4 py-3">{{ __('Lokasi') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($records as $r)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $r->record_code }}</p>
                                <p class="font-mono text-xs text-muted">{{ $r->item->intake->intake_code }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                {{ $r->item->intake->sourceDisplayName() }}
                                <p class="text-muted">{{ $r->received_at->format('d/m/Y H:i') }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $weight($r->weight) }}</td>
                            <td class="px-4 py-3 font-medium">
                                @if ($r->accepted_weight !== null)
                                    {{ $weight((float) $r->accepted_weight - (float) $r->disposed_total) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $r->location?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $r->status === 'stored' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $r->statusLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('residue.show', $r) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Lihat') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $records->links() }}</div>
    @endif
@endsection
