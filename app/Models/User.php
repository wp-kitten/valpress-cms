<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany( Role::class, 'user_roles' );
    }

    public function hasRole( $role ): bool
    {
        if ( is_string( $role ) ) {
            return $this->roles->contains( 'slug', $role );
        }

        return !!$role->intersect( $this->roles )->count();
    }

    public function hasPermission( $permission ): bool
    {
        return $this->roles->map->permissions->flatten()->contains( 'slug', $permission );
    }

    /**
     * Assign a role to the user.
     *
     * @param string|Role $role Role slug or Role model
     * @return void
     */
    public function assignRole( string|Role $role ): void
    {
        if ( is_string( $role ) ) {
            $role = Role::where( 'slug', $role )->first();
        }

        if ( $role instanceof Role ) {
            $this->roles()->syncWithoutDetaching( [ $role->id ] );
            $this->load( 'roles' );
        }
    }
}
