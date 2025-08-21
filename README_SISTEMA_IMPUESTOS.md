# 📊 Sistema de Impuestos (I.V.A.) - SoftConta 4.3.1

## 🎯 Funcionalidades Implementadas

### 1. **Configuración del Sistema de Impuestos**
- ✅ **Habilitar/Deshabilitar** sistema de impuestos globalmente
- ✅ **Nombre personalizable** del impuesto (por defecto: "I.V.A.")
- ✅ **Tasa configurable** por defecto (por defecto: 19.00%)
- ✅ **Configuración centralizada** en el módulo de configuración

### 2. **Gestión de Impuestos por Producto**
- ✅ **Aplicación opcional** de impuesto a cada producto individual
- ✅ **Tasa personalizable** por producto (usa la tasa por defecto si no se especifica)
- ✅ **Visualización clara** en la tabla de productos
- ✅ **Cálculo automático** del monto del impuesto

### 3. **Integración con Ventas**
- ✅ **Cálculo automático** del subtotal, impuesto y total
- ✅ **Persistencia** de la información de impuestos en cada venta
- ✅ **Reportes** incluyen desglose de impuestos

## 🚀 Instalación

### Paso 1: Actualizar la Base de Datos
Ejecuta el siguiente comando SQL en tu base de datos:

```sql
-- Ejecutar el archivo update_tax_system.sql completo
source update_tax_system.sql;
```

O ejecuta los comandos manualmente:

```sql
-- 1. Agregar campos de impuesto a productos
ALTER TABLE products 
ADD COLUMN apply_tax BOOLEAN DEFAULT FALSE AFTER supplier_id,
ADD COLUMN tax_rate DECIMAL(5,2) DEFAULT 0.00 AFTER apply_tax;

-- 2. Agregar campos de impuesto a items de venta
ALTER TABLE sale_items 
ADD COLUMN subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER price,
ADD COLUMN tax_amount DECIMAL(12,2) DEFAULT 0.00 AFTER subtotal,
ADD COLUMN apply_tax BOOLEAN DEFAULT FALSE AFTER total,
ADD COLUMN tax_rate DECIMAL(5,2) DEFAULT 0.00 AFTER apply_tax;

-- 3. Agregar configuraciones del sistema
INSERT IGNORE INTO system_config (config_key, config_value, config_type, description) VALUES
('tax_enabled', '1', 'boolean', 'Habilitar sistema de impuestos'),
('tax_name', 'I.V.A.', 'string', 'Nombre del impuesto'),
('tax_rate', '19.00', 'number', 'Tasa de impuesto por defecto (%)');
```

### Paso 2: Verificar Archivos Modificados
Los siguientes archivos han sido actualizados:
- `modules/configuration.php` - Configuración del sistema de impuestos
- `modules/products.php` - Gestión de impuestos por producto
- `database/schema.sql` - Esquema actualizado de la base de datos

### Paso 3: Probar Funcionalidad
1. Ve a **Configuración** → **Configuración de Impuestos**
2. Configura el nombre y tasa del impuesto
3. Ve a **Productos** y crea/edita un producto
4. Marca "Aplicar Impuesto (I.V.A.)" y establece la tasa
5. Verifica que se muestre en la tabla de productos

## 🎨 Interfaz de Usuario

### Configuración de Impuestos
- **Ubicación**: Módulo de Configuración
- **Sección**: "📊 Configuración de Impuestos"
- **Campos**:
  - ✅ Habilitar sistema de impuestos
  - 📝 Nombre del impuesto (ej: "I.V.A.")
  - 🧮 Tasa de impuesto (ej: 19.00%)

### Gestión de Productos
- **Ubicación**: Módulo de Productos
- **Nuevos campos**:
  - ✅ Aplicar Impuesto (I.V.A.)
  - 🧮 Tasa de Impuesto (%)
- **Visualización**: Nueva columna "Impuesto" en la tabla

## 🔧 Funcionamiento Técnico

### Estructura de la Base de Datos

#### Tabla `products`
```sql
apply_tax BOOLEAN DEFAULT FALSE    -- Si el producto aplica impuesto
tax_rate DECIMAL(5,2) DEFAULT 0.00 -- Tasa de impuesto personalizada
```

#### Tabla `sale_items`
```sql
subtotal DECIMAL(12,2) NOT NULL    -- Precio × Cantidad
tax_amount DECIMAL(12,2) DEFAULT 0.00 -- Monto del impuesto
apply_tax BOOLEAN DEFAULT FALSE    -- Si se aplicó impuesto
tax_rate DECIMAL(5,2) DEFAULT 0.00 -- Tasa aplicada
```

#### Tabla `system_config`
```sql
tax_enabled BOOLEAN                -- Sistema habilitado/deshabilitado
tax_name VARCHAR                   -- Nombre del impuesto
tax_rate DECIMAL                   -- Tasa por defecto
```

### Cálculo de Impuestos

#### Fórmula del Impuesto
```
Subtotal = Precio × Cantidad
Impuesto = Subtotal × (Tasa / 100)
Total = Subtotal + Impuesto
```

#### Ejemplo
- **Precio**: $100.00
- **Cantidad**: 2
- **Tasa**: 19%
- **Subtotal**: $200.00
- **Impuesto**: $38.00
- **Total**: $238.00

## 📱 Características del Sistema

### Flexibilidad
- ✅ **Opcional por producto**: Cada producto puede tener impuesto o no
- ✅ **Tasa personalizable**: Tasa específica por producto o usar la por defecto
- ✅ **Sistema global**: Habilitar/deshabilitar para toda la aplicación

### Usabilidad
- ✅ **Interfaz intuitiva**: Checkbox simple para aplicar impuesto
- ✅ **Visualización clara**: Columna dedicada en la tabla de productos
- ✅ **Cálculo automático**: No requiere cálculos manuales

### Integración
- ✅ **Ventas**: Cálculo automático en cada venta
- ✅ **Reportes**: Inclusión de impuestos en reportes
- ✅ **Base de datos**: Persistencia completa de información

## 🐛 Solución de Problemas

### El impuesto no se aplica
1. Verifica que `tax_enabled` esté en `1` en `system_config`
2. Asegúrate de marcar "Aplicar Impuesto" en el producto
3. Verifica que la tasa sea mayor a 0

### Error en la base de datos
1. Ejecuta el script SQL de actualización
2. Verifica que las columnas se hayan agregado correctamente
3. Revisa los logs de error de PHP

### Los campos no aparecen
1. Limpia la caché del navegador
2. Verifica que los archivos se hayan actualizado
3. Revisa la consola del navegador para errores JavaScript

## 🔮 Próximas Funcionalidades

### Planificadas para futuras versiones:
- 📊 **Reportes de impuestos** por período
- 🧮 **Múltiples tipos de impuesto** (I.V.A., ISC, etc.)
- 📋 **Certificados de retención** de impuestos
- 🔄 **Integración con sistemas fiscales** gubernamentales

## 📞 Soporte

Para soporte técnico o reportar problemas:
- Revisa los logs de error en `logs/`
- Verifica la configuración en `config/database.php`
- Ejecuta `test_db.php` para verificar conexión
- Consulta la documentación del sistema de temas

---

**Versión**: 4.3.1  
**Fecha**: <?= date('Y-m-d') ?>  
**Sistema**: SoftConta ERP  
**Módulo**: Sistema de Impuestos (I.V.A.)
