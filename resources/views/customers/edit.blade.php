@extends('layouts.app')

@section('title', __('Ubah nasabah'))

@section('content')
    <form method="POST" action="{{ route('customers.update', $customer) }}" class="max-w-3xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        @method('PUT')
        @include('customers._form', ['mode' => 'edit'])

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan perubahan') }}</button>
            <a href="{{ route('customers.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
