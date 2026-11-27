<?php

namespace App\Finanzas;

/**
 * Categorías fijas de Countit. Las de consumo se enlazan con un grupo del IPC del INE
 * (ECOICOP) para calcular «tu inflación real»; las demás quedan fuera del IPC.
 */
enum Categoria: string
{
    case Alimentacion = 'alimentacion';
    case BebidasTabaco = 'bebidas_tabaco';
    case Ropa = 'ropa';
    case Vivienda = 'vivienda';
    case Hogar = 'hogar';
    case Salud = 'salud';
    case Transporte = 'transporte';
    case Comunicaciones = 'comunicaciones';
    case Ocio = 'ocio';
    case Educacion = 'educacion';
    case Restaurantes = 'restaurantes';
    case Seguros = 'seguros';
    case OtrosGastos = 'otros_gastos';
    case Ingresos = 'ingresos';
    case Hipoteca = 'hipoteca';
    case Impuestos = 'impuestos';
    case Ahorro = 'ahorro';
    case Transferencias = 'transferencias';
    case SinCategoria = 'sin_categoria';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alimentacion => 'Alimentación y súper',
            self::BebidasTabaco => 'Bebidas y tabaco',
            self::Ropa => 'Ropa y calzado',
            self::Vivienda => 'Vivienda y suministros',
            self::Hogar => 'Hogar',
            self::Salud => 'Salud',
            self::Transporte => 'Transporte',
            self::Comunicaciones => 'Comunicaciones',
            self::Ocio => 'Ocio y cultura',
            self::Educacion => 'Educación',
            self::Restaurantes => 'Restaurantes y viajes',
            self::Seguros => 'Seguros y servicios financieros',
            self::OtrosGastos => 'Otros gastos',
            self::Ingresos => 'Ingresos',
            self::Hipoteca => 'Hipoteca y préstamos',
            self::Impuestos => 'Impuestos y tasas',
            self::Ahorro => 'Ahorro e inversión',
            self::Transferencias => 'Transferencias propias',
            self::SinCategoria => 'Sin categoría',
        };
    }

    /** Grupo ECOICOP v2 del INE (13 grupos); null si no es gasto de consumo. */
    public function grupoIpc(): ?string
    {
        return match ($this) {
            self::Alimentacion => '01',
            self::BebidasTabaco => '02',
            self::Ropa => '03',
            self::Vivienda => '04',
            self::Hogar => '05',
            self::Salud => '06',
            self::Transporte => '07',
            self::Comunicaciones => '08',
            self::Ocio => '09',
            self::Educacion => '10',
            self::Restaurantes => '11',
            self::Seguros => '12',
            // ECOICOP v2 (desde 2026): cuidado personal, protección social y bienes y servicios diversos.
            self::OtrosGastos => '13',
            default => null,
        };
    }

    public function esConsumo(): bool
    {
        return $this->grupoIpc() !== null;
    }

    /** @return list<self> */
    public static function consumo(): array
    {
        return array_values(array_filter(self::cases(), fn (self $c) => $c->esConsumo()));
    }

    /** @return list<array{valor: string, etiqueta: string, consumo: bool}> */
    public static function opciones(): array
    {
        return array_map(fn (self $c) => ['valor' => $c->value, 'etiqueta' => $c->etiqueta(), 'consumo' => $c->esConsumo()], self::cases());
    }
}
