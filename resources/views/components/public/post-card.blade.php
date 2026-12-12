@props(['translation', 'locale', 'featured' => false])

@php
    $post = $translation->post;
    $routeName = $post->type === 'blog' ? 'public.blog.show' : 'public.news.show';
    $url = route($routeName, ['locale' => $locale, 'slug' => $translation->slug]);
    $date = $translation->published_at?->locale($locale)->isoFormat('LL');
    $coverUrl = $post->cover?->url() ?? ($post->cover_image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_image_path) : null);
    $coverAlt = $translation->cover_alt ?: ($post->cover?->altFor($locale) ?? '');
@endphp

<article class="flex h-full flex-col overflow-hidden rounded-lg border border-border bg-white">
    @if ($coverUrl)
        <img src="{{ $coverUrl }}"
             alt="{{ $coverAlt }}"
             class="{{ $featured ? 'aspect-[16/7]' : 'aspect-[16/9]' }} w-full object-cover" loading="lazy">
    @else
        <div class="{{ $featured ? 'aspect-[16/7]' : 'aspect-[16/9]' }} w-full bg-[#E5E1D4]" aria-hidden="true"></div>
    @endif

    <div class="flex flex-1 flex-col p-4">
        <p class="text-xs font-bold uppercase tracking-wider text-brand-green">
            {{ __('public.post_types.'.$post->type) }}
            @if ($date)<span class="font-normal normal-case tracking-normal text-ink-soft"> · {{ $date }}</span>@endif
        </p>

        <h3 class="{{ $featured ? 'text-xl' : 'text-base' }} mt-2 font-heading font-bold leading-snug text-ink">
            <a href="{{ $url }}" class="hover:text-brand-green">{{ $translation->title }}</a>
        </h3>

        @if ($translation->summary)
            <p class="mt-2 text-sm text-ink-soft">{{ $translation->summary }}</p>
        @endif
    </div>
</article>
