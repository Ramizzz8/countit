<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Posicion extends Model
{
    protected $table = 'posiciones';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'participaciones' => 'float',
            'precio_medio' => 'float',
        ];
    }

    public function instrumento(): BelongsTo
    {
        return $this->belongsTo(Instrumento::class);
    }

    /** Se guarda como AAAA-MM-DD (sin hora) para que las comparaciones por fecha en SQL sean exactas. */
    protected function fechaCompra(): Attribute
    {
        return Attribute::make(
            get: fn (?string $v) => $v === null ? null : CarbonImmutable::parse($v)->startOfDay(),
            set: fn ($v) => $v === null ? null : CarbonImmutable::parse($v)->toDateString(),
        );
    }
}
