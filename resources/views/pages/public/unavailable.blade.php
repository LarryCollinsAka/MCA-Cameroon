@extends('layouts.public')

@section('title', __('public.unavailable_title'))

@section('content')
    <div class="mx-auto max-w-3xl px-5 py-16 lg:px-8">
        <h1 class="font-heading text-3xl font-extrabold text-ink">{{ __('public.unavailable_title') }}</h1>
        <p class="mt-4 text-lg text-ink-soft">{{ __('public.unavailable_text') }}</p>

        <ul class="mt-6 space-y-2">
            @foreach ($alternates as $code => $url)
                @if ($code !== $locale)
                    <li><a class="font-semibold text-brand-green underline underline-offset-4" hreflang="{{ $code }}" href="{{ $url }}">{{ __('public.unavailable_link', ['language' => strtoupper($code)]) }}</a></li>
                @endif
            @endforeach
        </ul>
    </div>
@endsection
