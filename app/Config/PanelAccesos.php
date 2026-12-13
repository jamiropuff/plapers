<?php

namespace Config;

/**
 * Permisos del panel por rol.
 * 1 = Administrador, 3 = Ventas, 4 = Diseño, 5 = Producción.
 *
 * Se usa en las rutas (filtro authAdmin), en el menú y en los controladores
 * y vistas, para que los permisos vivan en un solo lugar.
 */
class PanelAccesos
{
    public const ROLES = [
        // Cualquier usuario del personal
        'staff'        => [1, 3, 4, 5],

        // Órdenes
        'ordenes'      => [1, 3, 5], // Activas, finalizadas, ver pedido y Excel
        'canceladas'   => [1, 3],
        'ficha_pago'   => [1, 3],    // panel/ordenes/orden/{id}
        'cambiar_pago' => [1, 3],
        'cambiar_pedido_historial' => [1], // Modificar pedido en finalizadas y canceladas
        'cotizar'      => [1, 3],    // Costo de placas especiales y correo
        'datos_cliente' => [1, 3],   // Contacto, dirección de envío y facturación
        'ver_importes' => [1, 3],    // Precios, totales y comprobantes

        // Demás secciones
        'reportes'     => [1, 3],
        'clientes'     => [1, 3],
        'boletin'      => [1, 3],
        'catalogos'    => [1, 4],
        'usuarios'     => [1],
    ];

    /** ¿El rol (por defecto, el de la sesión) tiene acceso a la sección? */
    public static function puede(string $seccion, ?int $rol = null): bool
    {
        $rol ??= (int) session()->get('Rol');

        return in_array($rol, self::ROLES[$seccion] ?? [], true);
    }

    /** Filtro de ruta para la sección, p. ej. "authAdmin:1,3". */
    public static function filtro(string $seccion): string
    {
        return 'authAdmin:' . implode(',', self::ROLES[$seccion]);
    }
}
