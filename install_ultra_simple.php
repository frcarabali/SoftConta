<?php
// install_ultra_simple.php - Instalador ultra-simple para producción
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Instalador SoftConta</title>";
echo "<meta charset='UTF-8'>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".btn { display: inline-block; padding: 10px 20px; margin: 10px; background: #007cba; color: white; text-decoration: none; border-radius: 5px; }";
echo "</style>";
echo "</head><body>";

echo "<h1>🚀 Instalador Ultra-Simple - SoftConta</h1>";
echo "<p><strong>PHP Version:</strong> " . PHP_VERSION . "</p>";

// Verificar si ya está instalado
if (file_exists('includes/functions.php') && file_exists('includes/layout.php')) {
    echo "<h2 class='success'>✅ Sistema ya instalado</h2>";
    echo "<p>El sistema parece estar ya instalado.</p>";
    echo "<a href='index.php' class='btn'>🏠 Ir al Sistema</a>";
    echo "</body></html>";
    exit;
}

echo "<h2>📋 Verificando Requisitos</h2>";

// 1. Verificar PHP
if (version_compare(PHP_VERSION, '7.4.0') >= 0) {
    echo "<p class='success'>✅ PHP: " . PHP_VERSION . " (Compatible)</p>";
} else {
    echo "<p class='error'>❌ PHP: " . PHP_VERSION . " (Requiere 7.4+)</p>";
    echo "</body></html>";
    exit;
}

// 2. Verificar extensiones
$required_extensions = ['pdo', 'pdo_mysql', 'json'];
$extensions_ok = true;
foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p class='success'>✅ Extensión $ext: Disponible</p>";
    } else {
        echo "<p class='error'>❌ Extensión $ext: NO disponible</p>";
        $extensions_ok = false;
    }
}

if (!$extensions_ok) {
    echo "<p class='error'>❌ Extensiones requeridas no disponibles</p>";
    echo "</body></html>";
    exit;
}

// 3. Crear directorios
echo "<h2>📁 Creando Directorios</h2>";

$directories = ['config', 'includes', 'modules', 'database', 'backups'];
foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "<p class='success'>✅ Directorio $dir/ creado</p>";
        } else {
            echo "<p class='error'>❌ Error al crear directorio $dir/</p>";
        }
    } else {
        echo "<p class='success'>✅ Directorio $dir/ ya existe</p>";
    }
}

// 4. Crear archivos básicos
echo "<h2>📄 Creando Archivos del Sistema</h2>";

// Crear includes/functions.php
$functions_content = '<?php
// Funciones auxiliares para la aplicación

function formatCurrency($amount) {
    return "$" . number_format($amount, 2, ".", ",");
}

function formatDate($date) {
    return date("d/m/Y", strtotime($date));
}

function formatDateTime($datetime) {
    return date("d/m/Y H:i", strtotime($datetime));
}

function getDashboardStats() {
    global $pdo;
    
    $stats = [];
    
    try {
        // Total de clientes
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM clients");
        $stats["total_clients"] = $stmt->fetch()["total"];
        
        // Total de productos
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
        $stats["total_products"] = $stmt->fetch()["total"];
        
        // Ventas del mes actual
        $stmt = $pdo->query("SELECT COALESCE(SUM(total), 0) as total FROM sales WHERE MONTH(date) = MONTH(CURRENT_DATE()) AND YEAR(date) = YEAR(CURRENT_DATE())");
        $stats["monthly_sales"] = $stmt->fetch()["total"];
        
        // Pedidos pendientes
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM sales WHERE status = \"pending\"");
        $stats["pending_orders"] = $stmt->fetch()["total"];
        
        // Productos con stock bajo
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock <= min_stock");
        $stats["low_stock_products"] = $stmt->fetch()["total"];
    } catch (Exception $e) {
        // Si hay error, establecer valores por defecto
        $stats["total_clients"] = 0;
        $stats["total_products"] = 0;
        $stats["monthly_sales"] = 0;
        $stats["pending_orders"] = 0;
        $stats["low_stock_products"] = 0;
    }
    
    return $stats;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, "UTF-8");
}

function generateSKU($prefix = "PROD") {
    return $prefix . "-" . strtoupper(substr(md5(uniqid()), 0, 8));
}

function getSuppliers() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getProductCategories() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category != \"\" ORDER BY category");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        return [];
    }
}

function getClients() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM clients ORDER BY name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getProducts() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT p.*, s.name as supplier_name FROM products p LEFT JOIN suppliers s ON p.supplier_id = s.id ORDER BY p.name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getSystemConfig($key = null) {
    global $pdo;
    
    try {
        if ($key) {
            $sql = "SELECT config_value FROM system_config WHERE config_key = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$key]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result["config_value"] : null;
        }
        
        $sql = "SELECT config_key, config_value FROM system_config ORDER BY config_key";
        $stmt = $pdo->query($sql);
        $configs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $result = [];
        foreach ($configs as $config) {
            $result[$config["config_key"]] = $config["config_value"];
        }
        
        return $result;
    } catch (Exception $e) {
        return [];
    }
}

function updateSystemConfig($key, $value) {
    global $pdo;
    
    try {
        $sql = "UPDATE system_config SET config_value = ? WHERE config_key = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$value, $key]);
    } catch (Exception $e) {
        return false;
    }
}
?>';

if (file_put_contents('includes/functions.php', $functions_content)) {
    echo "<p class='success'>✅ includes/functions.php creado</p>";
} else {
    echo "<p class='error'>❌ Error al crear includes/functions.php</p>";
}

// Crear includes/layout.php
$layout_content = '<?php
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
                </div>
            </div>
        </header>

        <!-- Page content -->
        <main class="p-6">
            <?php 
            $moduleFile = "modules/{$currentModule}.php";
            if (file_exists($moduleFile)) {
                include $moduleFile;
            } else {
                echo "<div class=\"p-8 text-center text-gray-500\">Módulo en desarrollo</div>";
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
    echo "<p class='success'>✅ includes/layout.php creado</p>";
} else {
    echo "<p class='error'>❌ Error al crear includes/layout.php</p>";
}

// Crear módulos básicos
echo "<h2>🧩 Creando Módulos Básicos</h2>";

// Dashboard
$dashboard_content = '<?php
// Dashboard principal
$stats = getDashboardStats();
?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Clientes -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                <i class="fas fa-users text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Total Clientes</p>
                <p class="text-2xl font-semibold text-gray-900"><?= $stats["total_clients"] ?></p>
            </div>
        </div>
    </div>

    <!-- Total Productos -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-green-100 text-green-600">
                <i class="fas fa-box text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Total Productos</p>
                <p class="text-2xl font-semibold text-gray-900"><?= $stats["total_products"] ?></p>
            </div>
        </div>
    </div>

    <!-- Ventas del Mes -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                <i class="fas fa-dollar-sign text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Ventas del Mes</p>
                <p class="text-2xl font-semibold text-gray-900"><?= formatCurrency($stats["monthly_sales"]) ?></p>
            </div>
        </div>
    </div>

    <!-- Pedidos Pendientes -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-red-100 text-red-600">
                <i class="fas fa-clock text-2xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm font-medium text-gray-600">Pedidos Pendientes</p>
                <p class="text-2xl font-semibold text-gray-900"><?= $stats["pending_orders"] ?></p>
            </div>
        </div>
    </div>
</div>

<div class="bg-white rounded-lg shadow p-6">
    <h3 class="text-lg font-semibold text-gray-900 mb-4">Bienvenido a SoftConta</h3>
    <p class="text-gray-600">Sistema de Gestión Administrativa completo y funcional.</p>
</div>';

if (file_put_contents('modules/dashboard.php', $dashboard_content)) {
    echo "<p class='success'>✅ modules/dashboard.php creado</p>";
} else {
    echo "<p class='error'>❌ Error al crear modules/dashboard.php</p>";
}

// Clientes
$clients_content = '<?php
// Gestión de clientes
$clients = getClients();
?>

<div class="bg-white rounded-lg shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">Gestión de Clientes</h3>
    </div>
    <div class="p-6">
        <div class="mb-4">
            <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Nuevo Cliente
            </button>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Teléfono</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($clients)): ?>
                        <tr>
                            <td colspan="4" class="px-6 py-4 text-center text-gray-500">No hay clientes registrados</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clients as $client): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($client["name"]) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($client["email"]) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($client["phone"] ?? "") ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button class="text-indigo-600 hover:text-indigo-900 mr-3">Editar</button>
                                    <button class="text-red-600 hover:text-red-900">Eliminar</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>';

if (file_put_contents('modules/clients.php', $clients_content)) {
    echo "<p class='success'>✅ modules/clients.php creado</p>";
} else {
    echo "<p class='error'>❌ Error al crear modules/clients.php</p>";
}

// Productos
$products_content = '<?php
// Gestión de productos
$products = getProducts();
?>

<div class="bg-white rounded-lg shadow">
    <div class="px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">Gestión de Productos</h3>
    </div>
    <div class="p-6">
        <div class="mb-4">
            <button class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                <i class="fas fa-plus mr-2"></i>Nuevo Producto
            </button>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">SKU</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Precio</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-500">No hay productos registrados</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($product["name"]) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($product["sku"]) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $product["stock"] ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= formatCurrency($product["price"]) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button class="text-indigo-600 hover:text-indigo-900 mr-3">Editar</button>
                                    <button class="text-red-600 hover:text-red-900">Eliminar</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>';

if (file_put_contents('modules/products.php', $products_content)) {
    echo "<p class='success'>✅ modules/products.php creado</p>";
} else {
    echo "<p class='error'>❌ Error al crear modules/products.php</p>";
}

// Crear archivo de protección para backups
if (!file_exists('backups/.htaccess')) {
    $htaccess_content = '# Proteger directorio de backups
Order Deny,Allow
Deny from all';

    if (file_put_contents('backups/.htaccess', $htaccess_content)) {
        echo "<p class='success'>✅ backups/.htaccess creado</p>";
    } else {
        echo "<p class='error'>❌ Error al crear backups/.htaccess</p>";
    }
}

echo "<h2 class='success'>🎯 Instalación Completa Finalizada</h2>";
echo "<p class='success'>✅ El sistema básico ha sido instalado con módulos funcionales.</p>";

echo "<h3>📋 Próximos Pasos:</h3>";
echo "<ol>";
echo "<li>Subir el archivo <code>database/schema.sql</code></li>";
echo "<li>Ejecutar el esquema de base de datos en phpMyAdmin</li>";
echo "<li>Probar el sistema navegando entre módulos</li>";
echo "</ol>";

echo "<h3>🔍 Verificar Instalación:</h3>";
echo "<a href='index.php' class='btn'>🏠 Ir al Sistema</a>";

echo "</body></html>";
?>
