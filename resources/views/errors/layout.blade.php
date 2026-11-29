@extends('layouts.guest')

@section('title', __($heading).' — KARAKSA WASTE')
@section('bare', '1')

@section('content')
    <section class="rounded-3xl border border-line bg-surface p-6 text-center shadow-lg sm:p-10">
        <p class="font-serif text-6xl font-semibold text-brand">{{ $code }}</p>
        <h1 class="mt-3 font-serif text-2xl font-semibold">{{ __($heading) }}</h1>
        <p class="mt-2 text-sm text-muted">{{ __($text) }}</p>

        <p class="mt-6">
            @auth
                <a href="{{ route('dashboard') }}" class="inline-block rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-on-brand hover:bg-brand-hover">{{ __('Kembali ke dasbor') }}</a>
            @else
                <a href="{{ route('login') }}" class="inline-block rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-on-brand hover:bg-brand-hover">{{ __('Ke halaman masuk') }}</a>
            @endauth
        </p>
    </section>
@endsection
