<?php
// Funciones auxiliares para la aplicación

/**
 * Función para formatear moneda
 */
function formatCurrency($amount) {
    $symbol = getSystemConfig('currency_symbol') ?: '$';
    return $symbol . number_format($amount, 2, '.', ',');
}

/**
 * Función para formatear fecha
 */
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}

/**
 * Función para formatear fecha y hora
 */
function formatDateTime($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

/**
 * Función para obtener estadísticas del dashboard
 */
function getDashboardStats() {
    global $pdo;
    
    $stats = [];
    
    // Total de clientes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clients");
    $stats['total_clients'] = $stmt->fetch()['total'];
    
    // Total de productos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
    $stats['total_products'] = $stmt->fetch()['total'];
    
    // Ventas del mes actual
    $stmt = $pdo->query("SELECT COALESCE(SUM(total), 0) as total FROM sales WHERE MONTH(date) = MONTH(CURRENT_DATE()) AND YEAR(date) = YEAR(CURRENT_DATE())");
    $stats['monthly_sales'] = $stmt->fetch()['total'];
    
    // Pedidos pendientes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM sales WHERE status = 'pending'");
    $stats['pending_orders'] = $stmt->fetch()['total'];
    
    // Productos con stock bajo
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock <= min_stock");
    $stats['low_stock_products'] = $stmt->fetch()['total'];
    
    return $stats;
}

/**
 * Función para obtener datos de ventas para gráficos
 */
function getSalesChartData() {
    global $pdo;
    
    $sql = "SELECT 
                MONTHNAME(date) as month,
                SUM(total) as sales,
                COUNT(*) as orders
            FROM sales 
            WHERE YEAR(date) = YEAR(CURRENT_DATE())
            GROUP BY MONTH(date)
            ORDER BY MONTH(date)";
    
    return getAll($sql);
}

/**
 * Función para obtener estado del inventario
 */
function getInventoryStatus() {
    global $pdo;
    
    $sql = "SELECT 
                CASE 
                    WHEN stock > min_stock THEN 'En Stock'
                    WHEN stock > 0 THEN 'Stock Bajo'
                    ELSE 'Sin Stock'
                END as status,
                COUNT(*) as count
            FROM products 
            GROUP BY 
                CASE 
                    WHEN stock > min_stock THEN 'En Stock'
                    WHEN stock > 0 THEN 'Stock Bajo'
                    ELSE 'Sin Stock'
                END";
    
    return getAll($sql);
}

/**
 * Función para registrar log de auditoría
 */
function logAudit($action, $tableName, $recordId, $oldValues = null, $newValues = null) {
    $data = [
        'action' => $action,
        'table_name' => $tableName,
        'record_id' => $recordId,
        'old_values' => $oldValues ? json_encode($oldValues) : null,
        'new_values' => $newValues ? json_encode($newValues) : null
    ];
    
    return insert('audit_logs', $data);
}

/**
 * Función para validar email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Función para sanitizar entrada
 */
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Función para generar SKU único
 */
function generateSKU($prefix = 'PROD') {
    global $pdo;
    
    do {
        $sku = $prefix . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE sku = ?");
        $stmt->execute([$sku]);
        $exists = $stmt->fetch()['count'] > 0;
    } while ($exists);
    
    return $sku;
}

/**
 * Función para obtener proveedores
 */
function getSuppliers() {
    return getAll("SELECT * FROM suppliers ORDER BY name");
}

/**
 * Función para obtener categorías de productos
 */
function getProductCategories() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category != '' ORDER BY category");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Función para obtener clientes
 */
function getClients() {
    return getAll("SELECT * FROM clients ORDER BY name");
}

/**
 * Función para obtener productos
 */
function getProducts() {
    return getAll("SELECT p.*, s.name as supplier_name FROM products p LEFT JOIN suppliers s ON p.supplier_id = s.id ORDER BY p.name");
}

/**
 * Función para obtener transacciones financieras
 */
function getTransactions($limit = 10) {
    return getAll("SELECT t.*, ba.name as account_name FROM transactions t LEFT JOIN bank_accounts ba ON t.account_id = ba.id ORDER BY t.date DESC LIMIT ?", [$limit]);
}

/**
 * Función para obtener tareas
 */
function getTasks($limit = 10) {
    return getAll("SELECT * FROM tasks ORDER BY due_date ASC LIMIT ?", [$limit]);
}

/**
 * Función para obtener ventas recientes
 */
function getRecentSales($limit = 5) {
    return getAll("SELECT s.*, c.name as client_name FROM sales s LEFT JOIN clients c ON s.client_id = c.id ORDER BY s.created_at DESC LIMIT ?", [$limit]);
}

/**
 * Función para obtener productos más vendidos
 */
function getTopProducts($limit = 5) {
    global $pdo;
    
    $sql = "SELECT 
                p.name, p.sku,
                COALESCE(SUM(si.quantity), 0) as total_quantity,
                COALESCE(SUM(si.total), 0) as total_revenue
            FROM products p
            LEFT JOIN sale_items si ON p.id = si.product_id
            LEFT JOIN sales s ON si.sale_id = s.id AND s.status = 'completed'
            GROUP BY p.id, p.name, p.sku
            ORDER BY total_revenue DESC
            LIMIT ?";
    
    return getAll($sql, [$limit]);
}

/**
 * Función para obtener mejores clientes
 */
function getTopClients($limit = 5) {
    global $pdo;
    
    $sql = "SELECT 
                c.name, c.email,
                COUNT(s.id) as purchase_count,
                COALESCE(SUM(s.total), 0) as total_spent
            FROM clients c
            LEFT JOIN sales s ON c.id = s.client_id AND s.status = 'completed'
            GROUP BY c.id, c.name, c.email
            ORDER BY total_spent DESC
            LIMIT ?";
    
    return getAll($sql, [$limit]);
}

/**
 * Función para obtener crecimiento mensual
 */
function getMonthlyGrowth() {
    global $pdo;
    
    $sql = "SELECT 
                MONTHNAME(s.date) as month,
                SUM(s.total) as sales,
                LAG(SUM(s.total)) OVER (ORDER BY MONTH(s.date)) as prev_month_sales
            FROM sales s
            WHERE YEAR(s.date) = YEAR(CURRENT_DATE()) AND s.status = 'completed'
            GROUP BY MONTH(s.date)
            ORDER BY MONTH(s.date)";
    
    $results = getAll($sql);
    
    foreach ($results as &$result) {
        if ($result['prev_month_sales'] && $result['prev_month_sales'] > 0) {
            $result['growth'] = (($result['sales'] - $result['prev_month_sales']) / $result['prev_month_sales']) * 100;
        } else {
            $result['growth'] = 0;
        }
    }
    
    return $results;
}

/**
 * Función para obtener rendimiento por categoría
 */
function getCategoryPerformance() {
    global $pdo;
    
    $sql = "SELECT 
                p.category,
                COUNT(p.id) as product_count,
                SUM(p.stock * p.cost) as total_value
            FROM products p
            GROUP BY p.category
            ORDER BY total_value DESC";
    
    return getAll($sql);
}

/**
 * Función para obtener alertas de stock
 */
function getStockAlerts() {
    global $pdo;
    
    $sql = "SELECT 
                name, sku, stock, min_stock
            FROM products 
            WHERE stock <= min_stock
            ORDER BY (min_stock - stock) DESC
            LIMIT 10";
    
    return getAll($sql);
}

/**
 * Función para generar reporte de ventas
 */
function generateSalesReport($date_from, $date_to, $status = '') {
    global $pdo;
    
    $where_conditions = ["s.date BETWEEN ? AND ?"];
    $params = [$date_from, $date_to];
    
    if ($status) {
        $where_conditions[] = "s.status = ?";
        $params[] = $status;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Obtener ventas
    $sales_sql = "SELECT s.*, c.name as client_name FROM sales s 
                   LEFT JOIN clients c ON s.client_id = c.id 
                   WHERE $where_clause ORDER BY s.date DESC";
    $sales = getAll($sales_sql, $params);
    
    // Calcular estadísticas
    $total_sales = count($sales);
    $total_revenue = array_sum(array_column($sales, 'total'));
    $average_sale = $total_sales > 0 ? $total_revenue / $total_sales : 0;
    
    // Contar productos vendidos
    $total_items = 0;
    if (!empty($sales)) {
        $sale_ids = array_column($sales, 'id');
        $placeholders = str_repeat('?,', count($sale_ids) - 1) . '?';
        $items_sql = "SELECT SUM(quantity) as total FROM sale_items WHERE sale_id IN ($placeholders)";
        $result = getSingle($items_sql, $sale_ids);
        $total_items = $result ? $result['total'] : 0;
    }
    
    return [
        'sales' => $sales,
        'total_sales' => $total_sales,
        'total_revenue' => $total_revenue,
        'average_sale' => $average_sale,
        'total_items' => $total_items
    ];
}

/**
 * Función para generar reporte de inventario
 */
function generateInventoryReport($category = '') {
    global $pdo;
    
    $where_conditions = ["1=1"];
    $params = [];
    
    if ($category) {
        $where_conditions[] = "category = ?";
        $params[] = $category;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Obtener productos
    $products_sql = "SELECT * FROM products WHERE $where_clause ORDER BY name";
    $products = getAll($products_sql, $params);
    
    // Calcular estadísticas
    $total_products = count($products);
    $total_value = array_sum(array_map(function($p) { return $p['stock'] * $p['price']; }, $products));
    $low_stock_count = count(array_filter($products, function($p) { return $p['stock'] <= $p['min_stock'] && $p['stock'] > 0; }));
    $out_of_stock_count = count(array_filter($products, function($p) { return $p['stock'] == 0; }));
    
    return [
        'products' => $products,
        'total_products' => $total_products,
        'total_value' => $total_value,
        'low_stock_count' => $low_stock_count,
        'out_of_stock_count' => $out_of_stock_count
    ];
}

/**
 * Función para generar reporte de clientes
 */
function generateClientsReport($date_from, $date_to) {
    global $pdo;
    
    // Obtener todos los clientes con estadísticas
    $clients_sql = "SELECT 
                        c.*,
                        COUNT(s.id) as purchase_count,
                        COALESCE(SUM(s.total), 0) as total_spent,
                        MAX(s.date) as last_purchase
                    FROM clients c
                    LEFT JOIN sales s ON c.id = s.client_id AND s.status = 'completed' 
                        AND s.date BETWEEN ? AND ?
                    GROUP BY c.id, c.name, c.email
                    ORDER BY total_spent DESC";
    
    $clients = getAll($clients_sql, [$date_from, $date_to]);
    
    // Calcular estadísticas
    $total_clients = count($clients);
    $active_clients = count(array_filter($clients, function($c) { return $c['purchase_count'] > 0; }));
    $total_revenue = array_sum(array_column($clients, 'total_spent'));
    $average_client_value = $active_clients > 0 ? $total_revenue / $active_clients : 0;
    
    return [
        'clients' => $clients,
        'total_clients' => $total_clients,
        'active_clients' => $active_clients,
        'total_revenue' => $total_revenue,
        'average_client_value' => $average_client_value
    ];
}

/**
 * Función para generar reporte financiero
 */
function generateFinancialReport($date_from, $date_to) {
    global $pdo;
    
    // Obtener transacciones
    $transactions_sql = "SELECT * FROM transactions WHERE date BETWEEN ? AND ? ORDER BY date DESC";
    $transactions = getAll($transactions_sql, [$date_from, $date_to]);
    
    // Calcular estadísticas
    $total_income = array_sum(array_map(function($t) { 
        return $t['type'] === 'income' ? $t['amount'] : 0; 
    }, $transactions));
    
    $total_expenses = array_sum(array_map(function($t) { 
        return $t['type'] === 'expense' ? $t['amount'] : 0; 
    }, $transactions));
    
    $net_profit = $total_income - $total_expenses;
    $profit_margin = $total_income > 0 ? ($net_profit / $total_income) * 100 : 0;
    
    return [
        'transactions' => $transactions,
        'total_income' => $total_income,
        'total_expenses' => $total_expenses,
        'net_profit' => $net_profit,
        'profit_margin' => $profit_margin
    ];
}

/**
 * Función para obtener configuración del sistema
 */
function getSystemConfig($key = null) {
    global $pdo;
    
    if ($key) {
        $sql = "SELECT config_value, config_type FROM system_config WHERE config_key = ?";
        $result = getSingle($sql, [$key]);
        if ($result) {
            return convertConfigValue($result['config_value'], $result['config_type']);
        }
        return null;
    }
    
    $sql = "SELECT config_key, config_value, config_type, description FROM system_config ORDER BY config_key";
    $configs = getAll($sql);
    
    $result = [];
    foreach ($configs as $config) {
        $result[$config['config_key']] = [
            'value' => convertConfigValue($config['config_value'], $config['config_type']),
            'type' => $config['config_type'],
            'description' => $config['description']
        ];
    }
    
    return $result;
}

/**
 * Función para actualizar configuración del sistema
 */
function updateSystemConfig($key, $value) {
    global $pdo;
    
    $sql = "UPDATE system_config SET config_value = ?, updated_at = CURRENT_TIMESTAMP WHERE config_key = ?";
    return executeQuery($sql, [$value, $key]);
}

/**
 * Función para convertir valores de configuración según su tipo
 */
function convertConfigValue($value, $type) {
    switch ($type) {
        case 'number':
            return is_numeric($value) ? (float)$value : 0;
        case 'boolean':
            return $value == '1' || $value == 'true';
        case 'json':
            return json_decode($value, true) ?: [];
        default:
            return $value;
    }
}

/**
 * Función para crear backup de la base de datos
 */
function createDatabaseBackup() {
    global $pdo;
    
    try {
        $backup_dir = 'backups/';
        if (!is_dir($backup_dir)) {
            mkdir($backup_dir, 0755, true);
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $backup_file = $backup_dir . 'backup_' . $timestamp . '.sql';
        
        // Obtener todas las tablas
        $tables = [];
        $stmt = $pdo->query("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }
        
        $backup_content = "-- Backup de SoftConta - " . date('Y-m-d H:i:s') . "\n";
        $backup_content .= "-- Generado automáticamente\n\n";
        
        foreach ($tables as $table) {
            // Estructura de la tabla
            $stmt = $pdo->query("SHOW CREATE TABLE `$table`");
            $create_table = $stmt->fetch(PDO::FETCH_NUM);
            $backup_content .= "\n" . $create_table[1] . ";\n\n";
            
            // Datos de la tabla
            $stmt = $pdo->query("SELECT * FROM `$table`");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($rows)) {
                $columns = array_keys($rows[0]);
                $backup_content .= "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES\n";
                
                $values = [];
                foreach ($rows as $row) {
                    $row_values = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $row_values[] = 'NULL';
                        } else {
                            $row_values[] = "'" . addslashes($value) . "'";
                        }
                    }
                    $values[] = "(" . implode(', ', $row_values) . ")";
                }
                
                $backup_content .= implode(",\n", $values) . ";\n";
            }
        }
        
        if (file_put_contents($backup_file, $backup_content)) {
            // Actualizar fecha del último backup
            updateSystemConfig('last_backup', date('Y-m-d H:i:s'));
            return $backup_file;
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Error creando backup: " . $e->getMessage());
        return false;
    }
}

/**
 * Función para enviar correo de prueba
 */
function testEmailConnection($host, $port, $username, $password, $encryption) {
    try {
        // Configurar PHPMailer si está disponible
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->SMTPSecure = $encryption;
            $mail->Port = $port;
            
            $mail->setFrom($username, 'SoftConta Test');
            $mail->addAddress($username);
            $mail->Subject = 'Prueba de Conexión - SoftConta';
            $mail->Body = 'Esta es una prueba de conexión de correo electrónico desde SoftConta.';
            
            return $mail->send();
        } else {
            // Fallback simple usando mail() de PHP
            $headers = "From: $username\r\n";
            $headers .= "Reply-To: $username\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            return mail($username, 'Prueba de Conexión - SoftConta', 
                       'Esta es una prueba de conexión de correo electrónico desde SoftConta.', $headers);
        }
    } catch (Exception $e) {
        error_log("Error probando conexión de correo: " . $e->getMessage());
        return false;
    }
}
?>
