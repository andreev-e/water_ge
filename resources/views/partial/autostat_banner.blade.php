@php
    // A/B test of the banner texts (web.autostat.variants): a visitor keeps the same variant,
    // ?banner=<name> previews a particular one without changing it
    $variants = array_keys(__('web.autostat.variants'));
    $variant = request()->cookie('autostat_banner');
    if (!in_array($variant, $variants, true)) {
        $variant = \Illuminate\Support\Arr::random($variants);
        \Illuminate\Support\Facades\Cookie::queue('autostat_banner', $variant, 60 * 24 * 90);
    }
    $preview = request()->query('banner');
    $isPreview = in_array($preview, $variants, true);
    if ($isPreview) {
        $variant = $preview;
    }

    // autostat.ge keeps its Georgian home page at the root, the other languages under /ru and /en
    $autostatUrl = 'https://autostat.ge/'
        . (app()->getLocale() === \App\Support\Locale::GEORGIAN ? '' : app()->getLocale())
        . '?' . http_build_query([
            'utm_source' => 'watergeorgia',
            'utm_medium' => 'banner',
            'utm_campaign' => 'autostat_ab',
            'utm_content' => $variant,
        ]);
@endphp
<aside class="mb-6">
    <a id="autostat-banner" data-variant="{{ $variant }}" href="{{ $autostatUrl }}" target="_blank" rel="noopener"
       class="flex flex-col sm:flex-row items-center gap-3 sm:gap-5 rounded-2xl bg-slate-900 px-5 py-4 text-center sm:text-left text-white hover:bg-slate-800">
        <img src="/autostat-logo.svg" alt="autostat.ge" width="150" height="32" class="shrink-0">
        <span class="flex-1">
            <span class="block font-semibold">{{ __("web.autostat.variants.$variant.title") }}</span>
            <span class="block text-sm text-slate-300">{{ __("web.autostat.variants.$variant.text") }}</span>
        </span>
        <span class="shrink-0 rounded-full bg-amber-400 px-4 py-1.5 text-sm font-semibold text-slate-900">{{ __('web.autostat.button') }}</span>
    </a>
</aside>
@unless($isPreview)
    <script>
        (function () {
            const banner = document.getElementById('autostat-banner');
            const params = {banner_variant: banner.dataset.variant, banner_language: document.documentElement.lang};
            gtag('event', 'banner_view', params);
            banner.addEventListener('click', () => gtag('event', 'banner_click', params));
            banner.addEventListener('auxclick', (event) => {
                if (event.button === 1) {
                    gtag('event', 'banner_click', params);
                }
            });
        })();
    </script>
@endunless
