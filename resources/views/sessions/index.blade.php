@extends('layouts.app')

@section('title', 'Sesi aktif')

@section('content')
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-3xl">
        <p class="mb-4 text-sm text-muted">
            Perangkat dan browser yang sedang masuk ke akunmu. Akhiri sesi yang tidak kamu kenali.
        </p>

        <div class="space-y-3">
            @foreach ($sessions as $s)
                <div class="flex flex-col gap-3 rounded-2xl border border-line bg-surface p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="font-medium">
                            {{ $s['device'] }}
                            @if ($s['current'])
                                <span class="ml-1 rounded-full bg-brand-soft px-2 py-0.5 text-xs">Sesi ini</span>
                            @endif
                        </p>
                        <p class="text-xs text-muted">
                            IP {{ $s['ip'] ?? '—' }} · aktivitas terakhir {{ $s['last_activity']->format('d/m/Y H:i') }} WIB
                        </p>
                    </div>

                    @unless ($s['current'])
                        <form method="POST" action="{{ route('sessions.destroy', $s['ref']) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">Akhiri</button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>

        @if ($sessions->where('current', false)->isNotEmpty())
            <form method="POST" action="{{ route('sessions.destroy-others') }}" class="mt-4">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">Akhiri semua sesi lain</button>
            </form>
        @endif

        <p class="mt-4 text-xs text-muted">Lokasi IP tidak ditampilkan; alamat IP hanya perkiraan jaringan, bukan lokasi presisi.</p>
    </div>
@endsection
