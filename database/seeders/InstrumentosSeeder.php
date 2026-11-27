<?php

namespace Database\Seeders;

use App\Models\Instrumento;
use Illuminate\Database\Seeder;

/** Catálogo corto de fondos indexados y acciones conocidas. Idempotente. */
class InstrumentosSeeder extends Seeder
{
    public const CATALOGO = [
        ['simbolo' => 'IWDA', 'simbolo_fuente' => 'IWDA.AS', 'isin' => 'IE00B4L5Y983', 'nombre' => 'iShares Core MSCI World', 'tipo' => 'etf', 'divisa' => 'EUR'],
        ['simbolo' => 'VUSA', 'simbolo_fuente' => 'VUSA.AS', 'isin' => 'IE00B3XXRP09', 'nombre' => 'Vanguard S&P 500', 'tipo' => 'etf', 'divisa' => 'EUR'],
        ['simbolo' => 'VWCE', 'simbolo_fuente' => 'VWCE.DE', 'isin' => 'IE00BK5BQT80', 'nombre' => 'Vanguard FTSE All-World', 'tipo' => 'etf', 'divisa' => 'EUR'],
        ['simbolo' => 'EUN2', 'simbolo_fuente' => 'EUN2.DE', 'isin' => 'DE0005933956', 'nombre' => 'iShares Core Euro Stoxx 50', 'tipo' => 'etf', 'divisa' => 'EUR'],
        ['simbolo' => 'IBE', 'simbolo_fuente' => 'IBE.MC', 'isin' => 'ES0144580Y14', 'nombre' => 'Iberdrola', 'tipo' => 'accion', 'divisa' => 'EUR'],
        ['simbolo' => 'ITX', 'simbolo_fuente' => 'ITX.MC', 'isin' => 'ES0148396007', 'nombre' => 'Inditex', 'tipo' => 'accion', 'divisa' => 'EUR'],
        ['simbolo' => 'SAN', 'simbolo_fuente' => 'SAN.MC', 'isin' => 'ES0113900J37', 'nombre' => 'Banco Santander', 'tipo' => 'accion', 'divisa' => 'EUR'],
        ['simbolo' => 'TEF', 'simbolo_fuente' => 'TEF.MC', 'isin' => 'ES0178430E18', 'nombre' => 'Telefónica', 'tipo' => 'accion', 'divisa' => 'EUR'],
        ['simbolo' => 'AAPL', 'simbolo_fuente' => 'AAPL', 'isin' => 'US0378331005', 'nombre' => 'Apple', 'tipo' => 'accion', 'divisa' => 'USD'],
        ['simbolo' => 'MSFT', 'simbolo_fuente' => 'MSFT', 'isin' => 'US5949181045', 'nombre' => 'Microsoft', 'tipo' => 'accion', 'divisa' => 'USD'],
    ];

    public function run(): void
    {
        foreach (self::CATALOGO as $i) {
            Instrumento::updateOrCreate(['simbolo' => $i['simbolo']], $i);
        }
    }
}
