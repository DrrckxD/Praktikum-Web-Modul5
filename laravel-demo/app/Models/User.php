<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_USER = 'user';

    public const ROLE_CREATOR = 'creator';

    // role sengaja TIDAK fillable, supaya tidak bisa diisi lewat request register
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Nilai awal di sisi model, sama dengan default di database
    protected $attributes = [
        'role' => self::ROLE_USER,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Koleksi media milik pengguna. */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class)->withTimestamps();
    }

    /** Isi klaim "sub" pada token JWT. */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /** Klaim tambahan pada token (tidak dipakai: role selalu dibaca dari database). */
    public function getJWTCustomClaims(): array
    {
        return [];
    }
}
