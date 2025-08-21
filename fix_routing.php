<?php
// fix_routing.php - Sistema de routing mejorado para hosting compartido
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Fix Routing - SoftConta</title>";
echo "<meta charset='UTF-8'>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".btn { display: inline-block; padding: 10px 20px; margin: 10px; background: #007cba; color: white; text-decoration: none; border-radius: 5px; }";
echo "</style>";
echo "</head><body>";

echo "<h1>🔧 Fix Routing - SoftConta</h1>";

// 1. Verificar y corregir includes/layout.php
echo "<h2>📄 Corrigiendo includes/layout.php</h2>";

$layout_content = '<?php
// Sistema de routing mejorado para hosting compartido
$modules = [
    ["id" => "dashboard", "label" => "Dashboard", "icon" => "fas fa-home"],
    ["id" => "clients", "label" => "Clientes", "icon" => "fas fa-users"],
    ["id" => "suppliers", "label" => "Proveedores", "icon" => "fas fa-truck"],
    ["id" => "products", "label" => "Productos", "icon" => "fas fa-box"],
    ["id" => "financial", "label" => "Financiero", "icon" => "fas fa-dollar-sign"],
    ["id" => "sales", "label" => "Ventas", "icon" => "fas fa-shopping-cart"],
    ["id" => "analytics", "label" => "Análisis", "icon" => "fas fa-chart-bar"],
    ["id" => "reports", "label" => "Reportes", "icon" => "fas fa-file-alt"],
    ["id" => "configuration", "label" => "Configuración", "icon" => "fas fa-cog"]
];

// Obtener módulo actual con validación
$currentModule = isset($_GET["module"]) ? $_GET["module"] : "dashboard";

// Validar que el módulo existe
$validModules = array_column($modules, "id");
if (!in_array($currentModule, $validModules)) {
    $currentModule = "dashboard";
}

// Debug: Mostrar información del módulo
if (isset($_GET["debug"])) {
    echo "<div style=\"background: yellow; padding: 10px; margin: 10px; border: 1px solid orange;\">";
    echo "<strong>DEBUG:</strong> Módulo solicitado: " . htmlspecialchars($_GET["module"] ?? "NONE") . "<br>";
    echo "<strong>DEBUG:</strong> Módulo actual: " . htmlspecialchars($currentModule) . "<br>";
    echo "<strong>DEBUG:</strong> Módulos válidos: " . implode(", ", $validModules) . "<br>";
    echo "</div>";
}
?>

<div class="min-h-screen bg-gray-50">
    <!-- Sidebar -->
    <div class="fixed inset-y-0 left-0 z-50 w-64 bg-blue-900 transform transition-transform duration-300 ease-in-out" id="sidebar">
        <div class="flex items-center justify-between p-4 border-b border-blue-800">
            <h1 class="text-xl font-bold text-white">SoftConta</h1>
            <button class="lg:hidden text-white" onclick="toggleSidebar()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <nav class="p-4 space-y-2">
            <?php foreach ($modules as $module): ?>
                <a href="?module=<?= $module["id"] ?>" 
                   class="w-full flex items-center space-x-3 px-4 py-3 rounded-lg transition-colors <?= $module["id"] === $currentModule ? "bg-yellow-500 text-blue-900 font-semibold" : "text-white hover:bg-blue-800" ?>">
                    <i class="<?= $module["icon"] ?> w-5"></i>
                    <span><?= $module["label"] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- Main content -->
    <div class="lg:ml-64">
        <!-- Top bar -->
        <header class="bg-white shadow-sm border-b">
            <div class="flex items-center justify-between px-4 py-4">
                <div class="flex items-center space-x-4">
                    <button class="lg:hidden text-gray-500 hover:text-gray-700" onclick="toggleSidebar()">
                        <i class="fas fa-bars text-2xl"></i>
                    </button>
                    <h2 class="text-xl font-semibold text-gray-800 capitalize">
                        <?= $modules[array_search($currentModule, array_column($modules, "id"))]["label"] ?? "Dashboard" ?>
                    </h2>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="text-sm text-gray-500">
                        SoftConta - Sistema de Gestión Administrativa
                    </div>
                    <!-- Debug button -->
                    <a href="?module=<?= $currentModule ?>&debug=1" class="text-xs text-blue-600 hover:text-blue-800">🔍 Debug</a>
                </div>
            </div>
        </header>

        <!-- Page content -->
        <main class="p-6">
            <?php 
            // Sistema de inclusión mejorado
            $moduleFile = "modules/{$currentModule}.php";
            
            if (file_exists($moduleFile)) {
                // Verificar que el archivo tiene contenido
                $fileContent = file_get_contents($moduleFile);
                if (strlen($fileContent) > 50) {
                    try {
                        // Incluir funciones si no están disponibles
                        if (!function_exists("getDashboardStats")) {
                            if (file_exists("includes/functions.php")) {
                                include "includes/functions.php";
                            }
                        }
                        
                        // Incluir el módulo
                        include $moduleFile;
                    } catch (Exception $e) {
                        echo "<div class=\"p-8 text-center text-red-500\">";
                        echo "<h3>❌ Error al cargar el módulo</h3>";
                        echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
                        echo "<p>Archivo: " . htmlspecialchars($moduleFile) . "</p>";
                        echo "</div>";
                    }
                } else {
                    echo "<div class=\"p-8 text-center text-orange-500\">";
                    echo "<h3>⚠️ Módulo vacío</h3>";
                    echo "<p>El archivo del módulo existe pero está vacío o es muy pequeño.</p>";
                    echo "<p>Archivo: " . htmlspecialchars($moduleFile) . "</p>";
                    echo "<p>Tamaño: " . strlen($fileContent) . " caracteres</p>";
                    echo "</div>";
                }
            } else {
                echo "<div class=\"p-8 text-center text-red-500\">";
                echo "<h3>❌ Módulo no encontrado</h3>";
                echo "<p>El archivo del módulo no existe.</p>";
                echo "<p>Archivo buscado: " . htmlspecialchars($moduleFile) . "</p>";
                echo "<p>Módulo solicitado: " . htmlspecialchars($currentModule) . "</p>";
                echo "</div>";
            }
            ?>
        </main>
    </div>
</div>

<!-- Mobile sidebar overlay -->
<div class="fixed inset-0 z-40 bg-black bg-opacity-50 lg:hidden hidden" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("sidebarOverlay");
    
    if (sidebar.classList.contains("-translate-x-full")) {
        sidebar.classList.remove("-translate-x-full");
        overlay.classList.remove("hidden");
    } else {
        sidebar.classList.add("-translate-x-full");
        overlay.classList.add("hidden");
    }
}

// Cerrar sidebar en pantallas grandes
function handleResize() {
    if (window.innerWidth >= 1024) {
        document.getElementById("sidebar").classList.remove("-translate-x-full");
        document.getElementById("sidebarOverlay").classList.add("hidden");
    }
}

window.addEventListener("resize", handleResize);
</script>';

if (file_put_contents('includes/layout.php', $layout_content)) {
    echo "<p class='success'>✅ includes/layout.php corregido con sistema de routing mejorado</p>";
} else {
    echo "<p class='error'>❌ Error al corregir includes/layout.php</p>";
}

// 2. Crear archivo .htaccess para hosting compartido
echo "<h2>📝 Creando .htaccess para Hosting Compartido</h2>";

$htaccess_content = '# SoftConta - Configuración para hosting compartido
RewriteEngine On

# Redirigir www a no-www (opcional)
# RewriteCond %{HTTP_HOST} ^www\.(.*)$ [NC]
# RewriteRule ^(.*)$ https://%1/$1 [R=301,L]

# Permitir acceso a archivos PHP
<Files "*.php">
    Require all granted
</Files>

# Proteger archivos sensibles
<Files "*.sql">
    Require all denied
</Files>

<Files "*.log">
    Require all denied
</Files>

# Configuración de caché para archivos estáticos
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
    ExpiresByType image/png "access plus 1 month"
    ExpiresByType image/jpg "access plus 1 month"
    ExpiresByType image/jpeg "access plus 1 month"
</IfModule>

# Compresión GZIP
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>';

if (file_put_contents('.htaccess', $htaccess_content)) {
    echo "<p class='success'>✅ .htaccess creado para hosting compartido</p>";
} else {
    echo "<p class='error'>❌ Error al crear .htaccess</p>";
}

// 3. Crear archivo de configuración del subdominio
echo "<h2>🌐 Configuración para Subdominio</h2>";

$subdomain_config = '<?php
// config/subdomain_config.php - Configuración específica para subdominio
// softconta.herrajesbogota.com

// Configuración de rutas para subdominio
define("BASE_URL", "https://softconta.herrajesbogota.com");
define("BASE_PATH", __DIR__ . "/..");

// Configuración de sesiones para subdominio
ini_set("session.cookie_domain", ".herrajesbogota.com");
ini_set("session.cookie_path", "/");

// Configuración de timezone
date_default_timezone_set("America/Bogota");

// Configuración de errores para producción
if ($_SERVER["HTTP_HOST"] === "softconta.herrajesbogota.com") {
    error_reporting(E_ALL);
    ini_set("display_errors", 0);
    ini_set("log_errors", 1);
    ini_set("error_log", BASE_PATH . "/logs/error.log");
} else {
    // Desarrollo local
    error_reporting(E_ALL);
    ini_set("display_errors", 1);
}

// Función para obtener URL completa
function getFullUrl($path = "") {
    return BASE_URL . "/" . ltrim($path, "/");
}

// Función para obtener ruta del sistema de archivos
function getSystemPath($path = "") {
    return BASE_PATH . "/" . ltrim($path, "/");
}

// Función para verificar si estamos en el subdominio correcto
function isCorrectSubdomain() {
    return $_SERVER["HTTP_HOST"] === "softconta.herrajesbogota.com";
}

// Función para debug en subdominio
function debugSubdomain() {
    if (isset($_GET["debug"]) && isCorrectSubdomain()) {
        echo "<div style=\"background: #f0f8ff; border: 1px solid #0066cc; padding: 10px; margin: 10px; border-radius: 5px;\">";
        echo "<h4>🔍 Debug Subdominio</h4>";
        echo "<p><strong>Host:</strong> " . $_SERVER["HTTP_HOST"] . "</p>";
        echo "<p><strong>Base URL:</strong> " . BASE_URL . "</p>";
        echo "<p><strong>Base Path:</strong> " . BASE_PATH . "</p>";
        echo "<p><strong>Subdominio Correcto:</strong> " . (isCorrectSubdomain() ? "✅ Sí" : "❌ No") . "</p>";
        echo "</div>";
    }
}
?>';

if (file_put_contents('config/subdomain_config.php', $subdomain_config)) {
    echo "<p class='success'>✅ config/subdomain_config.php creado</p>";
} else {
    echo "<p class='error'>❌ Error al crear config/subdomain_config.php</p>";
}

// 4. Crear directorio de logs
if (!is_dir('logs')) {
    if (mkdir('logs', 0755, true)) {
        echo "<p class='success'>✅ Directorio logs/ creado</p>";
    } else {
        echo "<p class='error'>❌ Error al crear directorio logs/</p>";
    }
}

// 5. Crear archivo de test del subdominio
echo "<h2>🧪 Creando Test del Subdominio</h2>";

$subdomain_test = '<?php
// test_subdomain.php - Test específico para subdominio
error_reporting(E_ALL);
ini_set("display_errors", 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Test Subdominio - SoftConta</title>";
echo "<meta charset=\"UTF-8\">";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".warning { color: orange; font-weight: bold; }";
echo ".btn { display: inline-block; padding: 10px 20px; margin: 10px; background: #007cba; color: white; text-decoration: none; border-radius: 5px; }";
echo "</style>";
echo "</head><body>";

echo "<h1>🌐 Test Subdominio - SoftConta</h1>";

// Incluir configuración del subdominio
if (file_exists("config/subdomain_config.php")) {
    include "config/subdomain_config.php";
    echo "<p class=\"success\">✅ config/subdomain_config.php incluido</p>";
    
    // Mostrar información del subdominio
    echo "<h2>📋 Información del Subdominio</h2>";
    echo "<p><strong>Host:</strong> " . $_SERVER["HTTP_HOST"] . "</p>";
    echo "<p><strong>Base URL:</strong> " . (defined("BASE_URL") ? BASE_URL : "NO DEFINIDA") . "</p>";
    echo "<p><strong>Base Path:</strong> " . (defined("BASE_PATH") ? BASE_PATH : "NO DEFINIDA") . "</p>";
    echo "<p><strong>Subdominio Correcto:</strong> " . (isCorrectSubdomain() ? "✅ Sí" : "❌ No") . "</p>";
    
    // Mostrar debug si está habilitado
    debugSubdomain();
} else {
    echo "<p class=\"error\">❌ config/subdomain_config.php NO existe</p>";
}

// Test de navegación
echo "<h2>🧭 Test de Navegación</h2>";
echo "<p>Prueba estos enlaces para verificar que funcionen en el subdominio:</p>";
echo "<a href=\"?module=dashboard\" class=\"btn\">🏠 Dashboard</a>";
echo "<a href=\"?module=clients\" class=\"btn\">👥 Clientes</a>";
echo "<a href=\"?module=products\" class=\"btn\">📦 Productos</a>";

// Test de funciones
echo "<h2>🔧 Test de Funciones</h2>";
if (file_exists("includes/functions.php")) {
    include "includes/functions.php";
    echo "<p class=\"success\">✅ includes/functions.php incluido</p>";
    
    if (function_exists("getDashboardStats")) {
        echo "<p class=\"success\">✅ Función getDashboardStats() disponible</p>";
    } else {
        echo "<p class=\"error\">❌ Función getDashboardStats() NO disponible</p>";
    }
} else {
    echo "<p class=\"error\">❌ includes/functions.php NO existe</p>";
}

echo "<h2>🎯 Resumen del Test</h2>";
echo "<p>Si todo está correcto, la navegación debería funcionar perfectamente en el subdominio.</p>";

echo "<h3>🔧 Acciones:</h3>";
echo "<a href=\"index.php\" class=\"btn\">🏠 Ir al Sistema Principal</a>";
echo "<a href=\"test_navigation.php\" class=\"btn\">🧭 Test de Navegación</a>";

echo "</body></html>";
?>';

if (file_put_contents('test_subdomain.php', $subdomain_test)) {
    echo "<p class='success'>✅ test_subdomain.php creado</p>";
} else {
    echo "<p class='error'>❌ Error al crear test_subdomain.php</p>";
}

echo "<h2>🎯 Fix de Routing Completado</h2>";
echo "<p class='success'>✅ Se han aplicado las siguientes correcciones:</p>";
echo "<ol>";
echo "<li>Sistema de routing mejorado en includes/layout.php</li>";
echo "<li>Archivo .htaccess para hosting compartido</li>";
echo "<li>Configuración específica para subdominio</li>";
echo "<li>Directorio de logs</li>";
echo "<li>Test específico del subdominio</li>";
echo "</ol>";

echo "<h3>📋 Próximos Pasos:</h3>";
echo "<ol>";
echo "<li>Prueba <code>test_subdomain.php</code> para verificar la configuración</li>";
echo "<li>Prueba <code>test_navigation.php</code> para verificar la navegación</li>";
echo "<li>Accede al sistema principal y navega entre módulos</li>";
echo "</ol>";

echo "<h3>🔧 Acciones:</h3>";
echo "<a href='test_subdomain.php' class='btn'>🌐 Test Subdominio</a>";
echo "<a href='test_navigation.php' class='btn'>🧭 Test Navegación</a>";
echo "<a href='index.php' class='btn'>🏠 Ir al Sistema</a>";

echo "</body></html>";
?>
