<?php
// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'description' => sanitizeInput($_POST['description']),
                    'price' => (float)$_POST['price'],
                    'cost' => (float)$_POST['cost'],
                    'stock' => (int)$_POST['stock'],
                    'min_stock' => (int)$_POST['min_stock'],
                    'sku' => sanitizeInput($_POST['sku']),
                    'category' => sanitizeInput($_POST['category']),
                    'supplier_id' => !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null,
                    'apply_tax' => isset($_POST['apply_tax']) ? 1 : 0,
                    'tax_rate' => isset($_POST['apply_tax']) ? (float)$_POST['tax_rate'] : 0.00
                ];
                
                if (insert('products', $data)) {
                    logAudit('CREATE', 'products', 'new', null, $data);
                    $success = "✅ Producto creado exitosamente";
                } else {
                    $error = "❌ Error al crear el producto";
                }
                break;
                
            case 'update':
                $id = (int)$_POST['id'];
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'description' => sanitizeInput($_POST['description']),
                    'price' => (float)$_POST['price'],
                    'cost' => (float)$_POST['cost'],
                    'stock' => (int)$_POST['stock'],
                    'min_stock' => (int)$_POST['min_stock'],
                    'sku' => sanitizeInput($_POST['sku']),
                    'category' => sanitizeInput($_POST['category']),
                    'supplier_id' => !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null,
                    'apply_tax' => isset($_POST['apply_tax']) ? 1 : 0,
                    'tax_rate' => isset($_POST['apply_tax']) ? (float)$_POST['tax_rate'] : 0.00
                ];
                
                if (update('products', $data, 'id = ?', [$id])) {
                    logAudit('UPDATE', 'products', $id, null, $data);
                    $success = "✅ Producto actualizado exitosamente";
                } else {
                    $error = "❌ Error al actualizar el producto";
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                $product = getSingle("SELECT * FROM products WHERE id = ?", [$id]);
                
                if (delete('products', 'id = ?', [$id])) {
                    logAudit('DELETE', 'products', $id, $product, null);
                    $success = "🗑️ Producto eliminado exitosamente";
                } else {
                    $error = "❌ Error al eliminar el producto";
                }
                break;

            case 'adjust_stock':
                $id = (int)$_POST['id'];
                $adjustment = (int)$_POST['adjustment'];
                $reason = sanitizeInput($_POST['reason']);
                
                $current_stock = getSingle("SELECT stock FROM products WHERE id = ?", [$id])['stock'];
                $new_stock = $current_stock + $adjustment;
                
                if ($new_stock >= 0) {
                    if (update('products', ['stock' => $new_stock], 'id = ?', [$id])) {
                        logAudit('STOCK_ADJUSTMENT', 'products', $id, ['old_stock' => $current_stock, 'adjustment' => $adjustment, 'reason' => $reason], ['new_stock' => $new_stock]);
                        $success = "📦 Stock ajustado: " . ($adjustment > 0 ? "+" : "") . $adjustment . " unidades";
                    } else {
                        $error = "❌ Error al ajustar el stock";
                    }
                } else {
                    $error = "❌ El stock no puede ser negativo";
                }
                break;
        }
    }
}

// Obtener productos y proveedores
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$stock_filter = $_GET['stock'] ?? '';

$where_conditions = ["p.name LIKE ?"];
$params = ["%$search%"];

if ($category) {
    $where_conditions[] = "p.category = ?";
    $params[] = $category;
}

if ($stock_filter) {
    switch ($stock_filter) {
        case 'low':
            $where_conditions[] = "p.stock <= p.min_stock";
            break;
        case 'out':
            $where_conditions[] = "p.stock = 0";
            break;
        case 'normal':
            $where_conditions[] = "p.stock > p.min_stock";
            break;
    }
}

$where_clause = implode(' AND ', $where_conditions);
$products = getAll("SELECT p.*, s.name as supplier_name FROM products p LEFT JOIN suppliers s ON p.supplier_id = s.id WHERE $where_clause ORDER BY p.name", $params);

$suppliers = getSuppliers();
$categories = getProductCategories();

// Estadísticas del inventario
$total_products = count($products);
$low_stock_count = 0;
$out_of_stock_count = 0;
$total_value = 0;

foreach ($products as $product) {
    if ($product['stock'] <= $product['min_stock']) $low_stock_count++;
    if ($product['stock'] == 0) $out_of_stock_count++;
    $total_value += $product['stock'] * $product['cost'];
}
?>

<div class="space-y-6">
    <!-- Header con estadísticas -->
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-xl p-6 text-white">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <h2 class="text-3xl font-bold">🏪 Gestión de Inventario</h2>
                <p class="text-blue-100 mt-1">Administra tu catálogo de productos de manera eficiente</p>
            </div>
            <button onclick="openModal()" class="bg-yellow-400 hover:bg-yellow-300 text-gray-900 px-6 py-3 rounded-xl font-semibold flex items-center space-x-2 transition-all transform hover:scale-105 shadow-lg">
                <i class="fas fa-plus text-xl"></i>
                <span>Nuevo Producto</span>
            </button>
        </div>
        
        <!-- Cards de estadísticas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold"><?= $total_products ?></div>
                <div class="text-blue-100 text-sm">Total Productos</div>
            </div>
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-yellow-300"><?= $low_stock_count ?></div>
                <div class="text-blue-100 text-sm">Stock Bajo</div>
            </div>
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-red-300"><?= $out_of_stock_count ?></div>
                <div class="text-blue-100 text-sm">Sin Stock</div>
            </div>
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-green-300"><?= formatCurrency($total_value) ?></div>
                <div class="text-blue-100 text-sm">Valor Inventario</div>
            </div>
        </div>
    </div>

    <!-- Mensajes de alerta -->
    <?php if (isset($success)): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg shadow-md animate-pulse">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-xl mr-3"></i>
                <span class="font-semibold"><?= $success ?></span>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg shadow-md animate-pulse">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-xl mr-3"></i>
                <span class="font-semibold"><?= $error ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filtros mejorados -->
    <div class="bg-white rounded-xl shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">🔍 Filtros de Búsqueda</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                <input type="text" id="searchInput" placeholder="Buscar productos..." 
                       value="<?= htmlspecialchars($search) ?>"
                       class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
            </div>
            
            <div>
                <select id="categoryFilter" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>" <?= $cat === $category ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <select id="stockFilter" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    <option value="">Todos los estados</option>
                    <option value="normal" <?= $stock_filter === 'normal' ? 'selected' : '' ?>>Stock Normal</option>
                    <option value="low" <?= $stock_filter === 'low' ? 'selected' : '' ?>>Stock Bajo</option>
                    <option value="out" <?= $stock_filter === 'out' ? 'selected' : '' ?>>Sin Stock</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Tabla de productos mejorada -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Producto</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Precio & Costo</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Stock</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Categoría</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Impuesto</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Proveedor</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="text-gray-500">
                                    <i class="fas fa-box-open text-4xl mb-4 block"></i>
                                    <p class="text-lg">No hay productos registrados</p>
                                    <p class="text-sm">Comienza agregando tu primer producto</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <tr class="hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 transition-all duration-200">
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <div class="flex-shrink-0">
                                            <div class="w-12 h-12 bg-gradient-to-br from-blue-400 to-purple-500 rounded-lg flex items-center justify-center text-white font-bold text-lg">
                                                <?= strtoupper(substr($product['name'], 0, 2)) ?>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($product['name']) ?></div>
                                            <div class="text-sm text-gray-500">SKU: <?= htmlspecialchars($product['sku']) ?></div>
                                            <?php if ($product['description']): ?>
                                                <div class="text-xs text-gray-400 max-w-xs truncate"><?= htmlspecialchars($product['description']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-semibold text-green-600"><?= formatCurrency($product['price']) ?></div>
                                    <div class="text-xs text-gray-500">Costo: <?= formatCurrency($product['cost']) ?></div>
                                    <div class="text-xs text-blue-600 font-medium">
                                        Margen: <?= $product['price'] > 0 ? round((($product['price'] - $product['cost']) / $product['price']) * 100, 1) : 0 ?>%
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-2">
                                        <div class="text-sm font-semibold text-gray-900"><?= $product['stock'] ?></div>
                                        <div class="text-xs text-gray-500">Mín: <?= $product['min_stock'] ?></div>
                                    </div>
                                    <?php if ($product['stock'] <= $product['min_stock']): ?>
                                        <div class="mt-1">
                                            <?php if ($product['stock'] == 0): ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i> Sin Stock
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    <i class="fas fa-exclamation-circle mr-1"></i> Stock Bajo
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-tag mr-1"></i>
                                        <?= htmlspecialchars($product['category']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($product['apply_tax']): ?>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                            <i class="fas fa-percentage mr-1"></i>
                                            <?= htmlspecialchars($product['tax_rate'] ?: '19.00') ?>%
                                        </span>
                                        <div class="text-xs text-gray-500 mt-1">
                                            <?= formatCurrency($product['price'] * (($product['tax_rate'] ?: 19.00) / 100)) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                            <i class="fas fa-minus mr-1"></i>
                                            Sin impuesto
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?php if ($product['supplier_name']): ?>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            <i class="fas fa-truck mr-1"></i>
                                            <?= htmlspecialchars($product['supplier_name']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-gray-400">Sin proveedor</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-2">
                                        <button onclick="editProduct(<?= htmlspecialchars(json_encode($product)) ?>)" 
                                                class="bg-blue-500 hover:bg-blue-600 text-white p-2 rounded-lg transition-colors transform hover:scale-105">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="adjustStock(<?= $product['id'] ?>)" 
                                                class="bg-green-500 hover:bg-green-600 text-white p-2 rounded-lg transition-colors transform hover:scale-105">
                                            <i class="fas fa-boxes"></i>
                                        </button>
                                        <button onclick="deleteProduct(<?= $product['id'] ?>)" 
                                                class="bg-red-500 hover:bg-red-600 text-white p-2 rounded-lg transition-colors transform hover:scale-105">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal para crear/editar producto -->
<div id="productModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-2xl shadow-2xl rounded-xl bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-2xl font-bold text-gray-900" id="modalTitle">Nuevo Producto</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="productForm" method="POST" class="space-y-4">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id" id="productId">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                            <i class="fas fa-tag text-blue-500 mr-1"></i>Nombre *
                        </label>
                        <input type="text" name="name" id="name" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="sku">
                            <i class="fas fa-barcode text-green-500 mr-1"></i>SKU *
                        </label>
                        <input type="text" name="sku" id="sku" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
                    </div>
                </div>
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="description">
                        <i class="fas fa-align-left text-purple-500 mr-1"></i>Descripción
                    </label>
                    <textarea name="description" id="description" rows="3"
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all"></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="price">
                            <i class="fas fa-dollar-sign text-green-500 mr-1"></i>Precio de Venta *
                        </label>
                        <input type="text" name="price" id="price" required placeholder="Ingrese el monto"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="cost">
                            <i class="fas fa-coins text-yellow-500 mr-1"></i>Costo *
                        </label>
                        <input type="text" name="cost" id="cost" required placeholder="Ingrese el monto"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-transparent transition-all">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="stock">
                            <i class="fas fa-boxes text-blue-500 mr-1"></i>Stock Actual *
                        </label>
                        <input type="number" name="stock" id="stock" min="0" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="min_stock">
                            <i class="fas fa-exclamation-triangle text-orange-500 mr-1"></i>Stock Mínimo *
                        </label>
                        <input type="number" name="min_stock" id="min_stock" min="0" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="category">
                            <i class="fas fa-tags text-indigo-500 mr-1"></i>Categoría *
                        </label>
                        <input type="text" name="category" id="category" required list="categories"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all">
                        <datalist id="categories">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="supplier_id">
                            <i class="fas fa-truck text-gray-500 mr-1"></i>Proveedor
                        </label>
                        <select name="supplier_id" id="supplier_id"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-500 focus:border-transparent transition-all">
                            <option value="">Sin proveedor</option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?= $supplier['id'] ?>"><?= htmlspecialchars($supplier['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Configuración de Impuestos -->
                <div class="border-t pt-4">
                    <div class="flex items-center mb-4">
                        <input type="checkbox" name="apply_tax" id="apply_tax" 
                               class="h-5 w-5 text-red-600 focus:ring-red-500 border-gray-300 rounded"
                               onchange="toggleTaxFields()">
                        <label for="apply_tax" class="ml-3 block text-sm font-semibold text-gray-700">
                            <i class="fas fa-percentage text-red-500 mr-2"></i>Aplicar Impuesto (I.V.A.)
                        </label>
                    </div>
                    
                    <div id="taxFields" class="grid grid-cols-1 md:grid-cols-2 gap-4 hidden">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="tax_rate">
                                <i class="fas fa-calculator text-red-500 mr-1"></i>Tasa de Impuesto (%)
                            </label>
                            <input type="number" name="tax_rate" id="tax_rate" 
                                   step="0.01" min="0" max="100" placeholder="19.00"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent transition-all">
                            <p class="text-xs text-gray-500 mt-1">Dejar vacío para usar la tasa por defecto</p>
                        </div>
                        
                        <div class="flex items-end">
                            <div class="bg-red-50 p-3 rounded-lg w-full">
                                <div class="text-sm text-red-700 font-semibold">
                                    <i class="fas fa-info-circle mr-1"></i>Información del Impuesto
                                </div>
                                <div class="text-xs text-red-600 mt-1">
                                    El impuesto se calculará automáticamente sobre el precio de venta
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center justify-end space-x-3 pt-4 border-t">
                    <button type="button" onclick="closeModal()" 
                            class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold transition-colors">
                        <i class="fas fa-times mr-2"></i>Cancelar
                    </button>
                    <button type="submit" 
                            class="bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white px-6 py-3 rounded-lg font-semibold transition-all transform hover:scale-105 shadow-lg">
                        <i class="fas fa-save mr-2"></i>Guardar Producto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para ajustar stock -->
<div id="stockModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-md shadow-2xl rounded-xl bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-900">📦 Ajustar Stock</h3>
                <button onclick="closeStockModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="stockForm" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="adjust_stock">
                <input type="hidden" name="id" id="stockProductId">
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="adjustment">
                        <i class="fas fa-plus-minus text-blue-500 mr-1"></i>Ajuste de Stock
                    </label>
                    <input type="number" name="adjustment" id="adjustment" required placeholder="+10 o -5"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    <p class="text-xs text-gray-500 mt-1">Usa números positivos para agregar, negativos para restar</p>
                </div>
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="reason">
                        <i class="fas fa-comment text-green-500 mr-1"></i>Motivo del Ajuste
                    </label>
                    <textarea name="reason" id="reason" rows="3" required placeholder="Ej: Compra de proveedor, Venta, Ajuste de inventario..."
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all"></textarea>
                </div>
                
                <div class="flex items-center justify-end space-x-3 pt-4 border-t">
                    <button type="button" onclick="closeStockModal()" 
                            class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors">
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors">
                        <i class="fas fa-check mr-2"></i>Ajustar Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Búsqueda y filtros
document.getElementById('searchInput').addEventListener('input', function() {
    applyFilters();
});

document.getElementById('categoryFilter').addEventListener('change', function() {
    applyFilters();
});

document.getElementById('stockFilter').addEventListener('change', function() {
    applyFilters();
});

function applyFilters() {
    const searchTerm = document.getElementById('searchInput').value;
    const category = document.getElementById('categoryFilter').value;
    const stock = document.getElementById('stockFilter').value;
    
    let url = '?module=products';
    if (searchTerm) url += '&search=' + encodeURIComponent(searchTerm);
    if (category) url += '&category=' + encodeURIComponent(category);
    if (stock) url += '&stock=' + encodeURIComponent(stock);
    
    window.location.href = url;
}

// Funciones del modal de productos
function openModal() {
    document.getElementById('productModal').classList.remove('hidden');
    document.getElementById('modalTitle').textContent = 'Nuevo Producto';
    document.getElementById('formAction').value = 'create';
    document.getElementById('productForm').reset();
    
    // Generar SKU automáticamente
    if (!document.getElementById('sku').value) {
        document.getElementById('sku').value = 'PROD-' + Math.random().toString(36).substr(2, 8).toUpperCase();
    }
    
    // Agregar validación de campos de precio
    setupPriceValidation();
}

function closeModal() {
    document.getElementById('productModal').classList.add('hidden');
    // Limpiar campos de impuesto al cerrar
    document.getElementById('apply_tax').checked = false;
    document.getElementById('tax_rate').value = '';
    toggleTaxFields();
}

// Función para mostrar/ocultar campos de impuesto
function toggleTaxFields() {
    const applyTax = document.getElementById('apply_tax');
    const taxFields = document.getElementById('taxFields');
    
    if (applyTax.checked) {
        taxFields.classList.remove('hidden');
        // Establecer tasa por defecto si está vacía
        const taxRate = document.getElementById('tax_rate');
        if (!taxRate.value) {
            // Obtener tasa por defecto del sistema (se puede implementar con AJAX)
            taxRate.value = '19.00';
        }
    } else {
        taxFields.classList.add('hidden');
        document.getElementById('tax_rate').value = '';
    }
}

function editProduct(product) {
    document.getElementById('modalTitle').textContent = 'Editar Producto';
    document.getElementById('formAction').value = 'update';
    document.getElementById('productId').value = product.id;
    document.getElementById('name').value = product.name;
    document.getElementById('description').value = product.description;
    document.getElementById('price').value = product.price;
    document.getElementById('cost').value = product.cost;
    document.getElementById('stock').value = product.stock;
    document.getElementById('min_stock').value = product.min_stock;
    document.getElementById('sku').value = product.sku;
    document.getElementById('category').value = product.category;
    document.getElementById('supplier_id').value = product.supplier_id || '';
    
    // Configurar campos de impuesto
    if (product.apply_tax) {
        document.getElementById('apply_tax').checked = true;
        document.getElementById('tax_rate').value = product.tax_rate || '';
        toggleTaxFields();
    } else {
        document.getElementById('apply_tax').checked = false;
        document.getElementById('tax_rate').value = '';
        toggleTaxFields();
    }
    
    openModal();
    
    // Agregar validación de campos de precio
    setupPriceValidation();
}

// Funciones del modal de stock
function adjustStock(productId) {
    document.getElementById('stockProductId').value = productId;
    document.getElementById('stockModal').classList.remove('hidden');
    document.getElementById('stockForm').reset();
}

function closeStockModal() {
    document.getElementById('stockModal').classList.add('hidden');
}

function deleteProduct(id) {
    if (confirm('¿Está seguro de que desea eliminar este producto? Esta acción no se puede deshacer.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Cerrar modales al hacer clic fuera
document.getElementById('productModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

document.getElementById('stockModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeStockModal();
    }
});

// Función para validar campos de precio
function setupPriceValidation() {
    const priceInput = document.getElementById('price');
    const costInput = document.getElementById('cost');
    
    // Validar precio de venta
    priceInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/[^0-9.]/g, '');
        
        // Solo permitir un punto decimal
        const parts = value.split('.');
        if (parts.length > 2) {
            value = parts[0] + '.' + parts.slice(1).join('');
        }
        
        // Limitar a 2 decimales
        if (parts.length === 2 && parts[1].length > 2) {
            value = parts[0] + '.' + parts[1].substring(0, 2);
        }
        
        e.target.value = value;
    });
    
    // Validar costo
    costInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/[^0-9.]/g, '');
        
        // Solo permitir un punto decimal
        const parts = value.split('.');
        if (parts.length > 2) {
            value = parts[0] + '.' + parts.slice(1).join('');
        }
        
        // Limitar a 2 decimales
        if (parts.length === 2 && parts[1].length > 2) {
            value = parts[0] + '.' + parts[1].substring(0, 2);
        }
        
        e.target.value = value;
    });
}

// Auto-hide mensajes de éxito/error después de 5 segundos
setTimeout(function() {
    const messages = document.querySelectorAll('.animate-pulse');
    messages.forEach(function(message) {
        message.style.display = 'none';
    });
}, 5000);
</script>

