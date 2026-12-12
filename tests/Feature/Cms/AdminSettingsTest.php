<?php

namespace Tests\Feature\Cms;

use App\Models\User;
use App\Support\Locales;
use Database\Seeders\CmsFoundationSeeder;
use Database\Seeders\CmsPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The Settings dashboard is protected by an explicit permission and drives
 * the public website header (top bar, fraud button, logos).
 */
class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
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

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin/settings')->assertRedirect('/login');
    }

    public function test_users_without_the_permission_are_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/settings')->assertForbidden();
    }

    public function test_a_user_holding_the_permission_can_open_the_dashboard(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Site settings');
    }

    public function test_an_individual_permission_is_enough_without_the_role(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('cms.settings.manage');

        $this->actingAs($user)->get('/admin/settings')->assertOk();
    }

    public function test_fraud_button_and_timeline_are_hidden_until_configured(): void
    {
        $this->get('/en')->assertOk()->assertDontSee('Report fraud')->assertDontSee('Next milestone');
    }

    public function test_saving_settings_updates_the_public_top_bar(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test('pages::admin.settings')
            ->set('phone', '+237 600 000 000')
            ->set('email', 'info@example.org')
            ->set('fraudEnabled', true)
            ->set('fraudUrl', 'https://example.org/report')
            ->set('fraudLabel.en', 'Report fraud')
            ->set('timelineEnabled', true)
            ->set('timelineLabel.en', 'Milestone: eligibility review')
            ->call('save')
            ->assertHasNoErrors();

        $this->get('/en')
            ->assertOk()
            ->assertSee('tel:+237600000000', false)
            ->assertSee('mailto:info@example.org', false)
            ->assertSee('https://example.org/report', false)
            ->assertSee('Report fraud')
            ->assertSee('Milestone: eligibility review');
    }

    public function test_the_fraud_link_must_be_an_http_address(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test('pages::admin.settings')
            ->set('fraudUrl', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors('fraudUrl');
    }

    public function test_uploaded_logos_appear_in_the_menu_bar(): void
    {
        Storage::fake('public');
        $this->actingAs($this->superAdmin());

        Livewire::test('pages::admin.settings')
            ->set('mcaLogo', UploadedFile::fake()->image('mca.png'))
            ->set('mccLogo', UploadedFile::fake()->image('mcc.png'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertCount(2, Storage::disk('public')->files('branding'));

        $this->get('/en')->assertOk()->assertSee('/storage/branding/', false);
    }

    public function test_svg_uploads_are_refused(): void
    {
        Storage::fake('public');
        $this->actingAs($this->superAdmin());

        Livewire::test('pages::admin.settings')
            ->set('mcaLogo', UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'))
            ->call('save')
            ->assertHasErrors('mcaLogo');
    }
}
