<?php

namespace App\Demo;

use App\Finanzas\DetectarAvisos;
use App\Importar\AdivinarColumnas;
use App\Importar\ImportarMovimientos;
use App\Models\Instrumento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Crea la copia temporal de la cuenta de ejemplo para un visitante: Marta, con un año de movimientos. */
class CrearCuentaDemo
{
    public const HORAS = 24;

    public const CUENTAS = [
        'corriente' => ['nombre' => 'Cuenta nómina', 'tipo' => 'corriente', 'banco' => 'BBVA', 'ultimos4' => '4821'],
        'ahorro' => ['nombre' => 'Ahorro', 'tipo' => 'ahorro', 'banco' => 'BBVA', 'ultimos4' => null],
        'tarjeta' => ['nombre' => 'Tarjeta de crédito', 'tipo' => 'tarjeta', 'banco' => 'BBVA', 'ultimos4' => '7730'],
    ];

    /** Símbolo, participaciones, precio medio (en su divisa) y fecha de compra. */
    public const POSICIONES = [
        ['IWDA', 45, 92.30, '2025-06-12'],
        ['IBE', 120, 15.10, '2025-09-03'],
        ['AAPL', 10, 205.00, '2025-05-20'],
    ];

    public function __construct(private GenerarAnoDemo $generar, private ImportarMovimientos $importar, private AdivinarColumnas $adivinar) {}

    public function ejecutar(string $ip): User
    {
        return DB::transaction(function () {
            $u = new User([
                'name' => 'Marta',
                'email' => 'demo-'.Str::uuid().'@countit.test',
                'password' => Str::random(40),
            ]);
            $u->forceFill(['es_demo' => true, 'caduca_en' => now()->addHours(self::HORAS), 'email_verified_at' => now(), 'bienvenida_en' => now()])->save();

            $movs = $this->generar->movimientos(CarbonImmutable::today());
            foreach (self::CUENTAS as $clave => $datos) {
                $cuenta = $u->cuentas()->create($datos);
                $filas = self::filas($movs[$clave]);
                $this->importar->ejecutar($cuenta, $filas, $this->adivinar->adivinar($filas), "extracto-{$clave}.csv");
            }

            // Unas pocas inversiones, si el catálogo existe.
            foreach (self::POSICIONES as [$simbolo, $participaciones, $precio, $fecha]) {
                if ($i = Instrumento::firstWhere('simbolo', $simbolo)) {
                    $u->posiciones()->create(['instrumento_id' => $i->id, 'participaciones' => $participaciones, 'precio_medio' => $precio, 'fecha_compra' => $fecha]);
                }
            }

            // Hipoteca variable de Marta (la cuota sale en sus movimientos cada día 1).
            $u->hipoteca()->create(['capital_pendiente_centimos' => 14800000, 'valor_vivienda_centimos' => 23000000, 'anos_restantes' => 22, 'diferencial' => 0.79, 'mes_revision' => 3]);

            app(DetectarAvisos::class)->para($u);

            return $u;
        });
    }

    /**
     * Los movimientos generados como filas de un extracto bancario.
     *
     * @param  list<array{fecha: string, concepto: string, importe: int, saldo: int}>  $movs
     * @return list<list<string>>
     */
    public static function filas(array $movs): array
    {
        $filas = [['Fecha', 'Concepto', 'Importe', 'Saldo']];
        foreach ($movs as $m) {
            $filas[] = [
                CarbonImmutable::parse($m['fecha'])->format('d/m/Y'),
                $m['concepto'],
                number_format($m['importe'] / 100, 2, ',', '.'),
                number_format($m['saldo'] / 100, 2, ',', '.'),
            ];
        }

        return $filas;
    }
}
