{{-- Фото сервисного центра с подписью: автор и лицензия обязательны по условиям свободных лицензий. --}}
@php
    $credit = __('web.photo_credit', [
        'author' => '<a class="underline" rel="noopener" target="_blank" href="' . e($image['source']) . '">' . e($image['author']) . '</a>',
        'license' => $image['license_url']
            ? '<a class="underline" rel="noopener" target="_blank" href="' . e($image['license_url']) . '">' . e($image['license']) . '</a>'
            : e($image['license']),
    ]);
@endphp
<figure class="{{ $class ?? 'mb-4' }} overflow-hidden rounded-xl border border-slate-200 bg-white">
    <img src="{{ $image['url'] }}" alt="{{ $alt ?? '' }}" loading="{{ $lazy ?? false ? 'lazy' : 'eager' }}"
         class="w-full object-cover {{ $height ?? 'h-48 md:h-72' }}">
    <figcaption class="px-3 py-1 text-[11px] text-slate-400">{!! $credit !!}</figcaption>
</figure>
