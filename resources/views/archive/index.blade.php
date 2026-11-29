@extends('layouts.app')

@section('title', __('Arsip Digital'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('archive._tabs')
    @include('archive._errors')

    <form method="GET" action="{{ route('archive.index') }}" class="mb-4 grid gap-3 sm:grid-cols-6">
        <div class="sm:col-span-2">
            <label for="q" class="text-sm font-medium">{{ __('Cari') }}</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="{{ __('Judul, kode, atau keterangan') }}" class="{{ $field }}">
        </div>
        <div>
            <label for="category" class="text-sm font-medium">{{ __('Kategori') }}</label>
            <select id="category" name="category" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected($categoryId === (int) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="text-sm font-medium">{{ __('Dari tanggal') }}</label>
            <input id="from" name="from" type="date" value="{{ $from }}" class="{{ $field }}">
        </div>
        <div>
            <label for="to" class="text-sm font-medium">{{ __('Sampai tanggal') }}</label>
            <input id="to" name="to" type="date" value="{{ $to }}" class="{{ $field }}">
        </div>
        <div class="flex items-end gap-3">
            <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button>
        </div>
        @can('documents.manage')
            <label class="flex items-center gap-2 text-sm sm:col-span-6">
                <input type="checkbox" name="archived" value="1" @checked($showArchived) class="rounded border-line">
                {{ __('Tampilkan hanya dokumen yang diarsipkan') }}
            </label>
        @endcan
    </form>

    @if ($documents->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada dokumen.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Dokumen') }}</th>
                        <th class="px-4 py-3">{{ __('Kategori') }}</th>
                        <th class="px-4 py-3">{{ __('Tanggal') }}</th>
                        <th class="px-4 py-3">{{ __('File') }}</th>
                        <th class="px-4 py-3">{{ __('Diunggah oleh') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($documents as $d)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('archive.show', $d) }}" class="font-medium underline">{{ $d->title }}</a>
                                <p class="font-mono text-xs text-muted">{{ $d->document_code }}</p>
                                @if ($d->access_scope === \App\Modules\Archive\Models\Document::SCOPE_RESTRICTED)
                                    <span class="mt-1 inline-block rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Terbatas') }}</span>
                                @endif
                                @if ($d->isArchived())
                                    <span class="mt-1 inline-block rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Diarsipkan') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $d->category->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $d->document_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($d->currentVersion)
                                    {{ __('Versi :v', ['v' => $d->currentVersion->version_number]) }} · {{ $d->currentVersion->humanSize() }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $d->uploader?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $documents->links() }}</div>
    @endif
@endsection
