-- Script para actualizar la configuración del sistema
-- Ejecutar este script en la base de datos existente

-- Actualizar la versión del sistema a 4.3.1
UPDATE system_config SET config_value = '4.3.1' WHERE config_key = 'system_version';

-- Insertar la configuración del tema si no existe
INSERT IGNORE INTO system_config (config_key, config_value, config_type, description) 
VALUES ('theme_mode', 'light', 'string', 'Modo del tema (light, dark)');

-- Verificar que se insertó correctamente
SELECT config_key, config_value, description FROM system_config WHERE config_key IN ('system_version', 'theme_mode');
