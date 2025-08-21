<?php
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

// Obtener tema del sistema
$theme_mode = getSystemConfig('theme_mode') ?: 'light';

// Obtener módulo actual con validación
$currentModule = isset($_GET["module"]) ? $_GET["module"] : "dashboard";

// Validar que el módulo existe
$validModules = array_column($modules, "id");
if (!in_array($currentModule, $validModules)) {
    $currentModule = "dashboard";
}

// Obtener fecha y hora actual
$currentDateTime = date('d/m/Y H:i');
?>

<div class="min-h-screen <?= $theme_mode === 'dark' ? 'bg-gray-900' : 'bg-gray-50' ?> transition-colors duration-300" id="main-container">
    <!-- Sidebar -->
    <div class="fixed inset-y-0 left-0 z-50 w-64 <?= $theme_mode === 'dark' ? 'bg-gray-800' : 'bg-blue-900' ?> transform transition-transform duration-300 ease-in-out transition-colors duration-300" id="sidebar">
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
        <!-- Top bar mejorado -->
        <header class="<?= $theme_mode === 'dark' ? 'bg-gradient-to-r from-gray-800 to-gray-900 shadow-lg border-b border-gray-700' : 'bg-gradient-to-r from-white to-gray-50 shadow-lg border-b border-gray-200' ?> transition-colors duration-300">
            <div class="flex items-center justify-between px-6 py-4">
                <div class="flex items-center space-x-6">
                    <button class="lg:hidden text-gray-600 hover:text-gray-800 transition-colors" onclick="toggleSidebar()">
                        <i class="fas fa-bars text-2xl"></i>
                    </button>
                    <div class="flex items-center space-x-3">
                        <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                        <h2 class="text-2xl font-bold <?= $theme_mode === 'dark' ? 'text-white' : 'text-gray-800' ?> capitalize transition-colors duration-300">
                            <?= $modules[array_search($currentModule, array_column($modules, "id"))]["label"] ?? "Dashboard" ?>
                        </h2>
                    </div>
                </div>
                
                <div class="flex items-center space-x-6">
                    <!-- Fecha y Hora -->
                    <div class="hidden md:flex items-center space-x-3 <?= $theme_mode === 'dark' ? 'bg-gray-700 border-gray-600' : 'bg-white border-gray-200' ?> px-4 py-2 rounded-lg shadow-sm border transition-colors duration-300">
                        <i class="fas fa-calendar-alt text-blue-500"></i>
                        <div class="text-center">
                            <div class="text-sm font-semibold <?= $theme_mode === 'dark' ? 'text-white' : 'text-gray-800' ?> transition-colors duration-300" id="currentDate">
                                <?= date('d/m/Y') ?>
                            </div>
                            <div class="text-xs <?= $theme_mode === 'dark' ? 'text-gray-300' : 'text-gray-500' ?> transition-colors duration-300" id="currentTime">
                                <?= date('H:i') ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Información del Sistema -->
                    <div class="hidden lg:flex items-center space-x-2 text-sm <?= $theme_mode === 'dark' ? 'text-gray-300' : 'text-gray-600' ?> transition-colors duration-300">
                        <i class="fas fa-shield-alt text-green-500"></i>
                        <span>Sistema Operativo</span>
                    </div>
                    
                    <!-- Usuario y Configuración -->
                    <div class="flex items-center space-x-3">
                        <div class="hidden md:block text-right">
                            <div class="text-sm font-medium <?= $theme_mode === 'dark' ? 'text-white' : 'text-gray-800' ?> transition-colors duration-300">Administrador</div>
                            <div class="text-xs <?= $theme_mode === 'dark' ? 'text-gray-300' : 'text-gray-500' ?> transition-colors duration-300">Usuario del Sistema</div>
                        </div>
                        <a href="?module=configuration" 
                           class="flex items-center justify-center w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 text-white rounded-full hover:from-blue-600 hover:to-purple-700 transition-all duration-300 transform hover:scale-110 shadow-lg"
                           title="Ir a Configuración">
                            <i class="fas fa-user text-lg"></i>
                        </a>
                    </div>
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

// Actualizar hora en tiempo real
function updateTime() {
    const now = new Date();
    const dateElement = document.getElementById('currentDate');
    const timeElement = document.getElementById('currentTime');
    
    if (dateElement && timeElement) {
        const day = String(now.getDate()).padStart(2, '0');
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const year = now.getFullYear();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        
        dateElement.textContent = `${day}/${month}/${year}`;
        timeElement.textContent = `${hours}:${minutes}`;
    }
}

// Actualizar cada minuto
setInterval(updateTime, 60000);

// Inicializar
document.addEventListener('DOMContentLoaded', function() {
    updateTime();
});

window.addEventListener("resize", handleResize);

// Función para cambiar el tema
function changeTheme(theme) {
    const mainContainer = document.getElementById('main-container');
    const sidebar = document.getElementById('sidebar');
    
    if (theme === 'dark') {
        mainContainer.classList.remove('bg-gray-50');
        mainContainer.classList.add('bg-gray-900');
        sidebar.classList.remove('bg-blue-900');
        sidebar.classList.add('bg-gray-800');
    } else {
        mainContainer.classList.remove('bg-gray-900');
        mainContainer.classList.add('bg-gray-50');
        sidebar.classList.remove('bg-gray-800');
        sidebar.classList.add('bg-blue-900');
    }
    
    // Guardar preferencia en localStorage
    localStorage.setItem('theme_mode', theme);
}

// Función para actualizar el tema desde el formulario
function updateTheme(theme) {
    changeTheme(theme);
    
    // Enviar formulario
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="update_theme">
        <input type="hidden" name="theme" value="${theme}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// Aplicar tema al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('theme_mode');
    if (savedTheme) {
        changeTheme(savedTheme);
    }
});
</script>