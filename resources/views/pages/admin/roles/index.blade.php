<?php

use App\Cms\PermissionCatalog;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\CmsPermissionSeeder;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\PermissionRegistrar;

new #[Title('Roles')] class extends Component {
    public bool $showForm = false;
    public ?string $editingId = null;
    public string $name = '';

    /** @var list<string> */
    public array $permissionNames = [];

    public function mount(): void
    {
        Gate::authorize('cms.roles.manage');
    }

    #[Computed]
    public function roles()
    {
        return Role::query()->with('permissions')->withCount('users')->orderBy('name')->get();
    }

    /** @return array<string, list<array{name: string, label: string}>> permissions grouped for display */
    #[Computed]
    public function groupedPermissions(): array
    {
        $groups = [];

        foreach (Permission::query()->orderBy('name')->pluck('name') as $name) {
            $groups[PermissionCatalog::group($name)][] = ['name' => $name, 'label' => PermissionCatalog::label($name)];
        }

        ksort($groups);

        return $groups;
    }

    /** @return list<string> */
    private function heldPermissions(): array
    {
        return auth()->user()->getAllPermissions()->pluck('name')->all();
    }

    public function create(): void
    {
        Gate::authorize('cms.roles.manage');

        $this->reset(['editingId', 'name', 'permissionNames']);
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function edit(string $id): void
    {
        Gate::authorize('cms.roles.manage');

        $role = Role::query()->with('permissions')->findOrFail($id);

        if ($role->name === CmsPermissionSeeder::SUPER_ADMIN_ROLE) {
            Flux::toast(variant: 'danger', text: __('The Super Administrator role is fixed and cannot be edited.'));

            return;
        }

        $this->editingId = $role->id;
        $this->name = $role->name;
        $this->permissionNames = $role->permissions->pluck('name')->all();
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
        Gate::authorize('cms.roles.manage');

        $this->validate([
            'name' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:64', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($this->editingId)],
            'permissionNames' => ['array'],
            'permissionNames.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = $this->editingId ? Role::query()->with('permissions')->findOrFail($this->editingId) : null;

        if ($role?->name === CmsPermissionSeeder::SUPER_ADMIN_ROLE || $this->name === CmsPermissionSeeder::SUPER_ADMIN_ROLE && $role === null) {
            $this->addError('name', __('This name is reserved.'));

            return;
        }

        // You can only grant permissions you hold yourself; permissions you lack stay as they are.
        $held = $this->heldPermissions();
        $requested = array_values(array_unique($this->permissionNames));
        $current = $role?->permissions->pluck('name')->all() ?? [];

        $kept = array_values(array_diff($current, $held));
        $final = array_values(array_unique(array_merge($kept, array_intersect($requested, $held))));

        if (array_diff($requested, $held, $current) !== []) {
            $this->addError('permissionNames', __('You can only grant permissions that you hold yourself.'));

            return;
        }

        DB::transaction(function () use ($role, $final): void {
            $role ??= new Role(['guard_name' => 'web']);
            $role->name = $this->name;
            $role->save();
            $role->syncPermissions($final);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->cancel();
        Flux::toast(variant: 'success', text: __('Role saved.'));
    }

    public function delete(string $id): void
    {
        Gate::authorize('cms.roles.manage');

        $role = Role::query()->withCount('users')->findOrFail($id);

        if ($role->name === CmsPermissionSeeder::SUPER_ADMIN_ROLE) {
            Flux::toast(variant: 'danger', text: __('The Super Administrator role cannot be deleted.'));

            return;
        }

        if ($role->users_count > 0) {
            Flux::toast(variant: 'danger', text: __('This role is still given to users. Remove it from them first.'));

            return;
        }

        $role->delete();

        Flux::toast(variant: 'success', text: __('Role deleted.'));
    }
}; ?>

<section class="w-full max-w-5xl">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Roles and permissions') }}</flux:heading>
            <flux:subheading>{{ __('A role is a named set of permissions. Permissions are never granted by job title or appointment: only by giving a role to a person.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" wire:click="create">{{ __('New role') }}</flux:button>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="mt-6 space-y-5 rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-600 dark:bg-zinc-800">
            <flux:heading level="2">{{ $editingId ? __('Edit role') : __('New role') }}</flux:heading>

            <div class="max-w-sm">
                <flux:input wire:model="name" :label="__('Role name (lowercase, with dashes)')" placeholder="content-editor" />
            </div>

            @php $held = auth()->user()->getAllPermissions()->pluck('name')->all(); @endphp

            <flux:checkbox.group wire:model="permissionNames" class="space-y-5">
                @foreach ($this->groupedPermissions as $group => $permissions)
                    <div>
                        <flux:heading size="sm" class="mb-2">{{ __($group) }}</flux:heading>
                        <div class="space-y-2">
                            @foreach ($permissions as $permission)
                                <flux:checkbox value="{{ $permission['name'] }}" label="{{ __($permission['label']) }}" :disabled="! in_array($permission['name'], $held, true)" />
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </flux:checkbox.group>

            @error('name') <flux:text class="!text-red-600">{{ $message }}</flux:text> @enderror
            @error('permissionNames') <flux:text class="!text-red-600">{{ $message }}</flux:text> @enderror

            <flux:text size="sm">{{ __('Permissions you do not hold yourself are greyed out: you cannot hand them out.') }}</flux:text>

            <div class="flex gap-3">
                <flux:button type="submit" variant="primary">{{ __('Save role') }}</flux:button>
                <flux:button type="button" variant="ghost" wire:click="cancel">{{ __('Cancel') }}</flux:button>
            </div>
        </form>
    @endif

    <div class="mt-6 overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-xs uppercase text-zinc-500 dark:bg-zinc-800">
                <tr>
                    <th class="px-4 py-3">{{ __('Role') }}</th>
                    <th class="px-4 py-3">{{ __('Permissions') }}</th>
                    <th class="px-4 py-3">{{ __('Users') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($this->roles as $role)
                    <tr wire:key="role-{{ $role->id }}">
                        <td class="px-4 py-3 font-semibold">{{ $role->name }}</td>
                        <td class="px-4 py-3">
                            <ul class="list-inside list-disc text-xs text-zinc-600">
                                @foreach ($role->permissions->sortBy('name') as $permission)
                                    <li>{{ __(\App\Cms\PermissionCatalog::label($permission->name)) }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="px-4 py-3">{{ $role->users_count }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($role->name === \Database\Seeders\CmsPermissionSeeder::SUPER_ADMIN_ROLE)
                                <flux:badge size="sm">{{ __('Fixed') }}</flux:badge>
                            @else
                                <flux:button size="xs" wire:click="edit('{{ $role->id }}')">{{ __('Edit') }}</flux:button>
                                <flux:button size="xs" variant="danger" wire:click="delete('{{ $role->id }}')" wire:confirm="{{ __('Delete this role?') }}">{{ __('Delete') }}</flux:button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
