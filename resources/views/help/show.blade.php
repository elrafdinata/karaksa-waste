@extends('layouts.app')

@section('title', $article->title)

@section('content')
    @php
        $btn = 'rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft';
    @endphp

    @include('help._tabs')
    @include('operations._errors')

    <article class="rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs text-muted">{{ $article->category->name }} · {{ $article->typeLabel() }}</p>
                <h2 class="mt-1 text-lg font-semibold">{{ $article->title }}</h2>
                @if ($article->summary)<p class="mt-1 text-sm text-muted">{{ $article->summary }}</p>@endif
            </div>
            @can('help_center.manage')
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded-full border border-line px-2 py-0.5">{{ $article->isPublished() ? __('Terbit') : __('Draf') }}</span>
                    <span class="rounded-full border border-line px-2 py-0.5">{{ $article->audienceLabel() }}</span>
                    <a href="{{ route('help.articles.edit', $article) }}" class="{{ $btn }}">{{ __('Ubah') }}</a>
                </div>
            @endcan
        </div>

        @if ($article->body)
            <div class="mt-4 whitespace-pre-line text-sm">{{ $article->body }}</div>
        @endif

        @if ($article->video_url)
            <p class="mt-4 text-sm"><a href="{{ $article->video_url }}" target="_blank" rel="noopener noreferrer" class="underline">{{ __('Tonton video panduan') }}</a></p>
        @endif

        @if ($article->steps->isNotEmpty())
            <ol class="mt-5 space-y-5">
                @foreach ($article->steps as $step)
                    <li class="rounded-xl border border-line p-4">
                        <p class="text-sm font-semibold"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-brand-soft text-xs">{{ $step->position }}</span>{{ $step->title }}</p>
                        <p class="mt-2 whitespace-pre-line text-sm">{{ $step->body }}</p>
                        @if ($step->document_id)
                            <img src="{{ route('help.steps.image', [$article, $step]) }}" alt="{{ $step->title }}" loading="lazy" class="mt-3 max-h-96 rounded-xl border border-line">
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($isTour)
            <div class="mt-5 flex flex-wrap gap-2 border-t border-line pt-4">
                <form method="POST" action="{{ route('help.tour.complete') }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tandai selesai') }}</button>
                </form>
                @unless ($tourStatus)
                    <form method="POST" action="{{ route('help.tour.skip') }}">
                        @csrf
                        <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Lewati') }}</button>
                    </form>
                @endunless
            </div>
        @endif
    </article>

    @can('tickets.create')
        <p class="mt-4 text-sm text-muted">{{ __('Masih ada kendala?') }} <a href="{{ route('tickets.create') }}" class="underline">{{ __('Catat sebagai tiket pengaduan') }}</a>.</p>
    @endcan
@endsection
