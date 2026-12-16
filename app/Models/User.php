<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// Model akun pengguna sistem dengan pemisahan role (owner, admin, kasir, pelanggan).
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // Kolom yang boleh diisi secara mass assignment saat registrasi atau CRUD Admin.
    protected $fillable = [
        'name',
        'email',
        'no_hp',
        'role',
        'password',
    ];

    // Kolom sensitif yang disembunyikan saat serialisasi data.
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Konversi tipe atribut otomatis oleh Eloquent.
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
}