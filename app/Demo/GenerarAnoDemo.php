<?php

namespace App\Demo;

use Carbon\CarbonImmutable;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Un año de movimientos inventados pero creíbles para la cuenta de ejemplo: Marta, Madrid.
 * Determinista: cada día usa su propia semilla (la fecha), así que el mismo día da siempre los mismos
 * movimientos aunque cambie la ventana de 12 meses.
 */
class GenerarAnoDemo
{
    public const SALDO_INICIAL = ['corriente' => 320000, 'ahorro' => 850000, 'tarjeta' => 0];

    /** @var array<string, list<array{fecha: string, concepto: string, importe: int, clase: string}>> */
    private array $movs = [];

    /** @var array<string, int> compras con tarjeta de cada mes, que se liquidan el día 3 del siguiente */
    private array $tarjetaMes = [];

    /**
     * @return array<string, list<array{fecha: string, concepto: string, importe: int, saldo: int, clase: string}>>
     */
    public function movimientos(CarbonImmutable $hasta): array
    {
        $hasta = $hasta->startOfDay();
        $desde = $hasta->subYear()->addDay();
        $this->movs = ['corriente' => [], 'ahorro' => [], 'tarjeta' => []];
        $this->tarjetaMes = [];

        for ($d = $desde; $d->lte($hasta); $d = $d->addDay()) {
            $r = new Randomizer(new Mt19937(crc32('countit-'.$d->toDateString())));
            $dia = $d->day;
            $mes = $d->month;
            $euros = fn (float $min, float $max) => (int) round($r->getFloat($min, $max) * 100);

            // Ingresos y cargos fijos.
            if ($dia === 28) {
                $this->mov('corriente', $d, 'NOMINA ACME INGENIERIA SL', 235000, 'ingreso');
            }
            if (in_array($mes, [6, 12], true) && $dia === 20) {
                $this->mov('corriente', $d, 'PAGA EXTRA ACME INGENIERIA SL', 180000, 'ingreso');
            }
            if ($dia === 1) {
                $this->mov('corriente', $d, 'PRESTAMO HIPOTECARIO 0182-4410', -64000, 'hipoteca');
                $this->mov('corriente', $d, 'RENFE CERCANIAS ABONO MENSUAL', -2000, 'consumo');
            }
            if ($dia === 2) {
                $this->mov('corriente', $d, 'TRASPASO A CUENTA AHORRO', -30000, 'transfer');
                $this->mov('ahorro', $d, 'TRASPASO DESDE CUENTA NOMINA', 30000, 'transfer');
            }
            if ($dia === 3) {
                $clave = $d->subMonthNoOverflow()->format('Y-m');
                if (($pagar = $this->tarjetaMes[$clave] ?? 0) > 0) {
                    $this->mov('corriente', $d, 'LIQUIDACION TARJETA CREDITO 7730', -$pagar, 'transfer');
                    $this->mov('tarjeta', $d, 'LIQUIDACION TARJETA PAGO RECIBIDO', $pagar, 'transfer');
                }
            }
            if ($dia === 5) {
                $this->mov('corriente', $d, 'RECIBO MOVISTAR FIBRA Y MOVIL', -4500, 'consumo');
                $this->mov('ahorro', $d, 'MYINVESTOR APORTACION FONDO INDEXADO', -15000, 'ahorro');
            }
            if ($dia === 8) {
                $estacion = in_array($mes, [12, 1, 2], true) ? 35 : (in_array($mes, [7, 8], true) ? 20 : 0);
                $this->mov('corriente', $d, 'RECIBO IBERDROLA CLIENTES SAU', -$euros(50 + $estacion, 62 + $estacion), 'consumo');
            }
            if ($dia === 10) {
                $this->mov('corriente', $d, 'RECIBO BASIC FIT SPAIN', -3990, 'consumo');
            }
            if ($dia === 12 && $mes % 2 === 0) {
                $this->mov('corriente', $d, 'RECIBO CANAL DE ISABEL II', -3840, 'consumo');
            }
            if ($dia === 15) {
                $netflix = $d->gte($hasta->subMonthsNoOverflow(4)->startOfMonth()) ? -1599 : -1399;
                $this->mov('corriente', $d, 'COMPRA TARJ. 4821 NETFLIX.COM', $netflix, 'consumo');
            }
            if ($dia === 20) {
                $this->mov('corriente', $d, 'COMPRA TARJ. 4821 SPOTIFY P1B2C3', -1199, 'consumo');
            }
            if ($dia === 7 || $dia === 21) {
                $this->mov('corriente', $d, 'COMPRA TARJ. 4821 REPSOL E.S. CASTELLANA', -$euros(48, 72), 'consumo');
            }
            if ($dia === $d->daysInMonth) {
                $this->mov('ahorro', $d, 'INTERESES CUENTA REMUNERADA', $euros(4, 9), 'ingreso');
            }

            // Una vez al año.
            if ($mes === 10 && $dia === 5) {
                $this->mov('corriente', $d, 'RECIBO AYUNTAMIENTO MADRID IBI', -41020, 'impuesto');
            }
            if ($mes === 3 && $dia === 10) {
                $this->mov('corriente', $d, 'RECIBO MAPFRE SEGUROS HOGAR', -22040, 'consumo');
            }
            if ($mes === 8 && $dia === 3) {
                $this->mov('tarjeta', $d, 'VUELING AIRLINES BCN', -21000, 'consumo');
            }
            if ($mes === 8 && $dia === 4) {
                $this->mov('tarjeta', $d, 'BOOKING.COM HOTEL', -48000, 'consumo');
            }
            if ($mes === 12 && in_array($dia, [15, 19], true)) {
                $this->mov('tarjeta', $d, $dia === 15 ? 'AMAZON EU SARL' : 'EL CORTE INGLES PRECIADOS', -$euros(85, 130), 'consumo');
            }
            if ($d->equalTo($hasta->subDays(75))) {
                $this->mov('corriente', $d, 'TALLER MECANICO GARCIA SL', -78000, 'consumo');
            }

            // El día a día.
            $finde = $d->isWeekend();
            if ($r->getFloat(0, 1) < ($finde ? 0.45 : 0.22)) {
                $this->mov('corriente', $d, 'COMPRA TARJ. 4821 MERCADONA MADRID', -$euros(18, 85), 'consumo');
            }
            if ($r->getFloat(0, 1) < 0.08) {
                $this->mov('corriente', $d, 'COMPRA TARJ. 4821 LIDL CHAMBERI', -$euros(12, 40), 'consumo');
            }
            if ($r->getFloat(0, 1) < ($finde ? 0.4 : 0.1) * ($mes === 8 ? 1.8 : 1)) {
                $sitios = ['RESTAURANTE LA TAGLIATELLA', 'BAR MANOLO', 'CAFETERIA NUEVA ESTRELLA', 'RESTAURANTE SUSHI KAN'];
                $this->mov('tarjeta', $d, $sitios[$r->getInt(0, 3)], -$euros(8, 46), 'consumo');
            }
            if ($r->getFloat(0, 1) < 0.05) {
                $this->mov('tarjeta', $d, 'GLOVO APP PEDIDO', -$euros(15, 31), 'consumo');
            }
            if ($r->getFloat(0, 1) < 0.06) {
                $this->mov('tarjeta', $d, 'AMAZON EU SARL', -$euros(12, 90), 'consumo');
            }
            if ($r->getFloat(0, 1) < 0.03) {
                $this->mov('tarjeta', $d, 'ZARA PRECIADOS', -$euros(25, 70), 'consumo');
            }
            if ($r->getFloat(0, 1) < 0.03) {
                $this->mov('corriente', $d, 'COMPRA TARJ. 4821 FARMACIA GLORIETA', -$euros(6, 25), 'consumo');
            }
            if ($r->getFloat(0, 1) < 0.02) {
                $this->mov('corriente', $d, 'BIZUM DE ANA', $euros(10, 25), 'otro');
            }

        }

        return $this->conSaldos();
    }

    /** @return list<array{mes: string, gasto: int, ahorro: int}> gasto y ahorro de cada uno de los 12 meses */
    public function resumenMensual(CarbonImmutable $hasta): array
    {
        $meses = [];
        foreach ($this->movimientos($hasta) as $movs) {
            foreach ($movs as $m) {
                $clave = substr($m['fecha'], 0, 7);
                $meses[$clave] ??= ['mes' => $clave, 'ingresos' => 0, 'gasto' => 0];
                if ($m['clase'] === 'ingreso') {
                    $meses[$clave]['ingresos'] += $m['importe'];
                } elseif (in_array($m['clase'], ['consumo', 'hipoteca', 'impuesto'], true)) {
                    $meses[$clave]['gasto'] -= $m['importe'];
                }
            }
        }
        ksort($meses);

        return array_values(array_map(
            fn ($m) => ['mes' => $m['mes'], 'gasto' => $m['gasto'], 'ahorro' => $m['ingresos'] - $m['gasto']],
            array_slice($meses, -12, 12, true),
        ));
    }

    private function mov(string $cuenta, CarbonImmutable $d, string $concepto, int $importe, string $clase): void
    {
        $this->movs[$cuenta][] = ['fecha' => $d->toDateString(), 'concepto' => $concepto, 'importe' => $importe, 'clase' => $clase];
        if ($cuenta === 'tarjeta' && $importe < 0) {
            $this->tarjetaMes[$d->format('Y-m')] = ($this->tarjetaMes[$d->format('Y-m')] ?? 0) - $importe;
        }
    }

    /** @return array<string, list<array{fecha: string, concepto: string, importe: int, saldo: int, clase: string}>> */
    private function conSaldos(): array
    {
        $salida = [];
        foreach ($this->movs as $cuenta => $movs) {
            $saldo = self::SALDO_INICIAL[$cuenta];
            $salida[$cuenta] = array_map(function ($m) use (&$saldo) {
                $saldo += $m['importe'];

                return [...$m, 'saldo' => $saldo];
            }, $movs);
        }

        return $salida;
    }
}
