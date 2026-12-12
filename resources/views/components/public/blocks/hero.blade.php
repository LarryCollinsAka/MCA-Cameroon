
@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

@php
    /*
     * Hero slides are supplied by ContentResolver.
     *
     * Keep a legacy fallback so the public page can still render if a hero
     * block has not yet been migrated to the slide structure.
     */
    $slides = collect($data['slides'] ?? []);

    if ($slides->isEmpty()) {
        $legacyImage = ($data['assets'] ?? collect())
            ->get($settings['image_media_id'] ?? '');

        $slides = collect([
            [
                'id' => 'legacy-hero',
                'content' => $content,
                'media' => $legacyImage,
                'image_credit' => null,
                'source_url' => null,
                'license_name' => null,
                'license_url' => null,
            ],
        ]);
    }

    $slideCount = $slides->count();

    // Autoplay is opt-in. Keep the interval within a conservative range.
    $autoplay = $slideCount > 1
        && filter_var($settings['autoplay'] ?? false, FILTER_VALIDATE_BOOLEAN);

    $interval = max(5000, min(15000, (int) ($settings['interval'] ?? 8000)));

    $isFrench = str_starts_with($locale, 'fr');

    $previousLabel = $isFrench ? 'Diapositive précédente' : 'Previous slide';
    $nextLabel = $isFrench ? 'Diapositive suivante' : 'Next slide';
    $pauseLabel = $isFrench ? 'Mettre en pause' : 'Pause rotation';
    $resumeLabel = $isFrench ? 'Reprendre le défilement' : 'Resume rotation';
    $carouselLabel = $isFrench ? 'Carrousel principal' : 'Main carousel';
    $slideLabel = $isFrench ? 'Diapositive' : 'Slide';
@endphp

<section
    class="bg-[#0B3D30] text-white"
    aria-roledescription="{{ $isFrench ? 'carrousel' : 'carousel' }}"
    aria-label="{{ $carouselLabel }}"
    data-hero-carousel
    data-autoplay="{{ $autoplay ? 'true' : 'false' }}"
    data-interval="{{ $interval }}"
>
    <div class="mx-auto max-w-7xl px-5 py-14 sm:py-16 lg:px-8 lg:py-20">

        <div data-hero-slides aria-live="polite">
            @foreach ($slides as $slide)
                @php
                    $slideContent = $slide['content'] ?? [];
                    $image = $slide['media'] ?? null;
                    $imageUrl = $image ? $image->url() : ($slideContent['image_url'] ?? null);
                    $headingId = 'hero-title-' . $loop->index;
                @endphp

                <article
                    data-hero-slide
                    aria-roledescription="{{ $slideLabel }}"
                    aria-label="{{ $loop->iteration }} {{ $isFrench ? 'sur' : 'of' }} {{ $slideCount }}"
                    aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                    @if (! $loop->first) hidden inert @endif
                >
                    <div class="grid items-center gap-12 lg:grid-cols-2">

                        {{-- Left column: slide-specific text and calls to action. --}}
                        <div>
                            @if (! empty($slideContent['kicker']))
                                <p class="text-xs font-extrabold uppercase tracking-[0.14em] text-brand-yellow">
                                    {{ $slideContent['kicker'] }}
                                </p>
                            @endif

                            @if ($loop->first)
                                <h1
                                    id="{{ $headingId }}"
                                    data-hero-heading
                                    class="mt-4 max-w-2xl font-heading text-4xl font-bold leading-[1.12] tracking-tight sm:text-5xl"
                                >
                                    {{ $slideContent['title'] ?? '' }}
                                </h1>
                            @else
                                <h2
                                    id="{{ $headingId }}"
                                    data-hero-heading
                                    class="mt-4 max-w-2xl font-heading text-4xl font-bold leading-[1.12] tracking-tight sm:text-5xl"
                                >
                                    {{ $slideContent['title'] ?? '' }}
                                </h2>
                            @endif

                            @if (! empty($slideContent['intro']))
                                <p class="mt-5 max-w-xl text-base leading-relaxed text-white/85">
                                    {{ $slideContent['intro'] }}
                                </p>
                            @endif

                            <div class="mt-7 flex flex-wrap gap-3">
                                @if (! empty($slideContent['primary_label']) && ! empty($slideContent['primary_url']))
                                    <a
                                        href="{{ $slideContent['primary_url'] }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-brand-yellow px-5 py-3 text-sm font-bold text-ink transition hover:bg-[#e8bd0b]"
                                    >
                                        {{ $slideContent['primary_label'] }}
                                    </a>
                                @endif

                                @if (! empty($slideContent['secondary_label']) && ! empty($slideContent['secondary_url']))
                                    <a
                                        href="{{ $slideContent['secondary_url'] }}"
                                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-white/80 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10"
                                    >
                                        {{ $slideContent['secondary_label'] }}
                                    </a>
                                @endif
                            </div>
                        </div>

                        {{-- Right column: image and optional attribution. --}}
                        <div class="min-w-0">
                            @if ($imageUrl)
                                <img
                                    src="{{ $imageUrl }}"
                                    alt="{{ $slideContent['image_alt'] ?? '' }}"
                                    class="h-64 w-full rounded-lg object-cover sm:h-80 lg:h-[26rem]"
                                    @if ($loop->first)
                                        loading="eager"
                                        fetchpriority="high"
                                    @else
                                        loading="lazy"
                                    @endif
                                >
                            @else
                                <div class="flex min-h-64 items-center justify-center rounded-lg bg-[#155B48] p-8 text-center sm:min-h-80 lg:min-h-[26rem]">
                                    <span class="text-sm text-white/80">
                                        {{ $slideContent['image_placeholder'] ?? '' }}
                                    </span>
                                </div>
                            @endif

                            @if (! empty($slide['image_credit']) || ! empty($slide['license_name']))
                                <p class="mt-2 text-xs leading-relaxed text-white/70">
                                    @if (! empty($slide['image_credit']))
                                        <span>{{ $slide['image_credit'] }}</span>
                                    @endif

                                    @if (! empty($slide['license_name']))
                                        <span>
                                            {{ ! empty($slide['image_credit']) ? ' · ' : '' }}
                                            @if (! empty($slide['license_url']))
                                                <a
                                                    href="{{ $slide['license_url'] }}"
                                                    class="underline underline-offset-2 hover:text-white"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    {{ $slide['license_name'] }}
                                                </a>
                                            @else
                                                {{ $slide['license_name'] }}
                                            @endif
                                        </span>
                                    @endif

                                    @if (! empty($slide['source_url']))
                                        <a
                                            href="{{ $slide['source_url'] }}"
                                            class="ml-1 underline underline-offset-2 hover:text-white"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            {{ $isFrench ? 'Source' : 'Source' }}
                                        </a>
                                    @endif
                                </p>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Controls are hidden until JavaScript initializes a multi-slide hero. --}}
        @if ($slideCount > 1)
            <div
                class="mt-7 flex flex-wrap items-center justify-end gap-3"
                data-hero-controls
                hidden
            >
                <div class="mr-auto flex items-center gap-2" aria-label="{{ $isFrench ? 'Choisir une diapositive' : 'Choose a slide' }}">
                    @foreach ($slides as $slide)
                        <button
                            type="button"
                            class="h-2.5 w-2.5 rounded-full border border-white/80 transition"
                            data-hero-indicator="{{ $loop->index }}"
                            aria-label="{{ $isFrench ? 'Afficher la diapositive' : 'Show slide' }} {{ $loop->iteration }}"
                            aria-current="{{ $loop->first ? 'true' : 'false' }}"
                        ></button>
                    @endforeach
                </div>

                @if ($autoplay)
                    <button
                        type="button"
                        data-hero-toggle
                        data-pause-label="{{ $pauseLabel }}"
                        data-resume-label="{{ $resumeLabel }}"
                        class="inline-flex min-h-10 items-center rounded-md border border-white/70 px-3 py-2 text-sm font-semibold hover:bg-white/10"
                    >
                        {{ $pauseLabel }}
                    </button>
                @endif

                <button
                    type="button"
                    data-hero-previous
                    aria-label="{{ $previousLabel }}"
                    class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-md border border-white/70 px-3 py-2 text-sm font-bold hover:bg-white/10"
                >
                    <span aria-hidden="true">←</span>
                </button>

                <button
                    type="button"
                    data-hero-next
                    aria-label="{{ $nextLabel }}"
                    class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-md border border-white/70 px-3 py-2 text-sm font-bold hover:bg-white/10"
                >
                    <span aria-hidden="true">→</span>
                </button>
            </div>
        @endif
    </div>
</section>
