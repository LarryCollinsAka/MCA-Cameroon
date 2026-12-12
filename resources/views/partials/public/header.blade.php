@php
    $currentLocale = app()->getLocale();
    $menu = $chrome['menus']['primary'] ?? [];
    $settings = $chrome['settings'] ?? [];
    $switchTo = $alternates ?? [];
    $siteName = $settings['site.name'] ?? config('app.name');
    $topLink = 'py-4 text-sm font-semibold text-ink transition hover:text-brand-green';
    $disk = \Illuminate\Support\Facades\Storage::disk('public');

    $phone = $settings['contact.phone'] ?? null;
    $email = $settings['contact.email'] ?? null;

    $fraudShown = ! empty($settings['fraud.enabled']) && ! empty($settings['fraud.url']) && ! empty($settings['fraud.label']);
    $timelineShown = ! empty($settings['timeline.enabled']) && ! empty($settings['timeline.label']);

    $bandImage = ! empty($settings['site.header_bg_path'])
        ? $disk->url($settings['site.header_bg_path'])
        : asset('images/header-pattern.jpg');
@endphp

<header class="relative z-40 bg-white">
    {{-- Cameroon national colours --}}
    <div class="flex h-1.5 w-full" aria-hidden="true">
        <div class="w-1/3 bg-brand-green"></div>
        <div class="w-1/3 bg-brand-red"></div>
        <div class="w-1/3 bg-brand-yellow"></div>
    </div>

    {{-- Top bar: contacts (left), timeline slot (centre), language + report fraud (right). All CMS-controlled. --}}
    <div class="bg-ink text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-2 text-xs lg:px-8">
            <ul class="flex flex-wrap items-center gap-x-5 gap-y-1">
                @if ($phone)
                    <li class="flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-brand-yellow" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M2.5 3.5A1.5 1.5 0 0 1 4 2h2.2a1 1 0 0 1 .97.76l.55 2.2a1 1 0 0 1-.29.96L6.2 6.9a11 11 0 0 0 6.9 6.9l.98-1.23a1 1 0 0 1 .96-.29l2.2.55a1 1 0 0 1 .76.97V16a1.5 1.5 0 0 1-1.5 1.5C8.4 17.5 2.5 11.6 2.5 4.5v-1Z"/></svg>
                        <span class="sr-only">{{ __('public.phone') }}:</span>
                        @if (preg_match('/^\+?[\d\s().-]{6,}$/', $phone))
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="hover:text-brand-yellow">{{ $phone }}</a>
                        @else
                            <span>{{ $phone }}</span>
                        @endif
                    </li>
                @endif

                @if ($email)
                    <li class="flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-brand-yellow" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M2.5 5.5A1.5 1.5 0 0 1 4 4h12a1.5 1.5 0 0 1 1.5 1.5v.4L10 10.6 2.5 5.9v-.4Z"/><path d="M2.5 7.7V14.5A1.5 1.5 0 0 0 4 16h12a1.5 1.5 0 0 0 1.5-1.5V7.7L10 12.4 2.5 7.7Z"/></svg>
                        <span class="sr-only">{{ __('public.email') }}:</span>
                        @if (filter_var($email, FILTER_VALIDATE_EMAIL))
                            <a href="mailto:{{ $email }}" class="hover:text-brand-yellow">{{ $email }}</a>
                        @else
                            <span>{{ $email }}</span>
                        @endif
                    </li>
                @endif
            </ul>

            {{-- Reserved for the compact timeline. --}}
            @if ($timelineShown)
                <div class="order-last w-full text-center sm:order-none sm:w-auto">
                    @if (! empty($settings['timeline.url']))
                        <a href="{{ $settings['timeline.url'] }}" class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 font-semibold hover:bg-white/20">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-yellow" aria-hidden="true"></span>{{ $settings['timeline.label'] }}
                        </a>
                    @else
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 font-semibold">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-yellow" aria-hidden="true"></span>{{ $settings['timeline.label'] }}
                        </span>
                    @endif
                </div>
            @endif

            <div class="flex items-center gap-4">
                <nav class="flex items-center gap-2" aria-label="{{ __('public.choose_language') }}">
                    @foreach (($chrome['locales'] ?? []) as $language)
                        @php
                            $code = $language['code'];
                            $isCurrent = $code === $currentLocale;
                            $target = $switchTo[$code] ?? route('public.home', ['locale' => $code]);
                        @endphp

                        @unless ($loop->first)
                            <span class="text-white/40" aria-hidden="true">/</span>
                        @endunless

                        <a href="{{ $target }}" lang="{{ $code }}" hreflang="{{ $code }}"
                           @if ($isCurrent) aria-current="true" class="font-bold text-brand-yellow" @else class="text-white/80 transition hover:text-white" @endif>
                            {{ $language['native_name'] }}
                        </a>
                    @endforeach
                </nav>

                @if ($fraudShown)
                    <a href="{{ $settings['fraud.url'] }}" target="_blank" rel="noopener"
                       class="inline-flex min-h-8 items-center rounded bg-brand-red px-3 py-1 font-bold text-white transition hover:bg-[#a80e1f]">
                        {{ $settings['fraud.label'] }}
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Logo band: artwork background (CMS or bundled pattern) with three logos. --}}
    <div class="bg-white bg-cover bg-center bg-no-repeat" style="background-image: url('{{ $bandImage }}')">
        <div class="mx-auto grid max-w-7xl grid-cols-3 items-center gap-3 px-5 py-4 sm:py-5 lg:px-8">

            {{-- Left: MCA Cameroon --}}
            <div class="flex justify-start">
                <a href="{{ route('public.home', ['locale' => $currentLocale]) }}" class="flex items-center"
                   aria-label="{{ $siteName }} — {{ __('public.home') }}">
                    @if (! empty($settings['site.logo_path']))
                        <img src="{{ $disk->url($settings['site.logo_path']) }}" alt="{{ $siteName }}" class="h-12 w-auto max-w-full sm:h-16 lg:h-20">
                    @else
                        <span class="rounded bg-white/85 px-3 py-2">
                            <span class="block font-heading text-base font-extrabold tracking-tight text-brand-green sm:text-xl">{{ $siteName }}</span>
                            @if (! empty($settings['site.tagline']))
                                <span class="block text-[0.55rem] font-medium uppercase tracking-[0.14em] text-ink-soft sm:text-[0.6rem]">{{ $settings['site.tagline'] }}</span>
                            @endif
                        </span>
                    @endif
                </a>
            </div>

            {{-- Centre: MCC --}}
            <div class="flex justify-center">
                <a href="{{ $settings['site.mcc_url'] ?? 'https://www.mcc.gov' }}" target="_blank" rel="noopener" class="flex items-center">
                    @if (! empty($settings['site.mcc_logo_path']))
                        <img src="{{ $disk->url($settings['site.mcc_logo_path']) }}" alt="{{ __('public.mcc_alt') }}" class="h-12 w-auto max-w-full sm:h-16 lg:h-20">
                    @else
                        <span class="flex h-12 w-20 items-center justify-center rounded border border-dashed border-ink-soft bg-white/85 text-center text-[10px] text-ink-soft sm:h-16 sm:w-32 lg:h-20">{{ __('public.mcc_placeholder') }}</span>
                    @endif
                </a>
            </div>

            {{-- Right: Republic of Cameroon coat of arms --}}
            <div class="flex items-center justify-end gap-3">
                <p class="hidden max-w-[10rem] text-right text-[10px] font-semibold uppercase leading-tight tracking-wider text-ink lg:block">
                    {{ __('public.republic') }}<br><span class="font-normal normal-case tracking-normal">{{ __('public.motto') }}</span>
                </p>

                @if (! empty($settings['site.emblem_path']))
                    <img src="{{ $disk->url($settings['site.emblem_path']) }}" alt="{{ __('public.emblem_alt') }}" class="h-12 w-auto max-w-full sm:h-16 lg:h-20">
                @else
                    <span class="flex h-12 w-10 items-center justify-center rounded border border-dashed border-ink-soft bg-white/85 p-1 text-center text-[9px] leading-tight text-ink-soft sm:h-16 sm:w-14 lg:h-20">{{ __('public.emblem_placeholder') }}</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Menu bar: beneath the logo band, centred, regular width. --}}
    <div class="border-y border-border bg-white shadow-sm">
        <div class="relative mx-auto flex max-w-7xl items-center justify-center px-5 lg:px-8">

            {{-- Desktop menu --}}
            <nav class="hidden flex-wrap items-center justify-center gap-x-7 xl:flex" aria-label="{{ __('public.main_navigation') }}">
                @foreach ($menu as $item)
                    @php
                        $isMega = in_array($item['layout'], ['columns', 'columns_featured'], true) && $item['children'] !== [];
                    @endphp

                    @if ($item['children'] === [])
                        <a class="{{ $topLink }}" href="{{ $item['url'] }}" @if ($item['new_tab']) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                    @elseif ($isMega)
                        <details class="group static">
                            <summary class="{{ $topLink }} flex cursor-pointer list-none items-center gap-2 [&::-webkit-details-marker]:hidden">
                                {{ $item['label'] }}
                                <svg class="h-3.5 w-3.5 transition group-open:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </summary>

                            <div class="absolute inset-x-5 top-full z-50 border-t-2 border-brand-yellow bg-white p-8 shadow-xl lg:inset-x-8">
                                <div class="grid gap-8 lg:grid-cols-4">
                                    @foreach ($item['children'] as $column)
                                        <div>
                                            @if ($column['children'] === [])
                                                <a class="text-sm font-bold text-ink hover:text-brand-green" href="{{ $column['url'] }}">{{ $column['label'] }}</a>
                                            @else
                                                <h2 class="mb-4 text-xs font-bold uppercase tracking-widest text-brand-green">{{ $column['label'] }}</h2>
                                                <ul class="space-y-3 text-sm text-ink-soft">
                                                    @foreach ($column['children'] as $link)
                                                        <li><a class="hover:text-brand-green" href="{{ $link['url'] }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif>{{ $link['label'] }}</a></li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    @endforeach

                                    @if ($item['featured'])
                                        <div class="flex flex-col justify-between rounded-md bg-[#FFF6CC] p-5">
                                            <div>
                                                <h2 class="font-heading text-lg font-bold leading-snug text-ink">{{ $item['featured']['title'] }}</h2>
                                                @if ($item['featured']['text'])
                                                    <p class="mt-3 text-sm leading-relaxed text-ink">{{ $item['featured']['text'] }}</p>
                                                @endif
                                            </div>
                                            @if ($item['url'] && $item['featured']['label'])
                                                <a href="{{ $item['url'] }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-ink underline underline-offset-4">
                                                    {{ $item['featured']['label'] }} <span aria-hidden="true">→</span>
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </details>
                    @else
                        <details class="group relative">
                            <summary class="{{ $topLink }} flex cursor-pointer list-none items-center gap-2 [&::-webkit-details-marker]:hidden">
                                {{ $item['label'] }}
                                <svg class="h-3.5 w-3.5 transition group-open:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </summary>
                            <ul class="absolute left-0 top-full z-50 w-72 space-y-1 border-t-2 border-brand-yellow bg-white p-4 text-sm shadow-xl">
                                @foreach ($item['children'] as $link)
                                    <li><a class="block px-2 py-2 text-ink-soft hover:text-brand-green" href="{{ $link['url'] }}">{{ $link['label'] }}</a></li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                @endforeach
            </nav>

            {{-- Tablet and phone: menu button opening a drawer with accordion sections --}}
            <details class="w-full xl:hidden">
                <summary class="flex min-h-12 cursor-pointer list-none items-center justify-center gap-3 text-sm font-bold text-ink [&::-webkit-details-marker]:hidden">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    <span>{{ __('public.menu') }}</span>
                    <span class="sr-only">{{ __('public.open_menu') }}</span>
                </summary>

                <nav class="absolute inset-x-0 top-full z-50 max-h-[80vh] overflow-y-auto border-t-2 border-brand-yellow bg-white px-5 py-4 shadow-xl sm:px-8" aria-label="{{ __('public.main_navigation') }}">
                    <ul class="divide-y divide-border text-sm font-semibold text-ink">
                        @foreach ($menu as $item)
                            <li>
                                @if ($item['children'] === [])
                                    <a class="block min-h-11 py-3" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                                @else
                                    <details class="group">
                                        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between py-3 [&::-webkit-details-marker]:hidden">
                                            {{ $item['label'] }}
                                            <svg class="h-4 w-4 transition group-open:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        </summary>
                                        <ul class="space-y-1 pb-3 pl-3 font-normal text-ink-soft">
                                            @if ($item['url'])
                                                <li><a class="block min-h-11 py-2 font-semibold text-brand-green" href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                                            @endif
                                            @foreach ($item['children'] as $child)
                                                @if ($child['url'])
                                                    <li><a class="block min-h-11 py-2" href="{{ $child['url'] }}">{{ $child['label'] }}</a></li>
                                                @endif
                                                @foreach ($child['children'] as $link)
                                                    <li><a class="block min-h-11 py-2 pl-3" href="{{ $link['url'] }}">{{ $link['label'] }}</a></li>
                                                @endforeach
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            </details>
        </div>
    </div>
</header>
