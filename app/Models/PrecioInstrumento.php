<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrecioInstrumento extends Model
{
    protected $table = 'precios_instrumento';

    protected $guarded = ['id'];

    public $timestamps = false;

    /** Fechas guardadas como AAAA-MM-DD, igual que las escribe el importador. */
    protected $dateFormat = 'Y-m-d';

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
