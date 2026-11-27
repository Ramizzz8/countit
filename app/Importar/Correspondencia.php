<?php

namespace App\Importar;

/** Qué columna del extracto es cada dato (índices desde 0) y en qué fila está la cabecera. */
final readonly class Correspondencia
{
    public function __construct(
        public int $filaCabecera = 0,
        public ?int $fecha = null,
        public ?int $concepto = null,
        public ?int $importe = null,
        public ?int $cargo = null,
        public ?int $abono = null,
        public ?int $saldo = null,
    ) {}

    /** Se puede importar: hay fecha, concepto y un importe (o cargo/abono). */
    public function completa(): bool
    {
        return $this->fecha !== null && $this->concepto !== null && ($this->importe !== null || $this->cargo !== null || $this->abono !== null);
    }

    /** @return array{filaCabecera: int, fecha: ?int, concepto: ?int, importe: ?int, cargo: ?int, abono: ?int, saldo: ?int} */
    public function toArray(): array
    {
        return [
            'filaCabecera' => $this->filaCabecera,
            'fecha' => $this->fecha,
            'concepto' => $this->concepto,
            'importe' => $this->importe,
            'cargo' => $this->cargo,
            'abono' => $this->abono,
            'saldo' => $this->saldo,
        ];
    }

    /** @param  array<string, mixed>  $a */
    public static function fromArray(array $a): self
    {
        $int = fn (string $k) => isset($a[$k]) && $a[$k] !== '' ? (int) $a[$k] : null;

        return new self((int) ($a['filaCabecera'] ?? 0), $int('fecha'), $int('concepto'), $int('importe'), $int('cargo'), $int('abono'), $int('saldo'));
    }
}
