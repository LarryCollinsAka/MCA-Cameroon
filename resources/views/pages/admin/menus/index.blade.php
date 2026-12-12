<?php

use App\Models\Cms\Menu;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Menus')] class extends Component {
    public function mount(): void
    {
        Gate::authorize('cms.menus.manage');
    }

    #[Computed]
    public function menus()
    {
        return Menu::query()->withCount('items')->orderBy('name')->get();
    }
}; ?>

<section class="w-full max-w-4xl">
    <flux:heading size="xl" level="1">{{ __('Menus') }}</flux:heading>
    <flux:subheading>{{ __('The navigation of the public website: the main menu with its mega menus, and the footer lists.') }}</flux:subheading>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        @foreach ($this->menus as $menu)
            <a href="{{ route('admin.menus.edit', ['menuId' => $menu->id]) }}" wire:navigate wire:key="menu-{{ $menu->id }}"
               class="block rounded-lg border border-zinc-200 p-4 transition hover:border-amber-400 dark:border-zinc-700">
                <p class="font-semibold">{{ $menu->name }}</p>
                <p class="mt-1 text-sm text-zinc-500">{{ $menu->key }} · {{ trans_choice(':count item|:count items', $menu->items_count, ['count' => $menu->items_count]) }}</p>
            </a>
        @endforeach
    </div>
</section>
