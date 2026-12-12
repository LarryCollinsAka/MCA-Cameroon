<?php

use App\Models\Cms\MediaAsset;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Support\Locales;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Edit post')] class extends Component {
    public ?string $postId = null;
    public string $type = 'news';
    public bool $isFeatured = false;
    public bool $isActive = true;
    public string $coverMediaId = '';
    public string $startsAt = '';
    public string $endsAt = '';

    /** @var list<string> */
    public array $attachmentIds = [];

    public string $activeLocale = '';

    /** @var array<string, array<string, string>> */
    public array $trans = [];

    public function mount(?string $postId = null): void
    {
        Gate::authorize('cms.posts.manage');

        $this->activeLocale = Locales::defaultCode();

        foreach (Locales::codes() as $code) {
            $this->trans[$code] = $this->blankTranslation();
        }

        if ($postId !== null) {
            $this->loadPost($postId);
        }
    }

    private function blankTranslation(): array
    {
        return [
            'status' => 'draft', 'slug' => '', 'title' => '', 'summary' => '', 'body' => '',
            'cover_alt' => '', 'venue' => '', 'meta_title' => '', 'meta_description' => '', 'published_at' => '',
        ];
    }

    private function loadPost(string $postId): void
    {
        $post = Post::query()->with(['translations', 'media'])->findOrFail($postId);

        $this->postId = $post->id;
        $this->type = $post->type;
        $this->isFeatured = $post->is_featured;
        $this->isActive = $post->is_active;
        $this->coverMediaId = (string) $post->cover_media_id;
        $this->startsAt = $post->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->endsAt = $post->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->attachmentIds = $post->media->pluck('id')->all();

        foreach ($post->translations as $t) {
            if (! Locales::isActive($t->locale)) {
                continue;
            }

            $this->trans[$t->locale] = [
                'status' => $t->status,
                'slug' => $t->slug,
                'title' => $t->title,
                'summary' => (string) $t->summary,
                'body' => (string) $t->body,
                'cover_alt' => (string) $t->cover_alt,
                'venue' => (string) $t->venue,
                'meta_title' => (string) $t->meta_title,
                'meta_description' => (string) $t->meta_description,
                'published_at' => $t->published_at?->format('Y-m-d\TH:i') ?? '',
            ];
        }
    }

    public function setLocale(string $code): void
    {
        if (Locales::isActive($code)) {
            $this->activeLocale = $code;
        }
    }

    /** @return list<string> */
    #[Computed]
    public function allowedStatuses(): array
    {
        return Gate::allows('cms.content.publish')
            ? ['draft', 'in_review', 'approved', 'published', 'archived']
            : ['draft', 'in_review'];
    }

    /** @return array<string, array<string, string>> */
    #[Computed]
    public function mediaOptions(): array
    {
        $options = [];

        foreach (MediaAsset::KINDS as $kind) {
            $options[$kind] = MediaAsset::query()
                ->with('translations')
                ->where('kind', $kind)
                ->latest()
                ->limit(300)
                ->get()
                ->mapWithKeys(fn (MediaAsset $a) => [$a->id => $a->titleFor($this->activeLocale).' ('.strtoupper($a->extension).', '.$a->humanSize().')'])
                ->all();
        }

        return $options;
    }

    /** @return array<string, string> attachments the editor can pick: everything except images used as covers only */
    #[Computed]
    public function attachmentOptions(): array
    {
        $all = [];

        foreach (['document', 'video', 'audio', 'image'] as $kind) {
            foreach ($this->mediaOptions[$kind] as $id => $label) {
                $all[$id] = ucfirst($kind).': '.$label;
            }
        }

        return $all;
    }

    #[Computed]
    public function viewUrl(): ?string
    {
        if ($this->postId === null) {
            return null;
        }

        $t = PostTranslation::query()->published($this->activeLocale)->where('post_id', $this->postId)->with('post')->first();

        if ($t === null) {
            return null;
        }

        return route($t->post->type === 'blog' ? 'public.blog.show' : 'public.news.show', ['locale' => $this->activeLocale, 'slug' => $t->slug]);
    }

    public function save(): void
    {
        Gate::authorize('cms.posts.manage');

        $this->validate([
            'type' => ['required', Rule::in(Post::TYPES)],
            'coverMediaId' => ['nullable', 'uuid'],
            'startsAt' => ['nullable', 'date'],
            'endsAt' => ['nullable', 'date', 'after_or_equal:startsAt'],
            'attachmentIds' => ['array', 'max:50'],
            'attachmentIds.*' => ['uuid'],
            'trans.*.title' => ['nullable', 'string', 'max:255'],
            'trans.*.slug' => ['nullable', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:190'],
            'trans.*.summary' => ['nullable', 'string', 'max:500'],
            'trans.*.body' => ['nullable', 'string', 'max:200000'],
            'trans.*.cover_alt' => ['nullable', 'string', 'max:255'],
            'trans.*.venue' => ['nullable', 'string', 'max:255'],
            'trans.*.meta_title' => ['nullable', 'string', 'max:255'],
            'trans.*.meta_description' => ['nullable', 'string', 'max:320'],
            'trans.*.published_at' => ['nullable', 'date'],
        ]);

        if (! $this->passesCustomChecks()) {
            return;
        }

        $post = DB::transaction(fn () => $this->persist());

        Flux::toast(variant: 'success', text: __('Post saved.'));

        if ($this->postId === null) {
            $this->redirectRoute('admin.posts.edit', ['postId' => $post->id], navigate: true);

            return;
        }

        $this->loadPost($post->id);
    }

    private function passesCustomChecks(): bool
    {
        $ok = true;
        $anyTitle = false;

        foreach (Locales::codes() as $code) {
            $t = $this->trans[$code] ?? $this->blankTranslation();
            $title = trim($t['title']);
            $exists = $this->postId !== null && PostTranslation::query()->where('post_id', $this->postId)->where('locale', $code)->exists();

            if ($title === '' && ! $exists) {
                continue;
            }

            if ($title === '') {
                $this->addError("trans.$code.title", __('A title is required.'));
                $ok = false;

                continue;
            }

            $anyTitle = true;

            if (! in_array($t['status'], $this->allowedStatuses, true)) {
                $this->addError("trans.$code.status", __('You are not allowed to set this status.'));
                $ok = false;
            }

            $slug = $t['slug'] !== '' ? $t['slug'] : Str::slug($title);

            if ($slug === '') {
                $this->addError("trans.$code.slug", __('Enter a web address for this post.'));
                $ok = false;

                continue;
            }

            $taken = PostTranslation::query()
                ->where('locale', $code)
                ->where('slug', $slug)
                ->when($this->postId, fn ($q) => $q->where('post_id', '!=', $this->postId))
                ->exists();

            if ($taken) {
                $this->addError("trans.$code.slug", __('This web address is already used.'));
                $ok = false;
            }
        }

        if (! $anyTitle && $ok) {
            $this->addError('trans.'.(Locales::codes()[0] ?? 'en').'.title', __('Enter a title in at least one language.'));
            $ok = false;
        }

        return $ok;
    }

    private function persist(): Post
    {
        $userId = auth()->id();

        $post = $this->postId ? Post::query()->findOrFail($this->postId) : new Post();

        $cover = $this->coverMediaId !== ''
            ? MediaAsset::query()->whereKey($this->coverMediaId)->where('kind', 'image')->value('id')
            : null;

        $post->fill([
            'type' => $this->type,
            'is_featured' => $this->isFeatured,
            'is_active' => $this->isActive,
            'cover_media_id' => $cover,
            'starts_at' => $this->type === 'event' && $this->startsAt !== '' ? Carbon::parse($this->startsAt) : null,
            'ends_at' => $this->type === 'event' && $this->endsAt !== '' ? Carbon::parse($this->endsAt) : null,
            'updated_by' => $userId,
        ]);

        if (! $post->exists) {
            $post->created_by = $userId;
        }

        $post->save();

        foreach (Locales::codes() as $code) {
            $t = $this->trans[$code];
            $title = trim($t['title']);

            if ($title === '') {
                continue;
            }

            $translation = PostTranslation::query()->firstOrNew(['post_id' => $post->id, 'locale' => $code]);
            $previous = $translation->exists ? $translation->status : null;
            $publishAt = $t['published_at'] !== '' ? Carbon::parse($t['published_at']) : $translation->published_at;

            $attributes = [
                'slug' => $t['slug'] !== '' ? $t['slug'] : Str::slug($title),
                'title' => $title,
                'summary' => $t['summary'] !== '' ? $t['summary'] : null,
                'body' => $t['body'] !== '' ? $t['body'] : null,
                'cover_alt' => $t['cover_alt'] !== '' ? $t['cover_alt'] : null,
                'venue' => $this->type === 'event' && $t['venue'] !== '' ? $t['venue'] : null,
                'meta_title' => $t['meta_title'] !== '' ? $t['meta_title'] : null,
                'meta_description' => $t['meta_description'] !== '' ? $t['meta_description'] : null,
                'status' => $t['status'],
                'published_at' => $publishAt,
                'updated_by' => $userId,
            ];

            if (in_array($t['status'], ['approved', 'published'], true)) {
                if ($previous !== $t['status']) {
                    $attributes['approved_by'] = $userId;
                    $attributes['approved_at'] = now();
                }
            } else {
                $attributes['approved_by'] = null;
                $attributes['approved_at'] = null;
            }

            if ($t['status'] === 'published' && $attributes['published_at'] === null) {
                $attributes['published_at'] = now();
            }

            $translation->fill($attributes);

            if (! $translation->exists) {
                $translation->created_by = $userId;
            }

            $translation->save();
        }

        // Attachments: only files that exist, in the order chosen.
        $valid = MediaAsset::query()->whereIn('id', $this->attachmentIds)->pluck('id')->all();
        $sync = [];

        foreach (array_values(array_intersect($this->attachmentIds, $valid)) as $order => $id) {
            $sync[$id] = ['sort_order' => $order];
        }

        $post->media()->sync($sync);

        return $post;
    }
}; ?>

<section class="w-full max-w-5xl">
    @php
        $statusLabels = ['draft' => __('Draft'), 'in_review' => __('In review'), 'approved' => __('Approved'), 'published' => __('Published'), 'archived' => __('Archived')];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('admin.posts.index')" wire:navigate>{{ __('All posts') }}</flux:button>
            <flux:heading size="xl" level="1" class="mt-2">{{ $postId ? __('Edit post') : __('New post') }}</flux:heading>
        </div>

        <div class="flex gap-2">
            @if ($this->viewUrl)
                <flux:button :href="$this->viewUrl" target="_blank" icon="arrow-top-right-on-square">{{ __('View on site') }}</flux:button>
            @endif
            <flux:button variant="primary" wire:click="save" data-test="save-post">{{ __('Save') }}</flux:button>
        </div>
    </div>

    <form wire:submit="save" class="mt-8 space-y-10">

        {{-- Post options --}}
        <div class="grid gap-4 rounded-lg border border-zinc-200 p-4 md:grid-cols-4 dark:border-zinc-700">
            <flux:select wire:model.live="type" :label="__('Type')">
                @foreach (\App\Models\Cms\Post::TYPES as $postType)
                    <flux:select.option value="{{ $postType }}">{{ __('public.post_types.'.$postType) }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="coverMediaId" :label="__('Cover image')">
                <flux:select.option value="">{{ __('None') }}</flux:select.option>
                @foreach ($this->mediaOptions['image'] as $id => $name)
                    <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex items-end pb-1"><flux:switch wire:model="isFeatured" :label="__('Featured')" /></div>
            <div class="flex items-end pb-1"><flux:switch wire:model="isActive" :label="__('Post is on')" /></div>

            @if ($type === 'event')
                <flux:input type="datetime-local" wire:model="startsAt" :label="__('Event starts')" />
                <flux:input type="datetime-local" wire:model="endsAt" :label="__('Event ends')" />
            @endif
        </div>

        @include('partials.admin.locale-tabs')

        <div class="space-y-4" wire:key="trans-{{ $activeLocale }}">
            <flux:heading level="2">{{ __('Post text') }}</flux:heading>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="trans.{{ $activeLocale }}.title" :label="__('Title')" />
                <flux:input wire:model="trans.{{ $activeLocale }}.slug" :label="__('Web address (leave empty to generate)')" />
            </div>

            <flux:textarea wire:model="trans.{{ $activeLocale }}.summary" :label="__('Summary')" rows="2" />
            <flux:textarea wire:model="trans.{{ $activeLocale }}.body" :label="__('Body (Markdown)')" rows="12" />

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="trans.{{ $activeLocale }}.cover_alt" :label="__('Cover image description (alt text)')" />
                @if ($type === 'event')
                    <flux:input wire:model="trans.{{ $activeLocale }}.venue" :label="__('Venue')" />
                @endif
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="trans.{{ $activeLocale }}.meta_title" :label="__('Search title (SEO)')" />
                <flux:input wire:model="trans.{{ $activeLocale }}.meta_description" :label="__('Search description (SEO)')" />
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <flux:select wire:model="trans.{{ $activeLocale }}.status" :label="__('Status in this language')">
                        @foreach ($this->allowedStatuses as $status)
                            <flux:select.option value="{{ $status }}">{{ $statusLabels[$status] }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    @cannot('cms.content.publish')
                        <flux:text size="sm" class="mt-1">{{ __('You can save drafts and send content for review. An approver publishes it.') }}</flux:text>
                    @endcannot
                </div>

                <flux:input type="datetime-local" wire:model="trans.{{ $activeLocale }}.published_at" :label="__('Publish date (a future date schedules it)')" />
            </div>
        </div>

        {{-- Attachments --}}
        <div class="space-y-3">
            <flux:heading level="2">{{ __('Files, video and podcasts') }}</flux:heading>
            <flux:text>{{ __('Attach documents, video, audio or extra images from the Media library. They appear under the post.') }}</flux:text>

            @if ($this->attachmentOptions === [])
                <flux:text size="sm">{{ __('Upload files in the Media library first.') }}</flux:text>
            @else
                <div class="max-h-64 space-y-1 overflow-y-auto rounded border border-zinc-200 p-3 dark:border-zinc-700">
                    <flux:checkbox.group wire:model="attachmentIds">
                        @foreach ($this->attachmentOptions as $id => $name)
                            <flux:checkbox value="{{ $id }}" label="{{ $name }}" />
                        @endforeach
                    </flux:checkbox.group>
                </div>
            @endif
        </div>

        <div class="flex gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('admin.posts.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
