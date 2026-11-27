<?php

namespace App\Models;

use App\Finanzas\Categoria;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Movimiento extends Model
{
    use HasFactory;

    protected $table = 'movimientos';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'importe_centimos' => 'integer',
            'saldo_centimos' => 'integer',
            'orden' => 'integer',
            'categoria' => Categoria::class,
        ];
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }

    /** Se guarda como AAAA-MM-DD (sin hora) para que las comparaciones por fecha en SQL sean exactas. */
    protected function fecha(): Attribute
    {
        return Attribute::make(
            get: fn (?string $v) => $v === null ? null : CarbonImmutable::parse($v)->startOfDay(),
            set: fn ($v) => $v === null ? null : CarbonImmutable::parse($v)->toDateString(),
        );
    }
}
