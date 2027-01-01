<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * @property int $id
 * @property string $public_id The OIDC `sub`; never changes and is never reused.
 * @property bool $is_superadmin Manages Organizations. Set only by `user:superadmin`, so no form can grant it.
 * @property int $session_epoch Incremented to end every session the user has.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = ['session_epoch' => 0, 'is_superadmin' => false];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->public_id ??= (string) Str::uuid7();
        });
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
            'password' => 'hashed',
            'session_epoch' => 'integer',
            'is_superadmin' => 'boolean',
        ];
    }

    /**
     * End every portal and Brand session of this user, on all devices.
     */
    public function revokeAllSessions(): void
    {
        $this->increment('session_epoch');
        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }

    /** @return HasMany<SocialAccount, $this> */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /** @return HasMany<OrganizationMember, $this> */
    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    /** @return HasMany<BrandMember, $this> */
    public function brandMemberships(): HasMany
    {
        return $this->hasMany(BrandMember::class);
    }

    /** @return HasOne<ArtistProfile, $this> */
    public function artistProfile(): HasOne
    {
        return $this->hasOne(ArtistProfile::class);
    }
}
