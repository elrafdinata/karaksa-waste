@extends('layouts.app')

@section('title', __('Tambah nasabah'))

@section('content')
    <form method="POST" action="{{ route('customers.store') }}" class="max-w-3xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        @include('customers._form', ['mode' => 'create'])

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ route('customers.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
