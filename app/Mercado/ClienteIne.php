<?php

namespace App\Mercado;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * API JSON del INE (servicios.ine.es, sin clave): índices nacionales general y de los 13 grupos ECOICOP v2.
 * Los grupos se reconocen por su nombre, no por su posición, para que un cambio de orden no los confunda.
 */
class ClienteIne
{
    private const GRUPOS = [
        'Índice general' => 'general',
        'Alimentos y bebidas no alcohólicas' => '01',
        'Bebidas alcohólicas' => '02',
        'Vestido y calzado' => '03',
        'Vivienda' => '04',
        'Muebles' => '05',
        'Sanidad' => '06',
        'Transporte' => '07',
        'Información y comunicaciones' => '08',
        'Actividades recreativas' => '09',
        'Enseñanza' => '10',
        'Restaurantes' => '11',
        'Seguros y servicios financieros' => '12',
        'Cuidado personal' => '13',
    ];

    /** @return list<array{grupo: string, periodo: string, indice: ?float, variacion_anual: ?float}> */
    public function indices(int $ultimos = 25): array
    {
        $tabla = config('countit.ine.tabla');
        $respuesta = Http::timeout(30)->retry(2, 1000, throw: false)
            ->withHeaders(['User-Agent' => 'Countit/1.0'])
            ->get("https://servicios.ine.es/wstempus/js/ES/DATOS_TABLA/{$tabla}", ['nult' => $ultimos]);
        if (! $respuesta->successful()) {
            throw new RuntimeException("El INE ha respondido con {$respuesta->status()}.");
        }
        $series = json_decode($respuesta->body(), true);
        if (! is_array($series) || ! array_is_list($series)) {
            throw new RuntimeException('El INE ha devuelto algo que no es la lista de series esperada.');
        }

        $filas = [];
        foreach ($series as $s) {
            $nombre = (string) ($s['Nombre'] ?? '');
            $tipo = str_ends_with(trim($nombre), 'Variación anual.') ? 'variacion_anual' : (str_ends_with(trim($nombre), 'Índice.') ? 'indice' : null);
            $grupo = $this->grupo($nombre);
            if ($tipo === null || $grupo === null) {
                continue;
            }
            foreach ((array) ($s['Data'] ?? []) as $d) {
                if (! isset($d['Anyo'], $d['FK_Periodo'], $d['Valor']) || $d['FK_Periodo'] < 1 || $d['FK_Periodo'] > 12) {
                    continue;
                }
                $periodo = sprintf('%04d-%02d-01', $d['Anyo'], $d['FK_Periodo']);
                $filas["{$grupo}|{$periodo}"] ??= ['grupo' => $grupo, 'periodo' => $periodo, 'indice' => null, 'variacion_anual' => null];
                $filas["{$grupo}|{$periodo}"][$tipo] = (float) $d['Valor'];
            }
        }
        if ($filas === []) {
            throw new RuntimeException('La respuesta del INE no trae los grupos esperados.');
        }

        return array_values($filas);
    }

    private function grupo(string $nombre): ?string
    {
        foreach (self::GRUPOS as $texto => $codigo) {
            if (str_contains($nombre, "Nacional. {$texto}")) {
                return $codigo;
            }
        }

        return null;
    }
}
