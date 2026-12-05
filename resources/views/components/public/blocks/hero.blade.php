@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

<section class="bg-[#0B3D30] text-white" aria-labelledby="hero-title">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 py-14 sm:py-16 lg:grid-cols-2 lg:px-8 lg:py-20">
        <div>
            @if (! empty($content['kicker']))
                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-brand-yellow">{{ $content['kicker'] }}</p>
            @endif

            <h1 id="hero-title" class="mt-4 max-w-2xl font-heading text-4xl font-bold leading-[1.12] tracking-tight sm:text-5xl">
                {{ $content['title'] ?? '' }}
            </h1>

            @if (! empty($content['intro']))
                <p class="mt-5 max-w-xl text-base leading-relaxed text-white/85">{{ $content['intro'] }}</p>
            @endif

            <div class="mt-7 flex flex-wrap gap-3">
                @if (! empty($content['primary_label']) && ! empty($content['primary_url']))
                    {{-- Dark text on yellow: white on yellow fails contrast. --}}
                    <a href="{{ $content['primary_url'] }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-md bg-brand-yellow px-5 py-3 text-sm font-bold text-ink transition hover:bg-[#e8bd0b]">
                        {{ $content['primary_label'] }}
                    </a>
                @endif

                @if (! empty($content['secondary_label']) && ! empty($content['secondary_url']))
                    <a href="{{ $content['secondary_url'] }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-md border border-white/80 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">
                        {{ $content['secondary_label'] }}
                    </a>
                @endif
            </div>
        </div>

        @if (! empty($settings['image_path']))
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($settings['image_path']) }}"
                 alt="{{ $content['image_alt'] ?? '' }}"
                 class="h-64 w-full rounded-lg object-cover sm:h-80" loading="eager">
        @else
            <div class="flex min-h-64 items-center justify-center rounded-lg bg-[#155B48] p-8 text-center sm:min-h-80">
                <span class="text-sm text-white/80">{{ $content['image_placeholder'] ?? '' }}</span>
            </div>
        @endif
    </div>
</section>
