<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AdminPermission;
use App\Notifications\Auth\ResetPasswordNotification;
use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

/**
 * A staff member of the admin panel (guard: admin).
 */
class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'is_active',
        'phone',
        'job_title',
        'bio',
        'timezone',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Permission slugs for this request, loaded once. */
    private ?array $permissionCache = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @param Builder<Admin> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->isSuperAdmin() ?? false;
    }

    public function hasRole(string ...$slugs): bool
    {
        return $this->role !== null && in_array($this->role->slug, $slugs, true);
    }

    public function hasPermission(AdminPermission|string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $slug = $permission instanceof AdminPermission ? $permission->value : $permission;

        if ($this->permissionCache === null) {
            $this->permissionCache = $this->role?->permissions()->pluck('slug')->all() ?? [];
        }

        return in_array($slug, $this->permissionCache, true);
    }

    /** Public URL of the uploaded avatar, or null to show the initials. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    /** The admin's own display timezone, else the site's. */
    public function displayTimezone(): string
    {
        return $this->timezone ?: (string) config('app.display_timezone', 'UTC');
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return mb_strtoupper(implode('', array_map(fn (string $p): string => mb_substr($p, 0, 1), array_slice($parts, 0, 2))));
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token, 'admin.password.reset'));
    }
}
