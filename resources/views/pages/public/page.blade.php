@extends('layouts.public')

@section('title', ($translation->meta_title ?: $translation->title).' — '.($chrome['settings']['site.name'] ?? config('app.name')))
@section('description', $translation->meta_description ?: $translation->summary)

@section('content')
    @if ($page->template !== 'landing')
    <div class="mx-auto max-w-7xl px-5 pt-8 lg:px-8">
        <nav aria-label="{{ __('public.breadcrumb') }}" class="text-sm text-ink-soft">
            <a class="hover:text-brand-green" href="{{ route('public.home', ['locale' => $locale]) }}">{{ __('public.home') }}</a>
            <span aria-hidden="true"> / </span>
            <span aria-current="page">{{ $translation->title }}</span>
        </nav>

        <article class="max-w-3xl pb-12 pt-6">
            <h1 class="font-heading text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ $translation->title }}</h1>

            @if ($translation->summary)
                <p class="mt-4 text-lg leading-relaxed text-ink-soft">{{ $translation->summary }}</p>
            @endif

            @if ($translation->body)
                <div class="cms-prose mt-6">
                    {!! \Illuminate\Support\Str::markdown($translation->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                </div>
            @endif
        </article>
    </div>
    @endif

    @include('partials.public.blocks')
@endsection
