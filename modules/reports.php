<?php
// Obtener parámetros de filtro
$report_type = $_GET['type'] ?? 'sales';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';

// Generar reporte según el tipo
switch ($report_type) {
    case 'sales':
        $report_data = generateSalesReport($date_from, $date_to, $status);
        $report_title = "Reporte de Ventas";
        break;
    case 'inventory':
        $report_data = generateInventoryReport($category);
        $report_title = "Reporte de Inventario";
        break;
    case 'clients':
        $report_data = generateClientsReport($date_from, $date_to);
        $report_title = "Reporte de Clientes";
        break;
    case 'financial':
        $report_data = generateFinancialReport($date_from, $date_to);
        $report_title = "Reporte Financiero";
        break;
    default:
        $report_type = 'sales';
        $report_data = generateSalesReport($date_from, $date_to, $status);
        $report_title = "Reporte de Ventas";
}

// Obtener categorías para filtros
$categories = getProductCategories();
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-gradient-to-r from-orange-600 to-red-600 rounded-xl p-6 text-white">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <h2 class="text-3xl font-bold">📋 Generador de Reportes</h2>
                <p class="text-orange-100 mt-1">Genera reportes detallados de tu negocio</p>
            </div>
            <div class="flex space-x-2">
                <button onclick="exportReport()" class="bg-yellow-400 hover:bg-yellow-300 text-gray-900 px-4 py-2 rounded-lg font-semibold flex items-center space-x-2 transition-all transform hover:scale-105">
                    <i class="fas fa-file-excel"></i>
                    <span>Exportar Excel</span>
                </button>
                <button onclick="exportPDF()" class="bg-red-400 hover:bg-red-300 text-white px-4 py-2 rounded-lg font-semibold flex items-center space-x-2 transition-all transform hover:scale-105">
                    <i class="fas fa-file-pdf"></i>
                    <span>Exportar PDF</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Filtros de reporte -->
    <div class="bg-white rounded-xl shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">🔍 Configurar Reporte</h3>
        
        <form method="GET" class="space-y-4">
            <input type="hidden" name="module" value="reports">
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Tipo de reporte -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="type">
                        <i class="fas fa-chart-bar text-blue-500 mr-1"></i>Tipo de Reporte
                    </label>
                    <select name="type" id="type" onchange="this.form.submit()" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        <option value="sales" <?= $report_type === 'sales' ? 'selected' : '' ?>>Ventas</option>
                        <option value="inventory" <?= $report_type === 'inventory' ? 'selected' : '' ?>>Inventario</option>
                        <option value="clients" <?= $report_type === 'clients' ? 'selected' : '' ?>>Clientes</option>
                        <option value="financial" <?= $report_type === 'financial' ? 'selected' : '' ?>>Financiero</option>
                    </select>
                </div>

                <!-- Fecha desde -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="date_from">
                        <i class="fas fa-calendar text-green-500 mr-1"></i>Desde
                    </label>
                    <input type="date" name="date_from" id="date_from" value="<?= htmlspecialchars($date_from) ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
                </div>

                <!-- Fecha hasta -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="date_to">
                        <i class="fas fa-calendar text-green-500 mr-1"></i>Hasta
                    </label>
                    <input type="date" name="date_to" id="date_to" value="<?= htmlspecialchars($date_to) ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
                </div>

                <!-- Filtros adicionales según el tipo -->
                <div>
                    <?php if ($report_type === 'sales'): ?>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="status">
                            <i class="fas fa-flag text-purple-500 mr-1"></i>Estado
                        </label>
                        <select name="status" id="status" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all">
                            <option value="">Todos</option>
                            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pendiente</option>
                            <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completada</option>
                            <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelada</option>
                        </select>
                    <?php elseif ($report_type === 'inventory'): ?>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="category">
                            <i class="fas fa-tags text-orange-500 mr-1"></i>Categoría
                        </label>
                        <select name="category" id="category" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all">
                            <option value="">Todas</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= $cat === $category ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <label class="block text-gray-700 text-sm font-bold mb-2">
                            <i class="fas fa-filter text-gray-500 mr-1"></i>Filtros
                        </label>
                        <div class="text-sm text-gray-500 py-2">No disponibles</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg font-semibold transition-colors">
                    <i class="fas fa-search mr-2"></i>Generar Reporte
                </button>
            </div>
        </form>
    </div>

    <!-- Resumen del reporte -->
    <div class="bg-white rounded-xl shadow-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800">📊 <?= $report_title ?></h3>
            <div class="text-sm text-gray-500">
                Generado el <?= date('d/m/Y H:i') ?>
            </div>
        </div>

        <?php if ($report_type === 'sales'): ?>
            <!-- Resumen de ventas -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-blue-600"><?= number_format($report_data['total_sales']) ?></div>
                    <div class="text-sm text-blue-600">Total Ventas</div>
                </div>
                <div class="bg-green-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-green-600"><?= formatCurrency($report_data['total_revenue']) ?></div>
                    <div class="text-sm text-green-600">Ingresos Totales</div>
                </div>
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-yellow-600"><?= formatCurrency($report_data['average_sale']) ?></div>
                    <div class="text-sm text-yellow-600">Venta Promedio</div>
                </div>
                <div class="bg-purple-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-purple-600"><?= number_format($report_data['total_items']) ?></div>
                    <div class="text-sm text-purple-600">Productos Vendidos</div>
                </div>
            </div>

            <!-- Tabla de ventas -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estado</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($report_data['sales'])): ?>
                            <?php foreach ($report_data['sales'] as $sale): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">#<?= $sale['id'] ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($sale['client_name']) ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-500"><?= formatDate($sale['date']) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium 
                                            <?= $sale['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                                ($sale['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') ?>">
                                            <?= ucfirst($sale['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-semibold text-green-600"><?= formatCurrency($sale['total']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-chart-line text-4xl mb-2 block"></i>
                                    <p>No hay datos de ventas para el período seleccionado</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($report_type === 'inventory'): ?>
            <!-- Resumen de inventario -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-blue-600"><?= number_format($report_data['total_products']) ?></div>
                    <div class="text-sm text-blue-600">Total Productos</div>
                </div>
                <div class="bg-green-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-green-600"><?= formatCurrency($report_data['total_value']) ?></div>
                    <div class="text-sm text-green-600">Valor Total</div>
                </div>
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-yellow-600"><?= number_format($report_data['low_stock_count']) ?></div>
                    <div class="text-sm text-yellow-600">Stock Bajo</div>
                </div>
                <div class="bg-red-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-red-600"><?= number_format($report_data['out_of_stock_count']) ?></div>
                    <div class="text-sm text-red-600">Sin Stock</div>
                </div>
            </div>

            <!-- Tabla de inventario -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Producto</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Categoría</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stock</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Precio</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Valor</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($report_data['products'])): ?>
                            <?php foreach ($report_data['products'] as $product): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-gradient-to-br from-blue-400 to-purple-500 rounded-lg flex items-center justify-center text-white font-bold text-sm mr-3">
                                                <?= strtoupper(substr($product['name'], 0, 2)) ?>
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($product['name']) ?></div>
                                                <div class="text-sm text-gray-500">SKU: <?= htmlspecialchars($product['sku']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            <?= htmlspecialchars($product['category']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-gray-900"><?= $product['stock'] ?></div>
                                        <?php if ($product['stock'] <= $product['min_stock']): ?>
                                            <div class="text-xs text-red-500">Mín: <?= $product['min_stock'] ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= formatCurrency($product['price']) ?></td>
                                    <td class="px-6 py-4 text-sm font-semibold text-green-600"><?= formatCurrency($product['stock'] * $product['price']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-box text-4xl mb-2 block"></i>
                                    <p>No hay productos disponibles</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($report_type === 'clients'): ?>
            <!-- Resumen de clientes -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-blue-600"><?= number_format($report_data['total_clients']) ?></div>
                    <div class="text-sm text-blue-600">Total Clientes</div>
                </div>
                <div class="bg-green-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-green-600"><?= number_format($report_data['active_clients']) ?></div>
                    <div class="text-sm text-green-600">Clientes Activos</div>
                </div>
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-yellow-600"><?= formatCurrency($report_data['total_revenue']) ?></div>
                    <div class="text-sm text-yellow-600">Ingresos Totales</div>
                </div>
                <div class="bg-purple-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-purple-600"><?= formatCurrency($report_data['average_client_value']) ?></div>
                    <div class="text-sm text-purple-600">Valor Promedio</div>
                </div>
            </div>

            <!-- Tabla de clientes -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Compras</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Gastado</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Última Compra</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($report_data['clients'])): ?>
                            <?php foreach ($report_data['clients'] as $client): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-gradient-to-br from-green-400 to-emerald-500 rounded-lg flex items-center justify-center text-white font-bold text-sm mr-3">
                                                <?= strtoupper(substr($client['name'], 0, 2)) ?>
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($client['name']) ?></div>
                                                <div class="text-sm text-gray-500"><?= htmlspecialchars($client['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= number_format($client['purchase_count']) ?></td>
                                    <td class="px-6 py-4 text-sm font-semibold text-green-600"><?= formatCurrency($client['total_spent']) ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-500"><?= $client['last_purchase'] ? formatDate($client['last_purchase']) : 'Nunca' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-users text-4xl mb-2 block"></i>
                                    <p>No hay clientes disponibles</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($report_type === 'financial'): ?>
            <!-- Resumen financiero -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-green-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-green-600"><?= formatCurrency($report_data['total_income']) ?></div>
                    <div class="text-sm text-green-600">Ingresos Totales</div>
                </div>
                <div class="bg-red-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-red-600"><?= formatCurrency($report_data['total_expenses']) ?></div>
                    <div class="text-sm text-red-600">Gastos Totales</div>
                </div>
                <div class="bg-blue-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-blue-600"><?= formatCurrency($report_data['net_profit']) ?></div>
                    <div class="text-sm text-blue-600">Beneficio Neto</div>
                </div>
                <div class="bg-purple-50 p-4 rounded-lg">
                    <div class="text-2xl font-bold text-purple-600"><?= number_format($report_data['profit_margin'], 1) ?>%</div>
                    <div class="text-sm text-purple-600">Margen de Beneficio</div>
                </div>
            </div>

            <!-- Gráfico de flujo de caja -->
            <div class="bg-gray-50 p-6 rounded-lg mb-6">
                <h4 class="text-lg font-semibold text-gray-800 mb-4">💰 Flujo de Caja</h4>
                <canvas id="cashFlowChart" width="400" height="200"></canvas>
            </div>

            <!-- Tabla de transacciones -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Descripción</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Categoría</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Monto</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($report_data['transactions'])): ?>
                            <?php foreach ($report_data['transactions'] as $transaction): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 text-sm text-gray-500"><?= formatDate($transaction['date']) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium 
                                            <?= $transaction['type'] === 'income' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                            <?= $transaction['type'] === 'income' ? 'Ingreso' : 'Gasto' ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($transaction['description']) ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-500"><?= htmlspecialchars($transaction['category']) ?></td>
                                    <td class="px-6 py-4 text-sm font-semibold <?= $transaction['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?>">
                                        <?= $transaction['type'] === 'income' ? '+' : '-' ?><?= formatCurrency($transaction['amount']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-dollar-sign text-4xl mb-2 block"></i>
                                    <p>No hay transacciones disponibles</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Función para exportar a Excel
function exportReport() {
    const form = document.querySelector('form');
    const formData = new FormData(form);
    formData.append('export', 'excel');
    
    // Crear formulario temporal para exportar
    const tempForm = document.createElement('form');
    tempForm.method = 'POST';
    tempForm.action = 'export_excel.php';
    
    for (let [key, value] of formData.entries()) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = value;
        tempForm.appendChild(input);
    }
    
    document.body.appendChild(tempForm);
    tempForm.submit();
    document.body.removeChild(tempForm);
}

// Función para exportar a PDF
function exportPDF() {
    const form = document.querySelector('form');
    const formData = new FormData(form);
    formData.append('export', 'pdf');
    
    // Crear formulario temporal para exportar
    const tempForm = document.createElement('form');
    tempForm.method = 'POST';
    tempForm.action = 'export_pdf.php';
    
    for (let [key, value] of formData.entries()) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = value;
        tempForm.appendChild(input);
    }
    
    document.body.appendChild(tempForm);
    tempForm.submit();
    document.body.removeChild(tempForm);
}

// Inicializar gráfico de flujo de caja si es reporte financiero
document.addEventListener('DOMContentLoaded', function() {
    <?php if ($report_type === 'financial' && !empty($report_data['transactions'])): ?>
        initializeCashFlowChart();
    <?php endif; ?>
});

function initializeCashFlowChart() {
    const ctx = document.getElementById('cashFlowChart').getContext('2d');
    
    // Agrupar transacciones por mes
    const monthlyData = {};
    <?php foreach ($report_data['transactions'] as $transaction): ?>
        const month = '<?= date('Y-m', strtotime($transaction['date'])) ?>';
        if (!monthlyData[month]) {
            monthlyData[month] = { income: 0, expenses: 0 };
        }
        if ('<?= $transaction['type'] ?>' === 'income') {
            monthlyData[month].income += <?= $transaction['amount'] ?>;
        } else {
            monthlyData[month].expenses += <?= $transaction['amount'] ?>;
        }
    <?php endforeach; ?>
    
    const months = Object.keys(monthlyData).sort();
    const incomeData = months.map(month => monthlyData[month].income);
    const expensesData = months.map(month => monthlyData[month].expenses);
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: months.map(month => {
                const date = new Date(month + '-01');
                return date.toLocaleDateString('es-ES', { month: 'short', year: 'numeric' });
            }),
            datasets: [{
                label: 'Ingresos',
                data: incomeData,
                backgroundColor: 'rgba(16, 185, 129, 0.8)',
                borderColor: 'rgb(16, 185, 129)',
                borderWidth: 1
            }, {
                label: 'Gastos',
                data: expensesData,
                backgroundColor: 'rgba(239, 68, 68, 0.8)',
                borderColor: 'rgb(239, 68, 68)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Monto ($)'
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                }
            }
        }
    });
}
</script>
