<?php

namespace Totyadev\FilamentGeoAccess\Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Totyadev\FilamentGeoAccess\GeoAccess;
use Totyadev\FilamentGeoAccess\Pages\GeoAccessSettings;

/** Runs inside a host app (Filament 4 or 5) whose panel has the plugin installed. */
class GeoAccessTest extends TestCase
{
    use RefreshDatabase;

    private string $settingsPath;

    protected function setUp(): void
    {
        parent::setUp();

        // never touch the settings saved by hand in the app
        $this->settingsPath = sys_get_temp_dir() . '/geo-access-test-' . uniqid() . '.json';
        config(['geo-access.settings_path' => $this->settingsPath, 'geo-access.driver' => 'header']);
    }

    protected function tearDown(): void
    {
        @unlink($this->settingsPath);
        parent::tearDown();
    }

    public function test_settings_page_opens_and_is_in_its_navigation_group(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()->assertSee('Geo Access');
        $this->get('/admin/geo-access')->assertOk();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin/geo-access')->assertRedirect('/admin/login');
    }

    public function test_saving_the_form_restricts_the_public_site_but_not_the_panel(): void
    {
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(GeoAccessSettings::class)
            ->set('data.enabled', true)
            ->set('data.allowed_countries', ['HU', 'AT'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertNotified();

        $this->assertEqualsCanonicalizing(['HU', 'AT'], app(GeoAccess::class)->settings()->get('allowed_countries'));

        $this->get('/', ['CF-IPCountry' => 'HU'])->assertOk();
        $this->get('/', ['CF-IPCountry' => 'DE'])->assertForbidden();
        $this->get('/admin', ['CF-IPCountry' => 'DE'])->assertOk();
    }

    public function test_enabling_without_countries_is_refused(): void
    {
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(GeoAccessSettings::class)
            ->set('data.enabled', true)
            ->set('data.allowed_countries', [])
            ->call('save')
            ->assertNotified();

        $this->assertFileDoesNotExist($this->settingsPath);
    }
}
