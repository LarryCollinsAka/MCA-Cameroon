<?php

use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\MenuItemTranslation;
use App\Models\Cms\Page;
use App\Support\Locales;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Edit menu')] class extends Component {
    /** Three levels at most: top item, column heading, link. */
    private const MAX_DEPTH = 2;

    public string $menuId = '';
    public string $activeLocale = '';

    /** null = nothing selected, 'new' = adding, otherwise the item id. */
    public ?string $selectedId = null;

    public ?string $parentId = null;
    public string $linkType = 'page';
    public string $pageId = '';
    public string $routeName = '';
    public string $url = '';
    public string $layout = '';
    public bool $openInNewTab = false;
    public bool $isActive = true;

    /** @var array<string, array<string, string>> */
    public array $trans = [];

    public function mount(string $menuId): void
    {
        Gate::authorize('cms.menus.manage');

        Menu::query()->findOrFail($menuId);

        $this->menuId = $menuId;
        $this->activeLocale = Locales::defaultCode();
    }

    // ------------------------------------------------------------------
    // Template data
    // ------------------------------------------------------------------

    #[Computed]
    public function menu(): Menu
    {
        return Menu::query()->findOrFail($this->menuId);
    }

    /** @return list<array{item: MenuItem, depth: int}> items in display order */
    #[Computed]
    public function tree(): array
    {
        $items = MenuItem::query()
            ->where('menu_id', $this->menuId)
            ->with(['translations', 'page'])
            ->orderBy('sort_order')
            ->get()
            ->groupBy(fn (MenuItem $i) => $i->parent_id ?? 'root');

        $flat = [];
        $walk = function (string $parent, int $depth) use (&$walk, $items, &$flat): void {
            foreach ($items->get($parent, collect()) as $item) {
                $flat[] = ['item' => $item, 'depth' => $depth];
                $walk($item->id, $depth + 1);
            }
        };
        $walk('root', 0);

        return $flat;
    }

    /** @return array<string, string> */
    #[Computed]
    public function pageOptions(): array
    {
        return Page::query()
            ->with('translations')
            ->orderBy('created_at')
            ->get()
            ->mapWithKeys(fn (Page $p) => [$p->id => ($p->translations->firstWhere('locale', $this->activeLocale)?->title ?? $p->translations->first()?->title ?? (string) $p->key)])
            ->all();
    }

    /** @return array<string, string> */
    #[Computed]
    public function routeOptions(): array
    {
        return [
            'public.home' => __('Home page'),
            'public.news.index' => __('News and media list'),
            'public.blog.index' => __('Blog list'),
            'public.sitemap' => __('Site map'),
        ];
    }

    /** @return array<string, string> possible parents for the item being edited */
    #[Computed]
    public function parentOptions(): array
    {
        $blocked = $this->selectedId && $this->selectedId !== 'new'
            ? array_merge([$this->selectedId], $this->descendantIds($this->selectedId))
            : [];

        $options = [];

        foreach ($this->tree as $row) {
            $item = $row['item'];

            if (in_array($item->id, $blocked, true) || $row['depth'] >= self::MAX_DEPTH) {
                continue;
            }

            $options[$item->id] = str_repeat('— ', $row['depth']).$this->labelOf($item);
        }

        return $options;
    }

    /** @return list<string> */
    #[Computed]
    public function allowedStatuses(): array
    {
        return Gate::allows('cms.content.publish')
            ? ['draft', 'in_review', 'approved', 'published', 'archived']
            : ['draft', 'in_review'];
    }

    public function labelOf(MenuItem $item): string
    {
        return $item->translations->firstWhere('locale', $this->activeLocale)?->label
            ?? $item->translations->first()?->label
            ?? __('(no label)');
    }

    public function depthOf(?string $itemId): int
    {
        $depth = 0;
        $guard = 0;

        while ($itemId !== null && $guard++ < 10) {
            $parent = MenuItem::query()->where('menu_id', $this->menuId)->whereKey($itemId)->value('parent_id');

            if ($parent === null) {
                break;
            }

            $depth++;
            $itemId = $parent;
        }

        return $depth;
    }

    /** @return list<string> */
    private function descendantIds(string $id): array
    {
        $all = MenuItem::query()->where('menu_id', $this->menuId)->pluck('parent_id', 'id')->all();
        $found = [];
        $queue = [$id];

        while ($queue !== []) {
            $current = array_shift($queue);

            foreach ($all as $childId => $parent) {
                if ($parent === $current && ! in_array($childId, $found, true)) {
                    $found[] = $childId;
                    $queue[] = $childId;
                }
            }
        }

        return $found;
    }

    // ------------------------------------------------------------------
    // Actions
    // ------------------------------------------------------------------

    public function setLocale(string $code): void
    {
        if (Locales::isActive($code)) {
            $this->activeLocale = $code;
        }
    }

    private function blankTranslation(): array
    {
        return ['status' => 'draft', 'label' => '', 'description' => '', 'featured_title' => '', 'featured_text' => '', 'featured_label' => ''];
    }

    public function newItem(?string $parentId = null): void
    {
        Gate::authorize('cms.menus.manage');

        if ($parentId !== null && $this->depthOf($parentId) + 1 > self::MAX_DEPTH) {
            Flux::toast(variant: 'danger', text: __('Menus can have three levels at most.'));

            return;
        }

        $this->resetErrorBag();
        $this->selectedId = 'new';
        $this->parentId = $parentId;
        $this->linkType = $parentId === null ? 'page' : 'page';
        $this->pageId = '';
        $this->routeName = '';
        $this->url = '';
        $this->layout = '';
        $this->openInNewTab = false;
        $this->isActive = true;
        $this->trans = [];

        foreach (Locales::codes() as $code) {
            $this->trans[$code] = $this->blankTranslation();
        }
    }

    public function edit(string $id): void
    {
        Gate::authorize('cms.menus.manage');

        $item = MenuItem::query()->where('menu_id', $this->menuId)->with('translations')->findOrFail($id);

        $this->resetErrorBag();
        $this->selectedId = $item->id;
        $this->parentId = $item->parent_id;
        $this->linkType = $item->link_type;
        $this->pageId = (string) $item->page_id;
        $this->routeName = (string) $item->route_name;
        $this->url = (string) $item->url;
        $this->layout = (string) $item->layout;
        $this->openInNewTab = $item->open_in_new_tab;
        $this->isActive = $item->is_active;
        $this->trans = [];

        foreach (Locales::codes() as $code) {
            $t = $item->translations->firstWhere('locale', $code);
            $this->trans[$code] = $t === null ? $this->blankTranslation() : [
                'status' => $t->status,
                'label' => $t->label,
                'description' => (string) $t->description,
                'featured_title' => (string) $t->featured_title,
                'featured_text' => (string) $t->featured_text,
                'featured_label' => (string) $t->featured_label,
            ];
        }
    }

    public function cancel(): void
    {
        $this->selectedId = null;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        Gate::authorize('cms.menus.manage');

        if ($this->selectedId === null) {
            return;
        }

        $isNew = $this->selectedId === 'new';

        $this->validate([
            'parentId' => ['nullable', 'uuid'],
            'linkType' => ['required', Rule::in(['none', 'page', 'route', 'url'])],
            'layout' => ['nullable', Rule::in(['dropdown', 'columns', 'columns_featured'])],
            'trans.*.label' => ['nullable', 'string', 'max:120'],
            'trans.*.description' => ['nullable', 'string', 'max:255'],
            'trans.*.featured_title' => ['nullable', 'string', 'max:255'],
            'trans.*.featured_text' => ['nullable', 'string', 'max:255'],
            'trans.*.featured_label' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $this->passesCustomChecks($isNew)) {
            return;
        }

        DB::transaction(function () use ($isNew): void {
            $item = $isNew ? new MenuItem(['menu_id' => $this->menuId]) : MenuItem::query()->where('menu_id', $this->menuId)->findOrFail($this->selectedId);

            $parentChanged = $isNew || ($item->parent_id !== ($this->parentId ?: null));

            $item->fill([
                'parent_id' => $this->parentId ?: null,
                'link_type' => $this->linkType,
                'page_id' => $this->linkType === 'page' ? $this->pageId : null,
                'route_name' => $this->linkType === 'route' ? $this->routeName : null,
                'url' => $this->linkType === 'url' ? trim($this->url) : null,
                'layout' => $this->parentId ? null : ($this->layout !== '' ? $this->layout : null),
                'open_in_new_tab' => $this->linkType === 'url' && $this->openInNewTab,
                'is_active' => $this->isActive,
            ]);

            if ($parentChanged) {
                $item->sort_order = ((int) MenuItem::query()
                    ->where('menu_id', $this->menuId)
                    ->where('parent_id', $this->parentId ?: null)
                    ->max('sort_order')) + 1;
            }

            $item->save();

            foreach (Locales::codes() as $code) {
                $t = $this->trans[$code];
                $label = trim($t['label']);
                $existing = MenuItemTranslation::query()->where('menu_item_id', $item->id)->where('locale', $code)->first();

                if ($label === '' && $existing === null) {
                    continue;
                }

                $top = $item->parent_id === null;

                MenuItemTranslation::query()->updateOrCreate(
                    ['menu_item_id' => $item->id, 'locale' => $code],
                    [
                        'status' => $t['status'],
                        'label' => $label,
                        'description' => $t['description'] !== '' ? $t['description'] : null,
                        'featured_title' => $top && $t['featured_title'] !== '' ? $t['featured_title'] : null,
                        'featured_text' => $top && $t['featured_text'] !== '' ? $t['featured_text'] : null,
                        'featured_label' => $top && $t['featured_label'] !== '' ? $t['featured_label'] : null,
                    ],
                );
            }

            $this->selectedId = $item->id;
        });

        Flux::toast(variant: 'success', text: __('Menu item saved.'));
    }

    private function passesCustomChecks(bool $isNew): bool
    {
        $ok = true;

        if ($this->parentId) {
            $parentExists = MenuItem::query()->where('menu_id', $this->menuId)->whereKey($this->parentId)->exists();
            $blocked = ! $isNew ? array_merge([$this->selectedId], $this->descendantIds((string) $this->selectedId)) : [];

            if (! $parentExists || in_array($this->parentId, $blocked, true)) {
                $this->addError('parentId', __('Choose a valid parent item.'));
                $ok = false;
            } elseif ($this->depthOf($this->parentId) + 1 > self::MAX_DEPTH) {
                $this->addError('parentId', __('Menus can have three levels at most.'));
                $ok = false;
            }
        }

        if ($this->linkType === 'page' && ! Page::query()->whereKey($this->pageId ?: null)->exists()) {
            $this->addError('pageId', __('Choose a page.'));
            $ok = false;
        }

        if ($this->linkType === 'route' && ! in_array($this->routeName, MenuItem::ALLOWED_ROUTES, true)) {
            $this->addError('routeName', __('Choose a destination.'));
            $ok = false;
        }

        if ($this->linkType === 'url' && ! preg_match('#^(https?://\S+|/(?!/)\S*)$#i', trim($this->url))) {
            $this->addError('url', __('Enter a web address starting with https:// or a site path starting with /.'));
            $ok = false;
        }

        $any = false;

        foreach (Locales::codes() as $code) {
            $t = $this->trans[$code] ?? $this->blankTranslation();
            $label = trim($t['label']);

            if (! in_array($t['status'], $this->allowedStatuses, true)) {
                $this->addError("trans.$code.status", __('You are not allowed to set this status.'));
                $ok = false;
            }

            if ($label !== '') {
                $any = true;

                continue;
            }

            $existing = ! $isNew && MenuItemTranslation::query()->where('menu_item_id', $this->selectedId)->where('locale', $code)->exists();

            if ($existing) {
                $this->addError("trans.$code.label", __('A label is required.'));
                $ok = false;
            }
        }

        if (! $any && $ok) {
            $this->addError('trans.'.(Locales::codes()[0] ?? 'en').'.label', __('Enter a label in at least one language.'));
            $ok = false;
        }

        return $ok;
    }

    public function delete(string $id): void
    {
        Gate::authorize('cms.menus.manage');

        $item = MenuItem::query()->where('menu_id', $this->menuId)->findOrFail($id);

        // Children go with it (database cascade).
        $item->delete();

        if ($this->selectedId === $id || in_array($this->selectedId, $this->descendantIds($id), true)) {
            $this->selectedId = null;
        }

        Flux::toast(variant: 'success', text: __('Menu item deleted.'));
    }

    public function move(string $id, int $direction): void
    {
        Gate::authorize('cms.menus.manage');

        $item = MenuItem::query()->where('menu_id', $this->menuId)->findOrFail($id);

        $siblings = MenuItem::query()
            ->where('menu_id', $this->menuId)
            ->where('parent_id', $item->parent_id)
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get()
            ->values();

        $position = $siblings->search(fn (MenuItem $s) => $s->id === $item->id);
        $target = $position + $direction;

        if ($position === false || $target < 0 || $target >= $siblings->count()) {
            return;
        }

        $order = $siblings->all();
        [$order[$position], $order[$target]] = [$order[$target], $order[$position]];

        foreach ($order as $index => $sibling) {
            $sibling->sort_order = $index + 1;
            $sibling->save();
        }
    }
}; ?>

<section class="w-full max-w-6xl">
    @php
        $statusLabels = ['draft' => __('Draft'), 'in_review' => __('In review'), 'approved' => __('Approved'), 'published' => __('Published'), 'archived' => __('Archived')];
        $linkTypes = ['page' => __('A page of this site'), 'route' => __('A built-in list or page'), 'url' => __('A web address'), 'none' => __('No link (heading only)')];
        $layouts = ['' => __('Simple link / automatic'), 'dropdown' => __('Dropdown list'), 'columns' => __('Mega menu: columns'), 'columns_featured' => __('Mega menu: columns and featured card')];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('admin.menus.index')" wire:navigate>{{ __('All menus') }}</flux:button>
            <flux:heading size="xl" level="1" class="mt-2">{{ $this->menu->name }}</flux:heading>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="newItem">{{ __('Add top-level item') }}</flux:button>
    </div>

    <flux:text class="mt-3 max-w-3xl">
        {{ __('To build a mega menu: choose "Mega menu" as the layout of a top-level item, add column headings under it (link type "No link"), then add the links under each heading. Items appear on the site once published in a language, and only when their page is published in that language.') }}
    </flux:text>

    <div class="mt-6">@include('partials.admin.locale-tabs')</div>

    <div class="mt-6 grid gap-8 lg:grid-cols-2">

        {{-- Tree --}}
        <div class="space-y-2">
            @forelse ($this->tree as $row)
                @php $item = $row['item']; @endphp
                <div wire:key="item-{{ $item->id }}"
                     class="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-2 {{ $selectedId === $item->id ? 'border-amber-400 bg-amber-50 dark:bg-zinc-800' : 'border-zinc-200 dark:border-zinc-700' }}"
                     style="margin-inline-start: {{ $row['depth'] * 1.5 }}rem">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold">{{ $this->labelOf($item) }}</p>
                        <p class="text-xs text-zinc-500">
                            {{ $linkTypes[$item->link_type] ?? $item->link_type }}
                            @unless ($item->is_active) · {{ __('Off') }} @endunless
                        </p>
                        <div class="mt-1 flex flex-wrap gap-1">
                            @foreach (\App\Support\Locales::codes() as $code)
                                @include('partials.admin.status-badge', ['status' => $item->translations->firstWhere('locale', $code)?->status, 'code' => $code])
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1">
                        <flux:button size="xs" type="button" icon="chevron-up" wire:click="move('{{ $item->id }}', -1)" aria-label="{{ __('Move up') }}" />
                        <flux:button size="xs" type="button" icon="chevron-down" wire:click="move('{{ $item->id }}', 1)" aria-label="{{ __('Move down') }}" />
                        <flux:button size="xs" type="button" wire:click="edit('{{ $item->id }}')">{{ __('Edit') }}</flux:button>
                        @if ($row['depth'] < 2)
                            <flux:button size="xs" type="button" icon="plus" wire:click="newItem('{{ $item->id }}')" aria-label="{{ __('Add item below') }}" />
                        @endif
                        <flux:button size="xs" type="button" variant="danger" icon="trash" wire:click="delete('{{ $item->id }}')" wire:confirm="{{ __('Delete this item and everything under it?') }}" aria-label="{{ __('Delete') }}" />
                    </div>
                </div>
            @empty
                <flux:text>{{ __('This menu has no items yet.') }}</flux:text>
            @endforelse
        </div>

        {{-- Item form --}}
        <div>
            @if ($selectedId !== null)
                <form wire:submit="save" class="space-y-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700" wire:key="form-{{ $selectedId }}">
                    <flux:heading level="2">{{ $selectedId === 'new' ? __('New menu item') : __('Edit menu item') }}</flux:heading>

                    <flux:select wire:model="parentId" :label="__('Placed under')">
                        <flux:select.option value="">{{ __('Top level') }}</flux:select.option>
                        @foreach ($this->parentOptions as $id => $name)
                            <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:input wire:model="trans.{{ $activeLocale }}.label" :label="__('Label').' ('.(\App\Support\Locales::active()->firstWhere('code', $activeLocale)['native_name'] ?? $activeLocale).')'" />
                    <flux:input wire:model="trans.{{ $activeLocale }}.description" :label="__('Short description (optional)')" />

                    <flux:select wire:model.live="linkType" :label="__('Links to')">
                        @foreach ($linkTypes as $value => $label)
                            <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    @if ($linkType === 'page')
                        <flux:select wire:model="pageId" :label="__('Page')">
                            <flux:select.option value="">{{ __('Choose a page') }}</flux:select.option>
                            @foreach ($this->pageOptions as $id => $name)
                                <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @elseif ($linkType === 'route')
                        <flux:select wire:model="routeName" :label="__('Destination')">
                            <flux:select.option value="">{{ __('Choose') }}</flux:select.option>
                            @foreach ($this->routeOptions as $value => $label)
                                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @elseif ($linkType === 'url')
                        <flux:input wire:model="url" :label="__('Web address')" placeholder="https://… or /en/about" />
                        <flux:checkbox wire:model="openInNewTab" :label="__('Open in a new tab')" />
                    @endif

                    @if ($parentId === null || $parentId === '')
                        <flux:select wire:model="layout" :label="__('Layout of this top-level item')">
                            @foreach ($layouts as $value => $label)
                                <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>

                        <div class="space-y-3 rounded border border-dashed border-zinc-300 p-3 dark:border-zinc-600">
                            <flux:heading size="sm">{{ __('Featured card (mega menu with featured card)') }}</flux:heading>
                            <flux:input wire:model="trans.{{ $activeLocale }}.featured_title" :label="__('Card title')" />
                            <flux:input wire:model="trans.{{ $activeLocale }}.featured_text" :label="__('Card text')" />
                            <flux:input wire:model="trans.{{ $activeLocale }}.featured_label" :label="__('Card link label')" />
                        </div>
                    @endif

                    <flux:select wire:model="trans.{{ $activeLocale }}.status" :label="__('Status in this language')">
                        @foreach ($this->allowedStatuses as $status)
                            <flux:select.option value="{{ $status }}">{{ $statusLabels[$status] }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:switch wire:model="isActive" :label="__('Item is on')" />

                    @error('parentId') <flux:text class="!text-red-600">{{ $message }}</flux:text> @enderror
                    @error('pageId') <flux:text class="!text-red-600">{{ $message }}</flux:text> @enderror
                    @error('routeName') <flux:text class="!text-red-600">{{ $message }}</flux:text> @enderror
                    @error('url') <flux:text class="!text-red-600">{{ $message }}</flux:text> @enderror

                    <div class="flex gap-3">
                        <flux:button type="submit" variant="primary">{{ __('Save item') }}</flux:button>
                        <flux:button type="button" variant="ghost" wire:click="cancel">{{ __('Close') }}</flux:button>
                    </div>
                </form>
            @else
                <flux:text>{{ __('Select an item to edit it, or add a new one.') }}</flux:text>
            @endif
        </div>
    </div>
</section>
