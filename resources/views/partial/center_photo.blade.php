{{--
    Фото сервисного центра: слайдер (если фото несколько) с медленным «проездом» камеры внутри рамки,
    чтобы кадр не обрезался наглухо. Автор и лицензия показываются под фото — этого требуют свободные лицензии.
--}}
@php
    $images = array_values($images);
    $count = count($images);
    $credit = fn (array $image) => __('web.photo_credit', [
        'author' => '<a class="underline" rel="noopener" target="_blank" href="' . e($image['source']) . '">' . e($image['author']) . '</a>',
        'license' => $image['license_url']
            ? '<a class="underline" rel="noopener" target="_blank" href="' . e($image['license_url']) . '">' . e($image['license']) . '</a>'
            : e($image['license']),
    ]);
@endphp
<figure class="{{ $class ?? 'mb-4' }} overflow-hidden rounded-xl border border-slate-200 bg-white"
        x-data="{ i: 0, n: {{ $count }}, timer: null,
                  go(k) { this.i = (k + this.n) % this.n; },
                  start() { if (this.n > 1) this.timer = setInterval(() => this.go(this.i + 1), 8000); },
                  stop() { clearInterval(this.timer); } }"
        x-init="start()" @mouseenter="stop()" @mouseleave="start()">
    <div class="relative w-full bg-slate-200 {{ $height ?? 'h-48 md:h-80' }}">
        @foreach($images as $k => $image)
            <img src="{{ $image['url'] }}" alt="{{ $alt ?? '' }}" loading="{{ ($k === 0 && ! ($lazy ?? false)) ? 'eager' : 'lazy' }}"
                 class="center-pan absolute inset-0 h-full w-full object-cover transition-opacity duration-1000"
                 style="opacity: {{ $k === 0 ? 1 : 0 }}; animation-delay: -{{ ($k * 5) % 16 }}s"
                 :style="{ opacity: i === {{ $k }} ? 1 : 0 }">
        @endforeach
        @if($count > 1)
            <button type="button" @click="go(i - 1)" aria-label="←"
                    class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/40 text-white hover:bg-black/60">‹</button>
            <button type="button" @click="go(i + 1)" aria-label="→"
                    class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/40 text-white hover:bg-black/60">›</button>
            <div class="absolute bottom-2 left-0 right-0 flex justify-center gap-1.5">
                @for($k = 0; $k < $count; $k++)
                    <button type="button" @click="go({{ $k }})" aria-label="{{ $k + 1 }}"
                            class="w-2 h-2 rounded-full bg-white/60 ring-1 ring-black/20"
                            :class="{ '!bg-white scale-125': i === {{ $k }} }"></button>
                @endfor
            </div>
        @endif
    </div>
    <figcaption class="relative h-6 px-3 text-[11px] leading-6 text-slate-400">
        @foreach($images as $k => $image)
            <span class="absolute inset-x-3 truncate" style="opacity: {{ $k === 0 ? 1 : 0 }}; pointer-events: {{ $k === 0 ? 'auto' : 'none' }}"
                  :style="{ opacity: i === {{ $k }} ? 1 : 0, pointerEvents: i === {{ $k }} ? 'auto' : 'none' }">{!! $credit($image) !!}</span>
        @endforeach
    </figcaption>
</figure>
