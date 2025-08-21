<?php
// debug_modules.php - Diagnóstico completo del sistema
echo "<h1>🔍 Diagnóstico Completo de SoftConta</h1>";

// 1. Verificar configuración de base de datos
echo "<h2>1. 📊 Configuración de Base de Datos</h2>";
require_once 'config/database.php';

try {
    $test_query = $pdo->query("SELECT 1 as test");
    echo "✅ <strong>Conexión a BD:</strong> Exitosa<br>";
    
    // Verificar tablas existentes
    $tables_query = $pdo->query("SHOW TABLES");
    $tables = $tables_query->fetchAll(PDO::FETCH_COLUMN);
    
    echo "📋 <strong>Tablas encontradas:</strong> " . count($tables) . "<br>";
    foreach ($tables as $table) {
        echo "&nbsp;&nbsp;&nbsp;&nbsp;• $table<br>";
    }
    
} catch (Exception $e) {
    echo "❌ <strong>Error BD:</strong> " . $e->getMessage() . "<br>";
}

// 2. Verificar archivos del sistema
echo "<h2>2. 📁 Archivos del Sistema</h2>";

$required_files = [
    'index.php',
    'config/database.php',
    'includes/functions.php',
    'includes/layout.php',
    'modules/dashboard.php',
    'modules/clients.php',
    'modules/suppliers.php',
    'modules/products.php',
    'modules/financial.php',
    'modules/sales.php',
    'modules/analytics.php',
    'modules/reports.php',
    'modules/configuration.php'
];

foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "✅ <strong>$file:</strong> Existe<br>";
    } else {
        echo "❌ <strong>$file:</strong> NO EXISTE<br>";
    }
}

// 3. Verificar directorios
echo "<h2>3. 📂 Directorios del Sistema</h2>";

$directories = [
    'config',
    'includes',
    'modules',
    'database',
    'backups'
];

foreach ($directories as $dir) {
    if (is_dir($dir)) {
        echo "✅ <strong>$dir/:</strong> Existe<br>";
        
        // Contar archivos en el directorio
        $files = glob("$dir/*");
        echo "&nbsp;&nbsp;&nbsp;&nbsp;Archivos: " . count($files) . "<br>";
        
        // Mostrar archivos
        foreach ($files as $file) {
            $filename = basename($file);
            echo "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;• $filename<br>";
        }
    } else {
        echo "❌ <strong>$dir/:</strong> NO EXISTE<br>";
    }
}

// 4. Verificar permisos
echo "<h2>4. 🔐 Permisos de Archivos</h2>";

$key_files = [
    'index.php',
    'includes/layout.php',
    'modules/dashboard.php'
];

foreach ($key_files as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        $perms_octal = substr(sprintf('%o', $perms), -4);
        echo "📄 <strong>$file:</strong> Permisos $perms_octal<br>";
    }
}

// 5. Verificar rutas
echo "<h2>5. 🛣️ Rutas del Sistema</h2>";
echo "📍 <strong>Document Root:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "🌐 <strong>Script Name:</strong> " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "📂 <strong>Current Directory:</strong> " . getcwd() . "<br>";

// 6. Verificar módulos específicos
echo "<h2>6. 🧩 Verificación de Módulos</h2>";

$modules = [
    'dashboard' => 'Dashboard',
    'clients' => 'Clientes',
    'suppliers' => 'Proveedores',
    'products' => 'Productos',
    'financial' => 'Financiero',
    'sales' => 'Ventas',
    'analytics' => 'Análisis',
    'reports' => 'Reportes',
    'configuration' => 'Configuración'
];

foreach ($modules as $id => $name) {
    $module_file = "modules/$id.php";
    if (file_exists($module_file)) {
        echo "✅ <strong>$name ($id):</strong> Archivo existe<br>";
        
        // Verificar contenido del archivo
        $content = file_get_contents($module_file);
        if (strlen($content) > 100) {
            echo "&nbsp;&nbsp;&nbsp;&nbsp;Contenido: ✅ OK (" . strlen($content) . " bytes)<br>";
        } else {
            echo "&nbsp;&nbsp;&nbsp;&nbsp;Contenido: ⚠️ Muy corto (" . strlen($content) . " bytes)<br>";
        }
    } else {
        echo "❌ <strong>$name ($id):</strong> Archivo NO EXISTE<br>";
    }
}

// 7. Verificar includes
echo "<h2>7. 🔗 Verificación de Includes</h2>";

try {
    require_once 'includes/functions.php';
    echo "✅ <strong>includes/functions.php:</strong> Cargado correctamente<br>";
    
    // Verificar si las funciones están disponibles
    if (function_exists('getDashboardStats')) {
        echo "✅ <strong>Función getDashboardStats:</strong> Disponible<br>";
    } else {
        echo "❌ <strong>Función getDashboardStats:</strong> NO disponible<br>";
    }
    
} catch (Exception $e) {
    echo "❌ <strong>Error al cargar functions.php:</strong> " . $e->getMessage() . "<br>";
}

// 8. Información del servidor
echo "<h2>8. 🖥️ Información del Servidor</h2>";
echo "🐘 <strong>PHP Version:</strong> " . phpversion() . "<br>";
echo "🌐 <strong>Server Software:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "📅 <strong>Fecha:</strong> " . date('Y-m-d H:i:s') . "<br>";

echo "<hr>";
echo "<h2>🎯 Resumen de Acciones Necesarias:</h2>";

// Contar problemas
$problems = 0;
foreach ($required_files as $file) {
    if (!file_exists($file)) $problems++;
}

if ($problems == 0) {
    echo "✅ <strong>¡Perfecto! Todos los archivos están en su lugar.</strong><br>";
    echo "El problema puede estar en las rutas o permisos.<br>";
} else {
    echo "⚠️ <strong>Se encontraron $problems archivos faltantes.</strong><br>";
    echo "Necesitas subir los archivos faltantes al servidor.<br>";
}

echo "<br><strong>💡 Próximos pasos:</strong><br>";
echo "1. Subir todos los archivos faltantes<br>";
echo "2. Verificar permisos (644 para archivos, 755 para directorios)<br>";
echo "3. Probar el sistema nuevamente<br>";
?>
