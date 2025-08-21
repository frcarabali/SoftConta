<?php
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
?>