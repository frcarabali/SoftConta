# 📚 Instalación y Configuración de Generación de PDFs - SoftConta 3.0

## 🎯 Descripción

Este sistema implementa la generación completa de reportes en PDF y Excel, junto con la funcionalidad de envío por WhatsApp. Los PDFs se generan usando TCPDF y se pueden descargar directamente o enviar por WhatsApp.

## 📋 Requisitos del Sistema

### Servidor Web
- **PHP**: 7.4 o superior
- **Extensiones PHP**:
  - `pdo_mysql` (para base de datos)
  - `gd` (para imágenes)
  - `mbstring` (para caracteres especiales)
  - `zip` (para archivos comprimidos)

### Base de Datos
- **MySQL**: 5.7 o superior
- **MariaDB**: 10.2 o superior

## 🚀 Instalación

### 1. Instalar TCPDF

#### Opción A: Composer (Recomendado)
```bash
composer require tecnickcom/tcpdf
```

#### Opción B: Descarga Manual
1. Descargar TCPDF desde: https://github.com/tecnickcom/TCPDF/releases
2. Extraer en la carpeta `includes/tcpdf/`
3. Asegurarse de que la ruta sea: `includes/tcpdf/tcpdf.php`

### 2. Configurar Archivos

#### Archivo `includes/pdf_generator.php`
- Verificar que la ruta de inclusión de TCPDF sea correcta
- Si usas descarga manual, cambiar la línea:
```php
require_once 'includes/tcpdf/tcpdf.php';
```

#### Archivo `export_pdf.php`
- Verificar que las rutas de inclusión sean correctas
- Asegurarse de que el directorio `temp/` tenga permisos de escritura

### 3. Crear Directorios Necesarios

```bash
mkdir temp
chmod 755 temp
mkdir includes/tcpdf
chmod 755 includes/tcpdf
```

## ⚙️ Configuración

### 1. Configuración de la Empresa
Ir a **Configuración** → **Información de la Empresa** y configurar:
- Nombre de la empresa
- Logo (URL)
- Moneda y símbolo

### 2. Configuración de WhatsApp
En el módulo de **Configuración**, sección **Envío de Reportes por WhatsApp**:
- Ingresar número de WhatsApp con código de país
- Seleccionar tipo de reporte
- Seleccionar período

## 📊 Tipos de Reportes Disponibles

### 1. 📈 Reporte de Ventas
- Total de ventas
- Ingresos totales
- Venta promedio
- Productos vendidos
- Detalle de cada venta

### 2. 📦 Reporte de Inventario
- Total de productos
- Valor total del inventario
- Productos con stock bajo
- Productos sin stock
- Detalle de cada producto

### 3. 👥 Reporte de Clientes
- Total de clientes
- Clientes activos
- Ingresos totales
- Valor promedio por cliente
- Historial de compras

### 4. 💰 Reporte Financiero
- Ingresos totales
- Gastos totales
- Beneficio neto
- Margen de beneficio
- Detalle de transacciones

### 5. 📋 Reporte General
- Resumen de todos los módulos
- Análisis del período
- Recomendaciones automáticas

## 🔧 Funcionalidades

### Generación de PDFs
- **Formato**: PDF profesional con encabezado y pie de página
- **Diseño**: Tablas organizadas, estadísticas resumidas
- **Personalización**: Logo de empresa, nombre, moneda configurable
- **Descarga**: Archivo con nombre descriptivo y timestamp

### Generación de Excel
- **Formato**: HTML compatible con Excel (.xls)
- **Diseño**: Tablas con formato y estilos
- **Datos**: Información completa y organizada
- **Compatibilidad**: Funciona en Excel, LibreOffice, Google Sheets

### Envío por WhatsApp
- **Generación automática**: PDF se genera antes del envío
- **Mensaje personalizado**: Incluye tipo de reporte y período
- **Enlace directo**: Abre WhatsApp con el mensaje predefinido
- **Archivo adjunto**: Información del PDF generado

## 🛠️ Solución de Problemas

### Error: "Class 'TCPDF' not found"
**Solución**: Verificar que TCPDF esté instalado correctamente
```bash
# Verificar si existe el archivo
ls -la includes/tcpdf/tcpdf.php

# Verificar permisos
chmod 644 includes/tcpdf/tcpdf.php
```

### Error: "Permission denied" al generar PDFs
**Solución**: Verificar permisos del directorio temp
```bash
chmod 755 temp
chown www-data:www-data temp  # Reemplazar www-data con tu usuario web
```

### Error: "Cannot modify header information"
**Solución**: Verificar que no haya espacios o líneas en blanco antes de `<?php`
- Revisar todos los archivos PHP
- Eliminar espacios en blanco al inicio
- Verificar codificación UTF-8 sin BOM

### PDF se descarga vacío
**Solución**: Verificar funciones de reporte
- Comprobar que `generateSalesReport()` devuelva datos
- Verificar conexión a base de datos
- Revisar logs de error de PHP

## 📁 Estructura de Archivos

```
softconta/
├── includes/
│   ├── pdf_generator.php      # Generador principal de PDFs
│   ├── functions.php          # Funciones del sistema
│   └── tcpdf/                 # Librería TCPDF
├── modules/
│   ├── configuration.php      # Módulo de configuración
│   └── reports.php            # Módulo de reportes
├── export_pdf.php             # Exportador de PDFs
├── export_excel.php           # Exportador de Excel
├── temp/                      # Directorio temporal para PDFs
└── README_PDF_INSTALLATION.md # Este archivo
```

## 🔒 Seguridad

### Permisos de Archivos
```bash
# Archivos PHP
chmod 644 *.php
chmod 644 modules/*.php
chmod 644 includes/*.php

# Directorios
chmod 755 modules/
chmod 755 includes/
chmod 755 temp/

# Archivos de configuración
chmod 600 config.php  # Si existe
```

### Validación de Entrada
- Todos los parámetros se validan antes de procesar
- Filtrado de caracteres especiales
- Validación de tipos de reporte permitidos
- Sanitización de fechas y números

## 📈 Rendimiento

### Optimizaciones Recomendadas
1. **Cache de PDFs**: Implementar sistema de cache para reportes frecuentes
2. **Generación asíncrona**: Para reportes grandes, usar colas de trabajo
3. **Compresión**: Habilitar compresión GZIP en el servidor web
4. **CDN**: Usar CDN para archivos estáticos

### Límites de Memoria
```php
// En php.ini o .htaccess
memory_limit = 256M
max_execution_time = 300
```

## 🆘 Soporte

### Logs de Error
```bash
# Ver logs de PHP
tail -f /var/log/php_errors.log

# Ver logs del servidor web
tail -f /var/log/apache2/error.log  # Apache
tail -f /var/log/nginx/error.log     # Nginx
```

### Información de Depuración
```php
// Habilitar modo debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Verificar configuración
phpinfo();
```

## 🎉 ¡Listo!

Una vez completada la instalación, podrás:
- ✅ Generar reportes en PDF profesionales
- ✅ Exportar datos a Excel
- ✅ Enviar reportes por WhatsApp
- ✅ Personalizar la apariencia de los reportes
- ✅ Acceder a todos los tipos de reportes

¡El sistema está listo para generar reportes profesionales! 🚀
