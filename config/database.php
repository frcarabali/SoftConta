<?php
// ARCHIVO DE CONFIGURACIÓN DE EJEMPLO
// Copia este archivo como 'config/database.php' y actualiza las credenciales

// Configuración de la base de datos MariaDB
define('DB_HOST', 'softconta.herrajesbogota.com');           // Normalmente es 'localhost' en hosting compartido
define('DB_NAME', 'herrajes_erp');        // Nombre de tu base de datos
define('DB_USER', 'herrajes_master');      // Usuario de la base de datos
define('DB_PASS', 'Herrajes2025**');     // Contraseña de la base de datos

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Función para ejecutar consultas de manera segura
function executeQuery($sql, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Error en consulta: " . $e->getMessage());
        return false;
    }
}

// Función para obtener un solo registro
function getSingle($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt ? $stmt->fetch() : false;
}

// Función para obtener múltiples registros
function getAll($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt ? $stmt->fetchAll() : [];
}

// Función para insertar datos
function insert($table, $data) {
    global $pdo;
    $columns = implode(', ', array_keys($data));
    $placeholders = ':' . implode(', :', array_keys($data));
    
    $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
    $stmt = executeQuery($sql, $data);
    
    return $stmt ? $pdo->lastInsertId() : false;
}

// Función para actualizar datos
function update($table, $data, $where, $whereParams = []) {
    $setClause = [];
    foreach (array_keys($data) as $column) {
        $setClause[] = "$column = :$column";
    }
    
    $sql = "UPDATE $table SET " . implode(', ', $setClause) . " WHERE $where";
    $params = array_merge($data, $whereParams);
    
    $stmt = executeQuery($sql, $params);
    return $stmt ? $stmt->rowCount() : false;
}

// Función para eliminar datos
function delete($table, $where, $params = []) {
    $sql = "DELETE FROM $table WHERE $where";
    $stmt = executeQuery($sql, $params);
    return $stmt ? $stmt->rowCount() : false;
}
?>
