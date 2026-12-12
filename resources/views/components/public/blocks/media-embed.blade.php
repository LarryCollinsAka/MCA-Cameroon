@props(['content' => [], 'settings' => [], 'data' => [], 'locale'])

@php $asset = ($data['assets'] ?? collect())->get($content['media_id'] ?? ''); @endphp

@if ($asset && in_array($asset->kind, ['video', 'audio'], true))
    <section class="bg-white">
        <div class="mx-auto max-w-3xl px-5 py-12 lg:px-8">
            @if (! empty($content['title']))
                <h2 class="font-heading text-2xl font-bold text-ink sm:text-3xl">{{ $content['title'] }}</h2>
            @endif

            <div class="mt-6">
                @if ($asset->kind === 'video')
                    <video controls preload="metadata" class="w-full rounded-lg bg-black" src="{{ $asset->url() }}"></video>
                @else
                    <audio controls preload="metadata" class="w-full" src="{{ $asset->url() }}"></audio>
                @endif
            </div>

            @if (! empty($content['caption']))
                <p class="mt-3 text-sm text-ink-soft">{{ $content['caption'] }}</p>
            @endif
        </div>
    </section>
@endif
