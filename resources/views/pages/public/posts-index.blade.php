@extends('layouts.public')

@section('title', __('public.section_titles.'.$section).' — '.($chrome['settings']['site.name'] ?? config('app.name')))

@section('content')
    <div class="mx-auto max-w-7xl px-5 py-10 lg:px-8">
        <h1 class="font-heading text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ __('public.section_titles.'.$section) }}</h1>

        @if (count($types) > 1)
            <nav class="mt-6 flex flex-wrap gap-5 text-sm font-semibold text-ink" aria-label="{{ __('public.post_filter') }}">
                <a href="{{ route('public.'.$section.'.index', ['locale' => $locale]) }}"
                   @class(['py-2', 'border-b-2 border-brand-yellow' => $filter === null, 'hover:text-brand-green' => $filter !== null])>{{ __('public.all_types') }}</a>

                @foreach ($types as $type)
                    <a href="{{ route('public.'.$section.'.index', ['locale' => $locale, 'type' => $type]) }}"
                       @class(['py-2', 'border-b-2 border-brand-yellow' => $filter === $type, 'hover:text-brand-green' => $filter !== $type])>{{ __('public.post_types.'.$type) }}</a>
                @endforeach
            </nav>
        @endif

        @if ($posts->isEmpty())
            <p class="mt-8 text-ink-soft">{{ __('public.no_posts') }}</p>
        @else
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $translation)
                    <x-public.post-card :translation="$translation" :locale="$locale" />
                @endforeach
            </div>

            <div class="mt-8">{{ $posts->links() }}</div>
        @endif
    </div>
@endsection
