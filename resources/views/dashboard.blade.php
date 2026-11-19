@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php($name = auth()->user()->name ?: auth()->user()->username)

    <div class="rounded-2xl border border-line bg-surface p-6">
        <h2 class="font-serif text-2xl font-semibold">Selamat datang, {{ $name }}</h2>
        <p class="mt-2 text-sm text-muted">
            Fondasi KARAKSA WASTE sudah berjalan. Menu modul akan muncul di sidebar seiring pembangunan fase berikutnya.
        </p>
    </div>
@endsection
