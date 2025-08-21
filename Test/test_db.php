<?php
// test_db.php - Archivo de prueba de conexión
echo "<h2>�� Prueba de Conexión a Base de Datos</h2>";

// Incluir configuración
require_once 'config/database.php';

echo "<h3>✅ Configuración:</h3>";
echo "<p><strong>Host:</strong> " . DB_HOST . "</p>";
echo "<p><strong>Base de datos:</strong> " . DB_NAME . "</p>";
echo "<p><strong>Usuario:</strong> " . DB_USER . "</p>";
echo "<p><strong>Contraseña:</strong> " . (DB_PASS ? '***Configurada***' : '❌ No configurada') . "</p>";

try {
    // Probar conexión
    $test_query = $pdo->query("SELECT 1 as test");
    $result = $test_query->fetch();
    
    echo "<h3>🎉 Conexión Exitosa!</h3>";
    echo "<p>La base de datos responde correctamente.</p>";
    
    // Probar tabla de configuración
    try {
        $config_query = $pdo->query("SELECT COUNT(*) as total FROM system_config");
        $config_count = $config_query->fetch();
        echo "<p><strong>Tabla de configuración:</strong> " . $config_count['total'] . " registros</p>";
    } catch (Exception $e) {
        echo "<p><strong>⚠️ Tabla de configuración:</strong> No existe o hay error</p>";
        echo "<p>Error: " . $e->getMessage() . "</p>";
    }
    
} catch (PDOException $e) {
    echo "<h3>❌ Error de Conexión:</h3>";
    echo "<p><strong>Mensaje:</strong> " . $e->getMessage() . "</p>";
    
    // Sugerencias
    echo "<h3>💡 Sugerencias:</h3>";
    echo "<ul>";
    echo "<li>Verifica que la base de datos existe en cPanel</li>";
    echo "<li>Verifica que el usuario tiene permisos</li>";
    echo "<li>Prueba con '127.0.0.1' en lugar de 'localhost'</li>";
    echo "<li>Verifica que el nombre de la BD incluye el prefijo del subdominio</li>";
    echo "</ul>";
}

echo "<hr>";
echo "<p><strong>Información del servidor:</strong></p>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Servidor: " . $_SERVER['SERVER_NAME'] . "</p>";
echo "<p>Documento raíz: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
?>