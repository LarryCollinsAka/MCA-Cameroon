<?php

use App\Models\Cms\Page;
use App\Support\Locales;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Pages')] class extends Component {
    use WithPagination;

    public string $search = '';

    /** Pages the website depends on cannot be deleted from here. */
    private const PROTECTED_KEYS = ['home'];

    public function mount(): void
    {
        Gate::authorize('cms.pages.manage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(string $id): void
    {
        Gate::authorize('cms.pages.manage');

        $page = Page::query()->findOrFail($id);

        if (in_array($page->key, self::PROTECTED_KEYS, true)) {
            Flux::toast(variant: 'danger', text: __('This page is required by the website and cannot be deleted.'));

            return;
        }

        $page->delete();

        Flux::toast(variant: 'success', text: __('Page moved to the trash.'));
    }

    #[Computed]
    public function pages()
    {
        return Page::query()
            ->with('translations')
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.mb_strtolower(trim($this->search)).'%';
                $q->where(function ($q) use ($term) {
                    $q->whereRaw('lower(key) like ?', [$term])
                        ->orWhereHas('translations', fn ($t) => $t->whereRaw('lower(title) like ?', [$term]));
                });
            })
            ->orderByRaw("case when key = 'home' then 0 else 1 end")
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->paginate(20);
    }
}; ?>

<section class="w-full max-w-6xl">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Pages') }}</flux:heading>
            <flux:subheading>{{ __('Build pages from components. Each language has its own text and its own publication status.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('admin.pages.create')" wire:navigate>{{ __('New page') }}</flux:button>
    </div>

    <div class="mt-6 w-72">
        <flux:input wire:model.live.debounce.400ms="search" :label="__('Search')" placeholder="{{ __('Title or key') }}" />
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3">{{ __('Page') }}</th>
                    <th class="px-4 py-3">{{ __('Template') }}</th>
                    <th class="px-4 py-3">{{ __('Languages') }}</th>
                    <th class="px-4 py-3">{{ __('Updated') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->pages as $page)
                    @php
                        $first = $page->translations->first();
                    @endphp
                    <tr wire:key="page-{{ $page->id }}">
                        <td class="px-4 py-3">
                            <a class="font-semibold hover:underline" href="{{ route('admin.pages.edit', ['pageId' => $page->id]) }}" wire:navigate>
                                {{ $page->translations->firstWhere('locale', app()->getLocale())?->title ?? $first?->title ?? __('(untitled)') }}
                            </a>
                            @if ($page->key)
                                <span class="ms-2 text-xs text-zinc-500">{{ $page->key }}</span>
                            @endif
                            @unless ($page->is_active)
                                <flux:badge size="sm" color="zinc" class="ms-2">{{ __('Off') }}</flux:badge>
                            @endunless
                        </td>
                        <td class="px-4 py-3">{{ $page->template }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @foreach (\App\Support\Locales::codes() as $code)
                                    @include('partials.admin.status-badge', ['status' => $page->translations->firstWhere('locale', $code)?->status, 'code' => $code])
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-3 text-zinc-500">{{ $page->updated_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            <flux:button size="xs" :href="route('admin.pages.edit', ['pageId' => $page->id])" wire:navigate>{{ __('Edit') }}</flux:button>
                            @unless ($page->key === 'home')
                                <flux:button size="xs" variant="danger" wire:click="delete('{{ $page->id }}')" wire:confirm="{{ __('Move this page to the trash?') }}">{{ __('Delete') }}</flux:button>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-zinc-500">{{ __('No pages yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $this->pages->links() }}</div>
</section>
