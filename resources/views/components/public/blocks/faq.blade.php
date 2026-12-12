@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

<section class="bg-white">
    <div class="mx-auto max-w-3xl px-5 py-12 lg:px-8">
        @if (! empty($content['title']))
            <h2 class="font-heading text-2xl font-bold text-ink sm:text-3xl">{{ $content['title'] }}</h2>
        @endif

        <div class="mt-6 divide-y divide-border border-y border-border">
            @foreach (($content['items'] ?? []) as $item)
                @continue(empty($item['question']))

                <details class="group py-1">
                    <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-4 py-3 font-semibold text-ink [&::-webkit-details-marker]:hidden">
                        {{ $item['question'] }}
                        <svg class="h-4 w-4 shrink-0 transition group-open:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </summary>
                    <div class="cms-prose pb-4">
                        {!! \Illuminate\Support\Str::markdown($item['answer'] ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                    </div>
                </details>
            @endforeach
        </div>
    </div>
</section>
