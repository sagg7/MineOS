<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'is_active', 'preferred_locale', 'preferred_theme', 'workflow_email_enabled', 'workflow_email_critical_only'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
    implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'workflow_email_enabled' => 'boolean',
            'workflow_email_critical_only' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function preferredLocale(): string
    {
        $locale = $this->getAttribute('preferred_locale');

        return in_array($locale, ['es', 'en'], true)
            ? $locale
            : config('app.locale', 'es');
    }

    public function preferredTheme(): string
    {
        $theme = $this->getAttribute('preferred_theme');

        return in_array($theme, ['light', 'dark', 'system'], true)
            ? $theme
            : 'system';
    }

    public function workflowEmailEnabled(): bool
    {
        return (bool) ($this->getAttribute('workflow_email_enabled') ?? true);
    }

    public function workflowEmailCriticalOnly(): bool
    {
        return (bool) ($this->getAttribute('workflow_email_critical_only') ?? false);
    }

    public function wantsWorkflowEmailForSeverity(string $severity): bool
    {
        if (! $this->workflowEmailEnabled()) {
            return false;
        }

        if ($this->workflowEmailCriticalOnly()) {
            return $severity === 'danger';
        }

        return true;
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function employeeProfile(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        $permissions = [];

        foreach ($this->roles()->with('permissions:id,name')->get() as $role) {
            foreach ($role->permissions as $permission) {
                $permissions[] = $permission->name;
            }
        }

        return array_values(array_unique($permissions));
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionNames(), true);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->permissionNames() !== [];
    }
}
