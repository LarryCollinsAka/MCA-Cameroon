@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

@php
    $assets = $data['assets'] ?? collect();
    $documents = collect($content['media_ids'] ?? [])->map(fn ($id) => $assets->get($id))->filter();
@endphp

@if ($documents->isNotEmpty())
    <section class="bg-surface">
        <div class="mx-auto max-w-3xl px-5 py-12 lg:px-8">
            @if (! empty($content['title']))
                <h2 class="font-heading text-2xl font-bold text-ink sm:text-3xl">{{ $content['title'] }}</h2>
            @endif

            <ul class="mt-6 space-y-3">
                @foreach ($documents as $document)
                    <li class="flex items-center justify-between gap-4 rounded-lg border border-border bg-white p-4">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink">{{ $document->titleFor($locale) }}</p>
                            <p class="text-xs uppercase text-ink-soft">{{ $document->extension }} · {{ $document->humanSize() }}</p>
                        </div>
                        <a href="{{ $document->url() }}" download
                           class="inline-flex min-h-11 shrink-0 items-center rounded-md bg-brand-yellow px-4 py-2 text-sm font-bold text-ink hover:bg-[#e8bd0b]">
                            {{ __('public.download') }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
