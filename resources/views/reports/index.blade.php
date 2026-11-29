@extends('layouts.app')

@section('title', __('Laporan'))

@section('content')
    @if (empty($reports))
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada laporan yang bisa kamu akses.') }}</div>
    @else
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($reports as $key => $r)
                <a href="{{ route('reports.show', $key) }}" class="rounded-2xl border border-line bg-surface p-5 hover:bg-brand-soft">
                    <p class="font-serif text-lg font-semibold">{{ $r['label'] }}</p>
                    <p class="mt-1 text-sm text-muted">{{ $r['description'] }}</p>
                </a>
            @endforeach
        </div>
    @endif
@endsection
