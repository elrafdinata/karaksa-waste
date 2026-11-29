@extends('layouts.app')

@section('title', __('Inventaris'))

@section('content')
    @include('inventory._tabs')
    @include('inventory._errors')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted">{{ __('Hasil hitung fisik tidak langsung mengubah stok. Selisih baru dikoreksi setelah disetujui orang lain.') }}</p>
        @can('inventory.create')
            <a href="{{ route('inventory.counts.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Opname baru') }}</a>
        @endcan
    </div>

    @if ($counts->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada opname.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Lokasi') }}</th>
                        <th class="px-4 py-3">{{ __('Barang dihitung') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($counts as $c)
                        <tr>
                            <td class="px-4 py-3"><p class="font-mono text-xs">{{ $c->count_code }}</p><p class="text-xs text-muted">{{ $c->created_at->format('d/m/Y H:i') }} · {{ $c->creator?->name ?? '—' }}</p></td>
                            <td class="px-4 py-3">{{ $c->location->name }}</td>
                            <td class="px-4 py-3">{{ $c->lines_count }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $c->status === 'approved' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $c->statusLabel() }}</span></td>
                            <td class="px-4 py-3"><a href="{{ route('inventory.counts.show', $c) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Rincian') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $counts->links() }}</div>
    @endif
@endsection
