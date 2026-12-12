<?php

namespace App\Services\Cms;

use App\Models\Cms\ContentBlock;
use App\Models\Cms\MediaAsset;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Models\Cms\SiteSetting;
use App\Support\Locales;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Reads PUBLIC content for the website.
 *
 * Rules enforced here for every query:
 * - only translations in "published" state are returned;
 * - there is no fallback to another language;
 * - inactive and soft-deleted records are ignored.
 *
 * The public views never query the database themselves; they only render
 * what this service returns.
 */
class ContentResolver
{
    private const MENU_VERSION = 'cms.menus.version';

    private const SETTINGS_VERSION = 'cms.settings.version';

    public const NEWS_TYPES = ['news', 'press_release', 'event'];

    public const BLOG_TYPES = ['blog'];

    public static function forgetMenus(): void
    {
        Cache::forever(self::MENU_VERSION, (string) microtime(true));
    }

    public static function forgetSettings(): void
    {
        Cache::forever(self::SETTINGS_VERSION, (string) microtime(true));
    }

    /**
     * Everything the shared header and footer need.
     *
     * @return array{menus: array<string, array<int, array<string, mixed>>>, settings: array<string, mixed>, locales: Collection}
     */
    public function chrome(string $locale): array
    {
        return [
            'menus' => [
                'primary' => $this->menu('primary', $locale),
                'footer_explore' => $this->menu('footer_explore', $locale),
                'footer_resources' => $this->menu('footer_resources', $locale),
                'footer_legal' => $this->menu('footer_legal', $locale),
            ],
            'settings' => $this->settings($locale),
            'locales' => Locales::active(),
        ];
    }

    // ------------------------------------------------------------------
    // Pages and blocks
    // ------------------------------------------------------------------

    public function pageByKey(string $key, string $locale): ?PageTranslation
    {
        return PageTranslation::query()
            ->published($locale)
            ->whereHas('page', fn($q) => $q->where('key', $key)->where('is_active', true))
            ->with('page')
            ->first();
    }

    public function pageBySlug(string $slug, string $locale): ?PageTranslation
    {
        return PageTranslation::query()
            ->published($locale)
            ->where('slug', $slug)
            ->whereHas('page', fn($q) => $q->where('is_active', true))
            ->with('page')
            ->first();
    }


    /**
     * Published blocks of a page in this language, in display order.
     *
     * Blocks also carry the files and live records they need in "data"
     * (assets, posts and hero slides).
     *
     * @return Collection<int, array{id: string, type: string, settings: array<string, mixed>, content: array<string, mixed>, data: array<string, mixed>}>
     */
    public function blocksFor(Page $page, string $locale): Collection
    {
        $blocks = $page->blocks()
            ->where('content_blocks.is_active', true)
            ->with([
                'translations' => fn($q) => $q->published($locale),
                'heroSlides' => fn($q) => $q
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('created_at'),
                'heroSlides.translations' => fn($q) => $q->published($locale),
            ])
            ->get();

        // Collect all referenced media UUIDs before resolving assets in one query.
        $ids = [];

        foreach ($blocks as $block) {
            $content = $block->translations->first()?->content ?? [];

            $ids[] = ($block->settings ?? [])['image_media_id'] ?? null;
            $ids[] = $content['media_id'] ?? null;
            $ids = array_merge($ids, (array) ($content['media_ids'] ?? []));

            // Hero slide images are resolved through the same shared asset collection.
            foreach ($block->heroSlides as $slide) {
                $ids[] = $slide->media_asset_id;
            }
        }

        $assets = $this->assets($ids);

        return $blocks
            ->map(function (ContentBlock $block) use ($locale, $assets): ?array {
                $translation = $block->translations->first();

                // Only slides with a published translation in the requested
                // locale are eligible for display. No language fallback.
                $slides = $block->type === 'hero'
                    ? $block->heroSlides
                    ->filter(fn($slide) => $slide->translations->isNotEmpty())
                    ->map(function ($slide) use ($assets): array {
                        return [
                            'id' => $slide->id,
                            'content' => $slide->translations->first()->content ?? [],
                            'media' => $assets->get($slide->media_asset_id),
                            'image_credit' => $slide->image_credit,
                            'source_url' => $slide->source_url,
                            'license_name' => $slide->license_name,
                            'license_url' => $slide->license_url,
                            'sort_order' => $slide->sort_order,
                        ];
                    })
                    ->values()
                    : collect();

                // Ordinary blocks require their own published translation.
                // A hero can render from its published slides independently
                // of the legacy parent-block translation.
                if ($translation === null && ($block->type !== 'hero' || $slides->isEmpty())) {
                    return null;
                }

                $settings = $block->settings ?? [];

                return [
                    'id' => $block->id,
                    'type' => $block->type,
                    'settings' => $settings,
                    'content' => $translation?->content ?? [],
                    'data' => [
                        'assets' => $assets,
                        'slides' => $slides,
                        'posts' => $block->type === 'news_panel'
                            ? $this->latestPosts(
                                $locale,
                                self::NEWS_TYPES,
                                (int) ($settings['limit'] ?? 3)
                            )
                            : collect(),
                    ],
                ];
            })
            ->filter()
            ->values();
    }


    /**
     * @param  array<int, mixed>  $ids
     * @return Collection<string, MediaAsset>
     */
    public function assets(array $ids): Collection
    {
        $ids = array_values(array_unique(array_filter($ids, fn($id) => is_string($id) && $id !== '')));

        if ($ids === []) {
            return collect();
        }

        return MediaAsset::query()->whereIn('id', $ids)->with('translations')->get()->keyBy('id');
    }

    /**
     * Published, active pages (except the home page) with their URLs, for the site map.
     *
     * @return Collection<int, array{title: string, url: string}>
     */
    public function publishedPages(string $locale): Collection
    {
        return PageTranslation::query()
            ->published($locale)
            ->whereHas('page', fn($q) => $q->where('is_active', true))
            ->with('page')
            ->orderBy('title')
            ->get()
            ->reject(fn(PageTranslation $t) => $t->page->key === 'home')
            ->map(fn(PageTranslation $t) => [
                'title' => $t->title,
                'url' => $this->pageUrl($t->page, $t, $locale),
            ])
            ->values();
    }

    /** @return array<string, string> locale => url, for languages in which the page is published */
    public function pageAlternates(Page $page): array
    {
        $urls = [];

        foreach (Locales::codes() as $code) {
            $translation = $page->translations()->published($code)->first();

            if ($translation !== null) {
                $urls[$code] = $this->pageUrl($page, $translation, $code);
            }
        }

        return $urls;
    }

    public function pageUrl(Page $page, PageTranslation $translation, string $locale): string
    {
        return $page->key === 'home'
            ? route('public.home', ['locale' => $locale])
            : route('public.page', ['locale' => $locale, 'path' => $translation->slug]);
    }

    // ------------------------------------------------------------------
    // Posts (news, press releases, events, blog)
    // ------------------------------------------------------------------

    /**
     * @param  list<string>  $types
     * @return Collection<int, PostTranslation>
     */
    public function latestPosts(string $locale, array $types, int $limit = 3): Collection
    {
        return $this->postQuery($locale, $types)->limit($limit)->get();
    }

    /** @param list<string> $types */
    public function paginatePosts(string $locale, array $types, int $perPage = 9): LengthAwarePaginator
    {
        return $this->postQuery($locale, $types)->paginate($perPage)->withQueryString();
    }

    /** @param list<string> $types */
    public function post(string $slug, string $locale, array $types): ?PostTranslation
    {
        return $this->postQuery($locale, $types)->where('post_translations.slug', $slug)->first();
    }

    /** @return array<string, string> locale => url */
    public function postAlternates(Post $post, string $routeName): array
    {
        $urls = [];

        foreach (Locales::codes() as $code) {
            $translation = $post->translations()->published($code)->first();

            if ($translation !== null) {
                $urls[$code] = route($routeName, ['locale' => $code, 'slug' => $translation->slug]);
            }
        }

        return $urls;
    }

    /** @param list<string> $types */
    private function postQuery(string $locale, array $types)
    {
        return PostTranslation::query()
            ->published($locale)
            ->whereHas('post', fn($q) => $q->where('is_active', true)->whereIn('type', $types))
            ->with(['post.cover.translations', 'post.media.translations'])
            ->orderByRaw('post_translations.published_at desc nulls last');
    }

    // ------------------------------------------------------------------
    // Menus
    // ------------------------------------------------------------------

    /**
     * A menu as a nested array for one language. Items without a published
     * translation, or pointing to a page that is not published in this
     * language, are left out.
     *
     * @return array<int, array<string, mixed>>
     */
    public function menu(string $key, string $locale): array
    {
        $version = Cache::get(self::MENU_VERSION, '1');

        return Cache::remember("cms.menu.{$key}.{$locale}.{$version}", 300, fn() => $this->buildMenu($key, $locale));
    }

    /** @return array<int, array<string, mixed>> */
    private function buildMenu(string $key, string $locale): array
    {
        $menu = Menu::query()->where('key', $key)->first();

        if ($menu === null) {
            return [];
        }

        $items = MenuItem::query()
            ->where('menu_id', $menu->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with([
                'translations' => fn($q) => $q->where('locale', $locale)->where('status', 'published'),
                'page.translations' => fn($q) => $q->published($locale),
            ])
            ->get();

        $nodes = [];
        $byParent = [];

        foreach ($items as $item) {
            $translation = $item->translations->first();

            if ($translation === null) {
                continue;
            }

            $url = $this->menuItemUrl($item, $locale);

            if ($item->link_type !== 'none' && $url === null) {
                continue;
            }

            $nodes[$item->id] = [
                'label' => $translation->label,
                'description' => $translation->description,
                'url' => $url,
                'layout' => $item->layout,
                'new_tab' => $item->open_in_new_tab,
                'featured' => $translation->featured_title === null ? null : [
                    'title' => $translation->featured_title,
                    'text' => $translation->featured_text,
                    'label' => $translation->featured_label,
                ],
            ];
            $byParent[$item->parent_id ?? 'root'][] = $item->id;
        }

        $assemble = function (string $parent) use (&$assemble, $nodes, $byParent): array {
            $result = [];

            foreach ($byParent[$parent] ?? [] as $id) {
                $children = $assemble($id);
                $node = $nodes[$id];

                // A heading with nothing under it, and no link, is dropped.
                if ($node['url'] === null && $children === []) {
                    continue;
                }

                $node['children'] = $children;
                $result[] = $node;
            }

            return $result;
        };

        return $assemble('root');
    }

    private function menuItemUrl(MenuItem $item, string $locale): ?string
    {
        return match ($item->link_type) {
            'page' => $this->menuPageUrl($item, $locale),
            'route' => in_array($item->route_name, MenuItem::ALLOWED_ROUTES, true)
                ? route($item->route_name, ['locale' => $locale])
                : null,
            'url' => $this->safeUrl($item->url),
            default => null,
        };
    }

    private function menuPageUrl(MenuItem $item, string $locale): ?string
    {
        $page = $item->page;
        $translation = $page?->translations->first();

        return ($page === null || $translation === null || ! $page->is_active)
            ? null
            : $this->pageUrl($page, $translation, $locale);
    }

    private function safeUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $isLocalPath = str_starts_with($url, '/') && ! str_starts_with($url, '//');

        return ($isLocalPath || preg_match('#^https?://#i', $url) === 1) ? $url : null;
    }

    // ------------------------------------------------------------------
    // Site settings
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    public function settings(string $locale): array
    {
        $version = Cache::get(self::SETTINGS_VERSION, '1');

        return Cache::remember("cms.settings.{$locale}.{$version}", 300, function () use ($locale): array {
            $settings = [];

            SiteSetting::query()
                ->with(['translations' => fn($q) => $q->where('locale', $locale)])
                ->get()
                ->each(function (SiteSetting $setting) use (&$settings): void {
                    $settings[$setting->key] = $setting->is_translatable
                        ? $setting->translations->first()?->value
                        : $setting->value;
                });

            return $settings;
        });
    }
}
