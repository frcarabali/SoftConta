<?php
// Script de prueba para el sistema de impuestos
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<!DOCTYPE html>";
echo "<html lang='es'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Prueba del Sistema de Impuestos - SoftConta 4.3.1</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css' rel='stylesheet'>";
echo "<link href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body class='bg-gray-100 p-8'>";

echo "<div class='max-w-6xl mx-auto'>";
echo "<h1 class='text-3xl font-bold text-center mb-8 text-red-600'>📊 Prueba del Sistema de Impuestos</h1>";
echo "<h2 class='text-xl text-center mb-6 text-gray-600'>SoftConta 4.3.1 - Sistema I.V.A.</h2>";

// Verificar configuración del sistema de impuestos
echo "<div class='bg-white rounded-lg shadow-lg p-6 mb-6'>";
echo "<h3 class='text-lg font-semibold mb-4 text-gray-800'>⚙️ Estado de la Configuración de Impuestos</h3>";

try {
    $config = getSystemConfig();
    
    if ($config) {
        echo "<div class='grid grid-cols-1 md:grid-cols-3 gap-4'>";
        
        // Estado del sistema de impuestos
        $tax_enabled = $config['tax_enabled']['value'] ?? 'No configurado';
        $status_color = $tax_enabled ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800';
        $status_icon = $tax_enabled ? '✅' : '❌';
        echo "<div class='$status_color p-4 rounded-lg'>";
        echo "<div class='font-semibold'>Sistema de Impuestos</div>";
        echo "<div class='text-lg font-bold'>$status_icon " . ($tax_enabled ? 'Habilitado' : 'Deshabilitado') . "</div>";
        echo "</div>";
        
        // Nombre del impuesto
        $tax_name = $config['tax_name']['value'] ?? 'No configurado';
        echo "<div class='bg-blue-50 p-4 rounded-lg'>";
        echo "<div class='font-semibold text-blue-800'>Nombre del Impuesto</div>";
        echo "<div class='text-blue-600 text-lg font-bold'>$tax_name</div>";
        echo "</div>";
        
        // Tasa del impuesto
        $tax_rate = $config['tax_rate']['value'] ?? 'No configurado';
        echo "<div class='bg-purple-50 p-4 rounded-lg'>";
        echo "<div class='font-semibold text-purple-800'>Tasa por Defecto</div>";
        echo "<div class='text-purple-600 text-lg font-bold'>$tax_rate%</div>";
        echo "</div>";
        
        echo "</div>";
        
        // Botones de acción
        echo "<div class='mt-6 flex flex-wrap gap-4 justify-center'>";
        echo "<a href='?module=configuration' class='bg-red-500 hover:bg-red-600 text-white px-6 py-3 rounded-lg font-semibold transition-colors'>";
        echo "<i class='fas fa-cog mr-2'></i>Configurar Impuestos";
        echo "</a>";
        echo "<a href='?module=products' class='bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold transition-colors'>";
        echo "<i class='fas fa-box mr-2'></i>Gestionar Productos";
        echo "</a>";
        echo "</div>";
        
    } else {
        echo "<div class='bg-red-50 p-4 rounded-lg'>";
        echo "<div class='font-semibold text-red-800'>❌ Error</div>";
        echo "<div class='text-red-600'>No se pudo obtener la configuración del sistema</div>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='bg-red-50 p-4 rounded-lg'>";
    echo "<div class='font-semibold text-red-800'>❌ Excepción</div>";
    echo "<div class='text-red-600'>" . htmlspecialchars($e->getMessage()) . "</div>";
    echo "</div>";
}

echo "</div>";

// Verificar estructura de la base de datos
echo "<div class='bg-white rounded-lg shadow-lg p-6 mb-6'>";
echo "<h3 class='text-lg font-semibold mb-4 text-gray-800'>🗄️ Estado de la Base de Datos</h3>";

try {
    // Verificar tabla products
    $stmt = $pdo->query("DESCRIBE products");
    $columns = $stmt->fetchAll();
    $has_tax_fields = false;
    
    foreach ($columns as $column) {
        if (in_array($column['Field'], ['apply_tax', 'tax_rate'])) {
            $has_tax_fields = true;
            break;
        }
    }
    
    if ($has_tax_fields) {
        echo "<div class='bg-green-50 p-4 rounded-lg mb-4'>";
        echo "<div class='font-semibold text-green-800'>✅ Tabla Products</div>";
        echo "<div class='text-green-600'>Campos de impuesto encontrados correctamente</div>";
        echo "</div>";
    } else {
        echo "<div class='bg-red-50 p-4 rounded-lg mb-4'>";
        echo "<div class='font-semibold text-red-800'>❌ Tabla Products</div>";
        echo "<div class='text-red-600'>Faltan campos de impuesto. Ejecuta update_tax_system.sql</div>";
        echo "</div>";
    }
    
    // Verificar tabla sale_items
    $stmt = $pdo->query("DESCRIBE sale_items");
    $columns = $stmt->fetchAll();
    $has_tax_fields_sales = false;
    
    foreach ($columns as $column) {
        if (in_array($column['Field'], ['subtotal', 'tax_amount', 'apply_tax', 'tax_rate'])) {
            $has_tax_fields_sales = true;
            break;
        }
    }
    
    if ($has_tax_fields_sales) {
        echo "<div class='bg-green-50 p-4 rounded-lg mb-4'>";
        echo "<div class='font-semibold text-green-800'>✅ Tabla Sale Items</div>";
        echo "<div class='text-green-600'>Campos de impuesto para ventas encontrados</div>";
        echo "</div>";
    } else {
        echo "<div class='bg-red-50 p-4 rounded-lg mb-4'>";
        echo "<div class='font-semibold text-red-800'>❌ Tabla Sale Items</div>";
        echo "<div class='text-red-600'>Faltan campos de impuesto para ventas</div>";
        echo "</div>";
    }
    
    // Contar productos con impuesto
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE apply_tax = 1");
    $products_with_tax = $stmt->fetch()['total'];
    
    echo "<div class='bg-blue-50 p-4 rounded-lg'>";
    echo "<div class='font-semibold text-blue-800'>📊 Productos con Impuesto</div>";
    echo "<div class='text-blue-600 text-lg font-bold'>$products_with_tax productos</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='bg-red-50 p-4 rounded-lg'>";
    echo "<div class='font-semibold text-red-800'>❌ Error de Base de Datos</div>";
    echo "<div class='text-red-600'>" . htmlspecialchars($e->getMessage()) . "</div>";
    echo "</div>";
}

echo "</div>";

// Demostración de cálculos
echo "<div class='bg-white rounded-lg shadow-lg p-6 mb-6'>";
echo "<h3 class='text-lg font-semibold mb-4 text-gray-800'>🧮 Demostración de Cálculos</h3>";

$tax_rate = $config['tax_rate']['value'] ?? 19.00;
$price = 100.00;
$quantity = 2;

$subtotal = $price * $quantity;
$tax_amount = $subtotal * ($tax_rate / 100);
$total = $subtotal + $tax_amount;

echo "<div class='grid grid-cols-1 md:grid-cols-2 gap-6'>";
echo "<div class='bg-gray-50 p-4 rounded-lg'>";
echo "<h4 class='font-semibold text-gray-800 mb-3'>📋 Ejemplo de Cálculo</h4>";
echo "<div class='space-y-2 text-sm'>";
echo "<div><strong>Precio:</strong> $" . number_format($price, 2) . "</div>";
echo "<div><strong>Cantidad:</strong> $quantity</div>";
echo "<div><strong>Tasa I.V.A.:</strong> $tax_rate%</div>";
echo "</div>";
echo "</div>";

echo "<div class='bg-green-50 p-4 rounded-lg'>";
echo "<h4 class='font-semibold text-green-800 mb-3'>💰 Resultados</h4>";
echo "<div class='space-y-2 text-sm'>";
echo "<div><strong>Subtotal:</strong> $" . number_format($subtotal, 2) . "</div>";
echo "<div><strong>I.V.A.:</strong> $" . number_format($tax_amount, 2) . "</div>";
echo "<div><strong>Total:</strong> $" . number_format($total, 2) . "</div>";
echo "</div>";
echo "</div>";
echo "</div>";

echo "</div>";

// Instrucciones de instalación
echo "<div class='bg-blue-50 rounded-lg p-6'>";
echo "<h3 class='text-lg font-semibold mb-4 text-blue-800'>📋 Instrucciones de Instalación</h3>";
echo "<div class='space-y-3 text-blue-700'>";
echo "<div>1. <strong>Ejecuta el script SQL:</strong> <code>update_tax_system.sql</code></div>";
echo "<div>2. <strong>Verifica la configuración:</strong> Ve a Configuración → Configuración de Impuestos</div>";
echo "<div>3. <strong>Configura el sistema:</strong> Establece nombre y tasa del impuesto</div>";
echo "<div>4. <strong>Gestiona productos:</strong> Marca productos para aplicar impuesto</div>";
echo "<div>5. <strong>Prueba las ventas:</strong> Verifica que se calcule automáticamente</div>";
echo "</div>";
echo "</div>";

echo "</div>";

echo "<script>";
echo "console.log('Sistema de Impuestos - SoftConta 4.3.1');";
echo "console.log('Tasa de impuesto:', '" . ($config['tax_rate']['value'] ?? '19.00') . "%');";
echo "</script>";

echo "</body>";
echo "</html>";
?>
