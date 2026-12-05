@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

@php
    /** @var \Illuminate\Support\Collection $posts */
    $posts = $data['posts'] ?? collect();
    $featured = $posts->first(fn ($t) => $t->post->is_featured) ?? $posts->first();
    $others = $posts->reject(fn ($t) => $featured && $t->id === $featured->id)->values();
@endphp

<section class="border-y border-border bg-white" aria-labelledby="news-panel-title">
    <div class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-14">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="news-panel-title" class="font-heading text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $content['title'] ?? '' }}</h2>

            <nav class="flex flex-wrap gap-5 text-sm font-semibold text-ink" aria-label="{{ __('public.post_filter') }}">
                <a href="{{ route('public.news.index', ['locale' => $locale]) }}" class="border-b-2 border-brand-yellow py-2">{{ __('public.all_types') }}</a>
                @foreach (\App\Services\Cms\ContentResolver::NEWS_TYPES as $type)
                    <a href="{{ route('public.news.index', ['locale' => $locale, 'type' => $type]) }}" class="py-2 hover:text-brand-green">{{ __('public.post_types.'.$type) }}</a>
                @endforeach
            </nav>
        </div>

        @if ($posts->isEmpty())
            <p class="mt-6 text-sm text-ink-soft">{{ __('public.no_posts') }}</p>
        @else
            <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @if ($featured)
                    <div class="lg:col-span-2">
                        <x-public.post-card :translation="$featured" :locale="$locale" :featured="true" />
                    </div>
                @endif

                @foreach ($others as $translation)
                    <x-public.post-card :translation="$translation" :locale="$locale" />
                @endforeach
            </div>

            @if (! empty($content['view_all_label']))
                <p class="mt-6">
                    <a href="{{ route('public.news.index', ['locale' => $locale]) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-green underline underline-offset-4">{{ $content['view_all_label'] }}</a>
                </p>
            @endif
        @endif
    </div>
</section>
