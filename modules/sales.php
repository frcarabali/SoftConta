<?php
// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_sale':
                $client_id = (int)$_POST['client_id'];
                $items = json_decode($_POST['items'], true);
                $total = (float)$_POST['total'];
                $status = sanitizeInput($_POST['status']);
                
                if (empty($items)) {
                    $error = "❌ El carrito está vacío";
                } else {
                    // Crear la venta
                    $sale_data = [
                        'client_id' => $client_id,
                        'total' => $total,
                        'status' => $status,
                        'date' => date('Y-m-d')
                    ];
                    
                    if (insert('sales', $sale_data)) {
                        $sale_id = $pdo->lastInsertId();
                        
                        // Crear items de venta
                        foreach ($items as $item) {
                            $item_data = [
                                'sale_id' => $sale_id,
                                'product_id' => $item['product_id'],
                                'quantity' => $item['quantity'],
                                'price' => $item['price'],
                                'total' => $item['subtotal']
                            ];
                            insert('sale_items', $item_data);
                            
                            // Actualizar stock
                            $current_stock = getSingle("SELECT stock FROM products WHERE id = ?", [$item['product_id']])['stock'];
                            $new_stock = $current_stock - $item['quantity'];
                            update('products', ['stock' => $new_stock], 'id = ?', [$item['product_id']]);
                        }
                        
                        logAudit('CREATE', 'sales', $sale_id, null, $sale_data);
                        $success = "🎉 Venta creada exitosamente - ID: #$sale_id";
                    } else {
                        $error = "❌ Error al crear la venta";
                    }
                }
                break;
                
            case 'update_status':
                $sale_id = (int)$_POST['sale_id'];
                $new_status = sanitizeInput($_POST['status']);
                
                if (update('sales', ['status' => $new_status], 'id = ?', [$sale_id])) {
                    logAudit('UPDATE_STATUS', 'sales', $sale_id, null, ['status' => $new_status]);
                    $success = "✅ Estado de la venta actualizado a: " . ucfirst($new_status);
                } else {
                    $error = "❌ Error al actualizar el estado";
                }
                break;
                
            case 'delete_sale':
                $sale_id = (int)$_POST['sale_id'];
                $sale = getSingle("SELECT * FROM sales WHERE id = ?", [$sale_id]);
                
                if (delete('sales', 'id = ?', [$sale_id])) {
                    logAudit('DELETE', 'sales', $sale_id, $sale, null);
                    $success = "🗑️ Venta eliminada exitosamente";
                } else {
                    $error = "❌ Error al eliminar la venta";
                }
                break;
        }
    }
}

// Obtener datos
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if ($search) {
    $where_conditions[] = "(c.name LIKE ? OR c.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter) {
    $where_conditions[] = "s.status = ?";
    $params[] = $status_filter;
}

if ($date_filter) {
    $where_conditions[] = "s.date = ?";
    $params[] = $date_filter;
}

$where_clause = implode(' AND ', $where_conditions);
$sales = getAll("SELECT s.*, c.name as client_name, c.email as client_email, 
                        (SELECT COUNT(*) FROM sale_items si WHERE si.sale_id = s.id) as items_count
                 FROM sales s 
                 LEFT JOIN clients c ON s.client_id = c.id 
                 WHERE $where_clause 
                 ORDER BY s.date DESC, s.id DESC", $params);

$clients = getAll("SELECT * FROM clients ORDER BY name");
$products = getAll("SELECT * FROM products WHERE stock > 0 ORDER BY name");

// Estadísticas de ventas
$total_sales = count($sales);
$completed_sales = 0;
$pending_sales = 0;
$total_revenue = 0;

foreach ($sales as $sale) {
    if ($sale['status'] === 'completed') $completed_sales++;
    if ($sale['status'] === 'pending') $pending_sales++;
    $total_revenue += $sale['total'];
}
?>

<div class="space-y-6">
    <!-- Header con estadísticas -->
    <div class="bg-gradient-to-r from-green-600 to-emerald-600 rounded-xl p-6 text-white">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <h2 class="text-3xl font-bold">🛒 Gestión de Ventas</h2>
                <p class="text-green-100 mt-1">Administra tus ventas y pedidos de manera eficiente</p>
            </div>
            <button onclick="openSaleModal()" class="bg-yellow-400 hover:bg-yellow-300 text-gray-900 px-6 py-3 rounded-xl font-semibold flex items-center space-x-2 transition-all transform hover:scale-105 shadow-lg">
                <i class="fas fa-plus text-xl"></i>
                <span>Nueva Venta</span>
            </button>
        </div>
        
        <!-- Cards de estadísticas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold"><?= $total_sales ?></div>
                <div class="text-green-100 text-sm">Total Ventas</div>
            </div>
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-green-300"><?= $completed_sales ?></div>
                <div class="text-green-100 text-sm">Completadas</div>
            </div>
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-yellow-300"><?= $pending_sales ?></div>
                <div class="text-green-100 text-sm">Pendientes</div>
            </div>
            <div class="bg-white/20 backdrop-blur-sm rounded-lg p-4 text-center">
                <div class="text-2xl font-bold text-emerald-300"><?= formatCurrency($total_revenue) ?></div>
                <div class="text-green-100 text-sm">Ingresos Totales</div>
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
                <input type="text" id="searchInput" placeholder="Buscar por cliente..." 
                       value="<?= htmlspecialchars($search) ?>"
                       class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
            </div>
            
            <div>
                <select id="statusFilter" class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
                    <option value="">Todos los estados</option>
                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pendiente</option>
                    <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completada</option>
                    <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelada</option>
                </select>
            </div>

            <div>
                <input type="date" id="dateFilter" value="<?= htmlspecialchars($date_filter) ?>"
                       class="w-full px-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
            </div>
        </div>
    </div>

    <!-- Tabla de ventas -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Venta</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Cliente</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Estado</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Fecha</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($sales)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="text-gray-500">
                                    <i class="fas fa-shopping-cart text-4xl mb-4 block"></i>
                                    <p class="text-lg">No hay ventas registradas</p>
                                    <p class="text-sm">Comienza creando tu primera venta</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sales as $sale): ?>
                            <tr class="hover:bg-gradient-to-r hover:from-green-50 hover:to-emerald-50 transition-all duration-200">
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <div class="flex-shrink-0">
                                            <div class="w-12 h-12 bg-gradient-to-br from-green-400 to-emerald-500 rounded-lg flex items-center justify-center text-white font-bold text-lg">
                                                #<?= $sale['id'] ?>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">Venta #<?= $sale['id'] ?></div>
                                            <div class="text-sm text-gray-500"><?= $sale['items_count'] ?> productos</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div>
                                        <div class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($sale['client_name']) ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($sale['client_email']) ?></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-lg font-bold text-green-600"><?= formatCurrency($sale['total']) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <?php
                                    $status_colors = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'completed' => 'bg-green-100 text-green-800',
                                        'cancelled' => 'bg-red-100 text-red-800'
                                    ];
                                    $status_icons = [
                                        'pending' => 'fas fa-clock',
                                        'completed' => 'fas fa-check-circle',
                                        'cancelled' => 'fas fa-times-circle'
                                    ];
                                    ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?= $status_colors[$sale['status']] ?>">
                                        <i class="<?= $status_icons[$sale['status']] ?> mr-1"></i>
                                        <?= ucfirst($sale['status']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?= formatDate($sale['date']) ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-2">
                                        <button onclick="viewSale(<?= $sale['id'] ?>)" 
                                                class="bg-blue-500 hover:bg-blue-600 text-white p-2 rounded-lg transition-colors transform hover:scale-105">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button onclick="editSaleStatus(<?= $sale['id'] ?>, '<?= $sale['status'] ?>')" 
                                                class="bg-yellow-500 hover:bg-yellow-600 text-white p-2 rounded-lg transition-colors transform hover:scale-105">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deleteSale(<?= $sale['id'] ?>)" 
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

<!-- Modal para crear nueva venta -->
<div id="saleModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-4xl shadow-2xl rounded-xl bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-2xl font-bold text-gray-900">🛒 Nueva Venta</h3>
                <button onclick="closeSaleModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="saleForm" method="POST" class="space-y-6">
                <input type="hidden" name="action" value="create_sale">
                <input type="hidden" name="items" id="cartItems">
                <input type="hidden" name="total" id="cartTotal">
                
                <!-- Selección de cliente -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="client_id">
                            <i class="fas fa-user text-blue-500 mr-1"></i>Cliente *
                        </label>
                        <select name="client_id" id="client_id" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                            <option value="">Seleccionar cliente</option>
                            <?php foreach ($clients as $client): ?>
                                <option value="<?= $client['id'] ?>"><?= htmlspecialchars($client['name']) ?> - <?= htmlspecialchars($client['email']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="status">
                            <i class="fas fa-flag text-green-500 mr-1"></i>Estado *
                        </label>
                        <select name="status" id="status" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
                            <option value="pending">Pendiente</option>
                            <option value="completed">Completada</option>
                            <option value="cancelled">Cancelada</option>
                        </select>
                    </div>
                </div>
                
                <!-- Carrito de compras -->
                <div class="border rounded-lg p-4">
                    <h4 class="text-lg font-semibold text-gray-800 mb-4">🛍️ Productos</h4>
                    
                    <!-- Agregar producto -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                        <div class="md:col-span-2">
                            <select id="productSelect" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Seleccionar producto</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= $product['id'] ?>" data-price="<?= $product['price'] ?>" data-stock="<?= $product['stock'] ?>">
                                        <?= htmlspecialchars($product['name']) ?> - Stock: <?= $product['stock'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <input type="number" id="quantityInput" min="1" placeholder="Cantidad" value="1"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <button type="button" onclick="addToCart()" 
                                    class="w-full bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors">
                                <i class="fas fa-plus mr-2"></i>Agregar
                            </button>
                        </div>
                    </div>
                    
                    <!-- Lista del carrito -->
                    <div id="cartList" class="space-y-2">
                        <!-- Los items se agregarán aquí dinámicamente -->
                    </div>
                    
                    <!-- Total del carrito -->
                    <div class="border-t pt-4 mt-4">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-semibold text-gray-800">Total:</span>
                            <span class="text-2xl font-bold text-green-600" id="cartTotalDisplay">$0.00</span>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center justify-end space-x-3 pt-4 border-t">
                    <button type="button" onclick="closeSaleModal()" 
                            class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold transition-colors">
                        <i class="fas fa-times mr-2"></i>Cancelar
                    </button>
                    <button type="submit" id="submitSale" disabled
                            class="bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white px-6 py-3 rounded-lg font-semibold transition-all transform hover:scale-105 shadow-lg disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-save mr-2"></i>Crear Venta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para editar estado -->
<div id="statusModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-10 mx-auto p-5 border w-full max-w-md shadow-2xl rounded-xl bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-900">✏️ Editar Estado</h3>
                <button onclick="closeStatusModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="statusForm" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="sale_id" id="statusSaleId">
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="newStatus">
                        <i class="fas fa-flag text-blue-500 mr-1"></i>Nuevo Estado
                    </label>
                    <select name="status" id="newStatus" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        <option value="pending">Pendiente</option>
                        <option value="completed">Completada</option>
                        <option value="cancelled">Cancelada</option>
                    </select>
                </div>
                
                <div class="flex items-center justify-end space-x-3 pt-4 border-t">
                    <button type="button" onclick="closeStatusModal()" 
                            class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors">
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg font-semibold transition-colors">
                        <i class="fas fa-save mr-2"></i>Actualizar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Variables globales del carrito
let cart = [];
let cartTotal = 0;

// Búsqueda y filtros
document.getElementById('searchInput').addEventListener('input', function() {
    applyFilters();
});

document.getElementById('statusFilter').addEventListener('change', function() {
    applyFilters();
});

document.getElementById('dateFilter').addEventListener('change', function() {
    applyFilters();
});

function applyFilters() {
    const searchTerm = document.getElementById('searchInput').value;
    const status = document.getElementById('statusFilter').value;
    const date = document.getElementById('dateFilter').value;
    
    let url = '?module=sales';
    if (searchTerm) url += '&search=' + encodeURIComponent(searchTerm);
    if (status) url += '&status=' + encodeURIComponent(status);
    if (date) url += '&date=' + encodeURIComponent(date);
    
    window.location.href = url;
}

// Funciones del carrito
function addToCart() {
    const productSelect = document.getElementById('productSelect');
    const quantityInput = document.getElementById('quantityInput');
    
    if (!productSelect.value || !quantityInput.value) {
        alert('Por favor selecciona un producto y especifica la cantidad');
        return;
    }
    
    const selectedOption = productSelect.options[productSelect.selectedIndex];
    const productId = productSelect.value;
    const productName = selectedOption.text;
    const price = parseFloat(selectedOption.dataset.price);
    const stock = parseInt(selectedOption.dataset.stock);
    const quantity = parseInt(quantityInput.value);
    
    if (quantity > stock) {
        alert('La cantidad excede el stock disponible');
        return;
    }
    
    if (quantity <= 0) {
        alert('La cantidad debe ser mayor a 0');
        return;
    }
    
    // Verificar si el producto ya está en el carrito
    const existingItem = cart.find(item => item.product_id == productId);
    if (existingItem) {
        existingItem.quantity += quantity;
        existingItem.subtotal = existingItem.quantity * existingItem.price;
    } else {
        cart.push({
            product_id: productId,
            product_name: productName,
            price: price,
            quantity: quantity,
            subtotal: price * quantity
        });
    }
    
    updateCartDisplay();
    productSelect.value = '';
    quantityInput.value = 1;
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
}

function updateCartDisplay() {
    const cartList = document.getElementById('cartList');
    const cartTotalDisplay = document.getElementById('cartTotalDisplay');
    const submitButton = document.getElementById('submitSale');
    
    cartList.innerHTML = '';
    cartTotal = 0;
    
    cart.forEach((item, index) => {
        cartTotal += item.subtotal;
        
        const itemElement = document.createElement('div');
        itemElement.className = 'flex items-center justify-between p-3 bg-gray-50 rounded-lg';
        itemElement.innerHTML = `
            <div class="flex-1">
                <div class="font-medium text-gray-900">${item.product_name}</div>
                <div class="text-sm text-gray-500">Cantidad: ${item.quantity} × $${item.price.toFixed(2)}</div>
            </div>
            <div class="flex items-center space-x-2">
                <span class="font-semibold text-green-600">$${item.subtotal.toFixed(2)}</span>
                <button type="button" onclick="removeFromCart(${index})" 
                        class="text-red-500 hover:text-red-700">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        cartList.appendChild(itemElement);
    });
    
    cartTotalDisplay.textContent = `$${cartTotal.toFixed(2)}`;
    
    // Actualizar campos ocultos
    document.getElementById('cartItems').value = JSON.stringify(cart);
    document.getElementById('cartTotal').value = cartTotal.toFixed(2);
    
    // Habilitar/deshabilitar botón de envío
    submitButton.disabled = cart.length === 0;
}

// Funciones del modal de ventas
function openSaleModal() {
    document.getElementById('saleModal').classList.remove('hidden');
    cart = [];
    updateCartDisplay();
}

function closeSaleModal() {
    document.getElementById('saleModal').classList.add('hidden');
}

// Funciones del modal de estado
function editSaleStatus(saleId, currentStatus) {
    document.getElementById('statusSaleId').value = saleId;
    document.getElementById('newStatus').value = currentStatus;
    document.getElementById('statusModal').classList.remove('hidden');
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.add('hidden');
}

function viewSale(saleId) {
    // Implementar vista detallada de la venta
    alert('Vista detallada de la venta #' + saleId + ' - Funcionalidad en desarrollo');
}

function deleteSale(saleId) {
    if (confirm('¿Está seguro de que desea eliminar esta venta? Esta acción no se puede deshacer.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_sale">
            <input type="hidden" name="sale_id" value="${saleId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Cerrar modales al hacer clic fuera
document.getElementById('saleModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeSaleModal();
    }
});

document.getElementById('statusModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeStatusModal();
    }
});

// Auto-hide mensajes de éxito/error después de 5 segundos
setTimeout(function() {
    const messages = document.querySelectorAll('.animate-pulse');
    messages.forEach(function(message) {
        message.style.display = 'none';
    });
}, 5000);
</script>
