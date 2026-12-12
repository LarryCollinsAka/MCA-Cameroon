@extends('layouts.public')

@section('title', ($translation->meta_title ?: $translation->title).' — '.($chrome['settings']['site.name'] ?? config('app.name')))
@section('description', $translation->meta_description ?: $translation->summary)

@section('content')
    @php
        $date = $translation->published_at?->locale($locale)->isoFormat('LL');
        $coverUrl = $post->cover?->url() ?? ($post->cover_image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image_path) : null);
        $coverAlt = $translation->cover_alt ?: ($post->cover?->altFor($locale) ?? '');
    @endphp

    <div class="mx-auto max-w-7xl px-5 pt-8 lg:px-8">
        <nav aria-label="{{ __('public.breadcrumb') }}" class="text-sm text-ink-soft">
            <a class="hover:text-brand-green" href="{{ route('public.home', ['locale' => $locale]) }}">{{ __('public.home') }}</a>
            <span aria-hidden="true"> / </span>
            <a class="hover:text-brand-green" href="{{ route('public.'.$section.'.index', ['locale' => $locale]) }}">{{ __('public.section_titles.'.$section) }}</a>
        </nav>

        <article class="max-w-3xl pb-12 pt-6">
            <p class="text-xs font-bold uppercase tracking-wider text-brand-green">
                {{ __('public.post_types.'.$post->type) }}
                @if ($date)<span class="font-normal normal-case tracking-normal text-ink-soft"> · {{ __('public.published_on', ['date' => $date]) }}</span>@endif
            </p>

            <h1 class="mt-3 font-heading text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ $translation->title }}</h1>

            @if ($post->type === 'event' && $post->starts_at)
                <p class="mt-3 text-sm font-semibold text-ink">
                    {{ __('public.event_on', ['date' => $post->starts_at->locale($locale)->isoFormat('LLL')]) }}
                    @if ($translation->venue) · {{ $translation->venue }} @endif
                </p>
            @endif

            @if ($translation->summary)
                <p class="mt-4 text-lg leading-relaxed text-ink-soft">{{ $translation->summary }}</p>
            @endif

            @if ($coverUrl)
                <img src="{{ $coverUrl }}" alt="{{ $coverAlt }}" class="mt-6 w-full rounded-lg object-cover">
            @endif

            <div class="cms-prose mt-6">
                {!! \Illuminate\Support\Str::markdown($translation->body ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
            </div>

            @if ($post->media->isNotEmpty())
                <section class="mt-10" aria-labelledby="attachments-title">
                    <h2 id="attachments-title" class="font-heading text-xl font-bold text-ink">{{ __('public.attachments') }}</h2>

                    <div class="mt-4 space-y-4">
                        @foreach ($post->media as $asset)
                            @if ($asset->kind === 'video')
                                <figure>
                                    <video controls preload="metadata" class="w-full rounded-lg bg-black" src="{{ $asset->url() }}"></video>
                                    <figcaption class="mt-2 text-sm text-ink-soft">{{ $asset->titleFor($locale) }}</figcaption>
                                </figure>
                            @elseif ($asset->kind === 'audio')
                                <figure>
                                    <figcaption class="mb-2 text-sm font-semibold text-ink">{{ $asset->titleFor($locale) }}</figcaption>
                                    <audio controls preload="metadata" class="w-full" src="{{ $asset->url() }}"></audio>
                                </figure>
                            @elseif ($asset->kind === 'image')
                                <figure>
                                    <img src="{{ $asset->url() }}" alt="{{ $asset->altFor($locale) }}" class="w-full rounded-lg object-cover" loading="lazy">
                                    @if ($asset->translation($locale)?->caption)
                                        <figcaption class="mt-2 text-sm text-ink-soft">{{ $asset->translation($locale)->caption }}</figcaption>
                                    @endif
                                </figure>
                            @else
                                <div class="flex items-center justify-between gap-4 rounded-lg border border-border bg-white p-4">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-ink">{{ $asset->titleFor($locale) }}</p>
                                        <p class="text-xs uppercase text-ink-soft">{{ $asset->extension }} · {{ $asset->humanSize() }}</p>
                                    </div>
                                    <a href="{{ $asset->url() }}" download class="inline-flex min-h-11 shrink-0 items-center rounded-md bg-brand-yellow px-4 py-2 text-sm font-bold text-ink hover:bg-[#e8bd0b]">{{ __('public.download') }}</a>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endif

            <p class="mt-8">
                <a class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-green underline underline-offset-4"
                   href="{{ route('public.'.$section.'.index', ['locale' => $locale]) }}">{{ __('public.back_to_news') }}</a>
            </p>
        </article>
    </div>
@endsection
