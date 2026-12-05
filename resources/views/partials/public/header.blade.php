@php
    $currentLocale = app()->getLocale();
    $menu = $chrome['menus']['primary'] ?? [];
    $settings = $chrome['settings'] ?? [];
    $switchTo = $alternates ?? [];
    $topLink = 'py-3 text-sm font-semibold text-ink transition hover:text-brand-green';
@endphp

<header class="relative z-40 bg-white">
    {{-- Cameroon national colours --}}
    <div class="flex h-1.5 w-full" aria-hidden="true">
        <div class="w-1/3 bg-brand-green"></div>
        <div class="w-1/3 bg-brand-red"></div>
        <div class="w-1/3 bg-brand-yellow"></div>
    </div>

    {{-- Institutional information bar + language switch --}}
    <div class="bg-ink text-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-3 text-xs sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <p class="font-medium uppercase tracking-wide">
                {{ __('public.republic') }}
                <span class="mx-2 text-white/40" aria-hidden="true">|</span>
                <span class="normal-case">{{ __('public.motto') }}</span>
            </p>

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
                       title="{{ $language['native_name'] }}"
                       @if ($isCurrent) aria-current="true" class="font-bold text-brand-yellow" @else class="text-white/80 transition hover:text-white" @endif>
                        {{ strtoupper($code) }}
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    {{-- Main navigation: every item below comes from the "primary" CMS menu. --}}
    <div class="border-b border-border">
        <div class="relative mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-4 lg:px-8">
            <a href="{{ route('public.home', ['locale' => $currentLocale]) }}" class="flex shrink-0 flex-col"
               aria-label="{{ $settings['site.name'] ?? config('app.name') }} — {{ __('public.home') }}">
                <span class="font-heading text-2xl font-extrabold tracking-tight text-brand-green">
                    {{ $settings['site.name'] ?? config('app.name') }}
                </span>
                @if (! empty($settings['site.tagline']))
                    <span class="mt-0.5 text-[0.65rem] font-medium uppercase tracking-[0.16em] text-ink-soft">
                        {{ $settings['site.tagline'] }}
                    </span>
                @endif
            </a>

            {{-- Desktop --}}
            <nav class="hidden items-center gap-6 xl:flex" aria-label="{{ __('public.main_navigation') }}">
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

            {{-- Mobile and tablet: drawer with accordion sections --}}
            <details class="xl:hidden">
                <summary class="flex h-11 w-11 cursor-pointer list-none items-center justify-center border border-border text-ink [&::-webkit-details-marker]:hidden">
                    <span class="sr-only">{{ __('public.open_menu') }}</span>
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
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
