<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoCambio extends Model
{
    protected $table = 'tipos_cambio';

    protected $guarded = ['id'];

    public $timestamps = false;

    /** Fechas guardadas como AAAA-MM-DD, igual que las escribe el importador. */
    protected $dateFormat = 'Y-m-d';

    protected function casts(): array
    {
        return [
            'fecha' => 'immutable_date',
            'por_euro' => 'float',
        ];
    }
}
