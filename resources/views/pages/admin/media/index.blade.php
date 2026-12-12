<?php

use App\Models\Cms\MediaAsset;
use App\Models\Cms\MediaAssetTranslation;
use App\Services\Cms\MediaManager;
use App\Support\Locales;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Media library')] class extends Component {
    use WithFileUploads, WithPagination;

    /** @var array<int, mixed> */
    public array $uploads = [];

    /** @var list<string> */
    public array $uploadMessages = [];

    public string $kind = '';
    public string $search = '';

    public ?string $editingId = null;

    /** @var array<string, array{title: string, alt: string, caption: string}> */
    public array $meta = [];

    public function mount(): void
    {
        Gate::authorize('cms.media.manage');
    }

    public function updatedKind(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function upload(MediaManager $manager): void
    {
        Gate::authorize('cms.media.manage');

        // Upper bound only; each kind has its own limit in config/cms.php.
        $this->validate(['uploads.*' => ['file', 'max:'.max(array_map('intval', config('cms.media.max_kb')))]]);

        $this->uploadMessages = [];
        $stored = 0;

        foreach ($this->uploads as $file) {
            try {
                $manager->store($file, auth()->id());
                $stored++;
            } catch (InvalidArgumentException $e) {
                $this->uploadMessages[] = $file->getClientOriginalName().': '.$e->getMessage();
            }
        }

        $this->uploads = [];

        if ($stored > 0) {
            Flux::toast(variant: 'success', text: trans_choice(':count file uploaded.|:count files uploaded.', $stored, ['count' => $stored]));
        }
    }

    public function edit(string $id): void
    {
        Gate::authorize('cms.media.manage');

        $asset = MediaAsset::query()->with('translations')->findOrFail($id);
        $this->editingId = $asset->id;
        $this->meta = [];

        foreach (Locales::codes() as $code) {
            $t = $asset->translation($code);
            $this->meta[$code] = [
                'title' => (string) $t?->title,
                'alt' => (string) $t?->alt,
                'caption' => (string) $t?->caption,
            ];
        }
    }

    public function saveMeta(): void
    {
        Gate::authorize('cms.media.manage');

        $this->validate([
            'meta.*.title' => ['nullable', 'string', 'max:255'],
            'meta.*.alt' => ['nullable', 'string', 'max:255'],
            'meta.*.caption' => ['nullable', 'string', 'max:2000'],
        ]);

        $asset = MediaAsset::query()->findOrFail($this->editingId);

        foreach ($this->meta as $code => $values) {
            if (! Locales::isActive($code)) {
                continue;
            }

            MediaAssetTranslation::query()->updateOrCreate(
                ['media_asset_id' => $asset->id, 'locale' => $code],
                ['title' => $values['title'] ?: null, 'alt' => $values['alt'] ?: null, 'caption' => $values['caption'] ?: null],
            );
        }

        $this->editingId = null;
        Flux::toast(variant: 'success', text: __('Saved.'));
    }

    public function closeEdit(): void
    {
        $this->editingId = null;
    }

    public function delete(string $id): void
    {
        Gate::authorize('cms.media.manage');

        $asset = MediaAsset::query()->findOrFail($id);

        $inUse = DB::table('posts')->where('cover_media_id', $asset->id)->exists()
            || DB::table('post_media')->where('media_asset_id', $asset->id)->exists();

        if ($inUse) {
            Flux::toast(variant: 'danger', text: __('This file is used by a post. Remove it from the post first.'));

            return;
        }

        // Soft delete: the file stays on disk until it is purged on purpose.
        $asset->delete();

        Flux::toast(variant: 'success', text: __('Moved to trash.'));
    }

    #[Computed]
    public function assets()
    {
        return MediaAsset::query()
            ->with('translations')
            ->when($this->kind !== '', fn ($q) => $q->where('kind', $this->kind))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.mb_strtolower(trim($this->search)).'%';
                $q->where(function ($q) use ($term) {
                    $q->whereRaw('lower(original_name) like ?', [$term])
                        ->orWhereHas('translations', fn ($t) => $t->whereRaw('lower(title) like ?', [$term]));
                });
            })
            ->latest()
            ->paginate(24);
    }
}; ?>

<section class="w-full max-w-6xl">
    <flux:heading size="xl" level="1">{{ __('Media library') }}</flux:heading>
    <flux:subheading>{{ __('Images, documents, video and podcasts. Uploaded files are public: anyone with the address can open them.') }}</flux:subheading>

    {{-- Upload --}}
    <div class="mt-6 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
        <form wire:submit="upload" class="flex flex-wrap items-end gap-4">
            <div class="min-w-64 flex-1">
                <flux:input type="file" wire:model="uploads" multiple :label="__('Choose files')" />
                <flux:text size="sm" class="mt-1">
                    {{ __('Images (PNG, JPG, WebP, GIF), documents (PDF, Word, Excel, PowerPoint, CSV, TXT), video (MP4, WebM), audio (MP3, M4A, OGG, WAV).') }}
                </flux:text>
            </div>

            <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="uploads,upload">{{ __('Upload') }}</flux:button>
        </form>

        <div wire:loading wire:target="uploads" class="mt-3 text-sm text-zinc-500">{{ __('Preparing files...') }}</div>

        @error('uploads.*') <flux:text class="mt-2 !text-red-600">{{ $message }}</flux:text> @enderror

        @foreach ($uploadMessages as $message)
            <flux:text class="mt-2 !text-red-600">{{ $message }}</flux:text>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="mt-6 flex flex-wrap items-end gap-4">
        <div class="w-48">
            <flux:select wire:model.live="kind" :label="__('Type')">
                <flux:select.option value="">{{ __('All') }}</flux:select.option>
                <flux:select.option value="image">{{ __('Images') }}</flux:select.option>
                <flux:select.option value="document">{{ __('Documents') }}</flux:select.option>
                <flux:select.option value="video">{{ __('Video') }}</flux:select.option>
                <flux:select.option value="audio">{{ __('Audio') }}</flux:select.option>
            </flux:select>
        </div>

        <div class="w-64">
            <flux:input wire:model.live.debounce.400ms="search" :label="__('Search')" placeholder="{{ __('File name or title') }}" />
        </div>
    </div>

    {{-- Edit panel --}}
    @if ($editingId)
        <div class="mt-6 rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-600 dark:bg-zinc-800">
            <flux:heading level="2">{{ __('Titles and descriptions') }}</flux:heading>

            <form wire:submit="saveMeta" class="mt-4 space-y-6">
                @foreach (\App\Support\Locales::active() as $language)
                    <div class="grid gap-4 md:grid-cols-3">
                        <flux:input wire:model="meta.{{ $language['code'] }}.title" :label="__('Title').' ('.$language['native_name'].')'" />
                        <flux:input wire:model="meta.{{ $language['code'] }}.alt" :label="__('Alt text (images)').' ('.$language['native_name'].')'" />
                        <flux:input wire:model="meta.{{ $language['code'] }}.caption" :label="__('Caption').' ('.$language['native_name'].')'" />
                    </div>
                @endforeach

                <div class="flex gap-3">
                    <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                    <flux:button type="button" variant="ghost" wire:click="closeEdit">{{ __('Cancel') }}</flux:button>
                </div>
            </form>
        </div>
    @endif

    {{-- Grid --}}
    @if ($this->assets->isEmpty())
        <flux:text class="mt-8">{{ __('No files yet.') }}</flux:text>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($this->assets as $asset)
                <div class="flex flex-col overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700" wire:key="asset-{{ $asset->id }}">
                    @if ($asset->kind === 'image')
                        <img src="{{ $asset->url() }}" alt="{{ $asset->altFor(app()->getLocale()) }}" class="aspect-video w-full object-cover" loading="lazy">
                    @else
                        <div class="flex aspect-video w-full flex-col items-center justify-center bg-zinc-100 text-zinc-600 dark:bg-zinc-800">
                            <span class="text-2xl font-bold uppercase">{{ $asset->extension }}</span>
                            <span class="text-xs">{{ __(ucfirst($asset->kind)) }}</span>
                        </div>
                    @endif

                    <div class="flex flex-1 flex-col gap-1 p-3">
                        <p class="truncate text-sm font-semibold" title="{{ $asset->original_name }}">{{ $asset->titleFor(app()->getLocale()) }}</p>
                        <p class="text-xs text-zinc-500">{{ $asset->humanSize() }} · {{ $asset->created_at->format('Y-m-d') }}</p>

                        <div class="mt-2 flex flex-wrap gap-2">
                            <flux:button size="xs" type="button" wire:click="edit('{{ $asset->id }}')">{{ __('Details') }}</flux:button>
                            <flux:button size="xs" type="button" x-on:click="navigator.clipboard.writeText('{{ $asset->url() }}')">{{ __('Copy link') }}</flux:button>
                            <flux:button size="xs" type="button" variant="danger" wire:click="delete('{{ $asset->id }}')" wire:confirm="{{ __('Move this file to the trash?') }}">{{ __('Delete') }}</flux:button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">{{ $this->assets->links() }}</div>
    @endif
</section>
