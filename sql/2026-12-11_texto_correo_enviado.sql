-- Texto del correo "Enviado" (envío a domicilio).
-- Sin link fijo de paquetería (se captura en el panel) y con aviso de paquete dañado.
SET NAMES utf8mb4;

UPDATE plap_cat_estatus_pedido
SET texto_correo = 'Hola, te informamos que tu pedido ya fue enviado; la información del envío es:\n\nNúmero(s) de guía:\n\nLink para rastrearlo:\n\nEn caso de que tu paquete llegue dañado o roto, favor de tomarle foto antes de que lo desempaques y además toma foto del daño a tu placa. Esto para poder reclamarlo a la paquetería.\n\nCualquier duda y/o aclaración estamos a tus órdenes.\nMuchas gracias por tu compra.'
WHERE id_estatus_pedido = 4;
