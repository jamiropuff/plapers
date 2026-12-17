<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Métricas del dashboard del panel (panel/home).
 * Venta = orden pagada (id_estatus_pago = 2), por año de fecha_pedido.
 * Placa = producto de las categorías de placa (los accesorios no cuentan
 * como placas, pero sí suman a la venta en $).
 */
class DashboardModel extends Model
{
    protected $table = 't_orden';
    protected $primaryKey = 'id_orden';
    protected $returnType = 'array';
    protected $DBGroup = 'default';

    /** Bicicleta, americana, euromini, europea y personalizada. */
    public const CATEGORIAS_PLACA = [1, 2, 3, 4, 8];

    private const PAGADA = 2;

    /** Años con al menos una orden pagada, del más reciente al más antiguo. */
    public function aniosConVentas(): array
    {
        $filas = $this->db->table('plap_t_orden')
            ->select('DISTINCT YEAR(fecha_pedido) AS anio', false)
            ->where('id_estatus_pago', self::PAGADA)
            ->where('fecha_pedido IS NOT NULL', null, false)
            ->orderBy('anio', 'DESC')
            ->get()
            ->getResultArray();

        return array_map(static fn ($f) => (int) $f['anio'], $filas);
    }

    /** Renglones de placas vendidas (órdenes pagadas) del año. */
    private function placasDelAnio(int $anio)
    {
        return $this->db->table('plap_t_orden_producto p')
            ->join('plap_t_orden o', 'o.id_orden = p.id_orden')
            ->join('plap_cat_productos b', 'b.id_producto = p.id_producto')
            ->where('o.id_estatus_pago', self::PAGADA)
            ->where('YEAR(o.fecha_pedido)', $anio)
            ->whereIn('b.id_categoria', self::CATEGORIAS_PLACA);
    }

    /** Los 4 cuadritos: placas vendidas, venta en $, placa más vendida por cantidad y por $. */
    public function resumen(int $anio): array
    {
        $placas = $this->placasDelAnio($anio)
            ->select('COALESCE(SUM(p.cantidad), 0) AS placas', false)
            ->get()
            ->getRowArray();

        $ventas = $this->db->table('plap_t_orden')
            ->select('COALESCE(SUM(total), 0) AS ventas', false)
            ->where('id_estatus_pago', self::PAGADA)
            ->where('YEAR(fecha_pedido)', $anio)
            ->get()
            ->getRowArray();

        return [
            'placas'          => (int) ($placas['placas'] ?? 0),
            'ventas'          => (float) ($ventas['ventas'] ?? 0),
            'top_cantidad'    => $this->placaTop($anio, 'cantidad'),
            'top_importe'     => $this->placaTop($anio, 'importe'),
        ];
    }

    /** Placa más vendida del año, por 'cantidad' o por 'importe'. */
    private function placaTop(int $anio, string $orden): ?array
    {
        $fila = $this->placasDelAnio($anio)
            ->select('p.id_producto, b.nom_producto, c.nom_categoria, SUM(p.cantidad) AS cantidad, SUM(p.total) AS importe', false)
            ->join('plap_cat_categorias c', 'c.id_categoria = b.id_categoria', 'left')
            ->groupBy('p.id_producto, b.nom_producto, c.nom_categoria')
            ->orderBy($orden === 'importe' ? 'importe' : 'cantidad', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!$fila) {
            return null;
        }

        return [
            'nombre'    => trim((string) $fila['nom_producto']),
            'categoria' => trim((string) ($fila['nom_categoria'] ?? '')),
            'cantidad'  => (int) $fila['cantidad'],
            'importe'   => (float) $fila['importe'],
        ];
    }

    /** 12 meses: placas vendidas y venta en $ de cada mes (0 si no hubo). */
    public function ventasPorMes(int $anio): array
    {
        $meses = [];
        for ($m = 1; $m <= 12; $m++) {
            $meses[$m] = ['mes' => $m, 'placas' => 0, 'ventas' => 0.0];
        }

        $placas = $this->placasDelAnio($anio)
            ->select('MONTH(o.fecha_pedido) AS mes, SUM(p.cantidad) AS placas', false)
            ->groupBy('mes')
            ->get()
            ->getResultArray();

        foreach ($placas as $f) {
            $meses[(int) $f['mes']]['placas'] = (int) $f['placas'];
        }

        $ventas = $this->db->table('plap_t_orden')
            ->select('MONTH(fecha_pedido) AS mes, SUM(total) AS ventas', false)
            ->where('id_estatus_pago', self::PAGADA)
            ->where('YEAR(fecha_pedido)', $anio)
            ->groupBy('mes')
            ->get()
            ->getResultArray();

        foreach ($ventas as $f) {
            $meses[(int) $f['mes']]['ventas'] = (float) $f['ventas'];
        }

        return array_values($meses);
    }

    /** Por cada mes, el cliente que compró más placas (null si no hubo ventas). */
    public function mejorClientePorMes(int $anio): array
    {
        $filas = $this->placasDelAnio($anio)
            ->select('MONTH(o.fecha_pedido) AS mes, o.id_user, SUM(p.cantidad) AS placas', false)
            ->groupBy('mes, o.id_user')
            ->get()
            ->getResultArray();

        // El de más placas en cada mes (empate: el de menor id_user).
        $mejores = array_fill(1, 12, null);
        foreach ($filas as $f) {
            $mes = (int) $f['mes'];
            $actual = $mejores[$mes];
            if ($actual === null || (int) $f['placas'] > $actual['placas']
                || ((int) $f['placas'] === $actual['placas'] && (int) $f['id_user'] < $actual['id_user'])) {
                $mejores[$mes] = ['id_user' => (int) $f['id_user'], 'placas' => (int) $f['placas']];
            }
        }

        $idsUsuario = array_values(array_unique(array_column(array_filter($mejores), 'id_user')));
        $nombres = [];
        $importes = [];

        if ($idsUsuario) {
            foreach ($this->db->table('plap_t_info_usuarios')
                ->select('id_user, nombres, paterno, materno')
                ->whereIn('id_user', $idsUsuario)
                ->get()->getResultArray() as $u) {
                $nombres[(int) $u['id_user']] = $this->nombreCompleto($u);
            }

            // Lo que pagó cada cliente en cada mes (total de sus órdenes pagadas).
            foreach ($this->db->table('plap_t_orden')
                ->select('MONTH(fecha_pedido) AS mes, id_user, SUM(total) AS importe', false)
                ->where('id_estatus_pago', self::PAGADA)
                ->where('YEAR(fecha_pedido)', $anio)
                ->whereIn('id_user', $idsUsuario)
                ->groupBy('mes, id_user')
                ->get()->getResultArray() as $f) {
                $importes[(int) $f['mes'] . '-' . (int) $f['id_user']] = (float) $f['importe'];
            }
        }

        $resultado = [];
        foreach ($mejores as $mes => $mejor) {
            $resultado[] = $mejor === null
                ? ['mes' => $mes, 'cliente' => null, 'placas' => 0, 'importe' => 0.0]
                : [
                    'mes'     => $mes,
                    'cliente' => $nombres[$mejor['id_user']] ?? ('Cliente #' . $mejor['id_user']),
                    'placas'  => $mejor['placas'],
                    'importe' => $importes[$mes . '-' . $mejor['id_user']] ?? 0.0,
                ];
        }

        return $resultado;
    }

    /** Últimas compras pagadas, una por cliente: cliente, placas y monto pagado. */
    public function ultimasCompras(int $limite = 3): array
    {
        $tablaProducto = $this->db->prefixTable('t_orden_producto');
        $tablaCatalogo = $this->db->prefixTable('cat_productos');
        $categorias = implode(',', self::CATEGORIAS_PLACA);

        $ordenes = $this->db->table('plap_t_orden o')
            ->select('o.id_orden, o.id_orden_ligada, o.id_user, o.total, o.fecha_pedido, o.fecha_pagado, i.nombres, i.paterno, i.materno')
            ->select("(SELECT COALESCE(SUM(p.cantidad), 0) FROM {$tablaProducto} p JOIN {$tablaCatalogo} b ON b.id_producto = p.id_producto
                       WHERE p.id_orden = o.id_orden AND b.id_categoria IN ({$categorias})) AS placas", false)
            ->join('plap_t_info_usuarios i', 'i.id_user = o.id_user', 'left')
            ->where('o.id_estatus_pago', self::PAGADA)
            ->orderBy('o.fecha_pagado', 'DESC')
            ->orderBy('o.id_orden', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        $compras = [];
        foreach ($ordenes as $o) {
            if (isset($compras[(int) $o['id_user']])) {
                continue;
            }

            $compras[(int) $o['id_user']] = [
                'id_orden'        => (int) $o['id_orden'],
                'id_orden_ligada' => $o['id_orden_ligada'] !== null ? (int) $o['id_orden_ligada'] : null,
                'cliente'         => $this->nombreCompleto($o),
                'placas'          => (int) $o['placas'],
                'total'           => (float) $o['total'],
                'fecha'           => $o['fecha_pagado'] ?: $o['fecha_pedido'],
            ];

            if (count($compras) >= $limite) {
                break;
            }
        }

        return array_values($compras);
    }

    /* =====================================================
       DASHBOARD DE PRODUCCIÓN (rol 5): solo placas, sin importes.
    ===================================================== */

    /** Estatus de pedido "En producción" (envío / recolección). */
    private const EN_PRODUCCION = [2, 6];

    /** Estatus por los que ya pasó la fabricación: Fabricado, Enviado y Finalizado. */
    private const YA_FABRICADO = [3, 4, 7, 8, 9];

    /** Fecha en que se fabricó; las órdenes antiguas sin fecha_fabricado usan la de envío o cierre. */
    private const FECHA_FABRICADO = 'COALESCE(o.fecha_fabricado, o.fecha_enviado, o.fecha_completo)';

    /** Renglones de placas de órdenes pagadas ya fabricadas en el año. */
    private function placasFabricadasDelAnio(int $anio)
    {
        return $this->db->table('plap_t_orden_producto p')
            ->join('plap_t_orden o', 'o.id_orden = p.id_orden')
            ->join('plap_cat_productos b', 'b.id_producto = p.id_producto')
            ->where('o.id_estatus_pago', self::PAGADA)
            ->whereIn('o.id_estatus_pedido', self::YA_FABRICADO)
            ->where('YEAR(' . self::FECHA_FABRICADO . ') = ' . $anio, null, false)
            ->whereIn('b.id_categoria', self::CATEGORIAS_PLACA);
    }

    /** Años con placas fabricadas, del más reciente al más antiguo. */
    public function aniosConProduccion(): array
    {
        $filas = $this->db->table('plap_t_orden o')
            ->select('DISTINCT YEAR(' . self::FECHA_FABRICADO . ') AS anio', false)
            ->where('o.id_estatus_pago', self::PAGADA)
            ->whereIn('o.id_estatus_pedido', self::YA_FABRICADO)
            ->where(self::FECHA_FABRICADO . ' IS NOT NULL', null, false)
            ->orderBy('anio', 'DESC')
            ->get()
            ->getResultArray();

        return array_map(static fn ($f) => (int) $f['anio'], $filas);
    }

    /** Órdenes pagadas en producción (lo que Producción ve en Activas), la entrega más próxima primero. */
    public function ordenesPendientesProduccion(): array
    {
        $tablaProducto = $this->db->prefixTable('t_orden_producto');
        $tablaCatalogo = $this->db->prefixTable('cat_productos');
        $categorias = implode(',', self::CATEGORIAS_PLACA);

        $ordenes = $this->db->table('plap_t_orden o')
            ->select('o.id_orden, o.id_orden_ligada, o.id_user, o.id_tipo_envio, o.fecha_produccion, o.fecha_entrega, i.nombres, i.paterno, i.materno')
            ->select("(SELECT COALESCE(SUM(p.cantidad), 0) FROM {$tablaProducto} p JOIN {$tablaCatalogo} b ON b.id_producto = p.id_producto
                       WHERE p.id_orden = o.id_orden AND b.id_categoria IN ({$categorias})) AS placas", false)
            ->join('plap_t_info_usuarios i', 'i.id_user = o.id_user', 'left')
            ->where('o.id_estatus_pago', self::PAGADA)
            ->whereIn('o.id_estatus_pedido', self::EN_PRODUCCION)
            ->orderBy('o.fecha_entrega IS NULL', 'ASC', false)
            ->orderBy('o.fecha_entrega', 'ASC')
            ->orderBy('o.id_orden', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(fn ($o) => [
            'id_orden'         => (int) $o['id_orden'],
            'id_orden_ligada'  => $o['id_orden_ligada'] !== null ? (int) $o['id_orden_ligada'] : null,
            'cliente'          => $this->nombreCompleto($o),
            'recoleccion'      => (int) $o['id_tipo_envio'] === 2,
            'placas'           => (int) $o['placas'],
            'fecha_produccion' => $o['fecha_produccion'],
            'fecha_entrega'    => $o['fecha_entrega'],
        ], $ordenes);
    }

    /** Placas fabricadas en el año y órdenes a las que pertenecen. */
    public function resumenProduccion(int $anio): array
    {
        $fila = $this->placasFabricadasDelAnio($anio)
            ->select('COALESCE(SUM(p.cantidad), 0) AS placas, COUNT(DISTINCT o.id_orden) AS ordenes', false)
            ->get()
            ->getRowArray();

        return [
            'placas'  => (int) ($fila['placas'] ?? 0),
            'ordenes' => (int) ($fila['ordenes'] ?? 0),
        ];
    }

    /** 12 meses: placas fabricadas y órdenes de cada mes (0 si no hubo). */
    public function produccionPorMes(int $anio): array
    {
        $meses = [];
        for ($m = 1; $m <= 12; $m++) {
            $meses[$m] = ['mes' => $m, 'placas' => 0, 'ordenes' => 0];
        }

        $filas = $this->placasFabricadasDelAnio($anio)
            ->select('MONTH(' . self::FECHA_FABRICADO . ') AS mes, SUM(p.cantidad) AS placas, COUNT(DISTINCT o.id_orden) AS ordenes', false)
            ->groupBy('mes')
            ->get()
            ->getResultArray();

        foreach ($filas as $f) {
            $meses[(int) $f['mes']]['placas'] = (int) $f['placas'];
            $meses[(int) $f['mes']]['ordenes'] = (int) $f['ordenes'];
        }

        return array_values($meses);
    }

    private function nombreCompleto(array $u): string
    {
        $nombre = trim(preg_replace('/\s+/', ' ', ($u['nombres'] ?? '') . ' ' . ($u['paterno'] ?? '') . ' ' . ($u['materno'] ?? '')));

        return $nombre !== '' ? $nombre : 'Cliente #' . (int) ($u['id_user'] ?? 0);
    }
}
