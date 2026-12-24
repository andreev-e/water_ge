@php
    use App\Support\Locale;
    use Illuminate\Support\Arr;

    $scriptTranslations = Arr::only(__('web'), ['starts_in', 'progress_left', 'finished', 'in_seconds', 'just_now']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-8K5R09WJ5C"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());

        gtag('config', 'G-8K5R09WJ5C');
    </script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
    <title>@yield('title')</title>
    <meta property="og:title" content="@yield('title')">
    @stack('meta')
    <style>
        /* Фото центров медленно «едут» по кадру туда-обратно: видно всё изображение, а не только середину. */
        @keyframes center-pan {
            from { object-position: 0% 0%; transform: scale(1.12); transform-origin: 0% 0%; }
            to { object-position: 100% 100%; transform: scale(1.12); transform-origin: 100% 100%; }
        }
        .center-pan { animation: center-pan 16s ease-in-out infinite alternate; }
        @media (prefers-reduced-motion: reduce) { .center-pan { animation: none; } }
    </style>
    <link rel="icon" type="image/svg+xml" href="/logo.svg">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    <meta name="theme-color" content="#0e7490">
    @foreach(Locale::WEB as $locale)
        <link rel="alternate" hreflang="{{ $locale }}" href="{{ Locale::switchUrl($locale) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ Locale::switchUrl(Locale::WEB_DEFAULT) }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
<div class="max-w-6xl mx-auto px-4 py-6">
    <header class="mb-6 text-center">
        <div class="flex items-center justify-center gap-3">
            <a href="{{ Locale::route('index') }}" class="shrink-0"><img src="/logo.svg" alt="WaterGeorgia" class="w-10 h-10 md:w-12 md:h-12"></a>
            <h1 class="text-2xl md:text-3xl font-semibold tracking-tight text-left">@yield('title')</h1>
        </div>
        <nav class="mt-4 flex flex-wrap justify-center gap-2 text-sm">
            <a href="{{ Locale::route('index') }}" class="px-3 py-1 rounded-full bg-white border border-slate-200 hover:border-cyan-600 hover:text-cyan-700">{{ __('web.nav_all') }}</a>
            <a href="{{ Locale::route('service-centers') }}" class="px-3 py-1 rounded-full bg-white border border-slate-200 hover:border-cyan-600 hover:text-cyan-700">{{ __('web.nav_centers') }}</a>
            <a href="{{ Locale::route('addresses') }}" class="px-3 py-1 rounded-full bg-white border border-slate-200 hover:border-cyan-600 hover:text-cyan-700">{{ __('web.nav_addresses') }}</a>
            <a href="{{ Locale::route('publications') }}" class="px-3 py-1 rounded-full bg-white border border-slate-200 hover:border-cyan-600 hover:text-cyan-700">{{ __('web.nav_publications') }}</a>
            <a target="_blank" href="https://t.me/WaterGeorgia_bot" class="px-3 py-1 rounded-full bg-cyan-700 text-white hover:bg-cyan-800">
                {{ __('web.nav_bot') }}
            </a>
            <a target="_blank" href="https://www.facebook.com/profile.php?id=61594858257140" class="px-3 py-1 rounded-full bg-blue-600 text-white hover:bg-blue-700">
                Facebook
            </a>
        </nav>
        <p class="mt-2 text-xs text-slate-500">
            {{ __('web.bot_hint') }}
        </p>
        <nav class="mt-3 flex justify-center gap-1 text-xs" aria-label="{{ __('web.language') }}">
            @foreach(Locale::WEB_NAMES as $locale => $name)
                @if($locale === app()->getLocale())
                    <span class="px-2 py-0.5 rounded-full bg-cyan-700 text-white" aria-current="true">{{ $name }}</span>
                @else
                    <a href="{{ Locale::switchUrl($locale) }}" hreflang="{{ $locale }}" lang="{{ $locale }}" class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 hover:border-cyan-600 hover:text-cyan-700">{{ $name }}</a>
                @endif
            @endforeach
        </nav>
    </header>
    @include('partial.autostat_banner')
    @yield('content')
</div>
<script>
    // Draws the outages of each table on a shared timeline: "now" is at the same x in every row,
    // and the timeline is linear within ten days around "now"; longer parts are cut off with a break.
    (function () {
        const SCALE_WINDOW_MS = 2 * 24 * 3600 * 1000;
        const t = @json($scriptTranslations);
        const tr = (text, vars) => text.replace(/:(\w+)/g, (match, key) => key in vars ? vars[key] : match);
        const pad = (n) => String(n).padStart(2, '0');
        const formatLeft = (ms) => {
            const minutes = Math.ceil(ms / 60000);
            return Math.floor(minutes / 60) + ':' + pad(minutes % 60);
        };
        const percent = (x) => (x * 100).toFixed(3) + '%';

        function update() {
            const now = Date.now();
            // Queried on every tick: live refresh adds and removes rows.
            // Each table gets its own scale, so tomorrow's planned outages don't squash the current ones.
            const tables = new Map();
            document.querySelectorAll('.event-progress').forEach((bar) => {
                const table = bar.closest('table');
                if (!tables.has(table)) {
                    tables.set(table, []);
                }
                tables.get(table).push({bar, start: +bar.dataset.start, finish: +bar.dataset.finish});
            });

            tables.forEach((bars) => {
                // Linear scale limited to ten days around "now": a longer part is cut off at the edge
                // and marked with a break, so one long outage doesn't squeeze the short ones.
                const from = Math.max(Math.min(...bars.map((b) => b.start)), now - SCALE_WINDOW_MS);
                const to = Math.max(from + 1, Math.min(Math.max(...bars.map((b) => b.finish)), now + SCALE_WINDOW_MS));
                const span = to - from;
                const x = (t) => Math.min(1, Math.max(0, (t - from) / span));
                const nowAt = (now - from) / span;

                bars.forEach(({bar, start, finish}) => {
                    const running = now >= start && now < finish;
                    const left = x(start);
                    const spanEl = bar.querySelector('.event-progress-span');
                    const fill = bar.querySelector('.event-progress-fill');
                    const marker = bar.querySelector('.event-progress-marker');

                    spanEl.style.left = percent(left);
                    spanEl.style.width = percent(x(finish) - left);
                    fill.style.left = percent(left);
                    fill.style.width = percent(Math.max(0, x(Math.min(now, finish)) - left));
                    // Upcoming outages may all be ahead of "now": then the marker is off the timeline.
                    marker.style.left = percent(nowAt);
                    marker.classList.toggle('hidden', nowAt < 0 || nowAt > 1);
                    // Breaks mark the parts cut off by the window edges.
                    bar.querySelector('.event-progress-break-left').classList.toggle('hidden', start >= from);
                    bar.querySelector('.event-progress-break-right').classList.toggle('hidden', finish <= to);
                    bar.querySelector('.animate-ping').classList.toggle('hidden', !running);
                    bar.title = now < start
                        ? tr(t.starts_in, {time: formatLeft(start - now)})
                        : running
                            ? tr(t.progress_left, {percent: Math.floor((now - start) / (finish - start) * 100), time: formatLeft(finish - now)})
                            : t.finished;
                });
            });

            // Under a minute to go, the relative time turns into a live seconds countdown.
            document.querySelectorAll('[data-countdown]').forEach((cell) => {
                const row = cell.closest('tr');
                const start = +row.dataset.start;
                // The finish only counts down once the outage is running.
                if (cell.dataset.countdown === 'finish' && now < start) {
                    return;
                }
                const left = (cell.dataset.countdown === 'start' ? start : +row.dataset.finish) - now;
                if (left > 0 && left <= 60000) {
                    cell.textContent = tr(t.in_seconds, {seconds: Math.ceil(left / 1000)});
                    cell.dataset.counting = '';
                } else if (left <= 0 && 'counting' in cell.dataset) {
                    cell.textContent = t.just_now;
                    delete cell.dataset.counting;
                }
            });
        }

        update();
        setInterval(update, 1000);
        // Position rows added by live refresh right away instead of on the next tick.
        document.addEventListener('live-events:updated', update);
    })();
</script>
<script>
    // Refreshes the current events block: finished rows fade out, new ones fade in.
    (function () {
        const root = document.getElementById('live-events');
        if (!root) {
            return;
        }

        const INTERVAL = 60000;
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const duration = (ms) => reduceMotion ? 0 : ms;
        let lastRefresh = Date.now();
        let busy = false;

        function animateIn(row) {
            row.animate(
                [{opacity: 0, transform: 'translateY(-6px)'}, {opacity: 1, transform: 'none'}],
                {duration: duration(500), easing: 'ease-out'}
            );
            row.animate(
                {backgroundColor: ['#cffafe', getComputedStyle(row).backgroundColor]},
                {duration: duration(3000), easing: 'ease-in'}
            );
        }

        async function animateOut(row) {
            row.dataset.leaving = '';
            await row.animate(
                // Fade only: a horizontal shift would overflow the table and flash a scrollbar.
                [{opacity: 1}, {opacity: 0}],
                {duration: duration(500), easing: 'ease-in', fill: 'forwards'}
            ).finished;

            // Table rows can't animate height directly: collapse each cell's content and padding.
            await Promise.all([...row.cells].map((cell) => {
                const wrap = document.createElement('div');
                wrap.style.overflow = 'hidden';
                wrap.append(...cell.childNodes);
                cell.append(wrap);
                const style = getComputedStyle(cell);
                return Promise.all([
                    wrap.animate({height: [wrap.offsetHeight + 'px', '0px']}, {duration: duration(300), fill: 'forwards'}).finished,
                    cell.animate(
                        {paddingTop: [style.paddingTop, '0px'], paddingBottom: [style.paddingBottom, '0px']},
                        {duration: duration(300), fill: 'forwards'}
                    ).finished,
                ]);
            }));
            row.remove();
        }

        function updateRow(row, fresh) {
            row.className = fresh.className;
            [...fresh.cells].forEach((freshCell, i) => {
                const cell = row.cells[i];
                if (!cell) {
                    return;
                }
                // Keep the running progress bar so its marker doesn't restart.
                const bar = cell.querySelector('.event-progress');
                const freshBar = freshCell.querySelector('.event-progress');
                if (bar && freshBar) {
                    Object.assign(bar.dataset, freshBar.dataset);
                    freshBar.replaceWith(bar);
                }
                cell.className = freshCell.className;
                cell.replaceChildren(...freshCell.childNodes);
            });
        }

        const sectionOf = (parent, key) => parent.querySelector(`[data-live-section="${key}"]`);
        const liveRows = (section) => [...section.querySelector('[data-live-rows]').rows]
            .filter((row) => !('leaving' in row.dataset));

        function setCount(section) {
            const count = section.querySelector('[data-live-count]');
            const total = String(liveRows(section).length);
            if (count && count.textContent !== total) {
                count.textContent = total;
                count.animate([{color: '#0e7490', transform: 'scale(1.3)'}, {}], {duration: duration(600)});
            }
        }

        function showList(section) {
            section.classList.remove('hidden');
            section.querySelector('[data-live-list]')?.classList.remove('hidden');
            section.querySelector('[data-live-empty]')?.classList.add('hidden');
        }

        // Once the last rows have faded out, show the empty state.
        function settle(section, leaving) {
            Promise.all(leaving).then(() => {
                if (section.querySelector('[data-live-rows]').rows.length) {
                    return;
                }
                section.querySelector('[data-live-list]')?.classList.add('hidden');
                section.querySelector('[data-live-empty]')?.classList.remove('hidden');
                if ('liveHideEmpty' in section.dataset) {
                    section.classList.add('hidden');
                }
                // Nothing is going on right now: show what's coming instead.
                if (section.dataset.liveSection === 'active') {
                    const upcoming = sectionOf(root, 'upcoming');
                    if (upcoming) {
                        upcoming.open = true;
                    }
                }
            });
        }

        // Restyles an upcoming row the way the server renders a running one.
        function makeActive(row) {
            row.classList.add('bg-amber-50/60');
            const start = row.querySelector('[data-countdown="start"]');
            start.classList.add('text-amber-700');
            start.textContent = @json(__('web.just_now'));
            delete start.dataset.counting;
            const finish = row.querySelector('[data-countdown="finish"]');
            if (finish.dataset.activeText) {
                finish.textContent = finish.dataset.activeText;
                delete finish.dataset.activeText;
            }
        }

        // Keeps the server's order by start; rows fading out don't count.
        // Same order as the server: widest outages first, then by customers and start.
        const scale = (row) => [-row.dataset.addresses, -row.dataset.customers, +row.dataset.start];
        const comesBefore = (a, b) => {
            const [x, y] = [scale(a), scale(b)];
            const i = x.findIndex((value, index) => value !== y[index]);
            return i !== -1 && x[i] < y[i];
        };

        function insertByScale(body, row) {
            const next = [...body.rows].find((other) => !('leaving' in other.dataset) && comesBefore(row, other));
            body.insertBefore(row, next ?? null);
        }

        // Upcoming outages that have already started by the browser's clock.
        const startedRows = (upcoming) => liveRows(upcoming).filter((row) => +row.dataset.start <= Date.now());

        // Outages that have already finished by the browser's clock.
        const finishedRows = (section) => liveRows(section).filter((row) => +row.dataset.finish <= Date.now());

        // Fades out outages that have just finished without waiting for the next refresh.
        function removeFinished() {
            root.querySelectorAll('[data-live-section]').forEach((section) => {
                const finished = finishedRows(section);
                if (!finished.length) {
                    return;
                }
                const leaving = finished.map(animateOut);
                setCount(section);
                settle(section, leaving);
            });
        }

        // Moves outages that have just started into "active" without waiting for the next refresh.
        function promoteStarted() {
            const upcoming = sectionOf(root, 'upcoming');
            const active = sectionOf(root, 'active');
            const started = upcoming && active ? startedRows(upcoming) : [];
            if (!started.length) {
                return;
            }
            const body = active.querySelector('[data-live-rows]');
            const leaving = started.map((row) => {
                const moved = row.cloneNode(true);
                makeActive(moved);
                // The fading copy gives up its id so it isn't matched by the next refresh.
                row.removeAttribute('id');
                insertByScale(body, moved);
                animateIn(moved);
                return animateOut(row);
            });
            showList(active);
            setCount(active);
            setCount(upcoming);
            settle(upcoming, leaving);
            document.dispatchEvent(new Event('live-events:updated'));
        }

        function updateSection(section, fresh) {
            const body = section.querySelector('[data-live-rows]');
            const freshRows = [...fresh.querySelector('[data-live-rows]').rows];
            const freshIds = new Set(freshRows.map((row) => row.id));

            if (freshRows.length) {
                showList(section);
            }

            // Rows are matched within this section: a row moving from "upcoming" to "active"
            // fades out of one table and into the other.
            const current = new Map(liveRows(section).map((row) => [row.id, row]));
            const leaving = [...current.values()].filter((row) => !freshIds.has(row.id)).map(animateOut);
            const added = [];

            let cursor = null;
            freshRows.forEach((freshRow) => {
                let row = current.get(freshRow.id);
                if (row) {
                    updateRow(row, freshRow);
                } else {
                    row = freshRow;
                    added.push(row);
                }
                // Rows still fading out keep their place; don't shuffle around them.
                let ref = cursor ? cursor.nextElementSibling : body.firstElementChild;
                while (ref && 'leaving' in ref.dataset) {
                    ref = ref.nextElementSibling;
                }
                if (ref !== row) {
                    body.insertBefore(row, ref);
                }
                cursor = row;
            });
            added.forEach(animateIn);

            setCount(section);
            settle(section, leaving);
        }

        async function refresh() {
            if (busy) {
                return;
            }
            busy = true;
            lastRefresh = Date.now();
            try {
                const response = await fetch(root.dataset.liveUrl, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                if (!response.ok) {
                    return;
                }
                const html = await response.text();
                const fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('live-events');
                if (!fresh) {
                    return;
                }
                // The server may not have noticed yet that an outage finished or started:
                // don't bring it back or move it back.
                fresh.querySelectorAll('[data-live-section]').forEach((section) => {
                    finishedRows(section).forEach((row) => row.remove());
                });
                const freshUpcoming = sectionOf(fresh, 'upcoming');
                const freshActive = sectionOf(fresh, 'active');
                if (freshUpcoming && freshActive) {
                    startedRows(freshUpcoming).forEach((row) => {
                        makeActive(row);
                        insertByScale(freshActive.querySelector('[data-live-rows]'), row);
                    });
                }
                root.querySelectorAll('[data-live-section]').forEach((section) => {
                    const freshSection = fresh.querySelector(`[data-live-section="${section.dataset.liveSection}"]`);
                    if (freshSection) {
                        updateSection(section, freshSection);
                    }
                });
                document.dispatchEvent(new Event('live-events:updated'));
            } catch (e) {
                // Network hiccup: try again on the next tick.
            } finally {
                busy = false;
            }
        }

        setInterval(() => {
            if (!document.hidden) {
                refresh();
            }
        }, INTERVAL);
        setInterval(() => {
            // Finished first: an outage that started and ended between ticks just goes away.
            removeFinished();
            promoteStarted();
        }, 1000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && Date.now() - lastRefresh > INTERVAL) {
                refresh();
            }
        });
    })();
</script>
</body>
</html>
