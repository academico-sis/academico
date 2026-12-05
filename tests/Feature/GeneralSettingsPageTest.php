<?php

namespace Tests\Feature;

use App\Filament\Clusters\Settings\SettingsCluster;
use App\Filament\Pages\Settings\CertificateSettings;
use App\Filament\Pages\Settings\FeatureSettings;
use App\Filament\Pages\Settings\InstitutionSettings;
use App\Filament\Pages\Settings\InvoicingSettings;
use App\Filament\Pages\Settings\NotificationSettings;
use App\Filament\Pages\Settings\RegionalSettings;
use App\Filament\Pages\Settings\RegistrationSettings;
use App\Filament\Pages\Settings\SettingsPage;
use App\Models\Period;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GeneralSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('admin', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    /**
     * @return array<string, array{class-string<SettingsPage>}>
     */
    public static function settingsPages(): array
    {
        return [
            'institution' => [InstitutionSettings::class],
            'regional' => [RegionalSettings::class],
            'notifications' => [NotificationSettings::class],
            'features' => [FeatureSettings::class],
            'registration' => [RegistrationSettings::class],
            'invoicing' => [InvoicingSettings::class],
            'certificates' => [CertificateSettings::class],
        ];
    }

    /**
     * @param  class-string<SettingsPage>  $page
     */
    #[DataProvider('settingsPages')]
    public function test_admin_can_open_the_page(string $page): void
    {
        $this->get($page::getUrl())->assertSuccessful();
    }

    /**
     * @param  class-string<SettingsPage>  $page
     */
    #[DataProvider('settingsPages')]
    public function test_other_users_cannot_open_the_page(string $page): void
    {
        $this->actingAs(User::factory()->create());

        $this->get($page::getUrl())->assertForbidden();
    }

    public function test_settings_index_lists_the_general_settings_pages(): void
    {
        $this->get(SettingsCluster::getUrl())
            ->assertSuccessful()
            ->assertSeeInOrder([
                __('General settings'),
                InstitutionSettings::getUrl(),
                RegionalSettings::getUrl(),
                NotificationSettings::getUrl(),
                FeatureSettings::getUrl(),
                RegistrationSettings::getUrl(),
                InvoicingSettings::getUrl(),
                CertificateSettings::getUrl(),
            ], false);
    }

    public function test_form_shows_the_current_values(): void
    {
        app(Settings::class)->set([
            'academico.company_name' => 'Example School',
            'invoicing.accounting_enabled' => true,
        ]);

        Livewire::test(InstitutionSettings::class)
            ->assertFormSet(['academico.company_name' => 'Example School']);

        Livewire::test(InvoicingSettings::class)
            ->assertFormSet(['invoicing.accounting_enabled' => true]);

        Livewire::test(RegionalSettings::class)
            ->assertFormSet(['academico.currency_symbol' => '€']);

        Livewire::test(RegistrationSettings::class)
            ->assertFormSet(['registration.picture.enabled' => true]);
    }

    public function test_saving_stores_and_applies_the_settings(): void
    {
        $period = Period::factory()->create();

        Livewire::test(RegionalSettings::class)
            ->fillForm([
                'academico.currency_symbol' => '$',
                'academico.currency_position' => 'before',
                'settings.courses_timezone' => 'America/Bogota',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified(__('Settings saved'));

        Livewire::test(FeatureSettings::class)
            ->fillForm([
                'settings.external_courses_enabled' => true,
                'first_period' => $period->id,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('$', config('academico.currency_symbol'));
        $this->assertSame('before', config('academico.currency_position'));
        $this->assertSame('America/Bogota', config('settings.courses_timezone'));
        $this->assertTrue(config('settings.external_courses_enabled'));
        $this->assertSame($period->id, app(Settings::class)->get('first_period'));
        $this->assertDatabaseHas('settings', ['key' => 'settings.courses_timezone']);
    }

    public function test_saving_a_page_only_stores_its_own_settings(): void
    {
        Livewire::test(InvoicingSettings::class)
            ->fillForm(['invoicing.invoice_footer' => 'Thank you'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Thank you', config('invoicing.invoice_footer'));
        $this->assertDatabaseHas('settings', ['key' => 'invoicing.invoice_footer']);
        $this->assertDatabaseMissing('settings', ['key' => 'academico.company_name']);
        $this->assertDatabaseMissing('settings', ['key' => 'certificates.title']);
    }

    public function test_default_language_is_the_institution_language_not_the_user_language(): void
    {
        app(Settings::class)->set(['academico.locale' => 'fr']);
        app()->setLocale('es');

        Livewire::test(RegionalSettings::class)
            ->assertFormSet(['academico.locale' => 'fr'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('fr', app(Settings::class)->get('academico.locale'));
        $this->assertSame('es', app()->getLocale());
    }

    public function test_certificate_settings_are_saved(): void
    {
        Livewire::test(CertificateSettings::class)
            ->fillForm([
                'certificates.enabled' => true,
                'certificates.title' => 'Diploma',
                'certificates.body' => '{student} passed {level}.',
                'certificates.city' => 'Lyon',
                'certificates.signer_name' => 'John Smith',
                'certificates.signer_function' => 'Director',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(config('certificates.enabled'));
        $this->assertSame('Diploma', config('certificates.title'));
        $this->assertSame('{student} passed {level}.', config('certificates.body'));
        $this->assertSame('Lyon', config('certificates.city'));
        $this->assertSame('John Smith', config('certificates.signer_name'));
        $this->assertSame('Director', config('certificates.signer_function'));
    }

    public function test_certificate_images_are_stored_on_the_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Livewire::test(CertificateSettings::class)
            ->fillForm([
                'certificates.signature' => UploadedFile::fake()->image('signature.png'),
                'certificates.background' => UploadedFile::fake()->image('background.jpg'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        foreach (['certificates.signature', 'certificates.background'] as $key) {
            $this->assertNotNull(config($key));
            Storage::disk('local')->assertExists(config($key));
            Storage::disk('public')->assertMissing(config($key));
        }
    }

    public function test_deleted_period_does_not_block_saving(): void
    {
        app(Settings::class)->set(['first_period' => 99999]);

        Livewire::test(FeatureSettings::class)
            ->assertFormSet(['first_period' => null])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_empty_fields_are_saved_as_null(): void
    {
        Livewire::test(NotificationSettings::class)
            ->fillForm(['settings.manager_email' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull(config('settings.manager_email'));
    }

    public function test_institution_name_is_required(): void
    {
        Livewire::test(InstitutionSettings::class)
            ->fillForm(['academico.company_name' => ''])
            ->call('save')
            ->assertHasFormErrors(['academico.company_name' => 'required']);
    }

    public function test_logo_is_stored_on_the_public_disk(): void
    {
        Storage::fake('public');

        Livewire::test(InstitutionSettings::class)
            ->fillForm(['academico.logo' => UploadedFile::fake()->image('logo.png')])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNotNull(config('academico.logo'));
        Storage::disk('public')->assertExists(config('academico.logo'));
    }

    public function test_logo_cannot_be_an_svg_image(): void
    {
        Storage::fake('public');
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        Livewire::test(InstitutionSettings::class)
            ->fillForm(['academico.logo' => $svg])
            ->call('save')
            ->assertHasFormErrors(['academico.logo']);

        $this->assertNull(config('academico.logo'));
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_panel_shows_the_institution_logo(): void
    {
        app(Settings::class)->set(['academico.logo' => 'settings/logo.png']);

        $this->get(InstitutionSettings::getUrl())
            ->assertSee(Storage::disk('public')->url('settings/logo.png'));
    }

    public function test_student_pages_show_the_institution_name(): void
    {
        app(Settings::class)->set(['academico.company_name' => 'Example School']);
        auth()->logout();

        $this->get(route('register'))
            ->assertSuccessful()
            ->assertSee('Example School');
    }
}
