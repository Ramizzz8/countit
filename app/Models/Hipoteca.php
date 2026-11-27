<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Hipoteca variable de la persona (una como mucho). */
class Hipoteca extends Model
{
    protected $table = 'hipotecas';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'capital_pendiente_centimos' => 'integer',
            'valor_vivienda_centimos' => 'integer',
            'anos_restantes' => 'integer',
            'diferencial' => 'float',
            'mes_revision' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
