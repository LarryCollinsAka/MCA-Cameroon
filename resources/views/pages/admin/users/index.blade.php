<?php

use App\Models\Role;
use App\Models\User;
use App\Services\Identity\AccountLifecycle;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Users')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public string $role = '';

    public function mount(): void
    {
        Gate::authorize('cms.users.manage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedRole(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function users()
    {
        return User::query()
            ->with('roles')
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->role !== '', fn ($q) => $q->role($this->role))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.mb_strtolower(trim($this->search)).'%';
                $q->where(fn ($q) => $q->whereRaw('lower(name) like ?', [$term])->orWhereRaw('lower(email) like ?', [$term]));
            })
            ->orderBy('name')
            ->paginate(20);
    }

    #[Computed]
    public function roles()
    {
        return Role::query()->orderBy('name')->pluck('name');
    }
}; ?>

<section class="w-full max-w-6xl">
    @php
        $statusColors = ['active' => 'green', 'pending_activation' => 'amber', 'suspended' => 'red', 'deactivated' => 'zinc'];
        $statusLabels = ['active' => __('Active'), 'pending_activation' => __('Waiting for activation'), 'suspended' => __('Suspended'), 'deactivated' => __('Deactivated')];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Users') }}</flux:heading>
            <flux:subheading>{{ __('Accounts are created by invitation. People set their own password through an activation link.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('admin.users.create')" wire:navigate>{{ __('Invite user') }}</flux:button>
    </div>

    <div class="mt-6 flex flex-wrap items-end gap-4">
        <div class="w-64">
            <flux:input wire:model.live.debounce.400ms="search" :label="__('Search')" placeholder="{{ __('Name or email') }}" />
        </div>

        <div class="w-56">
            <flux:select wire:model.live="status" :label="__('Status')">
                <flux:select.option value="">{{ __('All') }}</flux:select.option>
                @foreach ($statusLabels as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <div class="w-56">
            <flux:select wire:model.live="role" :label="__('Role')">
                <flux:select.option value="">{{ __('All') }}</flux:select.option>
                @foreach ($this->roles as $name)
                    <flux:select.option value="{{ $name }}">{{ $name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3">{{ __('Name') }}</th>
                    <th class="px-4 py-3">{{ __('Roles') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-3">
                            <p class="font-semibold">{{ $user->name }}</p>
                            <p class="text-xs text-zinc-500">{{ $user->email }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @forelse ($user->roles as $role)
                                    <flux:badge size="sm">{{ $role->name }}</flux:badge>
                                @empty
                                    <span class="text-zinc-400">—</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <flux:badge size="sm" :color="$statusColors[$user->status] ?? 'zinc'">{{ $statusLabels[$user->status] ?? $user->status }}</flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <flux:button size="xs" :href="route('admin.users.edit', ['userId' => $user->id])" wire:navigate>{{ __('Manage') }}</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-zinc-500">{{ __('No users found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $this->users->links() }}</div>
</section>
