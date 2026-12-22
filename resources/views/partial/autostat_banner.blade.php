@php
    // autostat.ge keeps its Georgian home page at the root, the other languages under /ru and /en
    $autostatUrl = 'https://autostat.ge/'
        . (app()->getLocale() === \App\Support\Locale::GEORGIAN ? '' : app()->getLocale())
        . '?utm_source=watergeorgia&utm_medium=banner';
@endphp
<aside class="mb-6">
    <a href="{{ $autostatUrl }}" target="_blank" rel="noopener"
       class="flex flex-col sm:flex-row items-center gap-3 sm:gap-5 rounded-2xl bg-slate-900 px-5 py-4 text-center sm:text-left text-white hover:bg-slate-800">
        <img src="/autostat-logo.svg" alt="autostat.ge" width="150" height="32" class="shrink-0">
        <span class="flex-1">
            <span class="block font-semibold">{{ __('web.autostat_title') }}</span>
            <span class="block text-sm text-slate-300">{{ __('web.autostat_text') }}</span>
        </span>
        <span class="shrink-0 rounded-full bg-amber-400 px-4 py-1.5 text-sm font-semibold text-slate-900">{{ __('web.autostat_button') }}</span>
    </a>
    <p class="mt-1 text-right text-[10px] text-slate-400">{{ __('web.ad_label') }}</p>
</aside>
