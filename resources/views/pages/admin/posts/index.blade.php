<?php

use App\Models\Cms\Post;
use App\Support\Locales;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Posts')] class extends Component {
    use WithPagination;

    public string $type = '';
    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('cms.posts.manage');
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function delete(string $id): void
    {
        Gate::authorize('cms.posts.manage');

        Post::query()->findOrFail($id)->delete();

        Flux::toast(variant: 'success', text: __('Post moved to the trash.'));
    }

    #[Computed]
    public function posts()
    {
        return Post::query()
            ->with('translations')
            ->when($this->type !== '', fn ($q) => $q->where('type', $this->type))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.mb_strtolower(trim($this->search)).'%';
                $q->whereHas('translations', fn ($t) => $t->whereRaw('lower(title) like ?', [$term]));
            })
            ->latest()
            ->paginate(20);
    }
}; ?>

<section class="w-full max-w-6xl">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Posts') }}</flux:heading>
            <flux:subheading>{{ __('News, press releases, events and blog posts, with files, video and podcasts attached.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('admin.posts.create')" wire:navigate>{{ __('New post') }}</flux:button>
    </div>

    <div class="mt-6 flex flex-wrap items-end gap-4">
        <div class="w-56">
            <flux:select wire:model.live="type" :label="__('Type')">
                <flux:select.option value="">{{ __('All') }}</flux:select.option>
                @foreach (\App\Models\Cms\Post::TYPES as $postType)
                    <flux:select.option value="{{ $postType }}">{{ __('public.post_types.'.$postType) }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="w-64">
            <flux:input wire:model.live.debounce.400ms="search" :label="__('Search')" placeholder="{{ __('Title') }}" />
        </div>
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3">{{ __('Title') }}</th>
                    <th class="px-4 py-3">{{ __('Type') }}</th>
                    <th class="px-4 py-3">{{ __('Languages') }}</th>
                    <th class="px-4 py-3">{{ __('Updated') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->posts as $post)
                    <tr wire:key="post-{{ $post->id }}">
                        <td class="px-4 py-3">
                            <a class="font-semibold hover:underline" href="{{ route('admin.posts.edit', ['postId' => $post->id]) }}" wire:navigate>
                                {{ $post->translations->firstWhere('locale', app()->getLocale())?->title ?? $post->translations->first()?->title ?? __('(untitled)') }}
                            </a>
                            @if ($post->is_featured)
                                <flux:badge size="sm" color="amber" class="ms-2">{{ __('Featured') }}</flux:badge>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ __('public.post_types.'.$post->type) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @foreach (\App\Support\Locales::codes() as $code)
                                    @include('partials.admin.status-badge', ['status' => $post->translations->firstWhere('locale', $code)?->status, 'code' => $code])
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-3 text-zinc-500">{{ $post->updated_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            <flux:button size="xs" :href="route('admin.posts.edit', ['postId' => $post->id])" wire:navigate>{{ __('Edit') }}</flux:button>
                            <flux:button size="xs" variant="danger" wire:click="delete('{{ $post->id }}')" wire:confirm="{{ __('Move this post to the trash?') }}">{{ __('Delete') }}</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-zinc-500">{{ __('No posts yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $this->posts->links() }}</div>
</section>
