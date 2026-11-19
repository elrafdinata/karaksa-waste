@extends('layouts.app')

@section('title', __('Maggot'))

@section('content')
    @include('maggot._tabs')

    <p class="mb-4 text-sm text-muted">{{ __('Aturan konversi menentukan kredit maggot dari berat bahan organik (kredit per kg, 1 kredit = 1 gram maggot setara). Aturan lama tidak pernah ditimpa; aturan baru dibuat sebagai draft lalu disetujui.') }}</p>

    @if ($categories->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada kategori organik.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kategori') }}</th>
                        <th class="px-4 py-3">{{ __('Aturan berlaku') }}</th>
                        <th class="px-4 py-3">{{ __('Aturan terjadwal') }}</th>
                        <th class="px-4 py-3">{{ __('Draft') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($categories as $category)
                        @php
                            $today = today();
                            $current = $category->maggotRules->first(fn ($r) => $r->isEffectiveOn($today));
                            $upcoming = $category->maggotRules->filter(fn ($r) => $r->status === 'approved' && $r->effective_from->gt($today))->sortBy('effective_from')->first();
                            $drafts = $category->maggotRules->where('status', 'draft')->count();
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $category->name }}</p>
                                <p class="font-mono text-xs text-muted">{{ $category->code }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @if ($current)
                                    <p class="font-medium">{{ $current->formattedRate() }}</p>
                                    <p class="text-xs text-muted">{{ __('sejak') }} {{ $current->effective_from->format('d/m/Y') }}</p>
                                @else
                                    <span class="text-xs text-muted">{{ __('Rasio belum diatur') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($upcoming)
                                    <p class="text-xs">{{ $upcoming->formattedRate() }}</p>
                                    <p class="text-xs text-muted">{{ __('mulai') }} {{ $upcoming->effective_from->format('d/m/Y') }}</p>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $drafts ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('maggot.rules.show', $category) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Kelola aturan') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
