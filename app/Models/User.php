<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoleName;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Providers\Filament\VetPanelProvider;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property Carbon|null $deactivated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Only the vet panel is open to active staff (see RoleName::isStaff()). A panel without an
     * explicit rule denies everyone, so a future owner portal must define its own access.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === VetPanelProvider::ID
            && $this->isActive()
            && $this->roles->whereIn('name', RoleName::staffValues())->isNotEmpty();
    }

    /**
     * The owner profile that this account belongs to, when the account is a tutor account (BR-08).
     *
     * @return HasOne<Owner, $this>
     */
    public function owner(): HasOne
    {
        return $this->hasOne(Owner::class);
    }

    /**
     * A deactivated member keeps the row (history, audit) but cannot sign in or receive assignments.
     */
    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('deactivated_at');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
