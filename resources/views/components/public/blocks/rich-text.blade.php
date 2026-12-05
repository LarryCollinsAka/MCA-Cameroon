@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

<section class="bg-white">
    <div class="mx-auto max-w-3xl px-5 py-12 lg:px-8">
        @if (! empty($content['title']))
            <h2 class="font-heading text-2xl font-bold text-ink sm:text-3xl">{{ $content['title'] }}</h2>
        @endif

        {{-- Markdown with raw HTML stripped and unsafe links blocked. --}}
        <div class="cms-prose mt-4">
            {!! \Illuminate\Support\Str::markdown($content['body'] ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
        </div>
    </div>
</section>
