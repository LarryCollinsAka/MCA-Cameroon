@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

<section class="bg-brand-yellow text-ink">
    <div class="mx-auto flex max-w-7xl flex-col items-start gap-4 px-5 py-10 sm:flex-row sm:items-center sm:justify-between lg:px-8">
        <div>
            <h2 class="font-heading text-2xl font-bold">{{ $content['title'] ?? '' }}</h2>
            @if (! empty($content['text']))
                <p class="mt-2 max-w-2xl text-base">{{ $content['text'] }}</p>
            @endif
        </div>

        @if (! empty($content['label']) && ! empty($content['url']))
            <a href="{{ $content['url'] }}" class="inline-flex min-h-11 items-center justify-center rounded-md bg-ink px-5 py-3 text-sm font-bold text-white hover:bg-black">{{ $content['label'] }}</a>
        @endif
    </div>
</section>
