<?php

use App\Models\User;
use App\Services\Identity\AccountLifecycle;
use App\Services\Identity\RoleAssignment;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Manage user')] class extends Component {
    public ?string $userId = null;
    public string $name = '';
    public string $email = '';

    /** @var list<string> */
    public array $roleNames = [];

    public string $newStatus = '';
    public string $statusReason = '';

    public function mount(?string $userId = null): void
    {
        Gate::authorize('cms.users.manage');

        if ($userId !== null) {
            $user = User::query()->with('roles')->findOrFail($userId);

            abort_unless(app(RoleAssignment::class)->canManage(auth()->user(), $user), 403);

            $this->fillFrom($user);
        }
    }

    private function fillFrom(User $user): void
    {
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->roleNames = $user->roles()->pluck('name')->all();
        $this->newStatus = '';
        $this->statusReason = '';
    }

    // ------------------------------------------------------------------
    // Template data
    // ------------------------------------------------------------------

    #[Computed]
    public function account(): ?User
    {
        return $this->userId ? User::query()->find($this->userId) : null;
    }

    #[Computed]
    public function isSelf(): bool
    {
        return $this->userId !== null && $this->userId === auth()->id();
    }

    /** @return \Illuminate\Support\Collection<int, \App\Models\Role> */
    #[Computed]
    public function assignableRoles()
    {
        return app(RoleAssignment::class)->assignableRoles(auth()->user());
    }

    /** @return list<string> roles on the account that this administrator cannot hand out (shown, not changeable) */
    #[Computed]
    public function lockedRoles(): array
    {
        $assignable = $this->assignableRoles->pluck('name')->all();

        return array_values(array_diff($this->account?->roles()->pluck('name')->all() ?? [], $assignable));
    }

    /** @return list<string> */
    #[Computed]
    public function statusChoices(): array
    {
        $from = (string) $this->account?->status;

        return AccountLifecycle::TRANSITIONS[$from] ?? [];
    }

    #[Computed]
    public function history()
    {
        if ($this->userId === null) {
            return collect();
        }

        return DB::table('user_account_status_history as h')
            ->leftJoin('users as a', 'a.id', '=', 'h.changed_by_user_id')
            ->where('h.user_id', $this->userId)
            ->orderByDesc('h.created_at')
            ->limit(30)
            ->get(['h.from_status', 'h.to_status', 'h.reason', 'h.change_source', 'h.created_at', 'a.name as actor_name']);
    }

    // ------------------------------------------------------------------
    // Actions
    // ------------------------------------------------------------------

    public function save(AccountLifecycle $lifecycle, RoleAssignment $assignment): void
    {
        Gate::authorize('cms.users.manage');

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->userId)],
            'roleNames' => ['array'],
            'roleNames.*' => ['string', 'exists:roles,name'],
        ]);

        $actor = auth()->user();

        try {
            if ($this->userId === null) {
                $user = $lifecycle->provision(trim($this->name), strtolower(trim($this->email)), $actor);

                if ($this->roleNames !== []) {
                    $assignment->sync($actor, $user, $this->roleNames);
                }

                Password::sendResetLink(['email' => $user->email]);

                Flux::toast(variant: 'success', text: __('Invitation sent.'));
                $this->redirectRoute('admin.users.edit', ['userId' => $user->id], navigate: true);

                return;
            }

            $user = User::query()->findOrFail($this->userId);

            abort_unless($assignment->canManage($actor, $user), 403);

            $emailChanged = strtolower(trim($this->email)) !== strtolower($user->email);

            $user->forceFill(['name' => trim($this->name), 'email' => strtolower(trim($this->email))]);

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();

            if (! $this->isSelf) {
                $assignment->sync($actor, $user, $this->roleNames);
            }
        } catch (InvalidArgumentException $e) {
            $this->addError('roleNames', $e->getMessage());

            return;
        }

        $this->fillFrom($user->refresh());
        Flux::toast(variant: 'success', text: __('Saved.'));
    }

    public function changeStatus(AccountLifecycle $lifecycle, RoleAssignment $assignment): void
    {
        Gate::authorize('cms.users.manage');

        $user = User::query()->findOrFail($this->userId);
        $actor = auth()->user();

        abort_unless($assignment->canManage($actor, $user), 403);

        $this->validate([
            'newStatus' => ['required', Rule::in(AccountLifecycle::STATUSES)],
            'statusReason' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($this->isSelf) {
            $this->addError('newStatus', __('You cannot change the status of your own account.'));

            return;
        }

        try {
            $lifecycle->transition($user, $this->newStatus, $this->statusReason, $actor);
        } catch (InvalidArgumentException $e) {
            $this->addError('newStatus', $e->getMessage());

            return;
        }

        unset($this->account, $this->history, $this->statusChoices);
        $this->newStatus = '';
        $this->statusReason = '';

        Flux::toast(variant: 'success', text: __('Status updated.'));
    }

    public function resendActivation(RoleAssignment $assignment): void
    {
        Gate::authorize('cms.users.manage');

        $user = User::query()->findOrFail($this->userId);

        abort_unless($assignment->canManage(auth()->user(), $user), 403);

        if ($user->status !== 'pending_activation') {
            return;
        }

        Password::sendResetLink(['email' => $user->email]);

        Flux::toast(variant: 'success', text: __('Activation link sent.'));
    }
}; ?>

<section class="w-full max-w-4xl">
    @php
        $statusLabels = ['active' => __('Active'), 'pending_activation' => __('Waiting for activation'), 'suspended' => __('Suspended'), 'deactivated' => __('Deactivated')];
    @endphp

    <flux:button size="sm" variant="ghost" icon="arrow-left" :href="route('admin.users.index')" wire:navigate>{{ __('All users') }}</flux:button>
    <flux:heading size="xl" level="1" class="mt-2">{{ $userId ? $name : __('Invite a user') }}</flux:heading>

    @unless ($userId)
        <flux:subheading>{{ __('The person receives an email link to set a password. Until then the account stays inactive.') }}</flux:subheading>
    @endunless

    <form wire:submit="save" class="mt-6 space-y-6">
        <div class="grid gap-4 md:grid-cols-2">
            <flux:input wire:model="name" :label="__('Full name')" required />
            <flux:input wire:model="email" type="email" :label="__('Email address')" required />
        </div>

        <div>
            <flux:label>{{ __('Roles') }}</flux:label>

            @if ($this->isSelf)
                <flux:text size="sm" class="mt-1">{{ __('You cannot change your own roles.') }}</flux:text>
            @endif

            <div class="mt-2 space-y-1 rounded border border-zinc-200 p-3 dark:border-zinc-700">
                <flux:checkbox.group wire:model="roleNames">
                    @foreach ($this->assignableRoles as $role)
                        <flux:checkbox value="{{ $role->name }}" label="{{ $role->name }}" :disabled="$this->isSelf" />
                    @endforeach
                </flux:checkbox.group>

                @foreach ($this->lockedRoles as $locked)
                    <flux:text size="sm">{{ $locked }} — {{ __('assigned by someone with higher access; you cannot change it') }}</flux:text>
                @endforeach
            </div>

            @error('roleNames') <flux:text class="mt-2 !text-red-600">{{ $message }}</flux:text> @enderror
            <flux:text size="sm" class="mt-2">{{ __('You can only give roles whose permissions you hold yourself. Roles are defined under Roles.') }}</flux:text>
        </div>

        <div class="flex flex-wrap gap-3">
            <flux:button type="submit" variant="primary">{{ $userId ? __('Save') : __('Send invitation') }}</flux:button>

            @if ($userId && $this->account?->status === 'pending_activation')
                <flux:button type="button" wire:click="resendActivation">{{ __('Resend activation link') }}</flux:button>
            @endif
        </div>
    </form>

    @if ($userId && $this->account)
        {{-- Status --}}
        <div class="mt-10 space-y-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
            <flux:heading level="2">{{ __('Account status') }}</flux:heading>
            <flux:text>{{ __('Current status') }}: <strong>{{ $statusLabels[$this->account->status] ?? $this->account->status }}</strong></flux:text>

            @if ($this->isSelf)
                <flux:text size="sm">{{ __('You cannot change the status of your own account.') }}</flux:text>
            @elseif ($this->statusChoices !== [])
                <form wire:submit="changeStatus" class="space-y-4">
                    <flux:select wire:model="newStatus" :label="__('Change to')">
                        <flux:select.option value="">{{ __('Choose') }}</flux:select.option>
                        @foreach ($this->statusChoices as $choice)
                            <flux:select.option value="{{ $choice }}">{{ $statusLabels[$choice] ?? $choice }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:textarea wire:model="statusReason" rows="2" :label="__('Reason (required to suspend or deactivate)')" />

                    @error('newStatus') <flux:text class="!text-red-600">{{ $message }}</flux:text> @enderror

                    <flux:button type="submit">{{ __('Update status') }}</flux:button>
                </form>
            @endif

            <flux:heading size="sm" class="pt-2">{{ __('History') }}</flux:heading>
            <ul class="space-y-2 text-sm">
                @foreach ($this->history as $entry)
                    <li class="rounded border border-zinc-200 p-2 dark:border-zinc-700">
                        <span class="font-semibold">{{ $entry->from_status ? ($statusLabels[$entry->from_status] ?? $entry->from_status).' → ' : '' }}{{ $statusLabels[$entry->to_status] ?? $entry->to_status }}</span>
                        <span class="text-zinc-500"> · {{ \Illuminate\Support\Carbon::parse($entry->created_at)->format('Y-m-d H:i') }} · {{ $entry->actor_name ?? __('System') }}</span>
                        @if ($entry->reason)
                            <p class="text-zinc-600">{{ $entry->reason }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
