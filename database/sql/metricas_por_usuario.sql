-- =====================================================================
-- Foto nocturna por usuario (metricas:calcular).
-- Además de las filas por zona, la tarea guarda una fila por usuario con
-- los pagos activos del mes que él registró (INGRESO, CAPITAL, INTERESES).
-- Esas filas llevan Zona_id = NULL e id_usuario = quien registró, así las
-- consultas por zona (WHERE Zona_id = X) no las toman.
--
-- Las filas existentes no se modifican (id_usuario queda NULL).
-- Ejecutar manualmente en MySQL, una sola vez por base, ANTES de
-- desplegar el código.
-- =====================================================================
ALTER TABLE tbl_metricas_history
    ADD COLUMN id_usuario INT NULL DEFAULT NULL AFTER Zona_id,
    ADD INDEX idx_metricas_usuario (Fecha, id_usuario);
