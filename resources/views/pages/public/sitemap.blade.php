@extends('layouts.public')

@section('title', __('public.sitemap').' — '.($chrome['settings']['site.name'] ?? config('app.name')))

@section('content')
    <div class="mx-auto max-w-3xl px-5 py-10 lg:px-8">
        <h1 class="font-heading text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ __('public.sitemap') }}</h1>

        <ul class="mt-6 space-y-2 text-base">
            <li><a class="font-semibold text-brand-green underline underline-offset-4" href="{{ route('public.home', ['locale' => $locale]) }}">{{ __('public.home') }}</a></li>

            @foreach ($pages as $item)
                <li><a class="text-brand-green underline underline-offset-4" href="{{ $item['url'] }}">{{ $item['title'] }}</a></li>
            @endforeach

            <li><a class="text-brand-green underline underline-offset-4" href="{{ route('public.news.index', ['locale' => $locale]) }}">{{ __('public.section_titles.news') }}</a></li>
            <li><a class="text-brand-green underline underline-offset-4" href="{{ route('public.blog.index', ['locale' => $locale]) }}">{{ __('public.section_titles.blog') }}</a></li>
        </ul>
    </div>
@endsection
