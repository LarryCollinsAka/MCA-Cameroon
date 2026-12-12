<?php

namespace Tests\Feature\Cms;

use App\Models\Cms\ContentBlockTranslation;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Models\Locale;
use App\Support\Locales;
use Database\Seeders\CmsFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public website must render what is stored in the CMS tables, in the
 * language requested, and must never show unpublished or missing translations.
 */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Locales::forget();
        $this->seed(CmsFoundationSeeder::class);
    }

    public function test_home_renders_blocks_from_the_database(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('Strengthening institutions. Advancing development priorities.')
            ->assertSee('What is MCA Cameroon?');

        ContentBlockTranslation::query()
            ->where('locale', 'en')
            ->whereHas('block', fn ($q) => $q->where('key', 'home-hero'))
            ->each(fn ($t) => $t->update(['content' => array_merge($t->content, ['title' => 'Edited in the CMS'])]));

        $this->get('/en')->assertOk()->assertSee('Edited in the CMS');
    }

    public function test_french_home_uses_french_content_and_menu_labels(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee('Renforcer les institutions.')
            ->assertSee('Suivi-évaluation')
            ->assertDontSee('Monitoring & Evaluation');
    }

    public function test_unpublished_translation_is_not_shown_and_does_not_fall_back(): void
    {
        PageTranslation::query()
            ->where('locale', 'fr')
            ->whereHas('page', fn ($q) => $q->where('key', 'home'))
            ->update(['status' => 'draft']);

        $this->get('/fr')
            ->assertNotFound()
            ->assertDontSee('Strengthening institutions');

        $this->get('/en')->assertOk();
    }

    public function test_menu_items_for_unpublished_pages_are_hidden_in_that_language_only(): void
    {
        PageTranslation::query()
            ->where('locale', 'fr')
            ->whereHas('page', fn ($q) => $q->where('key', 'governance'))
            ->update(['status' => 'draft']);

        $this->get('/fr')->assertOk()->assertDontSee('Cadre de gouvernance');
        $this->get('/en')->assertOk()->assertSee('Governance framework');
    }

    public function test_disabled_language_is_not_routable(): void
    {
        Locale::where('code', 'fr')->first()->update(['is_active' => false]);

        $this->get('/fr')->assertNotFound();
        $this->get('/en')->assertOk();
    }

    public function test_pages_use_localised_slugs_and_the_switcher_links_to_the_counterpart(): void
    {
        $french = route('public.page', ['locale' => 'fr', 'path' => 'a-propos/gouvernance']);

        $this->get('/en/about/governance')
            ->assertOk()
            ->assertSee('Governance framework')
            ->assertSee('href="'.$french.'"', false);

        $this->get('/fr/a-propos/gouvernance')->assertOk();
        $this->get('/fr/about/governance')->assertNotFound();
    }

    public function test_news_is_listed_and_shown_only_in_languages_where_it_is_published(): void
    {
        $post = Post::create(['type' => 'news']);

        PostTranslation::create([
            'post_id' => $post->id, 'locale' => 'en', 'status' => 'published', 'slug' => 'first-story',
            'title' => 'First story', 'summary' => 'Summary', 'published_at' => now()->subDay(),
            'body' => "Hello <script>alert(1)</script> **bold**",
        ]);

        $this->get('/en/news')->assertOk()->assertSee('First story');
        $this->get('/en')->assertOk()->assertSee('First story');

        $this->get('/en/news/first-story')
            ->assertOk()
            ->assertSee('<strong>bold</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get('/fr/news')->assertOk()->assertDontSee('First story');
        $this->get('/fr/news/first-story')->assertNotFound();
    }

    public function test_news_with_a_future_publication_date_is_hidden(): void
    {
        $post = Post::create(['type' => 'news']);

        PostTranslation::create([
            'post_id' => $post->id, 'locale' => 'en', 'status' => 'published', 'slug' => 'later',
            'title' => 'Scheduled story', 'published_at' => now()->addDay(),
        ]);

        $this->get('/en/news')->assertOk()->assertDontSee('Scheduled story');
        $this->get('/en/news/later')->assertNotFound();
    }

    public function test_home_page_slug_redirects_to_the_language_home(): void
    {
        $this->get('/en/home')->assertRedirect(route('public.home', ['locale' => 'en']));
    }

    public function test_seeding_twice_does_not_overwrite_or_duplicate_content(): void
    {
        $before = Page::count();

        $this->seed(CmsFoundationSeeder::class);

        $this->assertSame($before, Page::count());
    }

    public function test_language_links_use_the_full_language_names(): void
    {
        $this->get('/en')->assertOk()->assertSee('Français')->assertSee('English');
        $this->get('/fr')->assertOk()->assertSee('Français')->assertSee('English');
    }

    public function test_sitemap_lists_only_pages_published_in_the_language(): void
    {
        PageTranslation::query()
            ->where('locale', 'fr')
            ->whereHas('page', fn ($q) => $q->where('key', 'governance'))
            ->update(['status' => 'draft']);

        $this->get('/en/sitemap')->assertOk()->assertSee('Governance framework');
        $this->get('/fr/sitemap')->assertOk()->assertDontSee('Cadre de gouvernance')->assertSee('Mandat et missions');
    }

    public function test_top_bar_contacts_come_from_the_settings(): void
    {
        $this->get('/en')->assertOk()->assertSee('[Phone]')->assertSee('[Email]');
    }

    protected function tearDown(): void
{
    // Diagnostic only: compare output-buffer levels around Laravel teardown.
    fwrite(STDERR, "\nOB level before parent teardown: ".ob_get_level()."\n");

    parent::tearDown();

    fwrite(STDERR, "OB level after parent teardown: ".ob_get_level()."\n");
}
}
