<?php

namespace Tests\Feature\Cms;

use App\Models\Cms\ContentBlock;
use App\Models\Cms\MediaAsset;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\User;
use App\Services\Cms\MediaManager;
use App\Support\Locales;
use Database\Seeders\CmsFoundationSeeder;
use Database\Seeders\CmsPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Page builder, posts and media library: access control, saving, and what
 * visitors then see on the public website.
 */
class CmsAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        Locales::forget();
        $this->seed(CmsFoundationSeeder::class);
        $this->seed(CmsPermissionSeeder::class);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(CmsPermissionSeeder::SUPER_ADMIN_ROLE);

        return $user;
    }

    /** An editor can manage content but cannot approve or publish it. */
    private function editor(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(['cms.pages.manage', 'cms.posts.manage', 'cms.media.manage']);

        return $user;
    }

    public function test_admin_screens_need_their_own_permission(): void
    {
        $plain = User::factory()->create();

        foreach (['/admin/pages', '/admin/pages/create', '/admin/posts', '/admin/posts/create', '/admin/media'] as $url) {
            $this->actingAs($plain)->get($url)->assertForbidden();
        }

        $this->actingAs($this->superAdmin());

        foreach (['/admin/pages', '/admin/pages/create', '/admin/posts', '/admin/posts/create', '/admin/media'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_media_manager_accepts_documents_and_refuses_dangerous_files(): void
    {
        $manager = app(MediaManager::class);

        $asset = $manager->store(UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'));
        $this->assertSame('document', $asset->kind);
        $this->assertStringNotContainsString('report', $asset->path, 'files are stored under random names');
        Storage::disk('public')->assertExists($asset->path);

        $this->assertSame('image', $manager->store(UploadedFile::fake()->image('photo.png'))->kind);

        foreach (['shell.php', 'page.html', 'logo.svg', 'tool.exe'] as $name) {
            try {
                $manager->store(UploadedFile::fake()->create($name, 10));
                $this->fail("$name should be refused");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_media_upload_through_the_library(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test('pages::admin.media.index')
            ->set('uploads', [UploadedFile::fake()->create('annual-report.pdf', 50, 'application/pdf')])
            ->call('upload')
            ->assertHasNoErrors();

        $this->assertSame(1, MediaAsset::query()->where('kind', 'document')->count());
    }

    public function test_building_a_page_publishes_it_in_the_language_chosen(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test('pages::admin.pages.edit')
            ->set('trans.en.title', 'Our partners')
            ->set('trans.en.status', 'published')
            ->set('trans.en.body', 'We work with **many** partners.')
            ->set('newBlockType', 'faq')
            ->call('addBlock')
            ->set('blocks.0.content.en.title', 'Questions')
            ->call('addRow', 0, 'items')
            ->set('blocks.0.content.en.items.0.question', 'Who funds this?')
            ->set('blocks.0.content.en.items.0.answer', 'See the compact.')
            ->set('blocks.0.status.en', 'published')
            ->call('save')
            ->assertHasNoErrors();

        $page = Page::query()->whereHas('translations', fn ($q) => $q->where('slug', 'our-partners'))->firstOrFail();
        $this->assertCount(1, $page->blocks);

        $this->get('/en/our-partners')
            ->assertOk()
            ->assertSee('Our partners')
            ->assertSee('<strong>many</strong>', false)
            ->assertSee('Who funds this?');

        // Nothing was written in French, so French shows nothing (no fallback).
        $this->get('/fr/our-partners')->assertNotFound();
    }

    public function test_an_editor_cannot_publish_but_can_send_for_review(): void
    {
        $this->actingAs($this->editor());

        Livewire::test('pages::admin.pages.edit')
            ->set('trans.en.title', 'Draft page')
            ->set('trans.en.status', 'published')
            ->call('save')
            ->assertHasErrors('trans.en.status');

        Livewire::test('pages::admin.pages.edit')
            ->set('trans.en.title', 'Draft page')
            ->set('trans.en.status', 'in_review')
            ->call('save')
            ->assertHasNoErrors();

        $this->get('/en/draft-page')->assertNotFound();
    }

    public function test_page_addresses_must_be_unique_and_not_reserved(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test('pages::admin.pages.edit')
            ->set('trans.en.title', 'News')
            ->set('trans.en.slug', 'news')
            ->call('save')
            ->assertHasErrors('trans.en.slug');

        Livewire::test('pages::admin.pages.edit')
            ->set('trans.en.title', 'Clone')
            ->set('trans.en.slug', 'about')
            ->call('save')
            ->assertHasErrors('trans.en.slug');
    }

    public function test_unsafe_links_in_components_are_refused(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test('pages::admin.pages.edit')
            ->set('trans.en.title', 'Links')
            ->set('newBlockType', 'cta')
            ->call('addBlock')
            ->set('blocks.0.content.en.url', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors('blocks.0.content.en.url');
    }

    public function test_the_home_page_is_editable_and_its_blocks_survive_saving(): void
    {
        $this->actingAs($this->superAdmin());
        $home = Page::query()->where('key', 'home')->firstOrFail();
        $before = $home->blocks()->count();

        Livewire::test('pages::admin.pages.edit', ['pageId' => $home->id])
            ->set('blocks.0.content.en.title', 'A new headline')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($before, $home->blocks()->count());
        $this->get('/en')->assertOk()->assertSee('A new headline');
    }

    public function test_the_home_page_cannot_be_deleted(): void
    {
        $this->actingAs($this->superAdmin());
        $home = Page::query()->where('key', 'home')->firstOrFail();

        Livewire::test('pages::admin.pages.index')->call('delete', $home->id);

        $this->assertNotNull(Page::query()->find($home->id));
    }

    public function test_a_removed_component_is_deleted_when_no_other_page_uses_it(): void
    {
        $this->actingAs($this->superAdmin());
        $home = Page::query()->where('key', 'home')->firstOrFail();
        $count = ContentBlock::query()->count();

        Livewire::test('pages::admin.pages.edit', ['pageId' => $home->id])
            ->call('removeBlock', 3)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($count - 1, ContentBlock::query()->count());
    }

    public function test_a_post_with_a_podcast_and_a_document_shows_them_to_visitors(): void
    {
        $this->actingAs($this->superAdmin());
        $manager = app(MediaManager::class);
        $audio = $manager->store(UploadedFile::fake()->create('episode.mp3', 100, 'audio/mpeg'));
        $doc = $manager->store(UploadedFile::fake()->create('brief.pdf', 100, 'application/pdf'));

        Livewire::test('pages::admin.posts.edit')
            ->set('type', 'news')
            ->set('trans.en.title', 'Podcast launch')
            ->set('trans.en.status', 'published')
            ->set('trans.en.body', 'Listen now.')
            ->set('attachmentIds', [$audio->id, $doc->id])
            ->call('save')
            ->assertHasNoErrors();

        $post = Post::query()->firstOrFail();
        $this->assertCount(2, $post->media);

        $this->get('/en/news/podcast-launch')
            ->assertOk()
            ->assertSee('<audio controls', false)
            ->assertSee($doc->url(), false);
    }

    public function test_media_used_by_a_post_cannot_be_deleted(): void
    {
        $this->actingAs($this->superAdmin());
        $asset = app(MediaManager::class)->store(UploadedFile::fake()->image('cover.png'));

        Livewire::test('pages::admin.posts.edit')
            ->set('trans.en.title', 'With cover')
            ->set('coverMediaId', $asset->id)
            ->call('save');

        Livewire::test('pages::admin.media.index')->call('delete', $asset->id);

        $this->assertNotNull(MediaAsset::query()->find($asset->id));
    }

    public function test_the_header_shows_the_logo_band_with_three_logo_slots(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('images/header-pattern.jpg', false)
            ->assertSee('[MCC logo]')
            ->assertSee('[Coat of arms]');
    }
}
