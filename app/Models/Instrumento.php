<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Instrumento extends Model
{
    protected $table = 'instrumentos';

    protected $guarded = ['id'];

    public function precios(): HasMany
    {
        return $this->hasMany(PrecioInstrumento::class);
    }
}
