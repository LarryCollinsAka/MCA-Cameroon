@extends('layouts.public')

@section('title', ($translation->meta_title ?: $translation->title).' — '.($chrome['settings']['site.name'] ?? config('app.name')))
@section('description', $translation->meta_description ?: $translation->summary)

@section('content')
    @php $date = $translation->published_at?->locale($locale)->isoFormat('LL'); @endphp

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

            @if ($post->cover_image_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image_path) }}"
                     alt="{{ $translation->cover_alt ?? '' }}" class="mt-6 w-full rounded-lg object-cover">
            @endif

            <div class="cms-prose mt-6">
                {!! \Illuminate\Support\Str::markdown($translation->body ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
            </div>

            <p class="mt-8">
                <a class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-green underline underline-offset-4"
                   href="{{ route('public.'.$section.'.index', ['locale' => $locale]) }}">{{ __('public.back_to_news') }}</a>
            </p>
        </article>
    </div>
@endsection
