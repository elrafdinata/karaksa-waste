@extends('layouts.app')

@section('title', __('Kelola artikel bantuan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('help._tabs')
    @include('operations._errors')

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('help.manage') }}" class="grid flex-1 gap-3 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <label for="q" class="text-sm font-medium">{{ __('Cari judul') }}</label>
                <input id="q" name="q" type="search" value="{{ $search }}" class="{{ $field }}">
            </div>
            <div>
                <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
                <select id="status" name="status" class="{{ $field }}">
                    <option value="">{{ __('Semua') }}</option>
                    <option value="published" @selected($status === 'published')>{{ __('Terbit') }}</option>
                    <option value="draft" @selected($status === 'draft')>{{ __('Draf') }}</option>
                </select>
            </div>
            <div class="flex items-end"><button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button></div>
        </form>
        <a href="{{ route('help.articles.create') }}" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Artikel baru') }}</a>
    </div>

    @if ($articles->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada artikel bantuan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Artikel') }}</th>
                        <th class="px-4 py-3">{{ __('Kategori') }}</th>
                        <th class="px-4 py-3">{{ __('Sasaran') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($articles as $a)
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('help.show', $a) }}" class="font-medium underline">{{ $a->title }}</a><p class="text-xs text-muted">{{ $a->typeLabel() }}@if ($a->steps_count) · {{ __(':n langkah', ['n' => $a->steps_count]) }}@endif @if ($a->tour_key) · {{ __('Tur pengenalan') }}@endif</p></td>
                            <td class="px-4 py-3 text-xs">{{ $a->category->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $a->audienceLabel() }}</td>
                            <td class="px-4 py-3 text-xs">{{ $a->isPublished() ? __('Terbit') : __('Draf') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('help.articles.edit', $a) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah') }}</a>
                                    <form method="POST" action="{{ route('help.articles.status', $a) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $a->isPublished() ? 'draft' : 'published' }}">
                                        <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ $a->isPublished() ? __('Tarik ke draf') : __('Terbitkan') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $articles->links() }}</div>
    @endif
@endsection
