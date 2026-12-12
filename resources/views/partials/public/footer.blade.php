@php
    $settings = $chrome['settings'] ?? [];
    $explore = $chrome['menus']['footer_explore'] ?? [];
    $resources = $chrome['menus']['footer_resources'] ?? [];
    $legal = $chrome['menus']['footer_legal'] ?? [];
@endphp

<footer class="mt-0 bg-ink text-white">
    <div class="flex h-1.5 w-full" aria-hidden="true">
        <div class="w-1/3 bg-brand-green"></div>
        <div class="w-1/3 bg-brand-red"></div>
        <div class="w-1/3 bg-brand-yellow"></div>
    </div>

    <div class="mx-auto grid max-w-7xl gap-8 px-5 py-10 sm:grid-cols-2 lg:grid-cols-4 lg:px-8">
        <div>
            <h2 class="text-sm font-bold text-brand-yellow">{{ $settings['site.name'] ?? config('app.name') }}</h2>
            @if (! empty($settings['contact.address']))
                <p class="mt-3 text-sm leading-relaxed text-white/80">{{ $settings['contact.address'] }}</p>
            @endif
        </div>

        @foreach ([$explore, $resources] as $column)
            @if ($column !== [])
                <nav aria-label="{{ __('public.footer_navigation') }}">
                    <ul class="space-y-2 text-sm text-white/85">
                        @foreach ($column as $item)
                            <li>
                                @if ($item['url'])
                                    <a href="{{ $item['url'] }}" class="underline underline-offset-2 hover:text-brand-yellow">{{ $item['label'] }}</a>
                                @else
                                    <span class="font-bold text-brand-yellow">{{ $item['label'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        @endforeach

        <div>
            <h2 class="text-sm font-bold text-brand-yellow">{{ __('public.contact') }}</h2>
            <ul class="mt-3 space-y-2 text-sm text-white/85">
                @if (! empty($settings['contact.email']))
                    <li>{{ $settings['contact.email'] }}</li>
                @endif
                @if (! empty($settings['contact.phone']))
                    <li>{{ $settings['contact.phone'] }}</li>
                @endif
            </ul>
        </div>
    </div>

    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-4 gap-y-2 border-t border-white/15 px-5 py-4 text-xs text-white/75 lg:px-8">
        <span>&copy; {{ date('Y') }} {{ $settings['site.name'] ?? config('app.name') }}</span>

        <nav aria-label="{{ __('public.legal_navigation') }}">
            <ul class="flex flex-wrap gap-x-4 gap-y-1">
                @foreach ($legal as $item)
                    @if ($item['url'])
                        <li><a href="{{ $item['url'] }}" class="underline underline-offset-2 hover:text-brand-yellow">{{ $item['label'] }}</a></li>
                    @endif
                @endforeach
                <li><a href="{{ route('public.sitemap', ['locale' => app()->getLocale()]) }}" class="underline underline-offset-2 hover:text-brand-yellow">{{ __('public.sitemap') }}</a></li>
            </ul>
        </nav>
    </div>
</footer>
