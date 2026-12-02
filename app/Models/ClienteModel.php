<?php

namespace App\Models;

use CodeIgniter\Model;
use Config\Database;

class ClienteModel extends Model
{

    protected $table = 't_usuarios';
    protected $primaryKey = 'id_user';
    protected $returnType = 'object';
    protected $allowedFields = [];
    protected $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = \Config\Database::connect();
    }

    public function obtiene_datos_cliente($Id_Rol)
    {
        if (empty($Id_Rol)) {
            return [
                "Code" => REQUEST_FAILED,
                "Msg"  => "Rol del Usuario inválido"
            ];
        }

        if (!in_array($Id_Rol, [1, 3])) {
            return [
                "Code" => REQUEST_FAILED,
                "Msg"  => "Rol de usuario no permitido"
            ];
        }

        $builder = $this->db->table('plap_t_usuarios a');
        $builder->select('a.id_user, b.nombres, b.paterno, b.materno, a.correo_electronico, a.id_tipo_usuario, a.active, a.fecha_add');
        $builder->join('plap_t_info_usuarios b', 'a.id_user = b.id_user');
        $builder->where('a.id_rol', 2);
        $builder->orderBy('a.active', 'ASC');
        $builder->orderBy('b.nombres', 'ASC');

        $query = $builder->get();

        $clientes = [];
        foreach ($query->getResult() as $row) {
            $ultima_compra = $this->ultima_compra($row->id_user);

            $clientes[] = [
                "Id_User"            => $row->id_user,
                "Nombre"             => $row->nombres,
                "Paterno"            => $row->paterno,
                "Materno"            => $row->materno,
                "Correo_Electronico" => $row->correo_electronico,
                "Id_Tipo_Usuario"    => $row->id_tipo_usuario,
                "Active"             => $row->active,
                "Fecha_Add"          => $row->fecha_add,
                "Ultima_Compra"      => $ultima_compra
            ];
        }

        return [
            "Code"            => REQUEST_SUCCESS,
            "Clientes"        => $clientes,
            "CatTipo_Usuario" => $this->listado_tipo_usuario()
        ];
    }

    public function obtiene_datos_cliente_id($Id_User)
    {
        $Id_Rol = session()->get("Rol");

        if (!in_array($Id_Rol, [1, 3])) {
            return ["Code" => REQUEST_FAILED, "Msg" => "Rol de usuario no permitido"];
        }

        if (empty($Id_User)) {
            return ["Code" => REQUEST_FAILED, "Msg" => "ID del Usuario inválido"];
        }

        $builder = $this->db->table('plap_t_usuarios a');
        $builder->select('a.id_user, b.nombres, b.paterno, b.materno, a.correo_electronico, a.active, a.fecha_add');
        $builder->join('plap_t_info_usuarios b', 'a.id_user = b.id_user');
        $builder->where('a.id_user', $Id_User);

        $query = $builder->get();

        $clientes = [];
        foreach ($query->getResult() as $row) {
            $clientes[] = [
                "Id_User"            => $row->id_user,
                "Nombre"             => $row->nombres,
                "Paterno"            => $row->paterno,
                "Materno"            => $row->materno,
                "Correo_Electronico" => $row->correo_electronico,
                "Active"             => $row->active,
                "Fecha_Add"          => $row->fecha_add
            ];
        }

        return [
            "Code"     => REQUEST_SUCCESS,
            "Clientes" => $clientes
        ];
    }

    public function obtiene_cliente_info($Id_User)
    {
        if (!in_array(session()->get("Rol"), [1, 3])) {
            return ["Code" => REQUEST_FAILED, "Msg" => "Rol de usuario no permitido"];
        }

        return [
            "Code"                  => REQUEST_SUCCESS,
            "Clientes"              => $this->obtiene_datos_cliente_id($Id_User)["Clientes"],
            "Direccion_Envio"       => $this->obtiene_cliente_direccion_envio($Id_User),
            "Direccion_Facturacion" => $this->obtiene_cliente_direccion_facturacion($Id_User)
        ];
    }

    public function obtiene_cliente_direccion_envio($Id_User)
    {
        $builder = $this->db->table('plap_cat_direcciones');
        $builder->where('id_user', $Id_User);
        $query = $builder->get();

        $data = [];
        foreach ($query->getResult() as $row) {
            $estado = $this->estado($row->estado);
            $pais   = $this->pais($row->pais);

            $data[] = [
                "Id_Direccion" => $row->id_direccion,
                "Recibe"        => $row->recibe,
                "Calle"        => $row->calle,
                "Numero"        => $row->numero,
                "Interior"        => $row->interior,
                "Colonia"      => $row->colonia,
                "Municipio"        => $row->municipio,
                "Codigo_Postal" => $row->codigo_postal,
                "Telefono"      => $row->telefono,
                "Referencia"        => $row->referencia,
                "Notas_Adicionales" => $row->notas_adicionales,
                "Estado"       => $estado,
                "Pais"         => $pais
            ];
        }

        return $data;
    }

    public function obtiene_cliente_direccion_facturacion($Id_User)
    {
        $builder = $this->db->table('plap_cat_datos_facturacion');
        $builder->where('id_user', $Id_User);
        $query = $builder->get();

        $data = [];
        foreach ($query->getResult() as $row) {
            $estado = $this->estado($row->estado);
            // echo "<pre>", var_dump($estado), "</pre>";
            $pais   = $this->pais($row->pais);
            // echo "<br> uso cfdi id: " . $row->uso;
            $uso_cfdi = $this->uso_cfdi($row->uso);
            // echo "<br> uso cfdi: ";
            // echo "<pre>", var_dump($uso_cfdi), "</pre>";

            $data[] = [
                "Id_Facturacion" => $row->id_facturacion,
                "Razon_Social"   => $row->razon_social,
                "Rfc"            => $row->rfc,
                "Curp"            => $row->curp,
                "Calle"            => $row->calle,
                "Numero"          => $row->numero,
                "Interior"        => $row->interior,
                "Colonia"        => $row->colonia,
                "Municipio"      => $row->municipio,
                "Codigo_Postal" => $row->codigo_postal,
                "Nombres"      => $row->nombres,
                "Paterno"      => $row->paterno,
                "Materno"      => $row->materno,
                "Tipo_Persona" => $row->tipo_persona,
                "Documento_Situacion_Fiscal" => $row->documento_situacion_fiscal,
                "Estado"         => $estado,
                "Pais"           => $pais,
                "Uso"         => $uso_cfdi
            ];
        }

        return $data;
    }

    public function cambia_tipo_usuario($id_usuario, $id_tipo_usuario, $id_user)
    {
        $tipo = $this->db->table('plap_cat_tipo_usuario')
            ->where('id_tipo_usuario', $id_tipo_usuario)
            ->get()
            ->getRow();

        $updated = $this->db->table('plap_t_usuarios')
            ->where('id_user', $id_usuario)
            ->update([
                'id_tipo_usuario' => $id_tipo_usuario,
                'id_user_upd'     => $id_user,
                'fecha_upd'       => date('Y-m-d H:i:s')
            ]);

        if (!$updated) {
            return ["DB_Code" => QUERY_FAILED, "Msg" => "Error en BD"];
        }

        return [
            "DB_Code"         => REQUEST_SUCCESS,
            "Msg"             => "Se actualizó el tipo de usuario",
            "Tipo_Usuario"    => $tipo
        ];
    }

    public function listado_tipo_usuario()
    {
        return $this->db->table('plap_cat_tipo_usuario')
            ->orderBy('id_tipo_usuario', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function estado($Id_Estado)
    {
        return $this->db->table('plap_cat_estados')
            ->where('id_estado', $Id_Estado)
            ->get()
            ->getResultArray();
    }

    public function pais($Id_Pais)
    {
        return $this->db->table('plap_cat_paises')
            ->where('id_pais', $Id_Pais)
            ->get()
            ->getResultArray();
    }

    public function uso_cfdi($Id_Uso)
    {
        return $this->db->table('plap_cat_uso_cfdi')
            ->where('id_uso', $Id_Uso)
            ->get()
            ->getResultArray();
    }

    public function ultima_compra($id_usuario)
    {
        return $this->db->table('plap_t_orden')
            ->where('id_user', $id_usuario)
            ->whereIn('id_estatus_pedido', [8, 9]) // Finalizado Envío y Finalizado Sin Envío
            ->orderBy('id_orden', 'DESC') // ultima compra
            ->limit(1)
            ->get()
            ->getRowArray();
    }


    public function obtiene_datos_orden_por_id($Id_Orden)
    {
        $ordenes = [];

        $builder = $this->db->table('plap_t_orden a');

        $builder->select('
        a.id_orden,
        a.id_user,
        a.id_tipo_pago,
        a.id_tipo_envio,
        a.id_estatus_pago,
        a.id_estatus_pedido,
        a.subtotal,
        a.iva,
        a.envio,
        a.total,
        a.id_direccion,
        a.id_facturacion,
        a.fecha_pedido,
        a.fecha_produccion,
        a.fecha_enviado,
        a.fecha_completo,
        a.observaciones_usuario,
        a.observaciones_plapers,
        a.activo,
        b.tipo_pago,
        c.estatus_pago,
        d.estatus_pedido,
        a.comprobante
    ');

        $builder->join('plap_cat_tipo_pago b', 'a.id_tipo_pago = b.id_tipo_pago');
        $builder->join('plap_cat_estatus_pago c', 'a.id_estatus_pago = c.id_estatus_pago');
        $builder->join('plap_cat_estatus_pedido d', 'a.id_estatus_pedido = d.id_estatus_pedido');

        $builder->where('a.id_orden', $Id_Orden);

        $builder->orderBy('a.fecha_pedido', 'DESC');

        $query = $builder->get();

        foreach ($query->getResult() as $row) {

            $ordenes[] = [
                "Id_Orden" => $row->id_orden,
                "Id_User" => $row->id_user,
                "Id_Tipo_Pago" => $row->id_tipo_pago,
                "Id_Tipo_Envio" => $row->id_tipo_envio,
                "Id_Estatus_Pago" => $row->id_estatus_pago,
                "Id_Estatus_Pedido" => $row->id_estatus_pedido,
                "Subtotal" => $row->subtotal,
                "Iva" => $row->iva,
                "Envio" => $row->envio,
                "Total" => $row->total,
                "Id_Direccion" => $row->id_direccion,
                "Id_Facturacion" => $row->id_facturacion,
                "Fecha_Pedido" => $row->fecha_pedido,
                "Fecha_Produccion" => $row->fecha_produccion,
                "Fecha_Enviado" => $row->fecha_enviado,
                "Fecha_Completo" => $row->fecha_completo,
                "Observaciones_Usuario" => $row->observaciones_usuario,
                "Observaciones_Plapers" => $row->observaciones_plapers,
                "Activo" => $row->activo,
                "Tipo_Pago" => $row->tipo_pago,
                "Estatus_Pago" => $row->estatus_pago,
                "Estatus_Pedido" => $row->estatus_pedido,
                "Comprobante" => $row->comprobante
            ];
        }

        return [
            "Code" => REQUEST_SUCCESS,
            "Orden" => $ordenes
        ];
    }

    public function orden_pagada($Id_Orden, $Paypal)
    {
        $Response = [];

        // Validar ID de orden
        if (empty($Id_Orden) || (int)$Id_Orden === 0) {
            $Response["Code"] = REQUEST_FAILED;
            $Response["Msg"] = "ID Orden inválido";
            return $Response;
        }

        // Convertir datos de PayPal a cadena
        $paypal_string = [];

        foreach ($Paypal as $key => $value) {
            $paypal_string[] = $key . ':' . $value;
        }

        $paypal_string = implode('|', $paypal_string);

        // Obtener datos de la orden
        $Datos_Orden = $this->obtiene_datos_orden_por_id($Id_Orden);

        $Id_Cliente = $Datos_Orden['Orden'][0]['Id_User'] ?? null;

        // Actualizar orden
        $builder = $this->db->table('plap_t_orden');

        $actualizado = $builder
            ->where('id_orden', $Id_Orden)
            ->update([
                'id_estatus_pago' => '2',
                'payer_id'         => $Paypal['payer_id'] ?? null,
                'txn_id'           => $Paypal['txn_id'] ?? null,
                'verify_sign'      => $Paypal['verify_sign'] ?? null,
                'paypal'           => $paypal_string
            ]);

        if ($actualizado) {
            $Response["Code"] = REQUEST_SUCCESS;
            $Response["Msg"] = "Pagado";

            $this->envia_correo_estatus_pedido($Id_Cliente, $Id_Orden);
        } else {
            $Response["Code"] = REQUEST_FAILED;
            $Response["Msg"] = "Error al actualizar la orden";
        }

        return $Response;
    }


    public function orden_cancelada($Id_Orden)
    {
        $Response = [];

        // Validar ID de orden
        if (empty($Id_Orden) || (int)$Id_Orden === 0) {
            $Response["Code"] = REQUEST_FAILED;
            $Response["Msg"] = "ID Orden inválido";
            return $Response;
        }

        // Actualizar estatus de pago
        $builder = $this->db->table('plap_t_orden');

        // Solo se cancela una orden que sigue "Sin Pagar" (1). 3 = Cancelado.
        $builder
            ->where('id_orden', $Id_Orden)
            ->where('id_estatus_pago', 1)
            ->update([
                'id_estatus_pago' => 3
            ]);

        $actualizado = $this->db->affectedRows() > 0;

        if ($actualizado) {
            $Response["Code"] = REQUEST_SUCCESS;
            $Response["Msg"] = "Cancelado";
        } else {
            $Response["Code"] = REQUEST_FAILED;
            $Response["Msg"] = "Error al cancelar la orden";
        }

        return $Response;
    }


    public function orden_verificada($Id_Orden, $Paypal)
    {
        $Response = [];

        // Validar ID de orden
        if (empty($Id_Orden) || (int)$Id_Orden === 0) {
            $Response["Code"] = REQUEST_FAILED;
            $Response["Msg"] = "ID Orden inválido";
            return $Response;
        }

        // Convertir datos de PayPal a cadena
        $paypal_string = [];

        foreach ($Paypal as $key => $value) {
            $paypal_string[] = $key . ':' . $value;
        }

        $paypal_string = implode('|', $paypal_string);

        // Actualizar registro de PayPal
        $builder = $this->db->table('plap_t_paypal');

        $actualizado = $builder
            ->where('id_orden', $Id_Orden)
            ->update([
                'id_orden' => $Id_Orden,
                'paypal'   => $paypal_string
            ]);

        if ($actualizado) {
            $Response["Code"] = REQUEST_SUCCESS;
            $Response["Msg"] = "Verificado";
        } else {
            $Response["Code"] = REQUEST_FAILED;
            $Response["Msg"] = "Error al verificar la orden";
        }

        return $Response;
    }


    /**
     * Correo de confirmación de pago (PayPal), como en plapers_prod:
     * "ya recibimos tu pedido y pago".
     */
    public function envia_correo_estatus_pedido($Id_Cliente, $Id_Pedido)
    {
        $orden = $this->db->table('plap_t_orden')
            ->where('id_orden', (int) $Id_Pedido)
            ->get()
            ->getRowArray();

        if (!$orden) {
            return ['Status' => 0, 'Msg' => 'No se encontraron los datos de la orden'];
        }

        $usuario = $this->db->table('t_usuarios')
            ->select('correo_electronico')
            ->where('id_user', (int) $orden['id_user'])
            ->get()
            ->getRowArray();

        $email = $usuario['correo_electronico'] ?? '';

        if ($email === '') {
            return ['Status' => 0, 'Msg' => 'No se encontró el correo electrónico del cliente'];
        }

        $productos = $this->db->table('plap_t_orden_producto op')
            ->select('op.*, p.id_categoria, c.color')
            ->join('plap_cat_productos p', 'p.id_producto = op.id_producto', 'left')
            ->join('plap_cat_colores c', 'c.id_color = op.id_color', 'left')
            ->where('op.id_orden', (int) $Id_Pedido)
            ->get()
            ->getResultArray();

        $e = static fn($valor) => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
        $dinero = static fn($valor) => '$ ' . number_format((float) $valor, 2, '.', ',');

        $correo = 'Hola, te confirmamos que ya recibimos tu pedido y pago, a la brevedad estaremos ingresando tu pedido a producción.<br><br>';
        $correo .= "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse:collapse; width:100%;'>";
        $correo .= '<thead><tr>'
            . "<th style='text-align:center;'>PRODUCTO</th>"
            . "<th style='text-align:center;'>PRECIO</th>"
            . "<th style='text-align:center;'>CANTIDAD</th>"
            . "<th style='text-align:center;'>TOTAL</th>"
            . '</tr></thead><tbody>';

        $sumaCantidad = 0;

        foreach ($productos as $producto) {
            $sumaCantidad += (int) $producto['cantidad'];

            $lineas = '';
            // Las categorías 5, 6 y 7 (accesorios) no llevan texto.
            if (!in_array((int) $producto['id_categoria'], [5, 6, 7], true)) {
                foreach ([1, 2, 3] as $n) {
                    $texto = trim((string) ($producto['texto_linea' . $n] ?? ''));
                    if ($texto !== '') {
                        $lineas .= 'Línea ' . $n . ': ' . $e($texto) . '<br>';
                    }
                }
            }

            $correo .= '<tr>'
                . "<td style='text-align:left;'>" . $e($producto['nom_producto']) . '<br>'
                . 'Categoría: ' . $e($producto['nom_categoria']) . '<br>'
                . $lineas
                . 'Color: ' . $e($producto['color'] ?? '') . '</td>'
                . "<td style='text-align:center;'>" . $dinero($producto['precio_unitario']) . '</td>'
                . "<td style='text-align:center;'>" . (int) $producto['cantidad'] . '</td>'
                . "<td style='text-align:center;'>" . $dinero($producto['total']) . '</td>'
                . '</tr>';
        }

        $fila = static fn($etiqueta, $valor) => "<tr><td></td><td></td><td style='text-align:center;'>"
            . $etiqueta . "</td><td style='text-align:center;'>" . $valor . '</td></tr>';

        // Los importes son los guardados en la orden (lo que se cobró).
        $correo .= '<tr><td>&nbsp;</td><td></td><td></td><td></td></tr>';
        $correo .= $fila('CANTIDAD', $sumaCantidad);
        $correo .= $fila('SUBTOTAL', $dinero($orden['subtotal']));
        if ((float) $orden['envio'] > 0) {
            $correo .= $fila('ENVÍO', $dinero($orden['envio']));
        }
        $correo .= $fila('IVA', $dinero($orden['iva']));
        $correo .= $fila('TOTAL', $dinero($orden['total']));
        $correo .= '</tbody></table>';
        $correo .= '<br>Cualquier duda y/o aclaración estamos a tus órdenes.<br><br>';
        $correo .= 'Muchas gracias por tu compra.<br>';

        $mailer = \Config\Services::email();
        $mailer->setFrom('ventas@plapers.com.mx', 'PLAPERS');
        $mailer->setTo($email);
        $mailer->setSubject('Confirmación de pago del pedido [# ' . (int) $Id_Pedido . '] en PLAPERS');
        $mailer->setMessage($correo);
        $mailer->setMailType('html');

        if (!$mailer->send()) {
            log_message('error', 'Falló el envío de correo de pago del pedido: ' . $Id_Pedido);
            return ['Status' => 0, 'Msg' => 'Falló el envío de correo'];
        }

        return ['Status' => 1, 'Msg' => 'Envío de correo exitoso.'];
    }
}
