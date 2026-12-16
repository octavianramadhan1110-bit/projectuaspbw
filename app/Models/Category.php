<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Model kategori perlengkapan outdoor (contoh: Tenda, Tas & Carrier, Logistik & Beli).
class Category extends Model
{
    protected $fillable = ['name', 'slug'];

    // Relasi satu kategori memiliki banyak item alat.
    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }
}
