<?php

use App\Cms\BlockTypes;
use App\Models\Cms\ContentBlock;
use App\Models\Cms\ContentBlockTranslation;
use App\Models\Cms\MediaAsset;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Support\Locales;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Edit page')] class extends Component {
    private const RESERVED_SLUGS = ['news', 'blog', 'sitemap', 'admin', 'livewire', 'storage', 'login', 'logout', 'dashboard', 'settings'];

    public ?string $pageId = null;
    public string $key = '';
    public string $template = 'standard';
    public bool $isActive = true;
    public ?string $parentId = null;

    public string $activeLocale = '';

    /** @var array<string, array<string, string>> locale => fields */
    public array $trans = [];

    /** @var list<array<string, mixed>> */
    public array $blocks = [];

    public string $newBlockType = 'rich_text';
    public ?int $openBlock = null;

    public function mount(?string $pageId = null): void
    {
        Gate::authorize('cms.pages.manage');

        $this->activeLocale = Locales::defaultCode();

        foreach (Locales::codes() as $code) {
            $this->trans[$code] = $this->blankTranslation();
        }

        if ($pageId !== null) {
            $this->loadPage($pageId);
        }
    }

    // ------------------------------------------------------------------
    // Loading
    // ------------------------------------------------------------------

    private function blankTranslation(): array
    {
        return ['status' => 'draft', 'slug' => '', 'title' => '', 'summary' => '', 'body' => '', 'meta_title' => '', 'meta_description' => ''];
    }

    private function loadPage(string $pageId): void
    {
        $page = Page::query()->with(['translations', 'blocks.translations'])->findOrFail($pageId);

        $this->pageId = $page->id;
        $this->key = (string) $page->key;
        $this->template = $page->template;
        $this->isActive = $page->is_active;
        $this->parentId = $page->parent_id;

        foreach ($page->translations as $t) {
            if (! Locales::isActive($t->locale)) {
                continue;
            }

            $this->trans[$t->locale] = [
                'status' => $t->status,
                'slug' => $t->slug,
                'title' => $t->title,
                'summary' => (string) $t->summary,
                'body' => (string) $t->body,
                'meta_title' => (string) $t->meta_title,
                'meta_description' => (string) $t->meta_description,
            ];
        }

        $this->blocks = [];

        foreach ($page->blocks as $block) {
            $entry = [
                'uid' => (string) Str::uuid(),
                'id' => $block->id,
                'type' => $block->type,
                'unknown' => ! BlockTypes::exists($block->type),
                'is_active' => $block->is_active,
                'settings' => array_replace(BlockTypes::blankSettings($block->type), $block->settings ?? []),
                'content' => [],
                'status' => [],
            ];

            foreach (Locales::codes() as $code) {
                $t = $block->translations->firstWhere('locale', $code);
                $entry['content'][$code] = $this->normalizeContent($block->type, $t?->content ?? []);
                $entry['status'][$code] = $t?->status ?? 'draft';
            }

            $this->blocks[] = $entry;
        }
    }

    /** @param array<string, mixed> $existing */
    private function normalizeContent(string $type, array $existing): array
    {
        $content = BlockTypes::blankContent($type);

        foreach (BlockTypes::get($type)['fields'] ?? [] as $field) {
            $key = $field['key'];

            if (! array_key_exists($key, $existing)) {
                continue;
            }

            $content[$key] = match ($field['type']) {
                'repeater' => array_values(array_map(
                    fn ($row) => array_replace(BlockTypes::blankRow($field), is_array($row) ? $row : []),
                    (array) $existing[$key],
                )),
                'media_list' => array_values((array) $existing[$key]),
                'boolean' => (bool) $existing[$key],
                default => (string) $existing[$key],
            };
        }

        return $content;
    }

    // ------------------------------------------------------------------
    // Editor actions
    // ------------------------------------------------------------------

    public function setLocale(string $code): void
    {
        if (Locales::isActive($code)) {
            $this->activeLocale = $code;
        }
    }

    public function addBlock(): void
    {
        Gate::authorize('cms.pages.manage');

        if (! BlockTypes::exists($this->newBlockType)) {
            return;
        }

        $entry = [
            'uid' => (string) Str::uuid(),
            'id' => null,
            'type' => $this->newBlockType,
            'unknown' => false,
            'is_active' => true,
            'settings' => BlockTypes::blankSettings($this->newBlockType),
            'content' => [],
            'status' => [],
        ];

        foreach (Locales::codes() as $code) {
            $entry['content'][$code] = BlockTypes::blankContent($this->newBlockType);
            $entry['status'][$code] = 'draft';
        }

        $this->blocks[] = $entry;
        $this->openBlock = count($this->blocks) - 1;
    }

    public function removeBlock(int $index): void
    {
        Gate::authorize('cms.pages.manage');

        unset($this->blocks[$index]);
        $this->blocks = array_values($this->blocks);
        $this->openBlock = null;
    }

    public function moveBlock(int $index, int $direction): void
    {
        $target = $index + $direction;

        if (! isset($this->blocks[$index], $this->blocks[$target])) {
            return;
        }

        [$this->blocks[$index], $this->blocks[$target]] = [$this->blocks[$target], $this->blocks[$index]];
        $this->openBlock = $target;
    }

    public function toggleOpen(int $index): void
    {
        $this->openBlock = $this->openBlock === $index ? null : $index;
    }

    public function addRow(int $block, string $field): void
    {
        $type = $this->blocks[$block]['type'] ?? null;
        $definition = collect(BlockTypes::get((string) $type)['fields'] ?? [])->firstWhere('key', $field);

        if ($definition === null || $definition['type'] !== 'repeater') {
            return;
        }

        $this->blocks[$block]['content'][$this->activeLocale][$field][] = BlockTypes::blankRow($definition);
    }

    public function removeRow(int $block, string $field, int $row): void
    {
        unset($this->blocks[$block]['content'][$this->activeLocale][$field][$row]);
        $this->blocks[$block]['content'][$this->activeLocale][$field] = array_values($this->blocks[$block]['content'][$this->activeLocale][$field] ?? []);
    }

    // ------------------------------------------------------------------
    // Computed helpers for the template
    // ------------------------------------------------------------------

    /** @return list<string> */
    #[Computed]
    public function allowedStatuses(): array
    {
        return Gate::allows('cms.content.publish')
            ? ['draft', 'in_review', 'approved', 'published', 'archived']
            : ['draft', 'in_review'];
    }

    /** @return array<string, array<string, string>> kind => [id => label] */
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

    /** @return array<string, string> */
    #[Computed]
    public function parentOptions(): array
    {
        return Page::query()
            ->with('translations')
            ->when($this->pageId, fn ($q) => $q->where('id', '!=', $this->pageId))
            ->orderBy('created_at')
            ->get()
            ->mapWithKeys(fn (Page $p) => [$p->id => ($p->translations->firstWhere('locale', $this->activeLocale)?->title ?? $p->translations->first()?->title ?? (string) $p->key)])
            ->all();
    }

    #[Computed]
    public function viewUrl(): ?string
    {
        if ($this->pageId === null) {
            return null;
        }

        $t = PageTranslation::query()->published($this->activeLocale)->where('page_id', $this->pageId)->first();

        return $t === null ? null : app(\App\Services\Cms\ContentResolver::class)->pageUrl($t->page, $t, $this->activeLocale);
    }

    // ------------------------------------------------------------------
    // Saving
    // ------------------------------------------------------------------

    public function save(): void
    {
        Gate::authorize('cms.pages.manage');

        $this->validate([
            'key' => ['nullable', 'regex:/^[a-z0-9_-]+$/', 'max:64', Rule::unique('pages', 'key')->ignore($this->pageId)],
            'template' => ['required', Rule::in(['standard', 'landing', 'home'])],
            'parentId' => ['nullable', 'uuid', 'exists:pages,id'],
            'trans.*.title' => ['nullable', 'string', 'max:255'],
            'trans.*.slug' => ['nullable', 'regex:#^[a-z0-9]+(?:-[a-z0-9]+)*(?:/[a-z0-9]+(?:-[a-z0-9]+)*)*$#', 'max:190'],
            'trans.*.summary' => ['nullable', 'string', 'max:500'],
            'trans.*.body' => ['nullable', 'string', 'max:200000'],
            'trans.*.meta_title' => ['nullable', 'string', 'max:255'],
            'trans.*.meta_description' => ['nullable', 'string', 'max:320'],
            'blocks.*.type' => ['required', 'string'],
        ]);

        if (! $this->passesCustomChecks()) {
            return;
        }

        $page = DB::transaction(fn () => $this->persist());

        Flux::toast(variant: 'success', text: __('Page saved.'));

        if ($this->pageId === null) {
            $this->redirectRoute('admin.pages.edit', ['pageId' => $page->id], navigate: true);

            return;
        }

        $this->loadPage($page->id);
    }

    private function passesCustomChecks(): bool
    {
        $ok = true;
        $anyTitle = false;
        $allowed = $this->allowedStatuses;

        foreach (Locales::codes() as $code) {
            $t = $this->trans[$code] ?? $this->blankTranslation();
            $title = trim($t['title']);
            $exists = $this->pageId !== null && PageTranslation::query()->where('page_id', $this->pageId)->where('locale', $code)->exists();

            if ($title === '' && ! $exists) {
                continue;
            }

            if ($title === '') {
                $this->addError("trans.$code.title", __('A title is required.'));
                $ok = false;

                continue;
            }

            $anyTitle = true;

            if (! in_array($t['status'], $allowed, true)) {
                $this->addError("trans.$code.status", __('You are not allowed to set this status.'));
                $ok = false;
            }

            $slug = $t['slug'] !== '' ? $t['slug'] : Str::slug($title);

            if ($slug === '') {
                $this->addError("trans.$code.slug", __('Enter a web address for this page.'));
                $ok = false;

                continue;
            }

            $first = explode('/', $slug)[0];

            if (in_array($first, self::RESERVED_SLUGS, true) || ($slug === 'home' && $this->key !== 'home')) {
                $this->addError("trans.$code.slug", __('This web address is reserved.'));
                $ok = false;
            }

            $taken = PageTranslation::query()
                ->where('locale', $code)
                ->where('slug', $slug)
                ->when($this->pageId, fn ($q) => $q->where('page_id', '!=', $this->pageId))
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

        if ($this->pageId !== null && $this->parentId === $this->pageId) {
            $this->addError('parentId', __('A page cannot be its own parent.'));
            $ok = false;
        }

        foreach ($this->blocks as $i => $block) {
            if (! empty($block['unknown'])) {
                continue;
            }

            if (! BlockTypes::exists((string) ($block['type'] ?? ''))) {
                $this->addError("blocks.$i.type", __('Unknown component type.'));
                $ok = false;

                continue;
            }

            foreach (Locales::codes() as $code) {
                if (! in_array($block['status'][$code] ?? 'draft', $allowed, true)) {
                    $this->addError("blocks.$i.status.$code", __('You are not allowed to set this status.'));
                    $ok = false;
                }

                foreach (BlockTypes::get($block['type'])['fields'] as $field) {
                    $ok = $this->checkUrls($field, $block['content'][$code][$field['key']] ?? null, "blocks.$i.content.$code.{$field['key']}") && $ok;
                }
            }
        }

        return $ok;
    }

    /** Links must be web addresses (http/https), site paths or anchors. */
    private function checkUrls(array $field, mixed $value, string $path): bool
    {
        if ($field['type'] === 'url' && is_string($value) && trim($value) !== '') {
            $v = trim($value);

            if (! (preg_match('#^https?://\S+$#i', $v) || preg_match('#^/(?!/)\S*$#', $v) || preg_match('/^#\S+$/', $v))) {
                $this->addError($path, __('Enter a web address starting with https://, a site path such as /en/about, or an anchor.'));

                return false;
            }
        }

        if ($field['type'] === 'repeater' && is_array($value)) {
            $ok = true;

            foreach ($value as $row => $values) {
                foreach ($field['fields'] as $sub) {
                    $ok = $this->checkUrls($sub, $values[$sub['key']] ?? null, "$path.$row.{$sub['key']}") && $ok;
                }
            }

            return $ok;
        }

        return true;
    }

    private function persist(): Page
    {
        $userId = auth()->id();

        $page = $this->pageId ? Page::query()->findOrFail($this->pageId) : new Page();
        $page->fill([
            'template' => $this->template,
            'is_active' => $this->isActive,
            'parent_id' => $this->parentId ?: null,
            'updated_by' => $userId,
        ]);

        if (! $page->exists) {
            $page->key = $this->key !== '' ? $this->key : null;
            $page->created_by = $userId;
        }

        $page->save();

        // Language versions of the page.
        foreach (Locales::codes() as $code) {
            $t = $this->trans[$code];
            $title = trim($t['title']);

            if ($title === '') {
                continue;
            }

            $translation = PageTranslation::query()->firstOrNew(['page_id' => $page->id, 'locale' => $code]);
            $previous = $translation->exists ? $translation->status : null;

            $translation->fill([
                'slug' => $t['slug'] !== '' ? $t['slug'] : Str::slug($title),
                'title' => $title,
                'summary' => $t['summary'] !== '' ? $t['summary'] : null,
                'body' => $t['body'] !== '' ? $t['body'] : null,
                'meta_title' => $t['meta_title'] !== '' ? $t['meta_title'] : null,
                'meta_description' => $t['meta_description'] !== '' ? $t['meta_description'] : null,
                'updated_by' => $userId,
            ] + $this->statusAttributes($previous, $t['status'], $translation->published_at));

            if (! $translation->exists) {
                $translation->created_by = $userId;
            }

            $translation->save();
        }

        $this->persistBlocks($page);

        return $page;
    }

    private function persistBlocks(Page $page): void
    {
        $userId = auth()->id();
        $existingIds = $page->blocks()->pluck('content_blocks.id')->all();
        $sync = [];
        $order = 0;

        foreach ($this->blocks as $entry) {
            $id = $entry['id'] ?? null;
            $isExisting = $id !== null && in_array($id, $existingIds, true);

            if (! empty($entry['unknown'])) {
                if ($isExisting) {
                    $sync[$id] = ['sort_order' => $order++];
                }

                continue;
            }

            $type = $entry['type'];
            $block = $isExisting ? ContentBlock::query()->findOrFail($id) : new ContentBlock(['type' => $type]);

            $block->settings = $this->cleanSettings($type, $entry['settings'] ?? []);
            $block->is_active = (bool) ($entry['is_active'] ?? true);
            $block->updated_by = $userId;

            if (! $block->exists) {
                $block->created_by = $userId;
            }

            $block->save();

            foreach (Locales::codes() as $code) {
                $content = $this->cleanContent($type, $entry['content'][$code] ?? []);
                $translation = ContentBlockTranslation::query()->firstOrNew(['content_block_id' => $block->id, 'locale' => $code]);

                if (! $translation->exists && ! BlockTypes::hasContent($content)) {
                    continue;
                }

                $previous = $translation->exists ? $translation->status : null;
                $translation->fill(['content' => $content] + $this->statusAttributes($previous, $entry['status'][$code] ?? 'draft', $translation->published_at));
                $translation->save();
            }

            $sync[$block->id] = ['sort_order' => $order++];
        }

        $result = $page->blocks()->sync($sync);

        // A block removed from this page and used nowhere else is deleted with its wording.
        foreach ($result['detached'] as $detachedId) {
            $stillUsed = DB::table('page_block_assignments')->where('content_block_id', $detachedId)->exists();

            if (! $stillUsed) {
                ContentBlockTranslation::query()->where('content_block_id', $detachedId)->delete();
                ContentBlock::query()->whereKey($detachedId)->delete();
            }
        }
    }

    /**
     * Status columns for a language version.
     *
     * @return array<string, mixed>
     */
    private function statusAttributes(?string $previous, string $status, $publishedAt): array
    {
        $attributes = ['status' => $status];

        if (in_array($status, ['approved', 'published'], true)) {
            if ($previous !== $status) {
                $attributes['approved_by'] = auth()->id();
                $attributes['approved_at'] = now();
            }
        } else {
            $attributes['approved_by'] = null;
            $attributes['approved_at'] = null;
        }

        if ($status === 'published' && $publishedAt === null) {
            $attributes['published_at'] = now();
        }

        return $attributes;
    }

    /** @param array<string, mixed> $input */
    private function cleanSettings(string $type, array $input): array
    {
        $clean = [];

        foreach (BlockTypes::get($type)['settings'] ?? [] as $field) {
            $value = $input[$field['key']] ?? null;

            if ($field['type'] === 'number') {
                $clean[$field['key']] = max((int) ($field['min'] ?? 1), min((int) ($field['max'] ?? 100), (int) $value));
            } elseif ($field['type'] === 'media') {
                $clean[$field['key']] = $this->validMediaId($value, $field['kinds'] ?? []);
            }
        }

        return $clean;
    }

    /** @param array<string, mixed> $input */
    private function cleanContent(string $type, array $input): array
    {
        $clean = [];

        foreach (BlockTypes::get($type)['fields'] as $field) {
            $clean[$field['key']] = $this->cleanValue($field, $input[$field['key']] ?? null);
        }

        return $clean;
    }

    private function cleanValue(array $field, mixed $value): mixed
    {
        return match ($field['type']) {
            'boolean' => (bool) $value,
            'media' => $this->validMediaId($value, $field['kinds'] ?? []) ?? '',
            'media_list' => $this->validMediaIds((array) $value, $field['kinds'] ?? []),
            'repeater' => collect((array) $value)
                ->map(function ($row) use ($field) {
                    $clean = [];

                    foreach ($field['fields'] as $sub) {
                        $clean[$sub['key']] = $this->cleanValue($sub, is_array($row) ? ($row[$sub['key']] ?? null) : null);
                    }

                    return $clean;
                })
                ->filter(fn ($row) => BlockTypes::hasContent($row))
                ->values()
                ->all(),
            default => Str::limit(trim((string) $value), 20000, ''),
        };
    }

    /** @param list<string> $kinds */
    private function validMediaId(mixed $id, array $kinds): ?string
    {
        if (! is_string($id) || $id === '') {
            return null;
        }

        return MediaAsset::query()->whereKey($id)->whereIn('kind', $kinds)->value('id');
    }

    /**
     * @param  array<int, mixed>  $ids
     * @param  list<string>  $kinds
     * @return list<string>
     */
    private function validMediaIds(array $ids, array $kinds): array
    {
        $ids = array_values(array_filter($ids, 'is_string'));

        if ($ids === []) {
            return [];
        }

        $valid = MediaAsset::query()->whereIn('id', $ids)->whereIn('kind', $kinds)->pluck('id')->all();

        // Keep the order the editor chose.
        return array_values(array_intersect($ids, $valid));
    }
}; ?>

<section class="w-full max-w-5xl">
    @php
        $statusLabels = ['draft' => __('Draft'), 'in_review' => __('In review'), 'approved' => __('Approved'), 'published' => __('Published'), 'archived' => __('Archived')];
        $templates = ['standard' => __('Standard page'), 'landing' => __('Landing page (components only)'), 'home' => __('Home page')];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('admin.pages.index')" wire:navigate>{{ __('All pages') }}</flux:button>
            <flux:heading size="xl" level="1" class="mt-2">{{ $pageId ? __('Edit page') : __('New page') }}</flux:heading>
        </div>

        <div class="flex gap-2">
            @if ($this->viewUrl)
                <flux:button :href="$this->viewUrl" target="_blank" icon="arrow-top-right-on-square">{{ __('View on site') }}</flux:button>
            @endif
            <flux:button variant="primary" wire:click="save" data-test="save-page">{{ __('Save') }}</flux:button>
        </div>
    </div>

    <form wire:submit="save" class="mt-8 space-y-10">

        {{-- Page options --}}
        <div class="grid gap-4 rounded-lg border border-zinc-200 p-4 md:grid-cols-4 dark:border-zinc-700">
            <flux:select wire:model="template" :label="__('Template')">
                @foreach ($templates as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="key" :label="__('Key (optional, fixed)')" :disabled="$pageId !== null" placeholder="contact" />

            <flux:select wire:model="parentId" :label="__('Parent page')">
                <flux:select.option value="">{{ __('None') }}</flux:select.option>
                @foreach ($this->parentOptions as $id => $name)
                    <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex items-end pb-1">
                <flux:switch wire:model="isActive" :label="__('Page is on')" />
            </div>
        </div>

        {{-- Language tabs --}}
        @include('partials.admin.locale-tabs')

        {{-- Page text for the selected language --}}
        <div class="space-y-4" wire:key="trans-{{ $activeLocale }}">
            <flux:heading level="2">{{ __('Page text') }}</flux:heading>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="trans.{{ $activeLocale }}.title" :label="__('Title')" />
                <flux:input wire:model="trans.{{ $activeLocale }}.slug" :label="__('Web address (leave empty to generate)')" placeholder="about/governance" />
            </div>

            <flux:textarea wire:model="trans.{{ $activeLocale }}.summary" :label="__('Summary')" rows="2" />
            <flux:textarea wire:model="trans.{{ $activeLocale }}.body" :label="__('Body (Markdown)')" rows="10" />

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="trans.{{ $activeLocale }}.meta_title" :label="__('Search title (SEO)')" />
                <flux:input wire:model="trans.{{ $activeLocale }}.meta_description" :label="__('Search description (SEO)')" />
            </div>

            <div class="max-w-xs">
                <flux:select wire:model="trans.{{ $activeLocale }}.status" :label="__('Status in this language')">
                    @foreach ($this->allowedStatuses as $status)
                        <flux:select.option value="{{ $status }}">{{ $statusLabels[$status] }}</flux:select.option>
                    @endforeach
                </flux:select>
                @cannot('cms.content.publish')
                    <flux:text size="sm" class="mt-1">{{ __('You can save drafts and send content for review. An approver publishes it.') }}</flux:text>
                @endcannot
            </div>
        </div>

        {{-- Components --}}
        <div class="space-y-4">
            <flux:heading level="2">{{ __('Components') }}</flux:heading>
            <flux:text>{{ __('Add, reorder and edit the sections of this page. Their wording is edited per language, and a component with no text in a language is simply not shown in that language.') }}</flux:text>

            @foreach ($blocks as $i => $block)
                @php $definition = \App\Cms\BlockTypes::get($block['type']); @endphp

                <div class="rounded-lg border border-zinc-200 dark:border-zinc-700" wire:key="block-{{ $block['uid'] }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-zinc-50 px-4 py-3 dark:bg-zinc-800">
                        <button type="button" class="flex items-center gap-3 text-start font-semibold" wire:click="toggleOpen({{ $i }})">
                            <span class="text-zinc-400">{{ $i + 1 }}</span>
                            <span>{{ $definition ? __($definition['label']) : $block['type'] }}</span>
                            @unless ($block['is_active'])
                                <flux:badge size="sm" color="zinc">{{ __('Hidden') }}</flux:badge>
                            @endunless
                        </button>

                        <div class="flex items-center gap-1">
                            <flux:button size="xs" type="button" icon="chevron-up" wire:click="moveBlock({{ $i }}, -1)" aria-label="{{ __('Move up') }}" />
                            <flux:button size="xs" type="button" icon="chevron-down" wire:click="moveBlock({{ $i }}, 1)" aria-label="{{ __('Move down') }}" />
                            <flux:button size="xs" type="button" variant="danger" icon="trash" wire:click="removeBlock({{ $i }})" wire:confirm="{{ __('Remove this component?') }}" aria-label="{{ __('Remove') }}" />
                        </div>
                    </div>

                    @if ($openBlock === $i)
                        <div class="space-y-4 p-4">
                            @if (! empty($block['unknown']))
                                <flux:text>{{ __('This component type is not supported by the editor. It is kept as it is.') }}</flux:text>
                            @else
                                <flux:switch wire:model="blocks.{{ $i }}.is_active" :label="__('Show this component')" />

                                @foreach ($definition['settings'] as $field)
                                    @include('partials.admin.field', ['field' => $field, 'prefix' => "blocks.$i.settings", 'media' => $this->mediaOptions, 'ctx' => ['block' => $i]])
                                @endforeach

                                <flux:separator />

                                <flux:heading size="sm">{{ __('Wording') }} — {{ \App\Support\Locales::active()->firstWhere('code', $activeLocale)['native_name'] ?? $activeLocale }}</flux:heading>

                                @foreach ($definition['fields'] as $field)
                                    @include('partials.admin.field', ['field' => $field, 'prefix' => "blocks.$i.content.$activeLocale", 'media' => $this->mediaOptions, 'ctx' => ['block' => $i]])
                                @endforeach

                                <div class="max-w-xs">
                                    <flux:select wire:model="blocks.{{ $i }}.status.{{ $activeLocale }}" :label="__('Status in this language')">
                                        @foreach ($this->allowedStatuses as $status)
                                            <flux:select.option value="{{ $status }}">{{ $statusLabels[$status] }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="flex flex-wrap items-end gap-3 rounded-lg border border-dashed border-zinc-300 p-4 dark:border-zinc-600">
                <div class="min-w-56">
                    <flux:select wire:model="newBlockType" :label="__('Add a component')">
                        @foreach (\App\Cms\BlockTypes::all() as $type => $definition)
                            <flux:select.option value="{{ $type }}">{{ __($definition['label']) }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:button type="button" icon="plus" wire:click="addBlock">{{ __('Add') }}</flux:button>
                <flux:text size="sm" class="basis-full">{{ __(\App\Cms\BlockTypes::get($newBlockType)['description'] ?? '') }}</flux:text>
            </div>
        </div>

        <div class="flex gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('admin.pages.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
