<?php

namespace Database\Seeders;

use App\Models\Cms\ContentBlock;
use App\Models\Cms\ContentBlockTranslation;
use App\Models\Cms\HeroSlide;
use App\Models\Cms\HeroSlideTranslation;
use App\Models\Cms\MediaAsset;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\MenuItemTranslation;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\SiteSetting;
use App\Models\Cms\SiteSettingTranslation;
use App\Models\Locale;
use Illuminate\Database\Seeder;

/**
 * Creates the languages, navigation, page structure and PLACEHOLDER content
 * the public website needs to render.
 *
 * Safe to run more than once: existing records are never overwritten, so
 * content edited in the CMS is preserved.
 *
 * Nothing here is an institutional fact. Every text in square brackets is a
 * placeholder to be replaced and approved by the institution. The hero
 * statement is the proposed wording that still requires approval.
 *
 * The initial hero slide is created from the original bilingual hero block
 * translations. Those original translations are preserved for traceability.
 *
 * Status: see config/cms.php (published locally, draft elsewhere).
 */
class CmsFoundationSeeder extends Seeder
{
    private string $status;

    public function run(): void
    {
        $this->status = config('cms.seed_status')
            ?? (app()->environment(['local', 'testing']) ? 'published' : 'draft');

        $this->languages();

        $pages = $this->pages();

        $this->homeBlocks($pages['home']);
        $this->menus($pages);
        $this->settings();
    }

    private function languages(): void
    {
        Locale::firstOrCreate(['code' => 'en'], [
            'name' => 'English',
            'native_name' => 'English',
            'direction' => 'ltr',
            'is_active' => true,
            'is_default' => true,
            'sort_order' => 1,
        ]);

        Locale::firstOrCreate(['code' => 'fr'], [
            'name' => 'French',
            'native_name' => 'Français',
            'direction' => 'ltr',
            'is_active' => true,
            'is_default' => false,
            'sort_order' => 2,
        ]);
    }

    /** @return array<string, Page> */
    private function pages(): array
    {
        $placeholder = [
            'en' => '[Content to be supplied and validated by the institution.]',
            'fr' => '[Contenu à fournir et à valider par l’institution.]',
        ];

        // key => [template, parent key, en slug, fr slug, en title, fr title]
        $definitions = [
            'home' => ['home', null, 'home', 'home', 'Home', 'Accueil'],
            'about' => ['standard', null, 'about', 'a-propos', 'About MCA Cameroon', 'À propos du MCA Cameroun'],
            'mandate' => ['standard', 'about', 'about/mandate', 'a-propos/mandat', 'Mandate and mission', 'Mandat et missions'],
            'governance' => ['standard', 'about', 'about/governance', 'a-propos/gouvernance', 'Governance framework', 'Cadre de gouvernance'],
            'programme' => ['standard', null, 'programme', 'programme', 'The MCA Programme', 'Le programme MCA'],
            'monitoring' => ['standard', null, 'monitoring-evaluation', 'suivi-evaluation', 'Monitoring & Evaluation', 'Suivi-évaluation'],
            'activities' => ['standard', null, 'activities', 'activites', 'Our Activities', 'Nos activités'],
            'resources' => ['standard', null, 'resources', 'ressources', 'Resources & Publications', 'Ressources et publications'],
            'contact' => ['standard', null, 'contact', 'contact', 'Contact', 'Contact'],
            'legal' => ['standard', null, 'legal-notice', 'mentions-legales', 'Legal notice', 'Mentions légales'],
            'privacy' => ['standard', null, 'privacy', 'confidentialite', 'Privacy', 'Confidentialité'],
            'accessibility' => ['standard', null, 'accessibility', 'accessibilite', 'Accessibility', 'Accessibilité'],
        ];

        $pages = [];

        foreach ($definitions as $key => [$template, $parent, $slugEn, $slugFr, $titleEn, $titleFr]) {
            $pages[$key] = Page::firstOrCreate(['key' => $key], [
                'template' => $template,
                'parent_id' => $parent ? $pages[$parent]->id : null,
            ]);

            foreach (
                [
                    'en' => [$slugEn, $titleEn],
                    'fr' => [$slugFr, $titleFr],
                ] as $locale => [$slug, $title]
            ) {
                PageTranslation::firstOrCreate(
                    [
                        'page_id' => $pages[$key]->id,
                        'locale' => $locale,
                    ],
                    [
                        'status' => $this->status,
                        'slug' => $slug,
                        'title' => $title,
                        'body' => $key === 'home' ? null : $placeholder[$locale],
                        'published_at' => $this->status === 'published' ? now() : null,
                    ],
                );
            }
        }

        return $pages;
    }

    private function homeBlocks(Page $home): void
    {
        $blocks = [
            ['home-hero', 'hero', ['image_path' => null], [
                'en' => [
                    'kicker' => 'Millennium Challenge Account · Cameroon',
                    'title' => 'Strengthening institutions. Advancing development priorities.',
                    'intro' => '[Proposed copy, subject to institutional approval]',
                    'primary_label' => 'Our mandate',
                    'primary_url' => '/en/about/mandate',
                    'secondary_label' => 'The MCA Programme',
                    'secondary_url' => '/en/programme',
                    'image_placeholder' => '[Photograph of Cameroon, to be supplied]',
                ],
                'fr' => [
                    'kicker' => 'Millennium Challenge Account · Cameroun',
                    'title' => 'Renforcer les institutions. Faire progresser les priorités de développement.',
                    'intro' => '[Texte proposé, sous réserve de validation institutionnelle]',
                    'primary_label' => 'Notre mandat',
                    'primary_url' => '/fr/a-propos/mandat',
                    'secondary_label' => 'Le programme MCA',
                    'secondary_url' => '/fr/programme',
                    'image_placeholder' => '[Photographie du Cameroun, à fournir]',
                ],
            ]],
            ['home-indicators', 'indicators', [], [
                'en' => [
                    'title' => 'Key indicators',
                    'items' => array_fill(0, 4, [
                        'label' => '[Indicator]',
                        'value' => '[00]',
                        'source' => 'Source: [official source]',
                        'is_placeholder' => true,
                    ]),
                ],
                'fr' => [
                    'title' => 'Indicateurs clés',
                    'items' => array_fill(0, 4, [
                        'label' => '[Indicateur]',
                        'value' => '[00]',
                        'source' => 'Source : [source officielle]',
                        'is_placeholder' => true,
                    ]),
                ],
            ]],
            ['home-about', 'about', [], [
                'en' => [
                    'kicker' => 'About',
                    'title' => 'What is MCA Cameroon?',
                    'body' => '[Summary of the institutional mandate and role, to be validated by the appropriate authorities.]',
                    'link_label' => 'Read the mandate',
                    'link_url' => '/en/about/mandate',
                    'items' => [
                        [
                            'title' => 'Eligibility dossier',
                            'description' => '[Short description to be validated]',
                        ],
                        [
                            'title' => 'Indicator monitoring',
                            'description' => '[Short description to be validated]',
                        ],
                        [
                            'title' => 'Stakeholder coordination',
                            'description' => '[Short description to be validated]',
                        ],
                    ],
                ],
                'fr' => [
                    'kicker' => 'À propos',
                    'title' => 'Qu’est-ce que le MCA Cameroun ?',
                    'body' => '[Résumé du mandat et du rôle institutionnel, à valider par les autorités compétentes.]',
                    'link_label' => 'Lire le mandat',
                    'link_url' => '/fr/a-propos/mandat',
                    'items' => [
                        [
                            'title' => 'Dossier d’éligibilité',
                            'description' => '[Brève description à valider]',
                        ],
                        [
                            'title' => 'Suivi des indicateurs',
                            'description' => '[Brève description à valider]',
                        ],
                        [
                            'title' => 'Coordination des parties prenantes',
                            'description' => '[Brève description à valider]',
                        ],
                    ],
                ],
            ]],
            ['home-news', 'news_panel', ['limit' => 3], [
                'en' => [
                    'title' => 'News & Activities',
                    'view_all_label' => 'All news and media',
                ],
                'fr' => [
                    'title' => 'Actualités et activités',
                    'view_all_label' => 'Toutes les actualités',
                ],
            ]],
        ];

        foreach ($blocks as $order => [$key, $type, $settings, $translations]) {
            $block = ContentBlock::firstOrCreate(
                ['key' => $key],
                [
                    'type' => $type,
                    'settings' => $settings,
                ],
            );

            foreach ($translations as $locale => $content) {
                ContentBlockTranslation::firstOrCreate(
                    [
                        'content_block_id' => $block->id,
                        'locale' => $locale,
                    ],
                    [
                        'status' => $this->status,
                        'content' => $content,
                        'published_at' => $this->status === 'published' ? now() : null,
                    ],
                );
            }

            // Backfill the original hero content into its first slide.
            // Existing slides and their editorial changes are never overwritten.
            if ($key === 'home-hero') {
                $this->syncInitialHeroSlide($block);
            }

            if (! $home->blocks()->where('content_blocks.id', $block->id)->exists()) {
                $home->blocks()->attach($block->id, ['sort_order' => $order]);
            }
        }
    }

    /**
     * Create the initial hero slide from the original bilingual hero block.
     *
     * This is an idempotent backfill:
     * - Existing slides are never overwritten.
     * - Existing parent translations are never deleted or modified.
     * - English and French content retain their original workflow metadata.
     * - A legacy image is retained only if it references a valid image asset.
     */
    private function syncInitialHeroSlide(ContentBlock $block): void
    {
        if ($block->heroSlides()->exists()) {
            return;
        }

        // Retain an existing image selection when it points to a valid image.
        $legacyMediaId = data_get($block->settings, 'image_media_id');

        $mediaId = null;

        if ($legacyMediaId) {
            $validMedia = MediaAsset::query()
                ->whereKey($legacyMediaId)
                ->where('kind', 'image')
                ->exists();

            if ($validMedia) {
                $mediaId = $legacyMediaId;
            }
        }

        $slide = HeroSlide::query()->create([
            'content_block_id' => $block->id,
            'media_asset_id' => $mediaId,
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $legacyTranslations = ContentBlockTranslation::query()
            ->where('content_block_id', $block->id)
            ->get();

        foreach ($legacyTranslations as $legacy) {
            HeroSlideTranslation::query()->create([
                'hero_slide_id' => $slide->id,
                'locale' => $legacy->locale,
                'status' => $legacy->status,
                'content' => $legacy->content,
                'published_at' => $legacy->published_at,
                'approved_by' => $legacy->approved_by,
                'approved_at' => $legacy->approved_at,
            ]);
        }
    }

    /** @param array<string, Page> $pages */
    private function menus(array $pages): void
    {
        $primary = Menu::firstOrCreate(
            ['key' => 'primary'],
            ['name' => 'Primary navigation'],
        );

        if (! $primary->items()->exists()) {
            $about = $this->item(
                $primary,
                null,
                1,
                'page',
                $pages['about'],
                'columns_featured',
                ['About', 'À propos'],
                [
                    'featured_title' => [
                        'Understanding the role of MCA Cameroon',
                        'Comprendre le rôle du MCA Cameroun',
                    ],
                    'featured_text' => [
                        'Explore the mandate, institutional framework and available resources.',
                        'Découvrez le mandat, le cadre institutionnel et les ressources disponibles.',
                    ],
                    'featured_label' => [
                        'Learn more',
                        'En savoir plus',
                    ],
                ],
            );

            $col1 = $this->item(
                $primary,
                $about,
                1,
                'none',
                null,
                null,
                ['MCA Cameroon', 'MCA Cameroun'],
            );

            $this->item(
                $primary,
                $col1,
                1,
                'page',
                $pages['mandate'],
                null,
                ['Mandate and mission', 'Mandat et missions'],
            );

            $col2 = $this->item(
                $primary,
                $about,
                2,
                'none',
                null,
                null,
                ['Governance', 'Gouvernance'],
            );

            $this->item(
                $primary,
                $col2,
                1,
                'page',
                $pages['governance'],
                null,
                ['Governance framework', 'Cadre de gouvernance'],
            );

            $col3 = $this->item(
                $primary,
                $about,
                3,
                'none',
                null,
                null,
                ['Key documents', 'Documents clés'],
            );

            $this->item(
                $primary,
                $col3,
                1,
                'page',
                $pages['resources'],
                null,
                ['Publications', 'Publications'],
            );

            $this->item(
                $primary,
                null,
                2,
                'page',
                $pages['programme'],
                null,
                ['Programme', 'Programme'],
            );

            $this->item(
                $primary,
                null,
                3,
                'page',
                $pages['monitoring'],
                null,
                ['Monitoring & Evaluation', 'Suivi-évaluation'],
            );

            $this->item(
                $primary,
                null,
                4,
                'page',
                $pages['activities'],
                null,
                ['Activities', 'Activités'],
            );

            $this->item(
                $primary,
                null,
                5,
                'route',
                null,
                null,
                ['News & Media', 'Actualités et médias'],
                [],
                'public.news.index',
            );

            $this->item(
                $primary,
                null,
                6,
                'page',
                $pages['resources'],
                null,
                ['Resources', 'Ressources'],
            );

            $this->item(
                $primary,
                null,
                7,
                'page',
                $pages['contact'],
                null,
                ['Contact', 'Contact'],
            );
        }

        // The Opportunities / procurement entry is intentionally NOT created:
        // that module stays inactive until its applicability is confirmed.

        $this->simpleMenu('footer_explore', 'Footer: explore', [
            ['about', ['About', 'À propos']],
            ['programme', ['Programme', 'Programme']],
            ['activities', ['Activities', 'Activités']],
        ], $pages);

        $this->simpleMenu('footer_resources', 'Footer: resources', [
            ['resources', ['Publications and resources', 'Publications et ressources']],
            ['contact', ['Contact', 'Contact']],
        ], $pages);

        $this->simpleMenu('footer_legal', 'Footer: legal links', [
            ['legal', ['Legal notice', 'Mentions légales']],
            ['privacy', ['Privacy', 'Confidentialité']],
            ['accessibility', ['Accessibility', 'Accessibilité']],
        ], $pages);
    }

    /** @param array<int, array{0: string, 1: array{0: string, 1: string}}> $entries */
    private function simpleMenu(string $key, string $name, array $entries, array $pages): void
    {
        $menu = Menu::firstOrCreate(
            ['key' => $key],
            ['name' => $name],
        );

        if ($menu->items()->exists()) {
            return;
        }

        foreach ($entries as $order => [$pageKey, $labels]) {
            $this->item(
                $menu,
                null,
                $order + 1,
                'page',
                $pages[$pageKey],
                null,
                $labels,
            );
        }
    }

    /**
     * @param array{0: string, 1: string} $labels [English, French]
     * @param array<string, array{0: string, 1: string}> $extra
     */
    private function item(
        Menu $menu,
        ?MenuItem $parent,
        int $order,
        string $type,
        ?Page $page,
        ?string $layout,
        array $labels,
        array $extra = [],
        ?string $route = null,
    ): MenuItem {
        $item = MenuItem::create([
            'menu_id' => $menu->id,
            'parent_id' => $parent?->id,
            'sort_order' => $order,
            'link_type' => $type,
            'page_id' => $page?->id,
            'route_name' => $route,
            'layout' => $layout,
        ]);

        foreach (['en' => 0, 'fr' => 1] as $locale => $index) {
            MenuItemTranslation::create([
                'menu_item_id' => $item->id,
                'locale' => $locale,
                'status' => $this->status,
                'label' => $labels[$index],
                'featured_title' => ($extra['featured_title'] ?? [])[$index] ?? null,
                'featured_text' => ($extra['featured_text'] ?? [])[$index] ?? null,
                'featured_label' => ($extra['featured_label'] ?? [])[$index] ?? null,
            ]);
        }

        return $item;
    }

    private function settings(): void
    {
        $plain = [
            'site.name' => 'MCA Cameroon',

            // Off until a reporting link is supplied in the CMS.
            'fraud.enabled' => false,

            // Reserved slot for the compact timeline; off until needed.
            'timeline.enabled' => false,
        ];

        foreach ($plain as $key => $value) {
            SiteSetting::firstOrCreate(
                ['key' => $key],
                [
                    'is_translatable' => false,
                    'value' => $value,
                ],
            );
        }

        $translatable = [
            'site.tagline' => [
                'Steering Committee',
                'Comité de pilotage',
            ],
            'site.description' => [
                'MCA Cameroon institutional website. Information, news and resources.',
                'Site institutionnel du MCA Cameroun. Informations, actualités et ressources.',
            ],
            'contact.address' => [
                '[Institutional address to be confirmed]',
                '[Adresse institutionnelle à confirmer]',
            ],
            'contact.email' => [
                '[Email]',
                '[Adresse e-mail]',
            ],
            'contact.phone' => [
                '[Phone]',
                '[Téléphone]',
            ],
            'fraud.label' => [
                'Report fraud',
                'Signaler une fraude',
            ],
            'timeline.label' => [
                '[Next milestone]',
                '[Prochaine étape]',
            ],
        ];

        foreach ($translatable as $key => [$en, $fr]) {
            $setting = SiteSetting::firstOrCreate(
                ['key' => $key],
                ['is_translatable' => true],
            );

            foreach (['en' => $en, 'fr' => $fr] as $locale => $value) {
                SiteSettingTranslation::firstOrCreate(
                    [
                        'site_setting_id' => $setting->id,
                        'locale' => $locale,
                    ],
                    ['value' => $value],
                );
            }
        }
    }
}
