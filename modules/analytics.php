<?php
// Obtener estadísticas generales con manejo de errores
try {
    $stats = getDashboardStats();
    $salesData = getSalesChartData();
    $inventoryData = getInventoryStatus();
    $recentSales = getRecentSales(10);
    $topProducts = getTopProducts(5);
    $topClients = getTopClients(5);

    // Estadísticas adicionales
    $monthlyGrowth = getMonthlyGrowth();
    $categoryPerformance = getCategoryPerformance();
    $stockAlerts = getStockAlerts();
} catch (Exception $e) {
    // Si hay error, usar datos por defecto
    $stats = [
        'total_clients' => 0,
        'total_products' => 0,
        'monthly_sales' => 0,
        'pending_orders' => 0
    ];
    $salesData = [];
    $inventoryData = [];
    $recentSales = [];
    $topProducts = [];
    $topClients = [];
    $monthlyGrowth = [];
    $categoryPerformance = [];
    $stockAlerts = [];
    
    // Log del error para debugging
    error_log("Error en analytics: " . $e->getMessage());
}
?>

<div class="space-y-6">
    <!-- Header con estadísticas principales -->
    <div class="bg-gradient-to-r from-purple-600 to-indigo-600 rounded-xl p-6 text-white">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <h2 class="text-3xl font-bold">📊 Análisis y Reportes</h2>
                <p class="text-purple-100 mt-1">Métricas clave y análisis detallado de tu negocio</p>
            </div>
            <div class="flex space-x-2">
                <button onclick="exportData()" class="bg-yellow-400 hover:bg-yellow-300 text-gray-900 px-4 py-2 rounded-lg font-semibold flex items-center space-x-2 transition-all transform hover:scale-105">
                    <i class="fas fa-download"></i>
                    <span>Exportar</span>
                </button>
                <button onclick="printReport()" class="bg-blue-400 hover:bg-blue-300 text-white px-4 py-2 rounded-lg font-semibold flex items-center space-x-2 transition-all transform hover:scale-105">
                    <i class="fas fa-print"></i>
                    <span>Imprimir</span>
                </button>
            </div>
        </div>
        
        <!-- Cards de estadísticas principales -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold"><?= number_format($stats['total_clients']) ?></div>
                <div class="text-purple-100 text-sm">Total Clientes</div>
            </div>
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold"><?= number_format($stats['total_products']) ?></div>
                <div class="text-purple-100 text-sm">Total Productos</div>
            </div>
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold"><?= formatCurrency($stats['monthly_sales']) ?></div>
                <div class="text-purple-100 text-sm">Ventas del Mes</div>
            </div>
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold"><?= number_format($stats['pending_orders']) ?></div>
                <div class="text-purple-100 text-sm">Pedidos Pendientes</div>
            </div>
        </div>
    </div>

    <!-- Gráficos principales -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Gráfico de ventas -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800">📈 Ventas Mensuales</h3>
                <div class="flex space-x-2">
                    <button onclick="toggleChartType('sales')" class="text-sm text-blue-600 hover:text-blue-800">
                        <i class="fas fa-chart-line"></i> Línea
                    </button>
                    <button onclick="toggleChartType('sales')" class="text-sm text-blue-600 hover:text-blue-800">
                        <i class="fas fa-chart-bar"></i> Barras
                    </button>
                </div>
            </div>
            <?php if (!empty($salesData)): ?>
                <div class="relative" style="height:320px;overflow:hidden"><canvas id="salesChart" style="display:block;width:100%;height:100%"></canvas></div>
            <?php else: ?>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-chart-line text-4xl mb-2 block"></i>
                    <p>No hay datos de ventas disponibles</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Gráfico de inventario -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800">📦 Estado del Inventario</h3>
                <div class="text-sm text-gray-500">Total: <?= number_format($stats['total_products']) ?></div>
            </div>
            <?php if (!empty($inventoryData)): ?>
                <div class="relative" style="height:320px;overflow:hidden"><canvas id="inventoryChart" style="display:block;width:100%;height:100%"></canvas></div>
                <div class="mt-4 space-y-2">
                    <?php foreach ($inventoryData as $item): ?>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="w-3 h-3 rounded-full mr-2 
                                    <?= $item['status'] === 'En Stock' ? 'bg-green-500' : 
                                        ($item['status'] === 'Stock Bajo' ? 'bg-yellow-500' : 'bg-red-500') ?>">
                                </div>
                                <span class="text-sm text-gray-600"><?= $item['status'] ?></span>
                            </div>
                            <span class="text-sm font-medium"><?= $item['count'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-box text-4xl mb-2 block"></i>
                    <p>No hay datos de inventario disponibles</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Métricas de crecimiento y rendimiento -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Crecimiento mensual -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">🚀 Crecimiento del Negocio</h3>
            <div class="space-y-4">
                <?php if (!empty($monthlyGrowth)): ?>
                    <?php foreach ($monthlyGrowth as $growth): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div>
                                <div class="font-medium text-gray-900"><?= htmlspecialchars($growth['month']) ?></div>
                                <div class="text-sm text-gray-500">Ventas: <?= formatCurrency($growth['sales']) ?></div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold text-green-600">
                                    <?= $growth['growth'] > 0 ? '+' : '' ?><?= number_format($growth['growth'], 1) ?>%
                                </div>
                                <div class="text-xs text-gray-500">vs mes anterior</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-gray-500 py-8">
                        <i class="fas fa-chart-line text-4xl mb-2 block"></i>
                        <p>No hay datos suficientes para mostrar el crecimiento</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Rendimiento por categoría -->
        <div class="bg-white rounded-xl shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">🏷️ Rendimiento por Categoría</h3>
            <div class="space-y-4">
                <?php if (!empty($categoryPerformance)): ?>
                    <?php foreach ($categoryPerformance as $category): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div class="flex items-center">
                                <div class="w-3 h-3 rounded-full mr-3 bg-blue-500"></div>
                                <div>
                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($category['category']) ?></div>
                                    <div class="text-sm text-gray-500"><?= $category['product_count'] ?> productos</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold text-blue-600"><?= formatCurrency($category['total_value']) ?></div>
                                <div class="text-xs text-gray-500">Valor total</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center text-gray-500 py-8">
                        <i class="fas fa-tags text-4xl mb-2 block"></i>
                        <p>No hay datos de categorías disponibles</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tablas de datos -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Top productos -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="p-6 border-b">
                <h3 class="text-lg font-semibold text-gray-800">⭐ Productos Más Vendidos</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Producto</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ventas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ingresos</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($topProducts)): ?>
                            <?php foreach ($topProducts as $product): ?>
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
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= number_format($product['total_quantity']) ?></td>
                                    <td class="px-6 py-4 text-sm font-semibold text-green-600"><?= formatCurrency($product['total_revenue']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-box text-2xl mb-2 block"></i>
                                    <p>No hay datos de productos disponibles</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top clientes -->
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="p-6 border-b">
                <h3 class="text-lg font-semibold text-gray-800">👥 Mejores Clientes</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cliente</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Compras</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (!empty($topClients)): ?>
                            <?php foreach ($topClients as $client): ?>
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
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-users text-2xl mb-2 block"></i>
                                    <p>No hay datos de clientes disponibles</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Alertas de stock -->
    <?php if (!empty($stockAlerts)): ?>
        <div class="bg-white rounded-xl shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">⚠️ Alertas de Inventario</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($stockAlerts as $alert): ?>
                    <div class="border-l-4 border-red-500 bg-red-50 p-4 rounded-r-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-triangle text-red-400 text-xl"></i>
                            </div>
                            <div class="ml-3">
                                <h4 class="text-sm font-medium text-red-800"><?= htmlspecialchars($alert['name']) ?></h4>
                                <div class="text-sm text-red-700">
                                    Stock: <?= $alert['stock'] ?> (Mínimo: <?= $alert['min_stock'] ?>)
                                </div>
                                <div class="text-xs text-red-600 mt-1">
                                    SKU: <?= htmlspecialchars($alert['sku']) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Variables para los gráficos
let salesChart, inventoryChart;
let currentSalesChartType = 'line';

// Inicializar gráficos cuando se carga la página
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
});

function initializeCharts() {
    // Solo inicializar gráficos si existen los elementos canvas
    const salesChartElement = document.getElementById('salesChart');
    const inventoryChartElement = document.getElementById('inventoryChart');
    
    if (salesChartElement && <?= !empty($salesData) ? 'true' : 'false' ?>) {
        // Gráfico de ventas
        const salesCtx = salesChartElement.getContext('2d');
        salesChart = new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($salesData, 'month')) ?>,
                datasets: [{
                    label: 'Ventas ($)',
                    data: <?= json_encode(array_column($salesData, 'sales')) ?>,
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Pedidos',
                    data: <?= json_encode(array_column($salesData, 'orders')) ?>,
                    borderColor: 'rgb(16, 185, 129)',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Ventas ($)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Pedidos'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: false
                    }
                }
            }
        });
    }

    if (inventoryChartElement && <?= !empty($inventoryData) ? 'true' : 'false' ?>) {
        // Gráfico de inventario
        const inventoryCtx = inventoryChartElement.getContext('2d');
        inventoryChart = new Chart(inventoryCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($inventoryData, 'status')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($inventoryData, 'count')) ?>,
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(239, 68, 68, 0.8)'
                    ],
                    borderColor: [
                        'rgb(16, 185, 129)',
                        'rgb(245, 158, 11)',
                        'rgb(239, 68, 68)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    }
}

function toggleChartType(chartName) {
    if (chartName === 'sales' && salesChart && <?= !empty($salesData) ? 'true' : 'false' ?>) {
        currentSalesChartType = currentSalesChartType === 'line' ? 'bar' : 'line';
        salesChart.destroy();
        
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        salesChart = new Chart(salesCtx, {
            type: currentSalesChartType,
            data: {
                labels: <?= json_encode(array_column($salesData, 'month')) ?>,
                datasets: [{
                    label: 'Ventas ($)',
                    data: <?= json_encode(array_column($salesData, 'sales')) ?>,
                    backgroundColor: currentSalesChartType === 'bar' ? 'rgba(59, 130, 246, 0.8)' : 'rgba(59, 130, 246, 0.1)',
                    borderColor: 'rgb(59, 130, 246)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: currentSalesChartType === 'line'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Ventas ($)'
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
}

function exportData() {
    // Implementar exportación de datos
    alert('Funcionalidad de exportación en desarrollo');
}

function printReport() {
    window.print();
}

// Auto-refresh de datos cada 5 minutos (limpiando intervalos previos)
if (window.analyticsIntervalId) {
    clearInterval(window.analyticsIntervalId);
}
window.analyticsIntervalId = setInterval(function() {
    // Aquí se podría implementar una actualización AJAX de los datos
    // Mantener ligero para evitar consumo de memoria
    // console.log('Actualizando datos de analytics...');
}, 300000);

// Limpiar recursos al salir de la página
function destroyCharts() {
    if (salesChart) {
        try { salesChart.destroy(); } catch (e) {}
        salesChart = null;
    }
    if (inventoryChart) {
        try { inventoryChart.destroy(); } catch (e) {}
        inventoryChart = null;
    }
}
window.addEventListener('beforeunload', destroyCharts);
window.addEventListener('pagehide', destroyCharts);
</script>
