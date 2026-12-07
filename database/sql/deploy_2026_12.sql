-- =====================================================================
-- DEPLOY diciembre 2026 · Credinstantes
-- Ejecutar UNA vez en MySQL, ANTES de subir el código.
-- Es seguro repetirlo: cada paso revisa si ya está aplicado y lo salta.
-- =====================================================================


-- ---------------------------------------------------------------------
-- 1) Rol Rotativo (id 6): mismos privilegios que el cobrador, con una o
--    varias rutas asignadas en tbl_usuario_zonas.
-- ---------------------------------------------------------------------
INSERT INTO rol (id, descripcion, activo, created_at, updated_at)
SELECT 6, 'Rotativo', 'S', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM rol WHERE id = 6);


-- ---------------------------------------------------------------------
-- 2) Arqueos por usuario: cada arqueo nuevo pertenece al usuario que
--    recibió el dinero. Los arqueos existentes quedan con id_usuario NULL
--    (históricos, solo de consulta).
-- ---------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_arqueo' AND COLUMN_NAME = 'id_usuario');
SET @sql := IF(@existe = 0,
    'ALTER TABLE tbl_arqueo ADD COLUMN id_usuario INT NULL DEFAULT NULL AFTER id_zona, ADD INDEX idx_arqueo_usuario (id_usuario)',
    'SELECT ''2) tbl_arqueo.id_usuario ya existe'' AS aviso');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- ---------------------------------------------------------------------
-- 3) Foto nocturna por usuario (metricas:calcular): además de las filas
--    por zona, guarda una fila por usuario con los pagos que registró.
--    Esas filas llevan Zona_id = NULL. Las filas existentes no cambian.
-- ---------------------------------------------------------------------
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_metricas_history' AND COLUMN_NAME = 'id_usuario');
SET @sql := IF(@existe = 0,
    'ALTER TABLE tbl_metricas_history ADD COLUMN id_usuario INT NULL DEFAULT NULL AFTER Zona_id, ADD INDEX idx_metricas_usuario (Fecha, id_usuario)',
    'SELECT ''3) tbl_metricas_history.id_usuario ya existe'' AS aviso');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- ---------------------------------------------------------------------
-- Verificación: las tres filas deben devolver 1
-- ---------------------------------------------------------------------
SELECT
    (SELECT COUNT(*) FROM rol WHERE id = 6)                                    AS rol_rotativo,
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_arqueo'
        AND COLUMN_NAME = 'id_usuario')                                        AS arqueo_id_usuario,
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_metricas_history'
        AND COLUMN_NAME = 'id_usuario')                                        AS metricas_id_usuario;
