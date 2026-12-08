<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'username', 'phone', 'password', 'trust_id', 'college_id', 'campus_id',
        'student_id', 'employee_id', 'avatar', 'is_active', 'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected ?array $permissionCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function trust(): BelongsTo
    {
        return $this->belongsTo(Trust::class)->withoutGlobalScopes();
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class)->withoutGlobalScopes();
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class)->withoutGlobalScopes();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withoutGlobalScopes();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withoutGlobalScopes();
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function roleSlugs(): array
    {
        return $this->roles->pluck('slug')->all();
    }

    public function hasRole(string|array $slugs): bool
    {
        return count(array_intersect((array) $slugs, $this->roleSlugs())) > 0;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }

    /** Authority level of the user's most powerful role (lower number = more power; 99 = no role). */
    public function roleLevel(): int
    {
        return (int) ($this->roles->min('level') ?? 99);
    }

    /** True for a Trust Admin account that works at trust level (not tied to one college). */
    public function isTrustLevelAdmin(): bool
    {
        return $this->hasRole('trust-admin') && $this->trust_id && $this->college_id === null;
    }

    public function permissionSlugs(): array
    {
        if ($this->permissionCache === null) {
            $this->permissionCache = Permission::query()
                ->whereHas('roles', fn ($q) => $q->whereIn('roles.id', $this->roles->pluck('id')))
                ->pluck('slug')->unique()->values()->all();
        }

        return $this->permissionCache;
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($slug, $this->permissionSlugs(), true);
    }

    public function hasAnyPermission(array $slugs): bool
    {
        foreach ($slugs as $slug) {
            if ($this->hasPermission($slug)) {
                return true;
            }
        }

        return false;
    }

    public function flushPermissionCache(): void
    {
        $this->permissionCache = null;
        $this->unsetRelation('roles');
    }

    public function primaryRoleName(): string
    {
        return $this->roles->sortBy('level')->first()?->name ?? 'User';
    }
}
