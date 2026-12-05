<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Teachers\Pages\EditTeacher;
use App\Livewire\StudentAccount;
use App\Models\Period;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\PermissionsSeeder;
use Database\Seeders\TestSeeder;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class DemoAccountsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    public function test_the_login_page_lists_no_account_by_default(): void
    {
        $this->get('/admin/login')->assertSuccessful()->assertDontSee(__('Demo accounts'))->assertDontSee(__('Public demo'));
    }

    public function test_the_login_page_warns_demo_visitors_and_links_the_mailbox(): void
    {
        app(Settings::class)->set(['demo_accounts' => [['role' => 'Administrator', 'email' => 'admin@example.org', 'password' => 'secret']]]);

        $this->get('/admin/login')
            ->assertSee(__('Public demo'))
            ->assertSee(__('Anyone can see what you enter here. Do not enter real names, email addresses or other personal data.'))
            ->assertDontSee(__('Open the demo mailbox'));

        config(['services.demo_mailbox.url' => 'https://mail.demo.example.org']);

        $this->get('/admin/login')
            ->assertSee(__('Open the demo mailbox'))
            ->assertSee('href="https://mail.demo.example.org"', false);
    }

    public function test_the_login_page_lists_the_demo_accounts_and_fills_the_form(): void
    {
        app(Settings::class)->set(['demo_accounts' => [
            ['role' => 'Administrator', 'email' => 'admin@example.org', 'password' => 'secret'],
            ['role' => 'Teacher', 'email' => 'teacher@example.org', 'password' => 'secret'],
        ]]);

        $this->get('/admin/login')
            ->assertSuccessful()
            ->assertSee(__('Demo accounts'))
            ->assertSee('teacher@example.org');

        Livewire::test(Login::class)
            ->call('useDemoAccount', 1)
            ->assertSet('data.email', 'teacher@example.org')
            ->assertSet('data.password', 'secret')
            ->call('useDemoAccount', 9)
            ->assertSet('data.email', 'teacher@example.org');
    }

    public function test_the_demo_seeder_lists_an_account_per_role_that_can_log_in(): void
    {
        $this->seed(TestSeeder::class);

        $accounts = app(Settings::class)->get('demo_accounts');
        $this->assertSame(['Administrator', 'Secretary', 'Teacher', 'Student'], array_column($accounts, 'role'));

        foreach ($accounts as $account) {
            $this->assertTrue(auth()->validate(['email' => $account['email'], 'password' => $account['password']]), $account['email']);
        }
    }

    public function test_the_email_and_password_of_a_demo_account_cannot_be_changed(): void
    {
        $demoUser = User::factory()->create(['email' => 'admin@example.org']);
        $otherUser = User::factory()->create(['email' => 'jane@example.org']);
        $this->listDemoAccounts('admin@example.org');

        $this->assertThrows(fn () => $demoUser->update(['email' => 'mine@example.org']), ValidationException::class);
        $this->assertThrows(fn () => $demoUser->fresh()->update(['password' => Hash::make('other-password')]), ValidationException::class);

        $demoUser->refresh();
        $this->assertSame('admin@example.org', $demoUser->email);
        $this->assertTrue(Hash::check('password', $demoUser->password));

        $otherUser->update(['email' => 'jane.doe@example.org', 'password' => Hash::make('other-password')]);
        $this->assertSame('jane.doe@example.org', $otherUser->fresh()->email);
    }

    public function test_a_demo_account_can_log_in_when_its_password_is_hashed_again(): void
    {
        $this->seed(PermissionsSeeder::class);
        $oldHash = password_hash('password', PASSWORD_BCRYPT, ['cost' => 5]);
        $demoUser = User::factory()->create(['email' => 'admin@example.org', 'password' => $oldHash]);
        $demoUser->assignRole('admin');
        $this->listDemoAccounts('admin@example.org');

        Livewire::test(Login::class)
            ->fillForm(['email' => 'admin@example.org', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($demoUser);
        $this->assertNotSame($oldHash, $demoUser->fresh()->password);
    }

    public function test_demo_accounts_get_no_password_reset_link(): void
    {
        $this->seed(PermissionsSeeder::class);
        User::factory()->create(['email' => 'admin@example.org'])->assignRole('admin');
        User::factory()->create(['email' => 'jane@example.org'])->assignRole('admin');
        $this->listDemoAccounts('admin@example.org');
        $recipients = [];
        Event::listen(MessageSent::class, function (MessageSent $event) use (&$recipients): void {
            $recipients[] = $event->message->getTo()[0]->getAddress();
        });

        foreach (['admin@example.org', 'jane@example.org'] as $email) {
            Livewire::test(RequestPasswordReset::class)
                ->fillForm(['email' => $email])
                ->call('request')
                ->assertHasNoFormErrors();
        }

        $this->assertSame(['jane@example.org'], $recipients);
    }

    public function test_the_email_of_a_demo_account_cannot_be_edited_on_the_teacher_and_student_forms(): void
    {
        $this->seed(PermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
        app(Settings::class)->set(['current_period' => Period::factory()->create()->id]);
        $teacher = Teacher::factory()->create();
        $student = Student::factory()->create(['gender_id' => 1]);
        $teacher->user->update(['email' => 'teacher@example.org']);
        $student->user->update(['email' => 'student@example.org']);
        $this->listDemoAccounts('teacher@example.org', 'student@example.org');

        Livewire::test(EditTeacher::class, ['record' => $teacher->id])
            ->assertFormFieldIsDisabled('email')
            ->fillForm(['lastname' => 'Smith'])
            ->call('save')
            ->assertHasNoFormErrors();
        Livewire::test(EditStudent::class, ['record' => $student->id])
            ->assertFormFieldIsDisabled('email')
            ->fillForm(['lastname' => 'Smith'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('teacher@example.org', $teacher->user->fresh()->email);
        $this->assertSame('SMITH', $teacher->user->fresh()->lastname);
        $this->assertSame('student@example.org', $student->user->fresh()->email);
        $this->assertSame('SMITH', $student->user->fresh()->lastname);
    }

    public function test_a_demo_student_cannot_change_their_password(): void
    {
        $student = Student::factory()->create();
        $student->user->update(['email' => 'student@example.org']);
        $this->listDemoAccounts('student@example.org');

        Livewire::actingAs($student->user)
            ->test(StudentAccount::class)
            ->set('current_password', 'password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('savePassword')
            ->assertHasErrors(['password' => __('The email and password of the demo accounts cannot be changed.')]);

        $this->assertTrue(Hash::check('password', $student->user->fresh()->password));
    }

    /**
     * Lists the given users on the login page, with the password of the user factory.
     */
    private function listDemoAccounts(string ...$emails): void
    {
        app(Settings::class)->set(['demo_accounts' => array_map(
            fn (string $email): array => ['role' => 'Demo', 'email' => $email, 'password' => 'password'],
            $emails,
        )]);
    }
}
