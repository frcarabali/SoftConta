<?php
// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_account':
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'account_number' => sanitizeInput($_POST['account_number']),
                    'bank_name' => sanitizeInput($_POST['bank_name']),
                    'balance' => (float)$_POST['balance']
                ];
                
                if (insert('bank_accounts', $data)) {
                    logAudit('CREATE', 'bank_accounts', 'new', null, $data);
                    $success = "Cuenta bancaria creada exitosamente";
                } else {
                    $error = "Error al crear la cuenta bancaria";
                }
                break;
                
            case 'create_transaction':
                $data = [
                    'type' => $_POST['type'],
                    'amount' => (float)$_POST['amount'],
                    'description' => sanitizeInput($_POST['description']),
                    'category' => sanitizeInput($_POST['category']),
                    'account_id' => (int)$_POST['account_id'],
                    'date' => $_POST['date']
                ];
                
                if (insert('transactions', $data)) {
                    // Actualizar balance de la cuenta
                    $account = getSingle("SELECT * FROM bank_accounts WHERE id = ?", [$data['account_id']]);
                    $newBalance = $data['type'] === 'income' ? 
                        $account['balance'] + $data['amount'] : 
                        $account['balance'] - $data['amount'];
                    
                    update('bank_accounts', ['balance' => $newBalance], 'id = ?', [$data['account_id']]);
                    
                    logAudit('CREATE', 'transactions', 'new', null, $data);
                    $success = "Transacción registrada exitosamente";
                } else {
                    $error = "Error al registrar la transacción";
                }
                break;
                
            case 'delete_transaction':
                $id = (int)$_POST['id'];
                $transaction = getSingle("SELECT * FROM transactions WHERE id = ?", [$id]);
                
                if ($transaction) {
                    // Revertir balance de la cuenta
                    $account = getSingle("SELECT * FROM bank_accounts WHERE id = ?", [$transaction['account_id']]);
                    $newBalance = $transaction['type'] === 'income' ? 
                        $account['balance'] - $transaction['amount'] : 
                        $account['balance'] + $transaction['amount'];
                    
                    update('bank_accounts', ['balance' => $newBalance], 'id = ?', [$transaction['account_id']]);
                    
                    if (delete('transactions', 'id = ?', [$id])) {
                        logAudit('DELETE', 'transactions', $id, $transaction, null);
                        $success = "Transacción eliminada exitosamente";
                    } else {
                        $error = "Error al eliminar la transacción";
                    }
                }
                break;
        }
    }
}

// Obtener datos
$accounts = getAll("SELECT * FROM bank_accounts ORDER BY name");
$transactions = getAll("SELECT t.*, ba.name as account_name FROM transactions t LEFT JOIN bank_accounts ba ON t.account_id = ba.id ORDER BY t.date DESC, t.created_at DESC LIMIT 50");

// Calcular totales
$totalIncome = 0;
$totalExpenses = 0;
$totalBalance = 0;

foreach ($accounts as $account) {
    $totalBalance += $account['balance'];
}

foreach ($transactions as $transaction) {
    if ($transaction['type'] === 'income') {
        $totalIncome += $transaction['amount'];
    } else {
        $totalExpenses += $transaction['amount'];
    }
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <h2 class="text-2xl font-bold text-gray-900">Gestión Financiera</h2>
        <div class="flex space-x-2">
            <button onclick="openAccountModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg flex items-center space-x-2 hover:bg-green-700 transition-colors">
                <i class="fas fa-plus"></i>
                <span>Nueva Cuenta</span>
            </button>
            <button onclick="openTransactionModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center space-x-2 hover:bg-blue-700 transition-colors">
                <i class="fas fa-plus"></i>
                <span>Nueva Transacción</span>
            </button>
        </div>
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

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Balance Total</p>
                    <p class="text-2xl font-bold text-gray-900"><?= formatCurrency($totalBalance) ?></p>
                </div>
                <div class="p-3 rounded-full bg-blue-500">
                    <i class="fas fa-dollar-sign text-white text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Ingresos</p>
                    <p class="text-2xl font-bold text-green-600"><?= formatCurrency($totalIncome) ?></p>
                </div>
                <div class="p-3 rounded-full bg-green-500">
                    <i class="fas fa-arrow-up text-white text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Gastos</p>
                    <p class="text-2xl font-bold text-red-600"><?= formatCurrency($totalExpenses) ?></p>
                </div>
                <div class="p-3 rounded-full bg-red-500">
                    <i class="fas fa-arrow-down text-white text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Cuentas Bancarias -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Cuentas Bancarias</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php if (empty($accounts)): ?>
                <p class="text-gray-500 text-center col-span-full py-4">No hay cuentas bancarias registradas</p>
            <?php else: ?>
                <?php foreach ($accounts as $account): ?>
                    <div class="border rounded-lg p-4 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="font-medium text-gray-900"><?= htmlspecialchars($account['name']) ?></h4>
                            <span class="text-sm text-gray-500"><?= htmlspecialchars($account['bank_name']) ?></span>
                        </div>
                        <p class="text-sm text-gray-600 mb-1">Cuenta: <?= htmlspecialchars($account['account_number']) ?></p>
                        <p class="text-lg font-bold text-gray-900"><?= formatCurrency($account['balance']) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Transacciones Recientes -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Transacciones Recientes</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Descripción</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Monto</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cuenta</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">No hay transacciones registradas</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $transaction): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= formatDate($transaction['date']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= htmlspecialchars($transaction['description']) ?></div>
                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($transaction['category']) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $transaction['type'] === 'income' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                        <?= $transaction['type'] === 'income' ? 'Ingreso' : 'Gasto' ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm font-medium <?= $transaction['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?>">
                                        <?= $transaction['type'] === 'income' ? '+' : '-' ?><?= formatCurrency($transaction['amount']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= htmlspecialchars($transaction['account_name']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="deleteTransaction(<?= $transaction['id'] ?>)" 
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

<!-- Modal para crear cuenta bancaria -->
<div id="accountModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Nueva Cuenta Bancaria</h3>
            <form id="accountForm" method="POST">
                <input type="hidden" name="action" value="create_account">
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="account_name">Nombre de la Cuenta *</label>
                    <input type="text" name="name" id="account_name" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="account_number">Número de Cuenta *</label>
                    <input type="text" name="account_number" id="account_number" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="bank_name">Nombre del Banco *</label>
                    <input type="text" name="bank_name" id="bank_name" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="balance">Balance Inicial *</label>
                    <input type="number" name="balance" id="balance" step="0.01" min="0" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="flex items-center justify-end space-x-3">
                    <button type="button" onclick="closeAccountModal()" 
                            class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                        Cancelar
                    </button>
                    <button type="submit" 
                            class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para crear transacción -->
<div id="transactionModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Nueva Transacción</h3>
            <form id="transactionForm" method="POST">
                <input type="hidden" name="action" value="create_transaction">
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="transaction_type">Tipo *</label>
                    <select name="type" id="transaction_type" required
                            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        <option value="income">Ingreso</option>
                        <option value="expense">Gasto</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="amount">Monto *</label>
                    <input type="number" name="amount" id="amount" step="0.01" min="0.01" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="description">Descripción *</label>
                    <input type="text" name="description" id="description" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="category">Categoría *</label>
                    <input type="text" name="category" id="category" required
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="account_id">Cuenta *</label>
                    <select name="account_id" id="account_id" required
                            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        <option value="">Seleccionar cuenta</option>
                        <?php foreach ($accounts as $account): ?>
                            <option value="<?= $account['id'] ?>"><?= htmlspecialchars($account['name']) ?> - <?= htmlspecialchars($account['bank_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="date">Fecha *</label>
                    <input type="date" name="date" id="date" required value="<?= date('Y-m-d') ?>"
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="flex items-center justify-end space-x-3">
                    <button type="button" onclick="closeTransactionModal()" 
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
// Funciones de los modales
function openAccountModal() {
    document.getElementById('accountModal').classList.remove('hidden');
}

function closeAccountModal() {
    document.getElementById('accountModal').classList.add('hidden');
}

function openTransactionModal() {
    document.getElementById('transactionModal').classList.remove('hidden');
}

function closeTransactionModal() {
    document.getElementById('transactionModal').classList.add('hidden');
}

function deleteTransaction(id) {
    if (confirm('¿Está seguro de que desea eliminar esta transacción?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_transaction">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Cerrar modales al hacer clic fuera
document.getElementById('accountModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAccountModal();
    }
});

document.getElementById('transactionModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeTransactionModal();
    }
});
</script>
