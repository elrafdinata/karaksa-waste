@extends('layouts.app')

@section('title', 'Ubah akun')

@section('content')
    <div class="max-w-3xl rounded-2xl border border-line bg-surface p-6">
        <form method="POST" action="{{ route('users.update', $target) }}">
            @csrf
            @method('PUT')
            @include('users._form', ['mode' => 'edit'])

            <div class="mt-6 flex gap-2">
                <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">Simpan perubahan</button>
                <a href="{{ route('users.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">Batal</a>
            </div>
        </form>
    </div>
@endsection
