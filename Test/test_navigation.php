<?php
// test_navigation.php - Test específico de navegación
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Test Navegación - SoftConta</title>";
echo "<meta charset='UTF-8'>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo ".btn { display: inline-block; padding: 10px 20px; margin: 10px; background: #007cba; color: white; text-decoration: none; border-radius: 5px; }";
echo "</style>";
echo "</head><body>";

echo "<h1>🧭 Test de Navegación - SoftConta</h1>";

// 1. Verificar variable GET
echo "<h2>📡 Verificación de Parámetros GET</h2>";
if (isset($_GET['module'])) {
    echo "<p class='success'>✅ Parámetro GET 'module' = '" . htmlspecialchars($_GET['module']) . "'</p>";
} else {
    echo "<p class='warning'>⚠️ No hay parámetro GET 'module' - usando 'dashboard' por defecto</p>";
}

$currentModule = $_GET['module'] ?? 'dashboard';
echo "<p><strong>Módulo actual:</strong> $currentModule</p>";

// 2. Verificar archivo del módulo
echo "<h2>📁 Verificación del Archivo del Módulo</h2>";
$moduleFile = "modules/{$currentModule}.php";

if (file_exists($moduleFile)) {
    echo "<p class='success'>✅ Archivo del módulo existe: $moduleFile</p>";
    
    // Verificar contenido
    $content = file_get_contents($moduleFile);
    if (strlen($content) > 100) {
        echo "<p class='success'>✅ Archivo tiene contenido (" . strlen($content) . " caracteres)</p>";
    } else {
        echo "<p class='warning'>⚠️ Archivo muy pequeño (" . strlen($content) . " caracteres)</p>";
    }
    
    // Verificar sintaxis PHP
    if (strpos($content, '<?php') !== false) {
        echo "<p class='success'>✅ Archivo contiene código PHP</p>";
    } else {
        echo "<p class='error'>❌ Archivo NO contiene código PHP</p>";
    }
} else {
    echo "<p class='error'>❌ Archivo del módulo NO existe: $moduleFile</p>";
}

// 3. Verificar funciones disponibles
echo "<h2>🔧 Verificación de Funciones</h2>";

if (file_exists('includes/functions.php')) {
    echo "<p class='success'>✅ includes/functions.php existe</p>";
    
    // Verificar si las funciones están disponibles
    if (function_exists('getDashboardStats')) {
        echo "<p class='success'>✅ Función getDashboardStats() disponible</p>";
    } else {
        echo "<p class='error'>❌ Función getDashboardStats() NO disponible</p>";
    }
    
    if (function_exists('getClients')) {
        echo "<p class='success'>✅ Función getClients() disponible</p>";
    } else {
        echo "<p class='error'>❌ Función getClients() NO disponible</p>";
    }
    
    if (function_exists('getProducts')) {
        echo "<p class='success'>✅ Función getProducts() disponible</p>";
    } else {
        echo "<p class='error'>❌ Función getProducts() NO disponible</p>";
    }
} else {
    echo "<p class='error'>❌ includes/functions.php NO existe</p>";
}

// 4. Verificar conexión a base de datos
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

// 5. Test de inclusión directa
echo "<h2>🧪 Test de Inclusión Directa</h2>";

if (file_exists($moduleFile)) {
    echo "<p>Intentando incluir el módulo directamente...</p>";
    
    try {
        // Incluir funciones primero
        if (file_exists('includes/functions.php')) {
            include 'includes/functions.php';
            echo "<p class='success'>✅ includes/functions.php incluido</p>";
        }
        
        // Incluir el módulo
        ob_start();
        include $moduleFile;
        $output = ob_get_clean();
        
        if (strlen($output) > 50) {
            echo "<p class='success'>✅ Módulo incluido correctamente</p>";
            echo "<p><strong>Salida del módulo:</strong></p>";
            echo "<div style='background: white; padding: 10px; border: 1px solid #ccc; margin: 10px;'>";
            echo htmlspecialchars(substr($output, 0, 500)) . (strlen($output) > 500 ? '...' : '');
            echo "</div>";
        } else {
            echo "<p class='warning'>⚠️ Módulo incluido pero salida muy pequeña (" . strlen($output) . " caracteres)</p>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error al incluir módulo: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p class='error'>❌ No se puede probar inclusión - archivo no existe</p>";
}

// 6. Enlaces de prueba
echo "<h2>🔗 Enlaces de Prueba</h2>";
echo "<p>Prueba estos enlaces para verificar la navegación:</p>";
echo "<a href='?module=dashboard' class='btn'>🏠 Dashboard</a>";
echo "<a href='?module=clients' class='btn'>👥 Clientes</a>";
echo "<a href='?module=products' class='btn'>📦 Productos</a>";

echo "<h2>🎯 Resumen del Test</h2>";
echo "<p>Si el test de inclusión directa funciona pero la navegación normal no, el problema está en el sistema de routing.</p>";

echo "<h3>🔧 Acciones:</h3>";
echo "<a href='index.php' class='btn'>🏠 Ir al Sistema Principal</a>";
echo "<a href='debug_simple.php' class='btn'>🔍 Ejecutar Diagnóstico Completo</a>";

echo "</body></html>";
?>
