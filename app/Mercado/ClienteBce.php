<?php

namespace App\Mercado;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** API pública del Banco Central Europeo (data-api.ecb.europa.eu, sin clave), en CSV. */
class ClienteBce
{
    /** @return list<array{divisa: string, fecha: string, por_euro: float}> tipos de referencia diarios */
    public function cambios(array $divisas, CarbonImmutable $desde): array
    {
        $filas = $this->csv('EXR/D.'.implode('+', $divisas).'.EUR.SP00.A', $desde);

        return array_map(fn ($f) => ['divisa' => $f['CURRENCY'], 'fecha' => $f['TIME_PERIOD'], 'por_euro' => (float) $f['OBS_VALUE']], $filas);
    }

    /** @return list<array{periodo: string, valor: float}> Euríbor a 12 meses, media mensual */
    public function euribor(CarbonImmutable $desde): array
    {
        $filas = $this->csv('FM/M.U2.EUR.RT.MM.EURIBOR1YD_.HSTA', $desde->startOfMonth(), 'Y-m');

        return array_map(fn ($f) => ['periodo' => $f['TIME_PERIOD'].'-01', 'valor' => round((float) $f['OBS_VALUE'], 3)], $filas);
    }

    /** @return list<array<string, string>> */
    private function csv(string $serie, CarbonImmutable $desde, string $formato = 'Y-m-d'): array
    {
        $r = Http::timeout(30)->withHeaders(['User-Agent' => 'Countit/1.0'])
            ->get("https://data-api.ecb.europa.eu/service/data/{$serie}", ['startPeriod' => $desde->format($formato), 'format' => 'csvdata']);
        if (! $r->successful()) {
            throw new RuntimeException("El BCE ha respondido con {$r->status()}.");
        }
        $lineas = array_values(array_filter(preg_split('/\r?\n/', trim($r->body()))));
        $cabecera = str_getcsv($lineas[0] ?? '', ',', '"', '');
        if (! in_array('TIME_PERIOD', $cabecera, true) || ! in_array('OBS_VALUE', $cabecera, true)) {
            throw new RuntimeException('El BCE ha devuelto algo que no es el CSV esperado.');
        }

        $filas = [];
        foreach (array_slice($lineas, 1) as $l) {
            $f = array_combine($cabecera, array_pad(str_getcsv($l, ',', '"', ''), count($cabecera), ''));
            if ($f['OBS_VALUE'] !== '' && is_numeric($f['OBS_VALUE'])) {
                $filas[] = $f;
            }
        }

        return $filas;
    }
}
