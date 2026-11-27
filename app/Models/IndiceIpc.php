<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndiceIpc extends Model
{
    protected $table = 'indices_ipc';

    protected $guarded = ['id'];

    public $timestamps = false;

    /** Fechas guardadas como AAAA-MM-DD, igual que las escribe el importador. */
    protected $dateFormat = 'Y-m-d';

    protected function casts(): array
    {
        return [
            'periodo' => 'immutable_date',
            'indice' => 'float',
            'variacion_anual' => 'float',
        ];
    }
}
