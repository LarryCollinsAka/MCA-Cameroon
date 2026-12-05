# CMS-fed public website

Status: Release 1 data and rendering layer implemented. The administrative editing interface is the next step (see "Not included yet").

## Principle

The public website is only a **view** of CMS content. Controllers look content up through `App\Services\Cms\ContentResolver`; Blade templates render what they receive. Page wording, menus, mega menus, homepage sections, news and footer details are database records, not template text.

Stable interface strings (skip link, "Read more", date labels) stay in `lang/en/public.php` and `lang/fr/public.php`, as required by the blueprint (section 16.1).

## Publication rules (enforced in code)

- Every language version has its own status: `draft`, `in_review`, `approved`, `published`, `archived`.
- Only `published` versions whose `published_at` is empty or in the past are shown.
- **No fallback to another language.** A missing or unpublished translation yields a 404 (or the "not yet available in this language" page for the home page). Menu items pointing to such a page are hidden.
- Languages are rows in `locales`. A disabled language returns 404.
- Post and page bodies are Markdown; raw HTML is stripped and unsafe links are blocked.

## Tables (all additive, UUIDv7)

`locales`, `pages`, `page_translations`, `content_blocks`, `content_block_translations`, `page_block_assignments`, `posts`, `post_translations`, `menus`, `menu_items`, `menu_item_translations`, `site_settings`, `site_setting_translations`.

Migration: `2026_12_06_100000_create_cms_foundation_tables.php`. It creates new tables only and does not alter existing ones. It must be reviewed against the detailed database blueprint before it is run (blueprint section 29).

## Content model

| Concept | Notes |
| --- | --- |
| Page | Hierarchical, optional stable `key` (`home`, `contact`...), one translation per language with its own localized `slug` (may be nested, e.g. `about/governance`). |
| Block | Typed, reusable section: `hero`, `indicators`, `about`, `news_panel`, `rich_text`, `cta`. Language-neutral `settings` plus per-language `content` JSON. Placed on pages through `page_block_assignments` with a sort order. |
| Post | `type` = `news`, `press_release`, `event`, `blog`. Events use `starts_at`, `ends_at` and a per-language `venue`. |
| Menu | Keys used by the site: `primary`, `footer_explore`, `footer_resources`, `footer_legal`. Items link to a page, an allowed named route, an http(s)/local URL, or are headings. |
| Mega menu | Top-level item with `layout` = `columns_featured` or `columns`; children are columns, grandchildren are links; the featured card is stored on the top-level item's translation. |
| Settings | `site.name`, `site.tagline`, `site.description`, `contact.address`, `contact.email`, `contact.phone`. |

## Running it (local)

```
php artisan migrate                                  # review the migration first
php artisan db:seed --class=CmsFoundationSeeder
npm run build
php artisan test --filter=PublicSiteTest
```

The seeder is idempotent and never overwrites edited content. Placeholder content is `published` in `local`/`testing` and `draft` elsewhere (override with `CMS_SEED_STATUS`). All seeded text in square brackets is a placeholder; the hero statement is the proposed wording that still needs institutional approval. No news items, indicators, procurement notices or contact details are invented.

The Opportunities / procurement menu entry is deliberately not seeded: that module stays inactive until its applicability is confirmed.

## Not included yet

- Administrative interface for pages, blocks, posts, menus, languages and settings (Livewire/Flux, behind Spatie permissions).
- Editorial review/approval records, revisions and publication events.
- Media library and document library (hero and cover images use a path on the `public` disk for now).
- Search, contact form and newsletter.
- Mapping to the mandatory sections and components in ANTIC's government-website architecture (the PDF is still to be reviewed).
