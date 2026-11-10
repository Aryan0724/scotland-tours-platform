<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Customer\Models\Customer;
use App\Domain\Fleet\Models\Driver;
use App\Support\Audit\LogsChanges;
use App\Support\Auth\Role;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Musonza\Chat\Traits\Messageable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Anyone who signs in: staff (admin panel), drivers (driver app) and customers (customer app).
 * Only active staff accounts can open the admin panel.
 */
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, LogsChanges, Messageable, Notifiable, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'is_active',
        'receives_alerts',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'receives_alerts' => 'boolean',
            'deactivated_at' => 'datetime',
            'last_login_at' => 'datetime',
            'phone_verified_at' => 'datetime',
        ];
    }

    /** Text messages go only to a verified number. */
    public function routeNotificationForSms(): ?string
    {
        return $this->phone_verified_at !== null ? $this->phone : null;
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(Role::Customer->value);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        // Any role other than the two app roles is a staff role, including custom roles
        // created on the Roles screen.
        return $this->is_active && $this->isStaff();
    }

    /** @return HasOne<Driver, $this> */
    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    /** @return HasOne<Customer, $this> */
    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function isStaff(): bool
    {
        return $this->getRoleNames()->diff([Role::Driver->value, Role::Customer->value])->isNotEmpty();
    }

    public function deactivate(): void
    {
        $this->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();
        $this->tokens()->delete();
    }
}
