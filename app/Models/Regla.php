<?php

namespace App\Models;

use App\Finanzas\Categoria;
use Illuminate\Database\Eloquent\Model;

class Regla extends Model
{
    protected $table = 'reglas';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'categoria' => Categoria::class,
            'prioridad' => 'integer',
        ];
    }
}
