<?php
// debug_simple.php - Diagnóstico simple para producción
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Diagnóstico SoftConta</title>";
echo "<meta charset='UTF-8'>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo ".btn { display: inline-block; padding: 10px 20px; margin: 10px; background: #007cba; color: white; text-decoration: none; border-radius: 5px; }";
echo "</style>";
echo "</head><body>";

echo "<h1>🔍 Diagnóstico Simple - SoftConta</h1>";
echo "<p><strong>PHP Version:</strong> " . PHP_VERSION . "</p>";

// 1. Verificar conexión a base de datos
echo "<h2>🗄️ Verificación de Base de Datos</h2>";

if (file_exists('config/database.php')) {
    echo "<p class='success'>✅ config/database.php existe</p>";
    
    try {
        include 'config/database.php';
        if (isset($pdo) && $pdo instanceof PDO) {
            echo "<p class='success'>✅ Conexión PDO establecida</p>";
            
            // Probar consulta simple
            try {
                $stmt = $pdo->query("SELECT 1");
                echo "<p class='success'>✅ Consulta de prueba exitosa</p>";
            } catch (Exception $e) {
                echo "<p class='error'>❌ Error en consulta de prueba: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p class='error'>❌ Variable \$pdo no está disponible o no es PDO</p>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error al incluir database.php: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p class='error'>❌ config/database.php NO existe</p>";
}

// 2. Verificar archivos del sistema
echo "<h2>📁 Verificación de Archivos del Sistema</h2>";

$required_files = [
    'index.php',
    'includes/functions.php',
    'includes/layout.php',
    'modules/dashboard.php',
    'modules/clients.php',
    'modules/products.php'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "<p class='success'>✅ $file existe</p>";
    } else {
        echo "<p class='error'>❌ $file NO existe</p>";
    }
}

// 3. Verificar directorios
echo "<h2>📂 Verificación de Directorios</h2>";

$required_dirs = ['config', 'includes', 'modules', 'database', 'backups'];
foreach ($required_dirs as $dir) {
    if (is_dir($dir)) {
        echo "<p class='success'>✅ Directorio $dir/ existe</p>";
        
        // Verificar permisos
        if (is_readable($dir)) {
            echo "<p class='success'>  └─ Permisos de lectura: OK</p>";
        } else {
            echo "<p class='warning'>  └─ Permisos de lectura: PROBLEMA</p>";
        }
    } else {
        echo "<p class='error'>❌ Directorio $dir/ NO existe</p>";
    }
}

// 4. Verificar extensiones PHP
echo "<h2>🔧 Verificación de Extensiones PHP</h2>";

$required_extensions = ['pdo', 'pdo_mysql', 'json'];
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p class='success'>✅ Extensión $ext: Disponible</p>";
    } else {
        echo "<p class='error'>❌ Extensión $ext: NO disponible</p>";
    }
}

// 5. Verificar módulos
echo "<h2>🧩 Verificación de Módulos</h2>";

$modules = ['dashboard', 'clients', 'products', 'suppliers', 'financial', 'sales', 'analytics', 'reports', 'configuration'];
foreach ($modules as $module) {
    $module_file = "modules/{$module}.php";
    if (file_exists($module_file)) {
        $content = file_get_contents($module_file);
        if (strlen($content) > 100) {
            echo "<p class='success'>✅ $module: Archivo existe y tiene contenido</p>";
        } else {
            echo "<p class='warning'>⚠️ $module: Archivo existe pero está vacío</p>";
        }
    } else {
        echo "<p class='error'>❌ $module: Archivo NO existe</p>";
    }
}

// 6. Verificar navegación
echo "<h2>🧭 Verificación de Navegación</h2>";

if (file_exists('includes/layout.php')) {
    $layout_content = file_get_contents('includes/layout.php');
    if (strpos($layout_content, '$modules') !== false) {
        echo "<p class='success'>✅ Array de módulos encontrado en layout.php</p>";
    } else {
        echo "<p class='error'>❌ Array de módulos NO encontrado en layout.php</p>";
    }
    
    if (strpos($layout_content, 'include $moduleFile') !== false) {
        echo "<p class='success'>✅ Sistema de inclusión de módulos encontrado</p>";
    } else {
        echo "<p class='error'>❌ Sistema de inclusión de módulos NO encontrado</p>";
    }
} else {
    echo "<p class='error'>❌ No se puede verificar layout.php (archivo no existe)</p>";
}

echo "<h2>🎯 Resumen del Diagnóstico</h2>";

echo "<h3>📋 Próximos Pasos:</h3>";
echo "<ol>";
echo "<li>Si hay errores, ejecuta <code>install_ultra_simple.php</code></li>";
echo "<li>Sube <code>database/schema.sql</code> y ejecútalo en phpMyAdmin</li>";
echo "<li>Prueba el sistema navegando entre módulos</li>";
echo "</ol>";

echo "<h3>🔧 Acciones:</h3>";
echo "<a href='install_ultra_simple.php' class='btn'>🚀 Ejecutar Instalador</a>";
echo "<a href='index.php' class='btn'>🏠 Ir al Sistema</a>";

echo "</body></html>";
?>
