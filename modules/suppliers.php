<?php
// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'email' => sanitizeInput($_POST['email']),
                    'phone' => sanitizeInput($_POST['phone']),
                    'address' => sanitizeInput($_POST['address']),
                    'company' => sanitizeInput($_POST['company'])
                ];
                
                if (insert('suppliers', $data)) {
                    logAudit('CREATE', 'suppliers', 'new', null, $data);
                    $success = "Proveedor creado exitosamente";
                } else {
                    $error = "Error al crear el proveedor";
                }
                break;
                
            case 'update':
                $id = (int)$_POST['id'];
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'email' => sanitizeInput($_POST['email']),
                    'phone' => sanitizeInput($_POST['phone']),
                    'address' => sanitizeInput($_POST['address']),
                    'company' => sanitizeInput($_POST['company'])
                ];
                
                if (update('suppliers', $data, 'id = ?', [$id])) {
                    logAudit('UPDATE', 'suppliers', $id, null, $data);
                    $success = "Proveedor actualizado exitosamente";
                } else {
                    $error = "Error al actualizar el proveedor";
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                $supplier = getSingle("SELECT * FROM suppliers WHERE id = ?", [$id]);
                
                // Verificar si tiene productos asociados
                $productsCount = getSingle("SELECT COUNT(*) as count FROM products WHERE supplier_id = ?", [$id]);
                
                if ($productsCount['count'] > 0) {
                    $error = "No se puede eliminar el proveedor porque tiene productos asociados";
                } else {
                    if (delete('suppliers', 'id = ?', [$id])) {
                        logAudit('DELETE', 'suppliers', $id, $supplier, null);
                        $success = "Proveedor eliminado exitosamente";
                    } else {
                        $error = "Error al eliminar el proveedor";
                    }
                }
                break;
        }
    }
}

// Obtener proveedores
$search = $_GET['search'] ?? '';
$suppliers = getAll("SELECT * FROM suppliers WHERE name LIKE ? OR email LIKE ? OR company LIKE ? ORDER BY name", 
                   ["%$search%", "%$search%", "%$search%"]);
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <h2 class="text-2xl font-bold text-gray-900">Gestión de Proveedores</h2>
        <button onclick="openModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center space-x-2 hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus"></i>
            <span>Nuevo Proveedor</span>
        </button>
    </div>

    <!-- Mensajes -->
    <?php if (isset($success)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
            <?= $success ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="relative">
        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
        <input type="text" id="searchInput" placeholder="Buscar proveedores..." 
               value="<?= htmlspecialchars($search) ?>"
               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
    </div>

    <!-- Suppliers Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Proveedor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contacto</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Empresa</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Productos</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($suppliers)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No hay proveedores registrados</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($suppliers as $supplier): ?>
                            <?php 
                            $productsCount = getSingle("SELECT COUNT(*) as count FROM products WHERE supplier_id = ?", [$supplier['id']]);
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div>
                                        <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($supplier['name']) ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($supplier['email']) ?></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= htmlspecialchars($supplier['phone']) ?></div>
                                    <?php if ($supplier['address']): ?>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($supplier['address']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= htmlspecialchars($supplier['company']) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <?= $productsCount['count'] ?> productos
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= formatDate($supplier['created_at']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="editSupplier(<?= htmlspecialchars(json_encode($supplier)) ?>)" 
                                            class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="deleteSupplier(<?= $supplier['id'] ?>)" 
                                            class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal para crear/editar proveedor -->
<div id="supplierModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4" id="modalTitle">Nuevo Proveedor</h3>
            <form id="supplierForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id" id="supplierId">
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="name">Nombre *</label>
                    <input type="text" name="name" id="name" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="email">Email *</label>
                    <input type="email" name="email" id="email" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="phone">Teléfono *</label>
                    <input type="text" name="phone" id="phone" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="address">Dirección</label>
                    <textarea name="address" id="address" rows="2"
                              class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"></textarea>
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="company">Empresa</label>
                    <input type="text" name="company" id="company"
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="flex items-center justify-end space-x-3">
                    <button type="button" onclick="closeModal()" 
                            class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Búsqueda en tiempo real
document.getElementById('searchInput').addEventListener('input', function() {
    const searchTerm = this.value;
    window.location.href = '?module=suppliers&search=' + encodeURIComponent(searchTerm);
});

// Funciones del modal
function openModal() {
    document.getElementById('supplierModal').classList.remove('hidden');
    document.getElementById('modalTitle').textContent = 'Nuevo Proveedor';
    document.getElementById('formAction').value = 'create';
    document.getElementById('supplierForm').reset();
}

function closeModal() {
    document.getElementById('supplierModal').classList.add('hidden');
}

function editSupplier(supplier) {
    document.getElementById('modalTitle').textContent = 'Editar Proveedor';
    document.getElementById('formAction').value = 'update';
    document.getElementById('supplierId').value = supplier.id;
    document.getElementById('name').value = supplier.name;
    document.getElementById('email').value = supplier.email;
    document.getElementById('phone').value = supplier.phone;
    document.getElementById('address').value = supplier.address;
    document.getElementById('company').value = supplier.company;
    openModal();
}

function deleteSupplier(id) {
    if (confirm('¿Está seguro de que desea eliminar este proveedor?')) {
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

// Cerrar modal al hacer clic fuera
document.getElementById('supplierModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});
</script>
