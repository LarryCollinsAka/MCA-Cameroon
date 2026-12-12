<?php

use App\Services\Cms\SiteSettingsStore;
use App\Support\Locales;
use Flux\Flux;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Site settings')] class extends Component {
    use WithFileUploads;

    // Language-neutral values.
    public string $siteName = '';
    public string $phone = '';
    public string $email = '';
    public bool $fraudEnabled = false;
    public string $fraudUrl = '';
    public bool $timelineEnabled = false;
    public string $timelineUrl = '';

    // Wording per language, keyed by language code.
    /** @var array<string, string> */
    public array $tagline = [];
    /** @var array<string, string> */
    public array $description = [];
    /** @var array<string, string> */
    public array $address = [];
    /** @var array<string, string> */
    public array $fraudLabel = [];
    /** @var array<string, string> */
    public array $timelineLabel = [];

    // Pending uploads and the files currently in use.
    public $mcaLogo = null;
    public $mccLogo = null;
    public $emblem = null;
    public $headerBg = null;
    public ?string $mcaLogoPath = null;
    public ?string $mccLogoPath = null;
    public ?string $emblemPath = null;
    public ?string $headerBgPath = null;

    public function mount(SiteSettingsStore $store): void
    {
        Gate::authorize('cms.settings.manage');

        $this->siteName = (string) $store->plain('site.name', '');
        $this->fraudEnabled = (bool) $store->plain('fraud.enabled', false);
        $this->fraudUrl = (string) $store->plain('fraud.url', '');
        $this->timelineEnabled = (bool) $store->plain('timeline.enabled', false);
        $this->timelineUrl = (string) $store->plain('timeline.url', '');
        $this->mcaLogoPath = $store->plain('site.logo_path');
        $this->mccLogoPath = $store->plain('site.mcc_logo_path');
        $this->emblemPath = $store->plain('site.emblem_path');
        $this->headerBgPath = $store->plain('site.header_bg_path');

        $first = Locales::codes()[0] ?? 'en';
        $this->phone = (string) $store->translated('contact.phone', $first);
        $this->email = (string) $store->translated('contact.email', $first);

        foreach (Locales::codes() as $code) {
            $this->tagline[$code] = (string) $store->translated('site.tagline', $code);
            $this->description[$code] = (string) $store->translated('site.description', $code);
            $this->address[$code] = (string) $store->translated('contact.address', $code);
            $this->fraudLabel[$code] = (string) $store->translated('fraud.label', $code);
            $this->timelineLabel[$code] = (string) $store->translated('timeline.label', $code);
        }
    }

    public function save(SiteSettingsStore $store): void
    {
        // Livewire actions can be called directly, so check again here.
        Gate::authorize('cms.settings.manage');

        $this->validate([
            'siteName' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'fraudUrl' => ['nullable', 'url:http,https', 'max:2048'],
            'timelineUrl' => ['nullable', 'url:http,https', 'max:2048'],
            'tagline.*' => ['nullable', 'string', 'max:120'],
            'description.*' => ['nullable', 'string', 'max:320'],
            'address.*' => ['nullable', 'string', 'max:500'],
            'fraudLabel.*' => ['nullable', 'string', 'max:60'],
            'timelineLabel.*' => ['nullable', 'string', 'max:120'],
            // Images only; SVG is refused because it can carry scripts.
            'mcaLogo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'mccLogo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'emblem' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'headerBg' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $store->setPlain('site.name', trim($this->siteName));
        $store->setPlain('fraud.enabled', $this->fraudEnabled);
        $store->setPlain('fraud.url', $this->fraudUrl !== '' ? $this->fraudUrl : null);
        $store->setPlain('timeline.enabled', $this->timelineEnabled);
        $store->setPlain('timeline.url', $this->timelineUrl !== '' ? $this->timelineUrl : null);

        foreach (Locales::codes() as $code) {
            $store->setTranslated('site.tagline', $code, $this->tagline[$code] ?? null);
            $store->setTranslated('site.description', $code, $this->description[$code] ?? null);
            $store->setTranslated('contact.address', $code, $this->address[$code] ?? null);
            $store->setTranslated('fraud.label', $code, $this->fraudLabel[$code] ?? null);
            $store->setTranslated('timeline.label', $code, $this->timelineLabel[$code] ?? null);

            // Telephone and email are the same in every language.
            $store->setTranslated('contact.phone', $code, $this->phone !== '' ? $this->phone : null);
            $store->setTranslated('contact.email', $code, $this->email !== '' ? $this->email : null);
        }

        $this->replaceImage('mcaLogo', 'mcaLogoPath', 'site.logo_path', $store);
        $this->replaceImage('mccLogo', 'mccLogoPath', 'site.mcc_logo_path', $store);
        $this->replaceImage('emblem', 'emblemPath', 'site.emblem_path', $store);
        $this->replaceImage('headerBg', 'headerBgPath', 'site.header_bg_path', $store);

        Log::info('Site settings updated', ['user_id' => auth()->id()]);

        Flux::toast(variant: 'success', text: __('Settings saved.'));
    }

    public function removeImage(string $which, SiteSettingsStore $store): void
    {
        Gate::authorize('cms.settings.manage');

        $map = [
            'mcaLogo' => ['mcaLogoPath', 'site.logo_path'],
            'mccLogo' => ['mccLogoPath', 'site.mcc_logo_path'],
            'emblem' => ['emblemPath', 'site.emblem_path'],
            'headerBg' => ['headerBgPath', 'site.header_bg_path'],
        ];

        abort_unless(isset($map[$which]), 404);

        [$property, $key] = $map[$which];

        if ($this->{$property}) {
            Storage::disk('public')->delete($this->{$property});
        }

        $this->{$property} = null;
        $store->setPlain($key, null);
    }

    private function replaceImage(string $upload, string $property, string $key, SiteSettingsStore $store): void
    {
        if ($this->{$upload} === null) {
            return;
        }

        $path = $this->{$upload}->store('branding', 'public');

        if ($this->{$property}) {
            Storage::disk('public')->delete($this->{$property});
        }

        $this->{$property} = $path;
        $this->{$upload} = null;
        $store->setPlain($key, $path);
    }
}; ?>

<section class="w-full max-w-4xl">
    <flux:heading size="xl" level="1">{{ __('Site settings') }}</flux:heading>
    <flux:subheading>{{ __('Control the public website header, contact details and branding. Changes appear on the site immediately.') }}</flux:subheading>

    <form wire:submit="save" class="mt-8 space-y-10">

        {{-- General --}}
        <div class="space-y-4">
            <flux:heading level="2">{{ __('General') }}</flux:heading>

            <flux:input wire:model="siteName" :label="__('Site name')" required />

            @foreach (\App\Support\Locales::active() as $language)
                <div class="grid gap-4 md:grid-cols-2">
                    <flux:input wire:model="tagline.{{ $language['code'] }}" :label="__('Tagline').' ('.$language['native_name'].')'" />
                    <flux:input wire:model="description.{{ $language['code'] }}" :label="__('Site description').' ('.$language['native_name'].')'" />
                </div>
            @endforeach
        </div>

        {{-- Branding --}}
        <div class="space-y-4">
            <flux:heading level="2">{{ __('Branding') }}</flux:heading>
            <flux:text>{{ __('PNG, JPG or WebP, up to 2 MB. Use only official artwork you are authorised to publish.') }}</flux:text>

            @foreach ([
                ['mcaLogo', 'mcaLogoPath', __('MCA Cameroon logo (left of the logo band)')],
                ['mccLogo', 'mccLogoPath', __('MCC logo (centre of the logo band)')],
                ['emblem', 'emblemPath', __('Republic of Cameroon coat of arms (right of the logo band)')],
                ['headerBg', 'headerBgPath', __('Logo band background artwork (replaces the bundled pattern)')],
            ] as [$upload, $path, $label])
                <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    <flux:input type="file" wire:model="{{ $upload }}" :label="$label" accept="image/png,image/jpeg,image/webp" />

                    <div class="mt-3 flex items-center gap-4">
                        @if ($this->{$upload})
                            <img src="{{ $this->{$upload}->temporaryUrl() }}" alt="" class="h-14 w-auto rounded border border-zinc-200">
                        @elseif ($this->{$path})
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($this->{$path}) }}" alt="" class="h-14 w-auto rounded border border-zinc-200">
                            <flux:button type="button" size="sm" variant="ghost" wire:click="removeImage('{{ $upload }}')">{{ __('Remove') }}</flux:button>
                        @else
                            <flux:text size="sm">{{ __('No image set.') }}</flux:text>
                        @endif
                    </div>

                    @error($upload) <flux:text class="mt-2 !text-red-600">{{ $message }}</flux:text> @enderror
                </div>
            @endforeach
        </div>

        {{-- Contact --}}
        <div class="space-y-4">
            <flux:heading level="2">{{ __('Top bar contact details') }}</flux:heading>

            <div class="grid gap-4 md:grid-cols-2">
                <flux:input wire:model="phone" :label="__('Telephone')" />
                <flux:input wire:model="email" type="email" :label="__('Email')" />
            </div>

            @foreach (\App\Support\Locales::active() as $language)
                <flux:textarea wire:model="address.{{ $language['code'] }}" rows="2" :label="__('Address').' ('.$language['native_name'].')'" />
            @endforeach
        </div>

        {{-- Fraud reporting --}}
        <div class="space-y-4">
            <flux:heading level="2">{{ __('Report fraud button') }}</flux:heading>
            <flux:text>{{ __('Shown in the top bar only when it is switched on and has a label and a link.') }}</flux:text>

            <flux:switch wire:model="fraudEnabled" :label="__('Show the button')" />
            <flux:input wire:model="fraudUrl" type="url" :label="__('Link (https://...)')" />

            <div class="grid gap-4 md:grid-cols-2">
                @foreach (\App\Support\Locales::active() as $language)
                    <flux:input wire:model="fraudLabel.{{ $language['code'] }}" :label="__('Button label').' ('.$language['native_name'].')'" />
                @endforeach
            </div>
        </div>

        {{-- Timeline slot --}}
        <div class="space-y-4">
            <flux:heading level="2">{{ __('Compact timeline slot') }}</flux:heading>
            <flux:text>{{ __('Reserved in the top bar. Switch it on when there is a timeline to point to.') }}</flux:text>

            <flux:switch wire:model="timelineEnabled" :label="__('Show the slot')" />
            <flux:input wire:model="timelineUrl" type="url" :label="__('Link (https://...)')" />

            <div class="grid gap-4 md:grid-cols-2">
                @foreach (\App\Support\Locales::active() as $language)
                    <flux:input wire:model="timelineLabel.{{ $language['code'] }}" :label="__('Label').' ('.$language['native_name'].')'" />
                @endforeach
            </div>
        </div>

        <div class="flex items-center gap-4">
            <flux:button variant="primary" type="submit" data-test="save-site-settings">{{ __('Save settings') }}</flux:button>
        </div>
    </form>
</section>
