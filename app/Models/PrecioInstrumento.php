<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrecioInstrumento extends Model
{
    protected $table = 'precios_instrumento';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'fecha' => 'immutable_date',
            'apertura' => 'float',
            'maximo' => 'float',
            'minimo' => 'float',
            'cierre' => 'float',
        ];
    }
}
