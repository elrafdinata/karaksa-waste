@props(['text'])

<span class="relative inline-flex align-middle" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
    <button type="button" class="ml-1 inline-flex h-5 w-5 items-center justify-center rounded-full border border-line text-[11px] font-semibold text-muted hover:bg-brand-soft"
            @mouseenter="open = true" @mouseleave="open = false" @click="open = !open" :aria-expanded="open"
            aria-label="{{ __('Bantuan') }}">?</button>
    <span role="tooltip" x-show="open" x-cloak class="absolute left-0 top-6 z-30 w-56 rounded-xl border border-line bg-surface p-2 text-xs font-normal normal-case leading-snug tracking-normal text-ink shadow-lg">{{ $text }}</span>
</span>
