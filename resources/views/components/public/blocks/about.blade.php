@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

@php $accents = ['#FCD116', '#007A5E', '#CE1126']; @endphp

<section class="bg-surface">
    <div class="mx-auto grid max-w-7xl gap-10 px-5 pb-12 pt-2 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:pb-16">
        <div>
            @if (! empty($content['kicker']))
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-brand-green">{{ $content['kicker'] }}</p>
            @endif

            <h2 class="mt-2 font-heading text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $content['title'] ?? '' }}</h2>

            @if (! empty($content['body']))
                <p class="mt-4 max-w-xl text-base leading-relaxed text-ink-soft">{{ $content['body'] }}</p>
            @endif

            @if (! empty($content['link_label']) && ! empty($content['link_url']))
                <a href="{{ $content['link_url'] }}" class="mt-5 inline-flex min-h-11 items-center text-sm font-semibold text-brand-green underline underline-offset-4 hover:text-ink">
                    {{ $content['link_label'] }}
                </a>
            @endif
        </div>

        <div class="space-y-3">
            @foreach (($content['items'] ?? []) as $index => $item)
                <article class="rounded-lg border border-border border-l-4 bg-white p-4" style="border-left-color: {{ $accents[$index % 3] }}">
                    <h3 class="font-heading text-sm font-bold text-ink">{{ $index + 1 }}. {{ $item['title'] ?? '' }}</h3>
                    @if (! empty($item['description']))
                        <p class="mt-1 text-sm text-ink-soft">{{ $item['description'] }}</p>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
