<?php

namespace App\Invariants;

use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;

/**
 * Contrato común de cada invariante del sistema. La pantalla de diagnóstico P12
 * itera sobre este registro, por lo que id()/title()/query() se exponen idénticos.
 *
 * §5: una sola SQL que `[DEBE]` retornar cero filas. Si retorna alguna, la
 * invariante está violada y el reporte muestra cuántas.
 */
interface InvariantContract
{
    public static function id(): string;

    public static function title(): string;

    /**
     * Query que retorna filas violadoras. Cero filas = invariante respetada.
     */
    public static function query(): QueryBuilder;
}
