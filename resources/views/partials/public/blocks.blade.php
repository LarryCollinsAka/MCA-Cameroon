{{-- Renders CMS blocks in order. Unknown block types are skipped, never guessed. --}}
@php
    $known = ['hero', 'indicators', 'about', 'news_panel', 'rich_text', 'cta', 'faq', 'document_list', 'media_embed'];
@endphp

@foreach ($blocks as $block)
    @if (in_array($block['type'], $known, true))
        <x-dynamic-component
            :component="'public.blocks.'.str_replace('_', '-', $block['type'])"
            :content="$block['content']"
            :settings="$block['settings']"
            :data="$block['data']"
            :locale="$locale"
        />
    @endif
@endforeach
