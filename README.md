# Countit

Finanzas personales sin conectar tu banco: descargas el extracto (CSV o Excel), lo subes y Countit lo entiende.

**Demo:** [countit.andresrami.com](https://countit.andresrami.com) — botón «Probar la cuenta de ejemplo» (un año de movimientos inventados; tu copia se borra a las 24 horas).

## Qué hace

- **Importa extractos** de cualquier banco español en CSV o XLSX: adivina las columnas (fecha, concepto, importe o cargo/abono, saldo), entiende `1.234,56`, `1.234,56-` o `(45,00)`, recuerda el formato de cada banco y **no duplica** al subir dos veces el mismo periodo. El archivo no se guarda.
- **Categoriza solo** con reglas («si el concepto contiene MERCADONA → Alimentación»). Cuando corriges un movimiento, propone crear la regla y aplicarla a los parecidos. Sin IA.
- **Cuadra los saldos** con los del banco y avisa si faltan movimientos entre dos extractos.
- **Panel financiero** con Apache ECharts: flujo del dinero (Sankey), patrimonio neto con zoom, gasto por categoría (treemap), mapa de calor de cada día del año y barras mes a mes.
- Exporta los movimientos filtrados a CSV.

## Con qué está hecho

Laravel 13 · Inertia 3 · React 19 + TypeScript · Tailwind 4 · Apache ECharts · Fortify · Pest · SQLite · Docker (FrankenPHP).

Todo el dinero se guarda en céntimos enteros. La lógica financiera vive en clases pequeñas probadas con Pest (`app/Finanzas`, `app/Importar`, `app/Demo`).

## Arrancarlo

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan countit:preparar   # migra y carga las reglas de partida
composer run dev
```

Tests: `php artisan test`.

## Fuentes de datos

- Índices de precios de consumo: [INE](https://www.ine.es) (API pública).
- Tipos de cambio y Euríbor: [Banco Central Europeo](https://data.ecb.europa.eu) (API pública).

## Privacidad

No hay conexión con ningún banco. No se guardan IBAN ni números de tarjeta. Borrar la cuenta borra todos sus datos.
