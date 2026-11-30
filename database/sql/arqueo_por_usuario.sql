-- =====================================================================
-- Arqueos por usuario: cada arqueo NUEVO pertenece al usuario que recibió
-- el dinero (no a la zona). El SISTEMA se calcula con los abonos que ese
-- usuario registró (registrado_por) en la fecha del arqueo.
--
-- Los arqueos existentes NO se modifican: quedan con id_usuario = NULL y
-- la aplicación los trata como históricos, solo de consulta.
--
-- Ejecutar manualmente en MySQL, una sola vez por base, ANTES de
-- desplegar el código.
-- =====================================================================
ALTER TABLE tbl_arqueo
    ADD COLUMN id_usuario INT NULL DEFAULT NULL AFTER id_zona,
    ADD INDEX idx_arqueo_usuario (id_usuario);
