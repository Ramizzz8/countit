<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un aviso del panel: suscripción, subida de precio, gasto raro o revisión del Euríbor. */
class Aviso extends Model
{
    protected $table = 'avisos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['datos' => 'array', 'descartado_en' => 'datetime'];
    }
}
