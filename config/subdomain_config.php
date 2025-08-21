<?php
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
?>