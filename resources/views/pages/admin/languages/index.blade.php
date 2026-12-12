<?php

use App\Models\Locale;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Languages')] class extends Component {
    public ?string $editingId = null;
    public bool $showForm = false;

    public string $code = '';
    public string $name = '';
    public string $nativeName = '';
    public string $direction = 'ltr';
    public int|string $sortOrder = 10;
    public bool $isActive = false;
    public bool $isDefault = false;

    public function mount(): void
    {
        Gate::authorize('cms.languages.manage');
    }

    #[Computed]
    public function languages()
    {
        return Locale::query()->orderBy('sort_order')->orderBy('code')->get();
    }

    public function create(): void
    {
        Gate::authorize('cms.languages.manage');

        $this->reset(['editingId', 'code', 'name', 'nativeName', 'isDefault']);
        $this->direction = 'ltr';
        $this->sortOrder = ((int) Locale::query()->max('sort_order')) + 10;
        // A new language stays off until its content is ready.
        $this->isActive = false;
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function edit(string $id): void
    {
        Gate::authorize('cms.languages.manage');

        $locale = Locale::query()->findOrFail($id);

        $this->editingId = $locale->id;
        $this->code = $locale->code;
        $this->name = $locale->name;
        $this->nativeName = $locale->native_name;
        $this->direction = $locale->direction;
        $this->sortOrder = (int) $locale->sort_order;
        $this->isActive = $locale->is_active;
        $this->isDefault = $locale->is_default;
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->showForm = false;
        $this->editingId = null;
    }

    public function save(): void
    {
        Gate::authorize('cms.languages.manage');

        $this->validate([
            // Two or three lowercase letters: the code is part of every public address.
            'code' => ['required', 'regex:/^[a-z]{2,3}$/', Rule::unique('locales', 'code')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:60'],
            'nativeName' => ['required', 'string', 'max:60'],
            'direction' => ['required', Rule::in(['ltr', 'rtl'])],
            'sortOrder' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $existing = $this->editingId ? Locale::query()->findOrFail($this->editingId) : null;

        if ($existing !== null && $existing->code !== $this->code) {
            $this->addError('code', __('The code cannot be changed once created, because it is part of public addresses and saved content.'));

            return;
        }

        if ($this->isDefault && ! $this->isActive) {
            $this->addError('isActive', __('The default language must be on.'));

            return;
        }

        if ($existing?->is_default && ! $this->isDefault) {
            $this->addError('isDefault', __('Choose another language as the default instead.'));

            return;
        }

        if ($existing !== null && $existing->is_active && ! $this->isActive && $this->activeCountWithout($existing->id) === 0) {
            $this->addError('isActive', __('At least one language must stay on.'));

            return;
        }

        DB::transaction(function () use ($existing): void {
            if ($this->isDefault) {
                $this->clearDefaultExcept($existing?->id);
            }

            $locale = $existing ?? new Locale();
            $locale->fill([
                'code' => $this->code,
                'name' => $this->name,
                'native_name' => $this->nativeName,
                'direction' => $this->direction,
                'sort_order' => (int) $this->sortOrder,
                'is_active' => $this->isActive,
                'is_default' => $this->isDefault,
            ])->save();
        });

        $this->cancel();
        Flux::toast(variant: 'success', text: __('Language saved.'));
    }

    public function makeDefault(string $id): void
    {
        Gate::authorize('cms.languages.manage');

        $locale = Locale::query()->findOrFail($id);

        if (! $locale->is_active) {
            Flux::toast(variant: 'danger', text: __('Turn the language on before making it the default.'));

            return;
        }

        DB::transaction(function () use ($locale): void {
            $this->clearDefaultExcept($locale->id);
            $locale->is_default = true;
            $locale->save();
        });

        Flux::toast(variant: 'success', text: __('Default language changed.'));
    }

    public function toggleActive(string $id): void
    {
        Gate::authorize('cms.languages.manage');

        $locale = Locale::query()->findOrFail($id);

        if ($locale->is_active) {
            if ($locale->is_default) {
                Flux::toast(variant: 'danger', text: __('The default language cannot be turned off. Choose another default first.'));

                return;
            }

            if ($this->activeCountWithout($locale->id) === 0) {
                Flux::toast(variant: 'danger', text: __('At least one language must stay on.'));

                return;
            }
        }

        $locale->is_active = ! $locale->is_active;
        $locale->save();
    }

    private function activeCountWithout(string $id): int
    {
        return Locale::query()->where('is_active', true)->where('id', '!=', $id)->count();
    }

    /** Unset the current default first: only one default may exist at any time. */
    private function clearDefaultExcept(?string $id): void
    {
        Locale::query()
            ->where('is_default', true)
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->get()
            ->each(function (Locale $other): void {
                $other->is_default = false;
                $other->save();
            });
    }
}; ?>

<section class="w-full max-w-4xl">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Languages') }}</flux:heading>
            <flux:subheading>{{ __('The languages the public website can be published in. Each language has its own text and publication status.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="create">{{ __('Add language') }}</flux:button>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="mt-6 space-y-4 rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-600 dark:bg-zinc-800">
            <flux:heading level="2">{{ $editingId ? __('Edit language') : __('Add a language') }}</flux:heading>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="code" :label="__('Code (2 or 3 lowercase letters, e.g. fr)')" :disabled="$editingId !== null" />
                <flux:input wire:model="sortOrder" type="number" :label="__('Order in the language switcher')" />
                <flux:input wire:model="name" :label="__('Name in English')" />
                <flux:input wire:model="nativeName" :label="__('Name in the language itself')" />
            </div>

            <flux:select wire:model="direction" :label="__('Text direction')">
                <flux:select.option value="ltr">{{ __('Left to right') }}</flux:select.option>
                <flux:select.option value="rtl">{{ __('Right to left') }}</flux:select.option>
            </flux:select>

            <div class="flex flex-wrap gap-8">
                <flux:switch wire:model="isActive" :label="__('Language is on (visible to visitors)')" />
                <flux:switch wire:model="isDefault" :label="__('Default language')" />
            </div>

            <flux:text size="sm">
                {{ __('Keep a new language off until its pages are translated and published. Interface wording (buttons, labels) comes from the language files and appears in English until a file for the new code is added.') }}
            </flux:text>

            <div class="flex gap-3">
                <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
                <flux:button type="button" variant="ghost" wire:click="cancel">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @endif

    <div class="mt-6 overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3">{{ __('Language') }}</th>
                    <th class="px-4 py-3">{{ __('Code') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($this->languages as $language)
                    <tr wire:key="lang-{{ $language->id }}">
                        <td class="px-4 py-3">
                            <span class="font-semibold">{{ $language->native_name }}</span>
                            <span class="text-zinc-500">({{ $language->name }})</span>
                        </td>
                        <td class="px-4 py-3">{{ $language->code }} · {{ strtoupper($language->direction) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <flux:badge size="sm" :color="$language->is_active ? 'green' : 'zinc'">{{ $language->is_active ? __('On') : __('Off') }}</flux:badge>
                                @if ($language->is_default)
                                    <flux:badge size="sm" color="amber">{{ __('Default') }}</flux:badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <flux:button size="xs" wire:click="edit('{{ $language->id }}')">{{ __('Edit') }}</flux:button>
                            @unless ($language->is_default)
                                <flux:button size="xs" wire:click="makeDefault('{{ $language->id }}')">{{ __('Make default') }}</flux:button>
                                <flux:button size="xs" wire:click="toggleActive('{{ $language->id }}')">{{ $language->is_active ? __('Turn off') : __('Turn on') }}</flux:button>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
