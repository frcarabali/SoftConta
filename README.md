# SoftConta - Sistema de Gestión Administrativa

Sistema completo de gestión empresarial convertido de React a PHP para hosting compartido con cPanel y MariaDB. **SoftConta** es la nueva identidad del sistema.

## 🚀 Características

- **Dashboard completo** con estadísticas en tiempo real
- **Gestión de clientes** con CRUD completo
- **Gestión de productos** con control de inventario
- **Gestión de proveedores** con validaciones
- **Sistema financiero** con cuentas bancarias y transacciones
- **Sistema de ventas** con carrito de compras
- **Análisis y reportes** con gráficos interactivos
- **Módulo de configuración** del sistema completo
- **Sistema de backup** automático de base de datos
- **Configuración de correo** electrónico
- **Base de datos MariaDB** optimizada
- **Interfaz responsive** con Tailwind CSS
- **Sistema de auditoría** completo
- **Gráficos interactivos** con Chart.js

## 📋 Requisitos del Servidor

- **PHP**: 7.4 o superior
- **MariaDB/MySQL**: 10.2 o superior
- **Extensiones PHP**: PDO, PDO_MySQL, JSON
- **Hosting**: Compatible con cPanel

## 🛠️ Instalación

### 1. Preparar la Base de Datos

1. Accede a tu cPanel
2. Ve a "Bases de datos MySQL"
3. Crea una nueva base de datos llamada `admin_system`
4. Crea un usuario de base de datos y asígnale permisos completos
5. Anota las credenciales (usuario, contraseña, nombre de la base de datos)

### 2. Configurar la Base de Datos

1. Ve a "phpMyAdmin" desde tu cPanel
2. Selecciona la base de datos `admin_system`
3. Ve a la pestaña "SQL"
4. Copia y pega el contenido del archivo `database/schema.sql`
5. Ejecuta la consulta

### 3. Subir Archivos

1. Comprime todos los archivos del proyecto
2. Sube el archivo ZIP a tu hosting
3. Extrae los archivos en la carpeta `public_html` o la carpeta raíz de tu sitio web

### 4. Configurar la Conexión

1. Edita el archivo `config/database.php`
2. Actualiza las credenciales de la base de datos:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'admin_system'); // Tu nombre de base de datos
define('DB_USER', 'tu_usuario');   // Tu usuario de base de datos
define('DB_PASS', 'tu_password');  // Tu contraseña de base de datos
```

### 5. Verificar Permisos

Asegúrate de que los siguientes directorios tengan permisos de escritura:
- `logs/` (si existe)
- `uploads/` (si existe)

## 🎯 Estructura del Proyecto

```
/
├── index.php                 # Archivo principal
├── config/
│   └── database.php         # Configuración de base de datos
├── includes/
│   ├── functions.php        # Funciones auxiliares
│   └── layout.php           # Layout principal
├── modules/
│   ├── dashboard.php        # Dashboard principal
│   ├── clients.php          # Gestión de clientes
│   ├── products.php         # Gestión de productos
│   ├── suppliers.php        # Gestión de proveedores
│   ├── financial.php        # Gestión financiera
│   ├── sales.php            # Sistema de ventas
│   ├── analytics.php        # Análisis y estadísticas
│   ├── reports.php          # Reportes del sistema
│   └── configuration.php    # Configuración del sistema
├── database/
│   └── schema.sql           # Esquema de base de datos
├── backups/                 # Directorio de respaldos
│   └── .htaccess           # Protección del directorio
└── README.md                # Este archivo
```

## 🔧 Configuración Adicional

### Personalizar la Aplicación

1. **Cambiar el nombre**: Edita `includes/layout.php` línea 25 (actualmente configurado como "SoftConta")
2. **Cambiar colores**: Modifica las clases de Tailwind CSS
3. **Agregar módulos**: Crea nuevos archivos en `modules/` y agrégalos al array en `includes/layout.php`

### Configuración de Seguridad

Para producción, considera:
- Habilitar HTTPS
- Implementar autenticación de usuarios
- Configurar firewall del servidor
- Hacer respaldos regulares de la base de datos

## 📱 Uso del Sistema

### Dashboard
- Vista general de estadísticas
- Gráficos de ventas e inventario
- Alertas del sistema

### Clientes
- Agregar, editar y eliminar clientes
- Búsqueda en tiempo real
- Historial de transacciones

### Productos
- Gestión completa del catálogo
- Control de inventario
- Categorización y SKUs únicos

### Proveedores
- Gestión de proveedores
- Validación de productos asociados
- Información de contacto

### Financiero
- Cuentas bancarias múltiples
- Registro de ingresos y gastos
- Balance en tiempo real

### Ventas
- Sistema de carrito de compras
- Gestión de pedidos y estados
- Historial de ventas por cliente

### Análisis
- Gráficos de ventas mensuales
- Estado del inventario
- Productos más vendidos
- Mejores clientes

### Reportes
- Reportes de ventas personalizables
- Reportes de inventario
- Reportes financieros
- Exportación de datos

### Configuración
- Información de la empresa
- Configuración de moneda
- Conexión de correo electrónico
- Sistema de backup automático
- Información del sistema

## 🚨 Solución de Problemas

### Error de Conexión a Base de Datos
- Verifica las credenciales en `config/database.php`
- Asegúrate de que la base de datos existe
- Verifica que el usuario tiene permisos

### Página en Blanco
- Verifica que PHP esté habilitado
- Revisa los logs de error del servidor
- Asegúrate de que todos los archivos se subieron correctamente

### Errores de Permisos
- Verifica que los directorios tengan permisos 755
- Los archivos deben tener permisos 644

## 🔄 Actualizaciones

Para actualizar el sistema:
1. Haz respaldo de la base de datos
2. Respaldar archivos del sistema
3. Subir nuevos archivos
4. Ejecutar migraciones de base de datos si es necesario

## 📞 Soporte

Si encuentras problemas:
1. Revisa los logs de error del servidor
2. Verifica la configuración de la base de datos
3. Asegúrate de que tu hosting cumple con los requisitos

## 📄 Licencia

Este proyecto es de uso libre para fines comerciales y personales.

## 🎉 ¡Listo!

**SoftConta** está listo para usar. Accede a través de tu dominio y comienza a gestionar tu empresa de manera eficiente.

---

**Nota**: Este sistema está diseñado para ser simple y funcional. Para necesidades más complejas, considera implementar autenticación de usuarios y permisos por roles.
