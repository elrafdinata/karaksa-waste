@extends('layouts.app')

@section('title', __('Ubah draft intake'))

@section('content')
    <form method="POST" action="{{ route('sorting.update', $intake) }}" class="max-w-3xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        @method('PUT')
        <p class="mb-4 font-mono text-sm">{{ $intake->intake_code }}</p>
        @include('sorting._form')

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan perubahan') }}</button>
            <a href="{{ route('sorting.show', $intake) }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
