<?php

namespace App\Finanzas;

use App\Models\Regla;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Pone categoría a un concepto normalizado con reglas «si contiene X → categoría Y».
 * Primero las reglas de la persona (por prioridad), luego las de partida. Sin IA.
 */
class Categorizador
{
    /** Palabras que no identifican a un comercio. */
    private const VACIAS = ['COMPRA', 'COMPRAS', 'TARJ', 'TARJETA', 'RECIBO', 'PAGO', 'MOVIL', 'EN', 'DE', 'DEL', 'LA', 'EL', 'LOS', 'LAS', 'Y', 'A', 'CON',
        'TRANSFERENCIA', 'TRANSF', 'BIZUM', 'REF', 'SL', 'SA', 'SAU', 'SLU', 'CLIENTES', 'CUENTA', 'COM', 'WWW', 'ES', 'OPERACION', 'CARGO', 'ADEUDO',
        'ALAVA', 'ALBACETE', 'ALICANTE', 'ALMERIA', 'AVILA', 'BADAJOZ', 'PALMA', 'BARCELONA', 'BURGOS', 'CACERES', 'CADIZ', 'CASTELLON', 'CIUDAD', 'REAL',
        'CORDOBA', 'CORUNA', 'CUENCA', 'GIRONA', 'GRANADA', 'GUADALAJARA', 'HUELVA', 'HUESCA', 'JAEN', 'LEON', 'LLEIDA', 'LOGRONO', 'LUGO', 'MADRID',
        'MALAGA', 'MURCIA', 'PAMPLONA', 'OURENSE', 'OVIEDO', 'PALENCIA', 'PONTEVEDRA', 'SALAMANCA', 'SEGOVIA', 'SEVILLA', 'SORIA', 'TARRAGONA',
        'TERUEL', 'TOLEDO', 'VALENCIA', 'VALLADOLID', 'BILBAO', 'ZAMORA', 'ZARAGOZA', 'SANTANDER', 'DONOSTIA', 'VITORIA', 'CEUTA', 'MELILLA', 'ESPANA'];

    /** @var array<int|string, Collection<int, Regla>> */
    private array $cache = [];

    public function categorizar(User $u, string $normalizado): ?Categoria
    {
        foreach ($this->reglas($u) as $r) {
            if (self::casa($r->texto, $normalizado)) {
                return $r->categoria;
            }
        }

        return null;
    }

    /** Vuelve a aplicar las reglas a todo lo que no puso la persona a mano. Devuelve cuántos cambian. */
    public function recategorizar(User $u): int
    {
        $this->olvidar($u);
        $cambios = 0;
        $u->movimientos()->where('categoria_por', '!=', 'persona')->select('movimientos.*')->chunkById(500, function ($movs) use ($u, &$cambios) {
            foreach ($movs as $m) {
                $c = $this->categorizar($u, $m->concepto_normalizado);
                $nueva = $c ?? Categoria::SinCategoria;
                if ($m->categoria !== $nueva) {
                    $m->update(['categoria' => $nueva, 'categoria_por' => $c ? 'regla' : 'ninguna']);
                    $cambios++;
                }
            }
        }, 'movimientos.id', 'id');

        return $cambios;
    }

    /** El texto casa si aparece al principio de una palabra; si es corto (≤ 4), tiene que ser la palabra entera. */
    public static function casa(string $texto, string $normalizado): bool
    {
        $fin = mb_strlen($texto) <= 4 ? '(?= |$)' : '';

        return (bool) preg_match('/(?:^| )'.preg_quote($texto, '/').$fin.'/u', $normalizado);
    }

    /** La palabra que mejor identifica al comercio: la más larga que no sea genérica ni una ciudad. */
    public static function comercio(string $normalizado): string
    {
        $mejor = '';
        foreach (explode(' ', $normalizado) as $p) {
            if (mb_strlen($p) > mb_strlen($mejor) && ! in_array($p, self::VACIAS, true) && ! preg_match('/\d/', $p)) {
                $mejor = $p;
            }
        }

        return mb_strlen($mejor) >= 3 ? $mejor : '';
    }

    /** Solo con las reglas de partida del archivo de datos, sin base de datos (para la portada). */
    public static function dePartida(string $normalizado): ?Categoria
    {
        static $reglas = null;
        if ($reglas === null) {
            $reglas = [];
            foreach (require database_path('data/reglas.php') as $categoria => $textos) {
                foreach ($textos as $t) {
                    $reglas[$t] = Categoria::from($categoria);
                }
            }
            uksort($reglas, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        }
        foreach ($reglas as $texto => $categoria) {
            if (self::casa((string) $texto, $normalizado)) {
                return $categoria;
            }
        }

        return null;
    }

    public function olvidar(User $u): void
    {
        unset($this->cache[$u->id]);
    }

    /** @return Collection<int, Regla> */
    private function reglas(User $u): Collection
    {
        return $this->cache[$u->id] ??= Regla::where('user_id', $u->id)->orderByDesc('prioridad')->orderByDesc('id')->get()
            ->concat(Regla::whereNull('user_id')->orderByDesc('prioridad')->get());
    }
}
