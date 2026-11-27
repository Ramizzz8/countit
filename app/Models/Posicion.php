<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Posicion extends Model
{
    protected $table = 'posiciones';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fecha_compra' => 'immutable_date',
            'participaciones' => 'float',
            'precio_medio' => 'float',
        ];
    }

    public function instrumento(): BelongsTo
    {
        return $this->belongsTo(Instrumento::class);
    }
}
