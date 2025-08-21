<?php
/**
 * Exportador de Reportes a Excel
 * SoftConta 3.0
 */

// Incluir librerías necesarias
require_once 'includes/functions.php';

// Verificar que se haya enviado una solicitud POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?module=reports');
    exit;
}

// Obtener parámetros del reporte
$report_type = $_POST['type'] ?? 'sales';
$date_from = $_POST['date_from'] ?? date('Y-m-01');
$date_to = $_POST['date_to'] ?? date('Y-m-d');
$category = $_POST['category'] ?? '';
$status = $_POST['status'] ?? '';

// Validar tipo de reporte
$valid_types = ['sales', 'inventory', 'clients', 'financial', 'general'];
if (!in_array($report_type, $valid_types)) {
    $report_type = 'sales';
}

// Configurar headers para descarga de Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="reporte_' . $report_type . '_' . date('Y-m-d_H-i-s') . '.xls"');
header('Cache-Control: max-age=0');

// Obtener configuración de la empresa
$config = getSystemConfig();
$company_name = $config['company_name']['value'] ?? 'SoftConta';
$currency_symbol = $config['currency_symbol']['value'] ?? '$';

// Generar contenido del Excel
echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
echo '<head>';
echo '<meta charset="UTF-8">';
echo '<style>';
echo 'table { border-collapse: collapse; width: 100%; }';
echo 'th, td { border: 1px solid #000; padding: 5px; text-align: left; }';
echo 'th { background-color: #f0f0f0; font-weight: bold; }';
echo '.number { text-align: right; }';
echo '.center { text-align: center; }';
echo '</style>';
echo '</head>';
echo '<body>';

// Título del reporte
echo '<h1>' . strtoupper($company_name) . '</h1>';
echo '<h2>REPORTE DE ' . strtoupper($report_type) . '</h2>';
echo '<p>Período: ' . date('d/m/Y', strtotime($date_from)) . ' - ' . date('d/m/Y', strtotime($date_to)) . '</p>';
echo '<p>Generado el: ' . date('d/m/Y H:i:s') . '</p>';
echo '<br>';

switch ($report_type) {
    case 'sales':
        generateSalesExcel($date_from, $date_to, $status, $currency_symbol);
        break;
    case 'inventory':
        generateInventoryExcel($category, $currency_symbol);
        break;
    case 'clients':
        generateClientsExcel($date_from, $date_to, $currency_symbol);
        break;
    case 'financial':
        generateFinancialExcel($date_from, $date_to, $currency_symbol);
        break;
    case 'general':
        generateGeneralExcel($date_from, $date_to, $currency_symbol);
        break;
}

echo '</body></html>';

/**
 * Generar Excel de ventas
 */
function generateSalesExcel($date_from, $date_to, $status, $currency_symbol) {
    $sales_data = generateSalesReport($date_from, $date_to, $status);
    
    // Resumen estadístico
    echo '<h3>RESUMEN ESTADÍSTICO</h3>';
    echo '<table>';
    echo '<tr><th>Métrica</th><th>Valor</th></tr>';
    echo '<tr><td>Total de Ventas</td><td class="number">' . number_format($sales_data['total_sales']) . '</td></tr>';
    echo '<tr><td>Ingresos Totales</td><td class="number">' . $currency_symbol . ' ' . number_format($sales_data['total_revenue'], 2) . '</td></tr>';
    echo '<tr><td>Venta Promedio</td><td class="number">' . $currency_symbol . ' ' . number_format($sales_data['average_sale'], 2) . '</td></tr>';
    echo '<tr><td>Productos Vendidos</td><td class="number">' . number_format($sales_data['total_items']) . '</td></tr>';
    echo '</table>';
    echo '<br>';
    
    // Tabla de ventas
    echo '<h3>DETALLE DE VENTAS</h3>';
    echo '<table>';
    echo '<tr><th>ID</th><th>Cliente</th><th>Fecha</th><th>Estado</th><th>Total</th></tr>';
    
    if (!empty($sales_data['sales'])) {
        foreach ($sales_data['sales'] as $sale) {
            echo '<tr>';
            echo '<td>#' . $sale['id'] . '</td>';
            echo '<td>' . htmlspecialchars($sale['client_name']) . '</td>';
            echo '<td class="center">' . date('d/m/Y', strtotime($sale['date'])) . '</td>';
            echo '<td class="center">' . ucfirst($sale['status']) . '</td>';
            echo '<td class="number">' . $currency_symbol . ' ' . number_format($sale['total'], 2) . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="5" class="center">No hay datos de ventas para el período seleccionado</td></tr>';
    }
    echo '</table>';
}

/**
 * Generar Excel de inventario
 */
function generateInventoryExcel($category, $currency_symbol) {
    $inventory_data = generateInventoryReport($category);
    
    // Resumen estadístico
    echo '<h3>RESUMEN ESTADÍSTICO</h3>';
    echo '<table>';
    echo '<tr><th>Métrica</th><th>Valor</th></tr>';
    echo '<tr><td>Total de Productos</td><td class="number">' . number_format($inventory_data['total_products']) . '</td></tr>';
    echo '<tr><td>Valor Total</td><td class="number">' . $currency_symbol . ' ' . number_format($inventory_data['total_value'], 2) . '</td></tr>';
    echo '<tr><td>Stock Bajo</td><td class="number">' . number_format($inventory_data['low_stock_count']) . '</td></tr>';
    echo '<tr><td>Sin Stock</td><td class="number">' . number_format($inventory_data['out_of_stock_count']) . '</td></tr>';
    echo '</table>';
    echo '<br>';
    
    // Tabla de productos
    echo '<h3>DETALLE DE PRODUCTOS</h3>';
    echo '<table>';
    echo '<tr><th>Producto</th><th>Categoría</th><th>Stock</th><th>Precio</th><th>Valor Total</th></tr>';
    
    if (!empty($inventory_data['products'])) {
        foreach ($inventory_data['products'] as $product) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($product['name']) . '</td>';
            echo '<td>' . htmlspecialchars($product['category']) . '</td>';
            echo '<td class="number">' . $product['stock'] . '</td>';
            echo '<td class="number">' . $currency_symbol . ' ' . number_format($product['price'], 2) . '</td>';
            echo '<td class="number">' . $currency_symbol . ' ' . number_format($product['stock'] * $product['price'], 2) . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="5" class="center">No hay productos disponibles</td></tr>';
    }
    echo '</table>';
}

/**
 * Generar Excel de clientes
 */
function generateClientsExcel($date_from, $date_to, $currency_symbol) {
    $clients_data = generateClientsReport($date_from, $date_to);
    
    // Resumen estadístico
    echo '<h3>RESUMEN ESTADÍSTICO</h3>';
    echo '<table>';
    echo '<tr><th>Métrica</th><th>Valor</th></tr>';
    echo '<tr><td>Total de Clientes</td><td class="number">' . number_format($clients_data['total_clients']) . '</td></tr>';
    echo '<tr><td>Clientes Activos</td><td class="number">' . number_format($clients_data['active_clients']) . '</td></tr>';
    echo '<tr><td>Ingresos Totales</td><td class="number">' . $currency_symbol . ' ' . number_format($clients_data['total_revenue'], 2) . '</td></tr>';
    echo '<tr><td>Valor Promedio</td><td class="number">' . $currency_symbol . ' ' . number_format($clients_data['average_client_value'], 2) . '</td></tr>';
    echo '</table>';
    echo '<br>';
    
    // Tabla de clientes
    echo '<h3>DETALLE DE CLIENTES</h3>';
    echo '<table>';
    echo '<tr><th>Cliente</th><th>Compras</th><th>Total Gastado</th><th>Última Compra</th></tr>';
    
    if (!empty($clients_data['clients'])) {
        foreach ($clients_data['clients'] as $client) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($client['name']) . '</td>';
            echo '<td class="number">' . number_format($client['purchase_count']) . '</td>';
            echo '<td class="number">' . $currency_symbol . ' ' . number_format($client['total_spent'], 2) . '</td>';
            echo '<td class="center">' . ($client['last_purchase'] ? date('d/m/Y', strtotime($client['last_purchase'])) : 'Nunca') . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="4" class="center">No hay clientes disponibles</td></tr>';
    }
    echo '</table>';
}

/**
 * Generar Excel financiero
 */
function generateFinancialExcel($date_from, $date_to, $currency_symbol) {
    $financial_data = generateFinancialReport($date_from, $date_to);
    
    // Resumen estadístico
    echo '<h3>RESUMEN FINANCIERO</h3>';
    echo '<table>';
    echo '<tr><th>Métrica</th><th>Valor</th></tr>';
    echo '<tr><td>Ingresos Totales</td><td class="number">' . $currency_symbol . ' ' . number_format($financial_data['total_income'], 2) . '</td></tr>';
    echo '<tr><td>Gastos Totales</td><td class="number">' . $currency_symbol . ' ' . number_format($financial_data['total_expenses'], 2) . '</td></tr>';
    echo '<tr><td>Beneficio Neto</td><td class="number">' . $currency_symbol . ' ' . number_format($financial_data['net_profit'], 2) . '</td></tr>';
    echo '<tr><td>Margen de Beneficio</td><td class="number">' . number_format($financial_data['profit_margin'], 1) . '%</td></tr>';
    echo '</table>';
    echo '<br>';
    
    // Tabla de transacciones
    echo '<h3>DETALLE DE TRANSACCIONES</h3>';
    echo '<table>';
    echo '<tr><th>Fecha</th><th>Tipo</th><th>Descripción</th><th>Categoría</th><th>Monto</th></tr>';
    
    if (!empty($financial_data['transactions'])) {
        foreach ($financial_data['transactions'] as $transaction) {
            echo '<tr>';
            echo '<td class="center">' . date('d/m/Y', strtotime($transaction['date'])) . '</td>';
            echo '<td class="center">' . ($transaction['type'] === 'income' ? 'Ingreso' : 'Gasto') . '</td>';
            echo '<td>' . htmlspecialchars($transaction['description']) . '</td>';
            echo '<td>' . htmlspecialchars($transaction['category']) . '</td>';
            echo '<td class="number">' . ($transaction['type'] === 'income' ? '+' : '-') . $currency_symbol . ' ' . number_format($transaction['amount'], 2) . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="5" class="center">No hay transacciones disponibles</td></tr>';
    }
    echo '</table>';
}

/**
 * Generar Excel general
 */
function generateGeneralExcel($date_from, $date_to, $currency_symbol) {
    $sales_data = generateSalesReport($date_from, $date_to);
    $inventory_data = generateInventoryReport();
    $clients_data = generateClientsReport($date_from, $date_to);
    $financial_data = generateFinancialReport($date_from, $date_to);
    
    // Resumen general
    echo '<h3>RESUMEN GENERAL</h3>';
    echo '<table>';
    echo '<tr><th>Métrica</th><th>Valor</th></tr>';
    echo '<tr><td>Total de Ventas</td><td class="number">' . number_format($sales_data['total_sales']) . '</td></tr>';
    echo '<tr><td>Ingresos Totales</td><td class="number">' . $currency_symbol . ' ' . number_format($sales_data['total_revenue'], 2) . '</td></tr>';
    echo '<tr><td>Total de Productos</td><td class="number">' . number_format($inventory_data['total_products']) . '</td></tr>';
    echo '<tr><td>Total de Clientes</td><td class="number">' . number_format($clients_data['total_clients']) . '</td></tr>';
    echo '<tr><td>Beneficio Neto</td><td class="number">' . $currency_symbol . ' ' . number_format($financial_data['net_profit'], 2) . '</td></tr>';
    echo '</table>';
    echo '<br>';
    
    // Análisis del período
    echo '<h3>ANÁLISIS DEL PERÍODO</h3>';
    echo '<p>Este reporte general proporciona una visión completa del rendimiento del sistema durante el período especificado, incluyendo métricas de ventas, inventario, clientes y finanzas.</p>';
    echo '<br>';
    
    // Recomendaciones
    echo '<h3>RECOMENDACIONES</h3>';
    if ($inventory_data['low_stock_count'] > 0) {
        echo '<p>• Revisar productos con stock bajo para evitar desabastecimiento.</p>';
    }
    if ($financial_data['net_profit'] < 0) {
        echo '<p>• Analizar gastos para mejorar la rentabilidad del negocio.</p>';
    }
    if ($sales_data['total_sales'] == 0) {
        echo '<p>• Implementar estrategias de venta para aumentar los ingresos.</p>';
    }
}
?>
