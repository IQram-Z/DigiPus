<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'status_akun', 'provider', 'provider_id', 'foto',
        'pengajuan_at', 'email_verified_at', 'bio', 'username_updated_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'pengajuan_at' => 'datetime',
            'username_updated_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function anggota()
    {
        return $this->hasOne(Anggota::class);
    }

    public function koleksiBuku(): HasMany
    {
        return $this->hasMany(KoleksiBuku::class);
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Buku::class, 'koleksi_buku', 'user_id', 'buku_id')
            ->wherePivot('tipe', 'favorit')
            ->withTimestamps();
    }

    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(Buku::class, 'koleksi_buku', 'user_id', 'buku_id')
            ->wherePivot('tipe', 'wishlist')
            ->withTimestamps();
    }

    /** Username unik dari teks dasar (mis. bagian depan email). */
    public static function usernameUnik(string $base): string
    {
        $b = Str::slug($base, '') ?: 'user';
        $u = $b;
        for ($i = 1; static::where('username', $u)->exists(); $i++) {
            $u = $b . $i;
        }
        return $u;
    }

    public function isAdmin(): bool { return $this->role === 'administrator'; }
    public function isPetugas(): bool { return $this->role === 'petugas'; }
    public function isStaff(): bool { return in_array($this->role, ['petugas', 'administrator'], true); }
    public function isAnggota(): bool { return $this->role === 'anggota' && $this->anggota !== null; }

    public function roleLabel(): string
    {
        return [
            'pengunjung' => 'Pengunjung',
            'anggota' => 'Anggota',
            'petugas' => 'Petugas',
            'administrator' => 'Administrator',
        ][$this->role] ?? $this->role;
    }

    /** Nama route halaman utama sesuai peran. */
    public function homeRoute(): string
    {
        return match ($this->role) {
            'administrator' => 'admin.dashboard',
            'petugas' => 'petugas.dashboard',
            default => 'dashboard',
        };
    }

    /** Foto profil: URL penuh (mis. foto Google), path unggahan (storage/avatars/..), atau avatar bawaan. */
    public function fotoUrl(): string
    {
        if (! $this->foto) {
            return asset('images/default-avatar.png');
        }
        if (str_starts_with($this->foto, 'http://') || str_starts_with($this->foto, 'https://')) {
            return $this->foto;
        }
        $clean = ltrim(preg_replace('#^storage/#', '', $this->foto), '/');
        return asset('storage/' . $clean);
    }
}