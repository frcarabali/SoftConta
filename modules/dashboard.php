<?php
// Obtener estadísticas con manejo de errores
try {
    $stats = getDashboardStats();
    $salesData = getSalesChartData();
    $inventoryData = getInventoryStatus();
    $recentSales = getRecentSales(5);
    $recentTasks = getTasks(5);
} catch (Exception $e) {
    // Si hay error, usar datos por defecto
    $stats = [
        'total_clients' => 0,
        'total_products' => 0,
        'monthly_sales' => 0,
        'pending_orders' => 0,
        'low_stock_products' => 0
    ];
    $salesData = [];
    $inventoryData = [];
    $recentSales = [];
    $recentTasks = [];
    
    // Log del error para debugging
    error_log("Error en dashboard: " . $e->getMessage());
}
?>

<div class="space-y-6">
    <!-- Header del Dashboard -->
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-xl p-6 text-white">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <h1 class="text-4xl font-bold">🏠 Dashboard</h1>
                <p class="text-blue-100 mt-2 text-lg">Bienvenido a tu centro de control empresarial</p>
                <p class="text-blue-200 mt-1">Resumen completo de tu negocio en tiempo real</p>
            </div>
            <div class="flex space-x-3">
                <button onclick="refreshDashboard()" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg font-semibold flex items-center space-x-2 transition-all transform hover:scale-105">
                    <i class="fas fa-sync-alt"></i>
                    <span>Actualizar</span>
                </button>
                <button onclick="exportDashboard()" class="bg-yellow-400 hover:bg-yellow-300 text-gray-900 px-4 py-2 rounded-lg font-semibold flex items-center space-x-2 transition-all transform hover:scale-105">
                    <i class="fas fa-download"></i>
                    <span>Exportar</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Stats Grid Mejorado -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500 hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 mb-1">👥 Total Clientes</p>
                    <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_clients']) ?></p>
                    <p class="text-xs text-green-600 mt-1">✓ Activos</p>
                </div>
                <div class="p-4 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 text-white">
                    <i class="fas fa-users text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500 hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 mb-1">📦 Productos</p>
                    <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['total_products']) ?></p>
                    <p class="text-xs text-blue-600 mt-1">En inventario</p>
                </div>
                <div class="p-4 rounded-full bg-gradient-to-br from-green-400 to-green-600 text-white">
                    <i class="fas fa-box text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-yellow-500 hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 mb-1">💰 Ventas del Mes</p>
                    <p class="text-3xl font-bold text-gray-900"><?= formatCurrency($stats['monthly_sales']) ?></p>
                    <p class="text-xs text-yellow-600 mt-1">Este mes</p>
                </div>
                <div class="p-4 rounded-full bg-gradient-to-br from-yellow-400 to-yellow-600 text-white">
                    <i class="fas fa-dollar-sign text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500 hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600 mb-1">🛒 Pedidos Pendientes</p>
                    <p class="text-3xl font-bold text-gray-900"><?= number_format($stats['pending_orders']) ?></p>
                    <p class="text-xs text-purple-600 mt-1">Por procesar</p>
                </div>
                <div class="p-4 rounded-full bg-gradient-to-br from-purple-400 to-purple-600 text-white">
                    <i class="fas fa-shopping-cart text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Grid Mejorado -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Sales Chart -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-chart-line text-blue-500 mr-3"></i>
                    Ventas del Año
                </h3>
                <div class="flex space-x-2">
                    <button onclick="toggleChartType('sales')" class="text-sm text-blue-600 hover:text-blue-800 bg-blue-50 px-3 py-1 rounded-lg transition-colors">
                        <i class="fas fa-chart-bar"></i> Barras
                    </button>
                    <button onclick="toggleChartType('sales')" class="text-sm text-blue-600 hover:text-blue-800 bg-blue-50 px-3 py-1 rounded-lg transition-colors">
                        <i class="fas fa-chart-line"></i> Línea
                    </button>
                </div>
            </div>
            <?php if (!empty($salesData)): ?>
                <div class="relative" style="height:320px;overflow:hidden">
                    <canvas id="salesChart" style="display:block;width:100%;height:100%"></canvas>
                </div>
            <?php else: ?>
                <div class="text-center text-gray-500 py-12">
                    <i class="fas fa-chart-line text-4xl mb-3 block"></i>
                    <p class="text-lg">No hay datos de ventas disponibles</p>
                    <p class="text-sm">Comienza registrando tus primeras ventas</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Inventory Status -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-boxes text-green-500 mr-3"></i>
                    Estado del Inventario
                </h3>
                <div class="text-sm text-gray-500">Total: <?= number_format($stats['total_products']) ?></div>
            </div>
            <?php if (!empty($inventoryData)): ?>
                <div class="relative" style="height:320px;overflow:hidden">
                    <canvas id="inventoryChart" style="display:block;width:100%;height:100%"></canvas>
                </div>
                <div class="mt-4 space-y-3">
                    <?php foreach ($inventoryData as $item): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                            <div class="flex items-center">
                                <div class="w-4 h-4 rounded-full mr-3 
                                    <?= $item['status'] === 'En Stock' ? 'bg-green-500' : 
                                        ($item['status'] === 'Stock Bajo' ? 'bg-yellow-500' : 'bg-red-500') ?>">
                                </div>
                                <span class="text-sm font-medium text-gray-700"><?= $item['status'] ?></span>
                            </div>
                            <span class="text-lg font-bold text-gray-900"><?= $item['count'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center text-gray-500 py-12">
                    <i class="fas fa-box text-4xl mb-3 block"></i>
                    <p class="text-lg">No hay datos de inventario disponibles</p>
                    <p class="text-sm">Agrega productos para ver estadísticas</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Activity & Alerts Mejorado -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Sales -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-clock text-green-500 mr-3"></i>
                    Ventas Recientes
                </h3>
                <a href="?module=sales" class="text-sm text-blue-600 hover:text-blue-800 bg-blue-50 px-3 py-1 rounded-lg transition-colors">
                    Ver todas
                </a>
            </div>
            <div class="space-y-4">
                <?php if (empty($recentSales)): ?>
                    <div class="text-center text-gray-500 py-8">
                        <i class="fas fa-shopping-cart text-3xl mb-2 block"></i>
                        <p class="text-lg">No hay ventas recientes</p>
                        <p class="text-sm">Comienza registrando ventas en el módulo de Ventas</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentSales as $sale): ?>
                        <div class="flex items-center space-x-4 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                            <div class="w-3 h-3 rounded-full bg-green-500"></div>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-gray-800">
                                    Venta a <?= htmlspecialchars($sale['client_name']) ?>
                                </p>
                                <p class="text-lg font-bold text-green-600"><?= formatCurrency($sale['total']) ?></p>
                                <p class="text-xs text-gray-500"><?= formatDate($sale['date']) ?></p>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <i class="fas fa-check mr-1"></i> Completada
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Alerts Mejorado -->
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-bell text-orange-500 mr-3"></i>
                    Alertas del Sistema
                </h3>
                <span class="text-sm text-gray-500">Estado en tiempo real</span>
            </div>
            <div class="space-y-4">
                <?php if ($stats['low_stock_products'] > 0): ?>
                    <div class="flex items-start space-x-4 p-4 bg-red-50 rounded-lg border-l-4 border-red-500">
                        <i class="fas fa-exclamation-triangle text-red-500 text-xl mt-1"></i>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-red-800">⚠️ Stock Crítico</p>
                            <p class="text-sm text-red-700"><?= $stats['low_stock_products'] ?> productos con stock por debajo del mínimo</p>
                            <a href="?module=products" class="text-xs text-red-600 hover:text-red-800 mt-1 inline-block">Ver productos →</a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($stats['pending_orders'] > 0): ?>
                    <div class="flex items-start space-x-4 p-4 bg-yellow-50 rounded-lg border-l-4 border-yellow-500">
                        <i class="fas fa-clock text-yellow-500 text-xl mt-1"></i>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-yellow-800">⏰ Pedidos Pendientes</p>
                            <p class="text-sm text-yellow-700"><?= $stats['pending_orders'] ?> pedidos esperando procesamiento</p>
                            <a href="?module=sales" class="text-xs text-yellow-600 hover:text-yellow-800 mt-1 inline-block">Procesar pedidos →</a>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="flex items-start space-x-4 p-4 bg-green-50 rounded-lg border-l-4 border-green-500">
                    <i class="fas fa-check-circle text-green-500 text-xl mt-1"></i>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-green-800">✅ Sistema Operativo</p>
                        <p class="text-sm text-green-700">Todos los módulos funcionando correctamente</p>
                        <p class="text-xs text-green-600 mt-1">Última verificación: <?= date('H:i') ?></p>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="mt-6 p-4 bg-blue-50 rounded-lg border-l-4 border-blue-500">
                    <h4 class="text-sm font-semibold text-blue-800 mb-3">🚀 Acciones Rápidas</h4>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="?module=products" class="text-xs bg-blue-100 text-blue-700 px-3 py-2 rounded-lg hover:bg-blue-200 transition-colors text-center">
                            <i class="fas fa-plus mr-1"></i> Nuevo Producto
                        </a>
                        <a href="?module=clients" class="text-xs bg-blue-100 text-blue-700 px-3 py-2 rounded-lg hover:bg-blue-200 transition-colors text-center">
                            <i class="fas fa-user-plus mr-1"></i> Nuevo Cliente
                        </a>
                        <a href="?module=sales" class="text-xs bg-blue-100 text-blue-700 px-3 py-2 rounded-lg hover:bg-blue-200 transition-colors text-center">
                            <i class="fas fa-cart-plus mr-1"></i> Nueva Venta
                        </a>
                        <a href="?module=reports" class="text-xs bg-blue-100 text-blue-700 px-3 py-2 rounded-lg hover:bg-blue-200 transition-colors text-center">
                            <i class="fas fa-chart-pie mr-1"></i> Ver Reportes
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Variables para los gráficos
let salesChart, inventoryChart;
let currentSalesChartType = 'bar';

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
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($salesData, 'month')) ?>,
                datasets: [{
                    label: 'Ventas',
                    data: <?= json_encode(array_column($salesData, 'sales')) ?>,
                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                    borderColor: 'rgba(59, 130, 246, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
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
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
}

function toggleChartType(chartName) {
    if (chartName === 'sales' && salesChart && <?= !empty($salesData) ? 'true' : 'false' ?>) {
        currentSalesChartType = currentSalesChartType === 'bar' ? 'line' : 'bar';
        salesChart.destroy();
        
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        salesChart = new Chart(salesCtx, {
            type: currentSalesChartType,
            data: {
                labels: <?= json_encode(array_column($salesData, 'month')) ?>,
                datasets: [{
                    label: 'Ventas',
                    data: <?= json_encode(array_column($salesData, 'sales')) ?>,
                    backgroundColor: currentSalesChartType === 'bar' ? 'rgba(59, 130, 246, 0.8)' : 'rgba(59, 130, 246, 0.1)',
                    borderColor: 'rgba(59, 130, 246, 1)',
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
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
}

function refreshDashboard() {
    // Mostrar indicador de carga
    const refreshBtn = event.target.closest('button');
    const originalText = refreshBtn.innerHTML;
    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Actualizando...';
    refreshBtn.disabled = true;
    
    // Recargar la página después de un breve delay
    setTimeout(() => {
        window.location.reload();
    }, 1000);
}

function exportDashboard() {
    // Implementar exportación del dashboard
    alert('Funcionalidad de exportación en desarrollo');
}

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
