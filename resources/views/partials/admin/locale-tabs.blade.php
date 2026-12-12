{{-- Language tabs for the editors. Needs $activeLocale and $trans (locale => ['status' => ...]). --}}
<div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="{{ __('Language') }}">
    @foreach (\App\Support\Locales::active() as $language)
        <flux:button
            type="button"
            size="sm"
            role="tab"
            :aria-selected="$activeLocale === $language['code'] ? 'true' : 'false'"
            :variant="$activeLocale === $language['code'] ? 'primary' : 'ghost'"
            wire:click="setLocale('{{ $language['code'] }}')"
        >
            {{ $language['native_name'] }}
        </flux:button>
    @endforeach
</div>
