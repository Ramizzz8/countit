<?php

namespace App\Importar;

use App\Finanzas\Categoria;
use App\Finanzas\Categorizador;
use App\Finanzas\Saldos;
use App\Models\Cuenta;
use App\Models\Importacion;
use Illuminate\Support\Facades\DB;

/**
 * Convierte las filas de un extracto en movimientos de una cuenta, sin duplicar lo que ya estaba.
 *
 * Huella de cada movimiento: cuenta, fecha, importe, concepto normalizado y número de aparición de esa misma
 * combinación dentro del archivo. Así dos cafés iguales el mismo día son dos movimientos, y volver a subir el
 * mismo extracto (o uno que se solapa) no duplica nada.
 */
class ImportarMovimientos
{
    public function __construct(private Saldos $saldos, private Categorizador $categorizador) {}

    /** @param  list<list<string>>  $filas */
    public function ejecutar(Cuenta $cuenta, array $filas, Correspondencia $m, string $archivo): Importacion
    {
        [$leidos, $errores] = $this->leer($filas, $m);

        return DB::transaction(function () use ($cuenta, $leidos, $errores, $archivo) {
            $importacion = $cuenta->importaciones()->create(['archivo' => mb_substr($archivo, 0, 255)]);
            $existentes = $cuenta->movimientos()->pluck('huella')->flip();
            $vistos = [];
            $nuevos = [];
            $ahora = now();

            foreach ($leidos as $l) {
                $clave = $l['fecha'].'|'.$l['importe'].'|'.$l['normalizado'];
                $n = $vistos[$clave] = ($vistos[$clave] ?? 0) + 1;
                $huella = hash('sha256', $cuenta->id.'|'.$clave.'|'.$n);
                if (isset($existentes[$huella])) {
                    continue;
                }
                $categoria = $this->categorizador->categorizar($cuenta->user, $l['normalizado']);
                $nuevos[] = [
                    'cuenta_id' => $cuenta->id,
                    'importacion_id' => $importacion->id,
                    'fecha' => $l['fecha'],
                    'orden' => $l['orden'],
                    'concepto' => $l['concepto'],
                    'concepto_normalizado' => $l['normalizado'],
                    'importe_centimos' => $l['importe'],
                    'saldo_centimos' => $l['saldo'],
                    'categoria' => ($categoria ?? Categoria::SinCategoria)->value,
                    'categoria_por' => $categoria ? 'regla' : 'ninguna',
                    'huella' => $huella,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            }

            foreach (array_chunk($nuevos, 500) as $lote) {
                DB::table('movimientos')->insert($lote);
            }

            $importacion->update([
                'nuevos' => count($nuevos),
                'repetidos' => count($leidos) - count($nuevos),
                'errores' => count($errores),
                'errores_detalle' => $errores,
            ]);

            if (array_filter(array_column($leidos, 'saldo'), fn ($s) => $s !== null)) {
                $this->saldos->recalibrar($cuenta);
            }

            return $importacion;
        });
    }

    /**
     * @param  list<list<string>>  $filas
     * @return array{0: list<array{fecha: string, concepto: string, normalizado: string, importe: int, saldo: ?int, orden: int}>, 1: list<array{fila: int, motivo: string}>}
     */
    private function leer(array $filas, Correspondencia $m): array
    {
        $leidos = [];
        $errores = [];
        $celda = fn (array $f, ?int $i) => $i === null ? '' : trim((string) ($f[$i] ?? ''));

        // Si la fila «de cabecera» ya trae una fecha y un importe legibles, el archivo no tiene cabecera.
        $primera = $filas[$m->filaCabecera] ?? [];
        $sinCabecera = LeerValores::fecha($celda($primera, $m->fecha)) !== null && $this->importe($primera, $m, $celda) !== null;

        foreach (array_slice($filas, $m->filaCabecera + ($sinCabecera ? 0 : 1), null, true) as $i => $f) {
            $textoFecha = $celda($f, $m->fecha);
            $fecha = $textoFecha === '' ? null : LeerValores::fecha($textoFecha);
            $importe = $this->importe($f, $m, $celda);

            // Filas vacías y pies del banco («Total movimientos: 4»): ni fecha ni importe. Se saltan sin avisar.
            if ($fecha === null && $importe === null) {
                continue;
            }
            $concepto = $celda($f, $m->concepto);
            $motivo = match (true) {
                $fecha === null => $textoFecha === '' ? 'Falta la fecha' : "Fecha no válida: «{$textoFecha}»",
                $importe === null => 'Importe no válido',
                $concepto === '' => 'Falta el concepto',
                default => null,
            };
            if ($motivo) {
                $errores[] = ['fila' => $i + 1, 'motivo' => $motivo];

                continue;
            }

            $textoSaldo = $celda($f, $m->saldo);
            $leidos[] = [
                'fecha' => $fecha->toDateString(),
                'concepto' => mb_substr($concepto, 0, 255),
                'normalizado' => mb_substr(LeerValores::normalizar($concepto), 0, 255),
                'importe' => $importe,
                'saldo' => $textoSaldo === '' ? null : LeerValores::importe($textoSaldo),
                'orden' => $i,
            ];
        }

        // Muchos bancos dan el extracto de más nuevo a más antiguo: el orden del día se guarda cronológico.
        if (count($leidos) > 1 && $leidos[0]['fecha'] > $leidos[count($leidos) - 1]['fecha']) {
            $total = count($leidos);
            foreach ($leidos as $k => $l) {
                $leidos[$k]['orden'] = $total - $k;
            }
        }

        return [$leidos, $errores];
    }

    private function importe(array $f, Correspondencia $m, \Closure $celda): ?int
    {
        if ($m->importe !== null) {
            return LeerValores::importe($celda($f, $m->importe));
        }
        $cargo = LeerValores::importe($celda($f, $m->cargo));
        $abono = LeerValores::importe($celda($f, $m->abono));
        if ($cargo === null && $abono === null) {
            return null;
        }

        return abs($abono ?? 0) - abs($cargo ?? 0);
    }
}
