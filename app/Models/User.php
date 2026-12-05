<?php

namespace App\Models;

use App\Events\UserDeleting;
use App\Services\Settings;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory;
    use HasRoles;
    use LogsActivity;
    use Notifiable;
    use SoftDeletes;

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnyRole(['admin', 'secretary', 'viewer']) || $this->isTeacher();
    }

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected $dispatchesEvents = [
        'deleting' => UserDeleting::class,
    ];

    /**
     * The accounts that the login page of a public demo lists keep their email and password, so that a visitor
     * cannot lock the other visitors out of the demo. Their password may still be hashed again, such as on login.
     */
    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            $account = $user->demoAccount();

            if ($account === null) {
                return;
            }

            $changedCredentials = array_filter([
                'email' => $user->isDirty('email'),
                'password' => $user->isDirty('password') && ! Hash::check($account['password'], $user->password),
            ]);

            if ($changedCredentials !== []) {
                throw ValidationException::withMessages(
                    array_map(fn (): string => __('The email and password of the demo accounts cannot be changed.'), $changedCredentials),
                );
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logUnguarded();
    }

    public function isDemoAccount(): bool
    {
        return $this->demoAccount() !== null;
    }

    /**
     * The entry of the demo_accounts setting for this user, found by the email it is stored with.
     *
     * @return array{role: string, email: string, password: string}|null
     */
    private function demoAccount(): ?array
    {
        $email = $this->getOriginal('email');

        if ($email === null) {
            return null;
        }

        return collect(app(Settings::class)->get('demo_accounts') ?? [])->firstWhere('email', $email);
    }

    /**
     * The demo accounts get no password reset link: it would land in the public mailbox of the demo.
     */
    public function routeNotificationForMail(Notification $notification): ?string
    {
        if ($notification instanceof ResetPassword && $this->isDemoAccount()) {
            return null;
        }

        return $this->email;
    }

    public function isTeacher()
    {
        return Teacher::whereId($this->id)->count() > 0;
    }

    public function isStudent()
    {
        return Student::whereId($this->id)->count() > 0;
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'id', 'id');
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class, 'id', 'id');
    }

    public function getFirstnameAttribute($value): string
    {
        return Str::title($value);
    }

    public function getLastnameAttribute($value): string
    {
        return Str::upper($value);
    }

    public function getNameAttribute(): string
    {
        return $this->firstname.' '.$this->lastname;
    }

    /**
     * Emails are unique and used to log in. They are stored in lower case, and an empty email is stored as null,
     * so that users without email do not conflict.
     */
    public function setEmailAttribute(?string $value): void
    {
        $value = trim((string) $value);

        $this->attributes['email'] = $value === '' ? null : Str::lower($value);
    }
}
