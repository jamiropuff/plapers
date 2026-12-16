<?php

/**
 * Órdenes ligadas (compra mixta): la orden de placas especiales guarda en
 * id_orden_ligada la orden de placas normales con la que se envía.
 */

if (!function_exists('folio_orden')) {
    /** Folio a mostrar: "1349(1348)" si la orden está ligada, "1348" si no. */
    function folio_orden($idOrden, $idOrdenLigada = null): string
    {
        $folio = (string) (int) $idOrden;

        return (int) $idOrdenLigada > 0
            ? $folio . '(' . (int) $idOrdenLigada . ')'
            : $folio;
    }
}
