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

## Administration dashboard (first screen)

`/admin/settings` ("Site settings", in the sidebar for authorised users) controls the public header and branding without code changes:

- site name, tagline and description per language;
- the MCA Cameroon logo (left of the menu bar), the MCC logo (right) and the State emblem;
- top-bar telephone, email and address;
- the Report fraud button (label per language, link, on/off; hidden until configured);
- the compact timeline slot (on/off, label per language, link), reserved for when a timeline exists.

Access needs the explicit permission `cms.settings.manage` (default deny). The `super-admin` role holds it; any other administrator can be given it individually. Every save re-checks the permission and writes a log entry.

```
php artisan db:seed --class=CmsPermissionSeeder
php artisan cms:make-super-admin someone@example.org   # existing account only
php artisan storage:link                               # uploaded logos are served from storage
```

Images: PNG, JPG or WebP up to 2 MB; SVG is refused because it can carry scripts. The MCC logo must be official artwork used with MCC's permission.

## Administration screens (Livewire, behind explicit permissions)

All screens are Livewire single-file pages under `resources/views/pages/admin/`, generated in the same style as the starter kit. The public website stays in `resources/views/pages/public/` and is fed only by the content these screens save.

| Screen | Address | Permission | What it does |
| --- | --- | --- | --- |
| Site settings | `/admin/settings` | `cms.settings.manage` | Name, tagline, contacts, logos, header background, Report fraud button, timeline slot |
| Pages | `/admin/pages` | `cms.pages.manage` | List, create, edit; per-language text, web address, SEO and status; page builder |
| Posts | `/admin/posts` | `cms.posts.manage` | News, press releases, events, blog; cover image; scheduling; attached files, video and podcasts |
| Media | `/admin/media` | `cms.media.manage` | Upload and organise images, documents, video and audio; per-language titles, alt text and captions |

`cms.content.publish` separates editors from approvers: without it a user can save drafts and send content for review, and cannot set Approved or Published. Editing published content as an editor requires choosing Draft or In review, which takes that language version off the public site until an approver publishes it again.

### Page builder components

Defined in `app/Cms/BlockTypes.php` (fields, labels, language-neutral settings) and rendered by `resources/views/components/public/blocks/`: Hero banner, Key indicators, About / mandate, News panel, Text, Call to action, FAQ, Document list, Video or audio. Adding a component means one entry in `BlockTypes` and one public Blade component; the editor form is generated from the entry.

A component with no text in a language is not shown in that language. Removing a component from a page deletes it, with its wording, if no other page uses it.

### Media rules

Allowed types and size limits are in `config/cms.php` (`media`). The type is decided from the file content, SVG and HTML are refused, files get random names under `media/YYYY/MM`, and images must be real images. Deleting media is a soft delete; the file stays on disk. Media used as a post cover or attachment cannot be deleted. Uploaded files are public by address.

For large video or audio, raise `upload_max_filesize` and `post_max_size` in PHP, `client_max_body_size` in the web server, and publish and edit Livewire's `temporary_file_upload` rules (`php artisan livewire:publish --config`). Long videos are better hosted on a video service and linked.

New migration: `2026_12_06_200000_create_cms_media_tables.php` (media assets and translations, `post_media`, `posts.cover_media_id`). Review before running.

## Public header

Top bar (contacts, timeline slot, language links, Report fraud button), then a logo band on the artwork background with MCA Cameroon (left), MCC (centre) and the Republic of Cameroon coat of arms (right), then the centred menu bar. The bundled pattern is `public/images/header-pattern.jpg`; a different image can be uploaded in Site settings.

## Not included yet

- Administrative screens for menus (mega menu builder), languages, users and roles, and a media picker with thumbnails.
- Rich-text (WYSIWYG) editing; bodies are Markdown for now.
- Revision history and an approval inbox; today approval is the Status field.
- Editorial review/approval records, revisions and publication events.
- Search, contact form and newsletter.
- Remaining ANTIC items (see section 17.3 of the architecture document): press kit page, FAQ block, newsletter, site search, contact form, statistics, RSS feed and canonical-host redirects. ANTIC's template PDF has not been reviewed.

## ANTIC alignment already in the code

- Language links show the full names Français and English on every page.
- A State-symbol slot sits at the left of the header (set `site.emblem_path` in settings once the official artwork is supplied; a dashed placeholder shows until then).
- A site map page (`/{locale}/sitemap`) is generated from published pages and linked from the footer.
