{{--
    One page-builder field, driven by the schema in App\Cms\BlockTypes.

    Variables:
      $field   field definition
      $prefix  Livewire property path of the container, e.g. "blocks.0.content.fr"
      $media   array of media options per kind: kind => [id => label]
      $ctx     ['block' => index, 'field' => key] for repeater buttons (optional)
--}}
@php
    $path = $prefix.'.'.$field['key'];
    $label = __($field['label']);
@endphp

@switch($field['type'])
    @case('text')
        <flux:input wire:model="{{ $path }}" :label="$label" />
        @break

    @case('url')
        <flux:input wire:model="{{ $path }}" :label="$label" placeholder="https://… {{ __('or') }} /en/about" />
        @break

    @case('number')
        <flux:input type="number" wire:model="{{ $path }}" :label="$label" min="{{ $field['min'] ?? 1 }}" max="{{ $field['max'] ?? 100 }}" />
        @break

    @case('textarea')
        <flux:textarea wire:model="{{ $path }}" :label="$label" rows="3" />
        @break

    @case('markdown')
        <flux:textarea wire:model="{{ $path }}" :label="$label" rows="8" />
        @break

    @case('boolean')
        <flux:checkbox wire:model="{{ $path }}" :label="$label" />
        @break

    @case('media')
        @php
            $options = [];
            foreach ($field['kinds'] ?? [] as $kind) {
                $options = $options + ($media[$kind] ?? []);
            }
        @endphp
        <flux:select wire:model="{{ $path }}" :label="$label">
            <flux:select.option value="">{{ __('None') }}</flux:select.option>
            @foreach ($options as $id => $name)
                <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
            @endforeach
        </flux:select>
        @break

    @case('media_list')
        @php
            $options = [];
            foreach ($field['kinds'] ?? [] as $kind) {
                $options = $options + ($media[$kind] ?? []);
            }
        @endphp
        <div>
            <flux:label>{{ $label }}</flux:label>
            @if ($options === [])
                <flux:text size="sm" class="mt-1">{{ __('Upload files in the Media library first.') }}</flux:text>
            @else
                <div class="mt-2 max-h-56 space-y-1 overflow-y-auto rounded border border-zinc-200 p-3 dark:border-zinc-700">
                    <flux:checkbox.group wire:model="{{ $path }}">
                        @foreach ($options as $id => $name)
                            <flux:checkbox value="{{ $id }}" label="{{ $name }}" />
                        @endforeach
                    </flux:checkbox.group>
                </div>
            @endif
        </div>
        @break

    @case('repeater')
        <div class="space-y-3">
            <flux:label>{{ $label }}</flux:label>

            @foreach (data_get($this, $path, []) as $row => $values)
                <div class="space-y-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700" wire:key="{{ $path }}-{{ $row }}">
                    @foreach ($field['fields'] as $sub)
                        @include('partials.admin.field', ['field' => $sub, 'prefix' => $path.'.'.$row, 'media' => $media, 'ctx' => $ctx ?? []])
                    @endforeach

                    <flux:button size="xs" type="button" variant="ghost" wire:click="removeRow({{ $ctx['block'] }}, '{{ $field['key'] }}', {{ $row }})">{{ __('Remove') }}</flux:button>
                </div>
            @endforeach

            <flux:button size="sm" type="button" icon="plus" wire:click="addRow({{ $ctx['block'] }}, '{{ $field['key'] }}')">{{ __('Add') }}</flux:button>
        </div>
        @break
@endswitch
