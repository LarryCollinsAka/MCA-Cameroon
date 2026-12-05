@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

{{-- Only verified, approved indicators may be published as real values. Placeholders are labelled. --}}
<section class="bg-surface" aria-label="{{ $content['title'] ?? '' }}">
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-4 px-5 py-10 sm:grid-cols-2 lg:grid-cols-4 lg:px-8">
        @foreach (($content['items'] ?? []) as $item)
            <article class="rounded-lg border border-border bg-white p-5">
                <p class="text-xs text-ink-soft">{{ $item['label'] ?? '' }}</p>
                <p class="mt-1 font-heading text-3xl font-bold leading-none text-ink">{{ $item['value'] ?? '' }}</p>
                @if (! empty($item['source']))
                    <p class="mt-2 text-xs text-ink-soft">{{ $item['source'] }}</p>
                @endif
                @if (! empty($item['is_placeholder']))
                    <p class="mt-3 inline-block rounded-full bg-[#FFF6CC] px-2.5 py-0.5 text-[11px] font-bold text-ink">{{ __('public.placeholder') }}</p>
                @endif
            </article>
        @endforeach
    </div>
</section>
