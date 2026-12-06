<?php

/**
 * [PAGE-DESCRIPTION] Model Eloquent Tabel 1: users — Akun & Hak Akses Pengguna KambingKu (Mas Dwi & Bu Hesti) beserta URL foto profil avatar.
 * [CTRL+F ANCHOR] MODEL-USER
 * [IMAGE-PLACEHOLDER] Avatar pengguna diambil dari /storage/avatars/ via profile_photo_path atau fallback inisial nama.
 */

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_MANAGER = 'manager_kandang';
    public const ROLE_OWNER = 'owner';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'profile_photo_path',
        'password',
        'role',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function profilePhotoUrl(): ?string
    {
        if (! $this->profile_photo_path) {
            return null;
        }

        return Storage::url($this->profile_photo_path);
    }
}
