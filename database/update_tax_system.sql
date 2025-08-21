-- Script para actualizar la base de datos existente con el sistema de impuestos
-- Ejecutar este script en la base de datos existente

-- 1. Agregar campos de impuesto a la tabla products
ALTER TABLE products 
ADD COLUMN apply_tax BOOLEAN DEFAULT FALSE AFTER supplier_id,
ADD COLUMN tax_rate DECIMAL(5,2) DEFAULT 0.00 AFTER apply_tax;

-- 2. Agregar campos de impuesto a la tabla sale_items
ALTER TABLE sale_items 
ADD COLUMN subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER price,
ADD COLUMN tax_amount DECIMAL(12,2) DEFAULT 0.00 AFTER subtotal,
ADD COLUMN apply_tax BOOLEAN DEFAULT FALSE AFTER total,
ADD COLUMN tax_rate DECIMAL(5,2) DEFAULT 0.00 AFTER apply_tax;

-- 3. Actualizar la columna subtotal en sale_items existentes
UPDATE sale_items SET subtotal = price * quantity WHERE subtotal = 0;

-- 4. Agregar configuraciones de impuesto al sistema
INSERT IGNORE INTO system_config (config_key, config_value, config_type, description) VALUES
('tax_enabled', '1', 'boolean', 'Habilitar sistema de impuestos'),
('tax_name', 'I.V.A.', 'string', 'Nombre del impuesto'),
('tax_rate', '19.00', 'number', 'Tasa de impuesto por defecto (%)');

-- 5. Verificar que se insertaron correctamente
SELECT config_key, config_value, description FROM system_config WHERE config_key IN ('tax_enabled', 'tax_name', 'tax_rate');

-- 6. Mostrar estructura actualizada de las tablas
DESCRIBE products;
DESCRIBE sale_items;
