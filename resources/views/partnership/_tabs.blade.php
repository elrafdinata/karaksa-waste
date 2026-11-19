<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('partnership.partners.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('partnership.partners.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Mitra') }}</a>
    <a href="{{ route('partnership.partnerships.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('partnership.partnerships.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Perjanjian') }}</a>
    <a href="{{ route('partnership.supports.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('partnership.supports.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Dukungan') }}</a>
</div>
