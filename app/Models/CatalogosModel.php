<?php

namespace App\Models;

use CodeIgniter\Model;

class CatalogosModel extends Model
{

    public function catalogos()
    {
        return array(
            'caracteres' => $this->db->table('plap_cat_caracteres')
                ->select('id_caracter, id_categoria, id_subcategoria, id_fuente, caracteres')
                ->where('activo', 1)
                ->orderBy('id_caracter', 'ASC')
                ->get()->getResultArray(),

            'categorias' => $this->db->table('plap_cat_categorias')
                ->select('id_categoria, nom_categoria')
                ->where('activo', 1)
                ->orderBy('id_categoria', 'ASC')
                ->get()->getResultArray(),

            'colores' => $this->db->table('plap_cat_colores')
                ->select('id_color, color, hex')
                ->where('activo', 1)
                ->orderBy('id_color', 'ASC')
                ->get()->getResultArray(),

            'descuentos' => $this->db->table('plap_cat_descuentos')
                ->select('id_descuento, id_categoria, rango_inicio, rango_fin, precio, descuento, precio_final')
                ->where('activo', 1)
                ->orderBy('id_descuento', 'ASC')
                ->get()->getResultArray(),

            'estados' => $this->db->table('plap_cat_estados')
                ->select('id_estado, nombre_estado')
                ->orderBy('id_estado', 'ASC')
                ->get()->getResultArray(),

            'paises' => $this->db->table('plap_cat_paises')
                ->select('id_pais, nombre_pais')
                ->orderBy('id_pais', 'ASC')
                ->get()->getResultArray(),

            'posiciones' => $this->db->table('plap_cat_posiciones')
                ->select('id_posicion, numero_posicion, id_renglon, id_fuente_linea1, id_fuente_linea2, id_fuente_linea3, caracter1, caracter2, caracter3')
                ->where('activo', 1)
                ->orderBy('id_posicion', 'ASC')
                ->get()->getResultArray(),

            'productos' => $this->db->table('plap_cat_productos')
                ->select('id_producto, id_categoria, id_subcategoria, clave, nom_producto, id_terminado, id_renglon, id_caracter, id_signo, id_color, id_posicion, foto, precio_unitario')
                ->where('activo', 1)
                ->orderBy('id_producto', 'ASC')
                ->get()->getResultArray(),

            'renglones' => $this->db->table('plap_cat_renglones')
                ->select('id_renglon, numero_renglones')
                ->where('activo', 1)
                ->orderBy('id_renglon', 'ASC')
                ->get()->getResultArray(),

            'signos' => $this->db->table('plap_cat_signos')
                ->select('id_signo, nom_signo, signo')
                ->where('activo', 1)
                ->orderBy('id_signo', 'ASC')
                ->get()->getResultArray(),

            'subcategorias' => $this->db->table('plap_cat_subcategorias')
                ->select('id_subcategoria, nom_subcategoria')
                ->where('activo', 1)
                ->orderBy('id_subcategoria', 'ASC')
                ->get()->getResultArray(),

            'terminado' => $this->db->table('plap_cat_terminado')
                ->select('id_terminado, nom_terminado')
                ->where('activo', 1)
                ->orderBy('id_terminado', 'ASC')
                ->get()->getResultArray(),

            'usocfdi' => $this->db->table('plap_cat_uso_cfdi')
                ->select('id_uso, nombre_uso')
                ->orderBy('id_uso', 'ASC')
                ->get()->getResultArray()

        );
    }


    public function obtenerPrecioCheckout(
        int $idProducto,
        int $totalPlacas,
        int $tipoUsuario
    ): array {

        if ($totalPlacas < 1) {
            throw new \RuntimeException('La cantidad total de placas no es válida.');
        }

        // 1. Obtener el producto directamente de MySQL.
        $producto = $this->db->table('plap_cat_productos')
            ->select('id_producto, id_categoria, precio_unitario')
            ->where('id_producto', $idProducto)
            ->where('activo', 1)
            ->get()
            ->getRowArray();

        if (!$producto) {
            throw new \RuntimeException(
                "El producto {$idProducto} no existe o está inactivo."
            );
        }

        // 2. Usuario normal: precio directo del producto.
        if ($tipoUsuario === 1) {

            return [
                'id_producto'      => (int) $producto['id_producto'],
                'id_categoria'     => (int) $producto['id_categoria'],
                'precio_unitario'  => (float) $producto['precio_unitario'],
                'tipo_precio'      => 'NORMAL'
            ];
        }

        // 3. Usuario con descuento.
        if ($tipoUsuario === 2) {

            $descuento = $this->db->table('plap_cat_descuentos')
                ->select('id_descuento, id_categoria, rango_inicio, rango_fin, precio_final')
                ->where('id_categoria', (int) $producto['id_categoria'])
                ->where('rango_inicio <=', $totalPlacas)
                ->where('activo', 1)
                ->groupStart()
                ->where('rango_fin >=', $totalPlacas)
                ->orWhere('rango_fin', -1)
                ->groupEnd()
                ->get()
                ->getRowArray();

            // Sin descuento aplicable: se cobra el precio normal.
            if (!$descuento || $descuento['precio_final'] === null) {
                return [
                    'id_producto'      => (int) $producto['id_producto'],
                    'id_categoria'     => (int) $producto['id_categoria'],
                    'precio_unitario'  => (float) $producto['precio_unitario'],
                    'tipo_precio'      => 'NORMAL'
                ];
            }

            return [
                'id_producto'      => (int) $producto['id_producto'],
                'id_categoria'     => (int) $producto['id_categoria'],
                'precio_unitario'  => (float) $descuento['precio_final'],
                'id_descuento'     => (int) $descuento['id_descuento'],
                'tipo_precio'      => 'DESCUENTO'
            ];
        }

        // Tipo de usuario desconocido: precio normal.
        return [
            'id_producto'      => (int) $producto['id_producto'],
            'id_categoria'     => (int) $producto['id_categoria'],
            'precio_unitario'  => (float) $producto['precio_unitario'],
            'tipo_precio'      => 'NORMAL'
        ];
    }

    /**
     * Calcula precios y totales del carrito con la misma regla que se cobra.
     *
     * - Tipo 1: precio_unitario del producto.
     * - Tipo 2: se cuentan TODAS las placas y se toma precio_final del rango
     *   de plap_cat_descuentos de la categoría (si no hay, precio_unitario).
     *
     * @param array $productos   Items del carrito (id_producto, cantidad, ...).
     * @param int   $tipoUsuario 1 normal, 2 descuento.
     * @param int   $idTipoEnvio 1 envío a domicilio, 2 recoger en oficina, 0 sin definir.
     */
    /** Envío: $192 por cada bloque de hasta 20 placas. */
    public const PLACAS_POR_ENVIO = 20;
    public const PRECIO_POR_ENVIO = 192;

    /** Costo de envío para un total de placas (solo envío a domicilio, id 1). */
    public static function costoEnvio(int $placas, int $idTipoEnvio): float
    {
        if ($idTipoEnvio !== 1 || $placas < 1) {
            return 0.0;
        }

        return (float) (ceil($placas / self::PLACAS_POR_ENVIO) * self::PRECIO_POR_ENVIO);
    }

    /**
     * $placasExtraEnvio: placas especiales del mismo carrito. No cambian el
     * precio por volumen, pero sí cuentan para los paquetes de envío.
     */
    public function cotizarCarrito(array $productos, int $tipoUsuario, int $idTipoEnvio = 0, int $placasExtraEnvio = 0): array
    {
        $validados = [];
        $totalPlacas = 0;

        foreach ($productos as $indice => $item) {
            $idProducto = (int) ($item['id_producto'] ?? 0);
            $cantidad   = (int) ($item['cantidad'] ?? 0);

            if ($idProducto < 1 || $cantidad < 1) {
                throw new \RuntimeException('Producto o cantidad no válida.');
            }

            $producto = $this->db->table('plap_cat_productos')
                ->where('id_producto', $idProducto)
                ->where('activo', 1)
                ->get()
                ->getRowArray();

            if (!$producto) {
                throw new \RuntimeException("El producto {$idProducto} no está disponible.");
            }

            $totalPlacas += $cantidad;
            $validados[] = ['indice' => $indice, 'item' => $item, 'producto' => $producto, 'cantidad' => $cantidad];
        }

        $detalle = [];
        $totalProductos = 0.0;

        foreach ($validados as $registro) {
            $precio = $this->obtenerPrecioCheckout(
                (int) $registro['producto']['id_producto'],
                $totalPlacas,
                $tipoUsuario
            );

            $precioUnitario = round((float) $precio['precio_unitario'], 2);
            $importe = round($precioUnitario * $registro['cantidad'], 2);
            $totalProductos += $importe;

            $detalle[] = $registro + [
                'precio_unitario' => $precioUnitario,
                'importe'         => $importe,
                'tipo_precio'     => $precio['tipo_precio'],
            ];
        }

        $totalProductos = round($totalProductos, 2);

        // Los precios incluyen IVA.
        $subtotal = round($totalProductos / 1.16, 2);
        $iva = round($totalProductos - $subtotal, 2);

        $envio = self::costoEnvio($totalPlacas + max(0, $placasExtraEnvio), $idTipoEnvio);

        return [
            'detalle'         => $detalle,
            'total_placas'    => $totalPlacas,
            'total_productos' => $totalProductos,
            'subtotal'        => $subtotal,
            'iva'             => $iva,
            'envio'           => $envio,
            'total'           => round($totalProductos + $envio, 2),
        ];
    }
}
