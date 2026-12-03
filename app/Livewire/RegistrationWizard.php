<?php

namespace App\Livewire;

use App\Models\Contact;
use App\Models\Institution;
use App\Models\PhoneNumber;
use App\Models\Profession;
use App\Models\Student;
use App\Models\User;
use App\Traits\ReportsErrors;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class RegistrationWizard extends Component
{
    use ReportsErrors;
    use WithFileUploads;

    #[Locked]
    public int $currentStep = 1;

    #[Locked]
    public int $totalSteps = 5;

    // Step 1: User data
    public string $firstname = '';

    public string $lastname = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public int $gender = 0;

    public string $idnumber = '';

    // Step 2: Personal info
    public string $birthdate = '';

    public string $address = '';

    /** @var array<int, string> */
    public array $phonenumbers = [''];

    public string $profession = '';

    public string $institution = '';

    // Step 3: Profile picture
    public $photo = null;

    // Step 4: Contacts
    /** @var array<int, array{firstname: string, lastname: string, email: string, idnumber: string, address: string, phonenumbers: array<int, string>}> */
    public array $contacts = [];

    // Step 5: Review & consent
    public bool $accept_terms = false;

    public bool $accept_rules = false;

    #[Locked]
    public bool $registered = false;

    /** @var array<int, string> */
    #[Locked]
    public array $institutions = [];

    // The registration settings are locked, so that the browser cannot turn off the picture or the terms.
    #[Locked]
    public bool $pictureAllowed = true;

    #[Locked]
    public bool $pictureMandatory = false;

    #[Locked]
    public ?string $termsUrl = null;

    #[Locked]
    public ?string $rulesUrl = null;

    public function mount(): void
    {
        $this->institutions = Institution::orderBy('name')->pluck('name')->toArray();
        $this->pictureAllowed = config('registration.picture.enabled', true);
        $this->pictureMandatory = config('registration.picture.mandatory', false);
        $this->termsUrl = config('registration.terms_url');
        $this->rulesUrl = config('registration.rules_url');

        if (! $this->pictureAllowed) {
            $this->totalSteps = 4;
        }
    }

    public function nextStep(): void
    {
        $this->validateCurrentStep();
        $this->currentStep = min($this->currentStep + 1, $this->totalSteps);
    }

    public function previousStep(): void
    {
        $this->currentStep = max($this->currentStep - 1, 1);
    }

    public function goToStep(int $step): void
    {
        if ($step < $this->currentStep) {
            $this->currentStep = $step;
        }
    }

    public function addPhoneNumber(): void
    {
        $this->phonenumbers[] = '';
    }

    public function removePhoneNumber(int $index): void
    {
        if (count($this->phonenumbers) > 1) {
            unset($this->phonenumbers[$index]);
            $this->phonenumbers = array_values($this->phonenumbers);
        }
    }

    public function addContact(): void
    {
        $this->contacts[] = [
            'firstname' => '',
            'lastname' => '',
            'email' => '',
            'idnumber' => '',
            'address' => '',
            'phonenumbers' => [''],
        ];
    }

    public function removeContact(int $index): void
    {
        unset($this->contacts[$index]);
        $this->contacts = array_values($this->contacts);
    }

    public function addContactPhone(int $contactIndex): void
    {
        $this->contacts[$contactIndex]['phonenumbers'][] = '';
    }

    public function removeContactPhone(int $contactIndex, int $phoneIndex): void
    {
        if (count($this->contacts[$contactIndex]['phonenumbers']) > 1) {
            unset($this->contacts[$contactIndex]['phonenumbers'][$phoneIndex]);
            $this->contacts[$contactIndex]['phonenumbers'] = array_values($this->contacts[$contactIndex]['phonenumbers']);
        }
    }

    public function register(): void
    {
        $key = 'registration:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            session()->flash('error', __('Too many registration attempts. Please try again later.'));

            return;
        }
        RateLimiter::hit($key, 300);

        // The browser decides which step is shown, so every step is validated again.
        $this->validateSteps($this->steps());

        Log::info('Starting student registration process');

        try {
            $user = DB::transaction(function () {
                // 1. Create User
                $user = User::create([
                    'firstname' => $this->firstname,
                    'lastname' => $this->lastname,
                    'email' => $this->email,
                    'password' => Hash::make($this->password),
                ]);

                Log::info('New user created with ID '.$user->id);

                // 2. Create Student
                $student = Student::create([
                    'id' => $user->id,
                    'idnumber' => $this->idnumber,
                    'gender_id' => $this->gender,
                    'birthdate' => Carbon::parse($this->birthdate)->toDateString(),
                    'address' => $this->address,
                ]);

                Log::info('New student created with ID '.$student->id);

                // 3. Phone numbers
                foreach ($this->phonenumbers as $number) {
                    if (! empty(trim($number))) {
                        PhoneNumber::create([
                            'phoneable_id' => $student->id,
                            'phoneable_type' => Student::class,
                            'phone_number' => $number,
                        ]);
                    }
                }

                // 4. Profession & Institution
                if (! empty($this->profession)) {
                    $profession = Profession::firstOrCreate(['name' => $this->profession]);
                    $student->update(['profession_id' => $profession->id]);
                }

                if (! empty($this->institution)) {
                    $institution = Institution::firstOrCreate(['name' => $this->institution]);
                    $student->update(['institution_id' => $institution->id]);
                }

                // 5. Profile picture (non-fatal)
                try {
                    if ($this->photo && $this->pictureAllowed) {
                        $student
                            ->addMedia($this->photo->getRealPath())
                            ->usingFileName('profilePicture.jpg')
                            ->toMediaCollection('profile-picture');
                        Log::info('Profile picture added to student profile');
                    }
                } catch (\Throwable $e) {
                    $this->reportError($e, 'RegistrationWizard::register.photo', [
                        'student_id' => $student->id,
                    ]);
                }

                // 6. Contacts
                foreach ($this->contacts as $contactData) {
                    $contact = Contact::create([
                        'student_id' => $student->id,
                        'firstname' => $contactData['firstname'],
                        'lastname' => $contactData['lastname'],
                        'idnumber' => $contactData['idnumber'] ?? '',
                        'address' => $contactData['address'] ?? '',
                        'email' => $contactData['email'],
                    ]);

                    foreach ($contactData['phonenumbers'] ?? [] as $number) {
                        if (! empty(trim($number))) {
                            PhoneNumber::create([
                                'phoneable_id' => $contact->id,
                                'phoneable_type' => Contact::class,
                                'phone_number' => $number,
                            ]);
                        }
                    }
                }

                return $user;
            });

            Log::info('Registration completed for student ID '.$user->id);

            auth()->login($user);

            $this->registered = true;
        } catch (\Throwable $e) {
            $this->reportError($e, 'RegistrationWizard::register', [
                'email' => $this->email,
            ]);

            session()->flash('error', __('An error occurred during registration. Please try again.'));
        }
    }

    protected function validateCurrentStep(): void
    {
        $this->validateSteps([$this->getActualStep()]);
    }

    /**
     * @param  list<string>  $steps
     */
    protected function validateSteps(array $steps): void
    {
        $rules = array_filter(array_merge(...array_map(fn (string $step): array => $this->rulesForStep($step), $steps)));

        // Livewire treats an empty array as "no rules given" and throws, looking for a $rules property.
        // This happens on the review step when neither terms nor rules URLs are configured.
        if ($rules === []) {
            return;
        }

        $this->validate($rules);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rulesForStep(string $step): array
    {
        return match ($step) {
            'user_data' => [
                'firstname' => 'required|max:255',
                'lastname' => 'required|max:255',
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::defaults()],
                'gender' => 'required|in:0,1,2',
                'idnumber' => 'required|max:12',
            ],
            'personal_info' => [
                'birthdate' => 'required|date|before_or_equal:today',
                'address' => 'required|max:255',
                'phonenumbers' => 'required|array|min:1',
                'phonenumbers.*' => 'required|string|max:30',
                'profession' => 'nullable|max:255',
                'institution' => 'nullable|max:255',
            ],
            'picture' => [
                'photo' => $this->pictureMandatory ? 'required|image|max:5120' : 'nullable|image|max:5120',
            ],
            'contacts' => [
                'contacts' => 'array',
                'contacts.*.firstname' => 'required|string|max:255',
                'contacts.*.lastname' => 'required|string|max:255',
                'contacts.*.email' => 'required|email|max:255',
                'contacts.*.idnumber' => 'nullable|string|max:255',
                'contacts.*.address' => 'nullable|string|max:255',
                'contacts.*.phonenumbers' => 'required|array|min:1',
                'contacts.*.phonenumbers.*' => 'required|string|max:30',
            ],
            'review' => [
                'accept_terms' => $this->termsUrl ? 'accepted' : null,
                'accept_rules' => $this->rulesUrl ? 'accepted' : null,
            ],
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    protected function steps(): array
    {
        return $this->pictureAllowed
            ? ['user_data', 'personal_info', 'picture', 'contacts', 'review']
            : ['user_data', 'personal_info', 'contacts', 'review'];
    }

    protected function getActualStep(): string
    {
        return $this->steps()[$this->currentStep - 1] ?? 'review';
    }

    /**
     * Names of the fields in validation messages, in the language of the visitor.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'firstname' => __('First name'),
            'lastname' => __('Last name'),
            'email' => __('Email'),
            'password' => __('Password'),
            'gender' => __('Gender'),
            'idnumber' => __('ID Number'),
            'birthdate' => __('Date of birth'),
            'address' => __('Address'),
            'phonenumbers' => __('Phone Numbers'),
            'phonenumbers.*' => __('Phone number'),
            'profession' => __('Profession'),
            'institution' => __('Institution'),
            'photo' => __('Profile picture'),
            'contacts.*.firstname' => __('First name'),
            'contacts.*.lastname' => __('Last name'),
            'contacts.*.email' => __('Email'),
            'contacts.*.idnumber' => __('ID Number'),
            'contacts.*.address' => __('Address'),
            'contacts.*.phonenumbers' => __('Phone Numbers'),
            'contacts.*.phonenumbers.*' => __('Phone number'),
            'accept_terms' => __('Terms and Conditions'),
            'accept_rules' => __('School Rules'),
        ];
    }

    public function render()
    {
        return view('livewire.registration-wizard')
            ->layout('components.layouts.student', ['title' => __('Register')]);
    }
}
