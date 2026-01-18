<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'current_organization_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function ownedOrganizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'owner_id');
    }

    public function currentOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'current_organization_id');
    }

    public function switchOrganization(Organization $organization): void
    {
        if ($this->organizations->contains($organization)) {
            $this->update(['current_organization_id' => $organization->id]);
        }
    }

    public function getRoleInOrganization(?Organization $organization = null): ?string
    {
        $organization = $organization ?? $this->currentOrganization;

        if (!$organization) {
            return null;
        }

        return $this->organizations()
            ->where('organization_id', $organization->id)
            ->first()
            ?->pivot
            ?->role;
    }

    public function isOwnerOf(Organization $organization): bool
    {
        return $this->getRoleInOrganization($organization) === 'owner';
    }

    public function isAdminOf(Organization $organization): bool
    {
        return in_array($this->getRoleInOrganization($organization), ['owner', 'admin']);
    }

    public function createOrganization(string $name): Organization
    {
        $organization = Organization::create([
            'name' => $name,
            'owner_id' => $this->id,
        ]);

        $this->organizations()->attach($organization->id, ['role' => 'owner']);

        if (!$this->current_organization_id) {
            $this->update(['current_organization_id' => $organization->id]);
        }

        return $organization;
    }
}
