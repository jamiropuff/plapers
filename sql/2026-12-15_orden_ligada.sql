-- Liga la orden de placas especiales con la orden de placas normales
-- de la misma compra (compra mixta). Se muestra como 1349(1348).
-- id_orden_ligada se guarda SOLO en la orden especial y apunta a la normal.
SET NAMES utf8mb4;

ALTER TABLE plap_t_orden
    ADD COLUMN id_orden_ligada INT(11) NULL DEFAULT NULL AFTER id_orden,
    ADD INDEX idx_orden_ligada (id_orden_ligada);

-- -------------------------------------------------------------------
-- Órdenes mixtas ya existentes: pares consecutivos del mismo cliente,
-- misma fecha de pedido, la primera solo con placas normales y la
-- siguiente solo con especiales (y envío en 0, porque lo cobró la normal).
-- -------------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS tmp_orden_ligada;

CREATE TEMPORARY TABLE tmp_orden_ligada AS
SELECT e.id_orden AS id_especial, n.id_orden AS id_normal
FROM plap_t_orden e
JOIN plap_t_orden n
    ON n.id_user = e.id_user
   AND n.fecha_pedido = e.fecha_pedido
   AND n.id_orden = (
        SELECT MAX(x.id_orden) FROM plap_t_orden x
        WHERE x.id_user = e.id_user AND x.id_orden < e.id_orden
   )
WHERE e.id_orden_ligada IS NULL
  AND COALESCE(e.envio, 0) = 0
  -- e: solo placas especiales
  AND EXISTS (SELECT 1 FROM plap_t_orden_producto p
              WHERE p.id_orden = e.id_orden AND p.imagen_personalizada <> '')
  AND NOT EXISTS (SELECT 1 FROM plap_t_orden_producto p
              WHERE p.id_orden = e.id_orden AND (p.imagen_personalizada IS NULL OR p.imagen_personalizada = ''))
  -- n: solo placas normales
  AND EXISTS (SELECT 1 FROM plap_t_orden_producto p WHERE p.id_orden = n.id_orden)
  AND NOT EXISTS (SELECT 1 FROM plap_t_orden_producto p
              WHERE p.id_orden = n.id_orden AND p.imagen_personalizada <> '');

-- Revisar los pares antes de ligarlos:
SELECT * FROM tmp_orden_ligada ORDER BY id_especial;

UPDATE plap_t_orden o
JOIN tmp_orden_ligada t ON t.id_especial = o.id_orden
SET o.id_orden_ligada = t.id_normal;

DROP TEMPORARY TABLE IF EXISTS tmp_orden_ligada;
