<?php
// Módulo de Configuración del Sistema
require_once 'includes/functions.php';

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_company':
                updateSystemConfig('company_name', trim($_POST['company_name']));
                updateSystemConfig('company_logo', trim($_POST['company_logo']));
                $success_message = "✅ Información de la empresa actualizada exitosamente";
                break;
                
            case 'update_currency':
                updateSystemConfig('currency', trim($_POST['currency']));
                updateSystemConfig('currency_symbol', trim($_POST['currency_symbol']));
                $success_message = "✅ Configuración de moneda actualizada exitosamente";
                break;
                
            case 'update_email':
                updateSystemConfig('email_host', trim($_POST['email_host']));
                updateSystemConfig('email_port', trim($_POST['email_port']));
                updateSystemConfig('email_username', trim($_POST['email_username']));
                updateSystemConfig('email_password', trim($_POST['email_password']));
                updateSystemConfig('email_encryption', trim($_POST['email_encryption']));
                $success_message = "✅ Configuración de correo actualizada exitosamente";
                break;
                
            case 'update_backup':
                updateSystemConfig('backup_enabled', isset($_POST['backup_enabled']) ? '1' : '0');
                updateSystemConfig('backup_frequency', trim($_POST['backup_frequency']));
                updateSystemConfig('backup_retention', trim($_POST['backup_retention']));
                $success_message = "✅ Configuración de backup actualizada exitosamente";
                break;
                
            case 'create_backup':
                $backup_file = createDatabaseBackup();
                if ($backup_file) {
                    $success_message = "✅ Backup creado exitosamente: " . basename($backup_file);
                } else {
                    $error_message = "❌ Error al crear el backup";
                }
                break;
                
            case 'test_email':
                $host = getSystemConfig('email_host');
                $port = getSystemConfig('email_port');
                $username = getSystemConfig('email_username');
                $password = getSystemConfig('email_password');
                $encryption = getSystemConfig('email_encryption');
                
                if (testEmailConnection($host, $port, $username, $password, $encryption)) {
                    $success_message = "✅ Conexión de correo probada exitosamente";
                } else {
                    $error_message = "❌ Error al probar la conexión de correo";
                }
                break;

            case 'send_whatsapp_report':
                $phone = trim($_POST['phone']);
                $report_type = trim($_POST['report_type']);
                $period = trim($_POST['period']);
                
                if (empty($phone) || empty($report_type)) {
                    $error_message = "❌ Por favor completa todos los campos requeridos";
                } else {
                    // Generar PDF del reporte
                    $pdf_content = generatePDFReport($report_type, getDateFromPeriod($period), date('Y-m-d'));
                    
                    if ($pdf_content) {
                        // Guardar PDF temporalmente
                        $temp_file = 'temp/reporte_' . $report_type . '_' . date('Y-m-d_H-i-s') . '.pdf';
                        if (!is_dir('temp')) {
                            mkdir('temp', 0755, true);
                        }
                        
                        if (file_put_contents($temp_file, $pdf_content)) {
                            $whatsapp_link = generateWhatsAppReportLink($phone, $report_type, $period, $temp_file);
                            $success_message = "✅ PDF generado y enlace de WhatsApp creado exitosamente";
                        } else {
                            $error_message = "❌ Error al generar el PDF";
                        }
                    } else {
                        $error_message = "❌ Error al generar el reporte";
                    }
                }
                break;
                
            case 'update_theme':
                $theme = trim($_POST['theme']);
                if (in_array($theme, ['light', 'dark'])) {
                    updateSystemConfig('theme_mode', $theme);
                    $success_message = "✅ Tema actualizado exitosamente";
                } else {
                    $error_message = "❌ Tema no válido";
                }
                break;
                
            case 'update_tax':
                $tax_enabled = isset($_POST['tax_enabled']) ? '1' : '0';
                $tax_name = trim($_POST['tax_name']);
                $tax_rate = floatval($_POST['tax_rate']);
                
                if (empty($tax_name) || $tax_rate < 0) {
                    $error_message = "❌ Por favor completa todos los campos correctamente";
                } else {
                    updateSystemConfig('tax_enabled', $tax_enabled);
                    updateSystemConfig('tax_name', $tax_name);
                    updateSystemConfig('tax_rate', $tax_rate);
                    $success_message = "✅ Configuración de impuestos actualizada exitosamente";
                }
                break;
        }
    }
}

// Obtener configuración actual
$config = getSystemConfig();

// Función para convertir período a fecha
function getDateFromPeriod($period) {
    switch ($period) {
        case 'hoy':
            return date('Y-m-d');
        case 'semana':
            return date('Y-m-d', strtotime('-1 week'));
        case 'mes':
            return date('Y-m-01');
        case 'trimestre':
            $quarter = ceil(date('n') / 3);
            $month = ($quarter - 1) * 3 + 1;
            return date('Y-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-01');
        case 'año':
            return date('Y-01-01');
        default:
            return date('Y-m-01');
    }
}

// Función para generar enlace de WhatsApp
function generateWhatsAppReportLink($phone, $report_type, $period, $pdf_file = null) {
    $base_url = "https://wa.me/";
    $phone_clean = preg_replace('/[^0-9]/', '', $phone);
    
    $message = "Hola! Necesito el siguiente reporte:\n\n";
    $message .= "📊 Tipo: " . ucfirst($report_type) . "\n";
    $message .= "📅 Período: " . ucfirst($period) . "\n";
    $message .= "🏢 Sistema: SoftConta 3.0\n\n";
    
    if ($pdf_file && file_exists($pdf_file)) {
        $message .= "✅ El PDF ya está generado y listo para enviar.\n";
        $message .= "📁 Archivo: " . basename($pdf_file) . "\n";
    } else {
        $message .= "Por favor, genera y envía el PDF correspondiente.";
    }
    
    $encoded_message = urlencode($message);
    return $base_url . $phone_clean . "?text=" . $encoded_message;
}
?>

<!-- Header mejorado con gradiente y diseño moderno -->
<div class="bg-gradient-to-br from-indigo-600 via-purple-600 to-pink-600 rounded-2xl p-8 mb-8 text-white shadow-2xl">
    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
        <div class="flex-1">
            <div class="flex items-center space-x-4 mb-4">
                <div class="w-16 h-16 bg-white/20 backdrop-blur-sm rounded-2xl flex items-center justify-center">
                    <i class="fas fa-cog text-3xl"></i>
                </div>
                <div>
                    <h1 class="text-4xl font-bold mb-2">⚙️ Configuración</h1>
                    <p class="text-xl text-indigo-100">Centro de Control del Sistema SoftConta</p>
                    <p class="text-indigo-200">Gestiona todos los aspectos de tu aplicación</p>
                </div>
            </div>
        </div>
        
        <div class="flex flex-col items-center lg:items-end space-y-3">
            <div class="bg-white/20 backdrop-blur-sm rounded-xl p-4 text-center">
                <div class="text-3xl font-bold">4.3.1</div>
                <div class="text-indigo-100 text-sm">Versión del Sistema</div>
            </div>
            <div class="flex space-x-2">
                <button onclick="showQuickActions()" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg font-semibold flex items-center space-x-2 transition-all transform hover:scale-105">
                    <i class="fas fa-bolt"></i>
                    <span>Acciones Rápidas</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Mensajes de éxito/error mejorados -->
<?php if (isset($success_message)): ?>
    <div class="bg-gradient-to-r from-green-400 to-green-600 text-white p-6 mb-8 rounded-2xl shadow-lg flex items-center animate-pulse">
        <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center mr-4">
            <i class="fas fa-check text-2xl"></i>
        </div>
        <div>
            <h3 class="text-lg font-semibold">¡Éxito!</h3>
            <p><?= htmlspecialchars($success_message) ?></p>
        </div>
    </div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="bg-gradient-to-r from-red-400 to-red-600 text-white p-6 mb-8 rounded-2xl shadow-lg flex items-center animate-pulse">
        <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center mr-4">
            <i class="fas fa-exclamation-triangle text-2xl"></i>
        </div>
        <div>
            <h3 class="text-lg font-semibold">¡Atención!</h3>
            <p><?= htmlspecialchars($error_message) ?></p>
        </div>
    </div>
<?php endif; ?>

<!-- Grid de configuración mejorado -->
<div class="grid grid-cols-1 xl:grid-cols-2 gap-8 mb-8">
    
    <!-- Configuración del Tema -->
    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
        <div class="flex items-center mb-6">
            <div class="w-12 h-12 bg-gradient-to-br from-yellow-400 to-orange-600 rounded-xl flex items-center justify-center mr-4">
                <i class="fas fa-palette text-2xl text-white"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold text-gray-800">🎨 Configuración del Tema</h2>
                <p class="text-gray-600">Personaliza la apariencia del sistema</p>
            </div>
        </div>
        
        <div class="space-y-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-moon mr-2 text-yellow-500"></i>Modo del Tema
                </label>
                <div class="grid grid-cols-2 gap-4">
                    <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-gray-100 transition-colors">
                        <input type="radio" name="theme" value="light" 
                               <?= ($config['theme_mode']['value'] ?? 'light') === 'light' ? 'checked' : '' ?>
                               onchange="updateTheme('light')"
                               class="h-5 w-5 text-yellow-600 focus:ring-yellow-500 border-gray-300">
                        <div class="ml-3 flex items-center">
                            <i class="fas fa-sun text-yellow-500 mr-2"></i>
                            <span class="font-semibold">Claro</span>
                        </div>
                    </label>
                    
                    <label class="flex items-center p-4 bg-gray-50 rounded-xl cursor-pointer hover:bg-gray-100 transition-colors">
                        <input type="radio" name="theme" value="dark" 
                               <?= ($config['theme_mode']['value'] ?? 'light') === 'dark' ? 'checked' : '' ?>
                               onchange="updateTheme('dark')"
                               class="h-5 w-5 text-yellow-600 focus:ring-yellow-500 border-gray-300">
                        <div class="ml-3 flex items-center">
                            <i class="fas fa-moon text-blue-500 mr-2"></i>
                            <span class="text-gray-700 font-semibold">Oscuro</span>
                        </div>
                    </label>
                </div>
                <p class="text-sm text-gray-500 mt-2 flex items-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    El tema se aplicará inmediatamente al seleccionarlo
                </p>
            </div>
        </div>
    </div>
    
    <!-- Configuración de la Empresa -->
    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
        <div class="flex items-center mb-6">
            <div class="w-12 h-12 bg-gradient-to-br from-blue-400 to-blue-600 rounded-xl flex items-center justify-center mr-4">
                <i class="fas fa-building text-2xl text-white"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold text-gray-800">🏢 Información de la Empresa</h2>
                <p class="text-gray-600">Personaliza los datos de tu empresa</p>
            </div>
        </div>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="update_company">
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-signature mr-2 text-blue-500"></i>Nombre de la Empresa
                </label>
                <input type="text" name="company_name" 
                       value="<?= htmlspecialchars($config['company_name']['value'] ?? '') ?>"
                       class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-blue-100 focus:border-blue-500 transition-all duration-300 text-lg"
                       placeholder="Ingresa el nombre de tu empresa"
                       required>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-image mr-2 text-blue-500"></i>URL del Logo
                </label>
                <input type="url" name="company_logo" 
                       value="<?= htmlspecialchars($config['company_logo']['value'] ?? '') ?>"
                       placeholder="https://ejemplo.com/logo.png"
                       class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-blue-100 focus:border-blue-500 transition-all duration-300 text-lg">
                <p class="text-sm text-gray-500 mt-2 flex items-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    Deja vacío para usar el logo por defecto
                </p>
            </div>
            
            <button type="submit" class="w-full bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg">
                <i class="fas fa-save mr-3"></i>Guardar Cambios
            </button>
        </form>
    </div>
    
    <!-- Configuración de Moneda -->
    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
        <div class="flex items-center mb-6">
            <div class="w-12 h-12 bg-gradient-to-br from-green-400 to-green-600 rounded-xl flex items-center justify-center mr-4">
                <i class="fas fa-dollar-sign text-2xl text-white"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold text-gray-800">💰 Configuración de Moneda</h2>
                <p class="text-gray-600">Define la moneda principal del sistema</p>
            </div>
        </div>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="update_currency">
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-globe mr-2 text-green-500"></i>Tipo de Moneda
                </label>
                <select name="currency" class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-green-100 focus:border-green-500 transition-all duration-300 text-lg">
                    <option value="COP" <?= ($config['currency']['value'] ?? '') === 'COP' ? 'selected' : '' ?>>🇨🇴 Peso Colombiano (COP)</option>
                    <option value="USD" <?= ($config['currency']['value'] ?? '') === 'USD' ? 'selected' : '' ?>>🇺🇸 Dólar Estadounidense (USD)</option>
                    <option value="EUR" <?= ($config['currency']['value'] ?? '') === 'EUR' ? 'selected' : '' ?>>🇪🇺 Euro (EUR)</option>
                    <option value="MXN" <?= ($config['currency']['value'] ?? '') === 'MXN' ? 'selected' : '' ?>>🇲🇽 Peso Mexicano (MXN)</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-symbol mr-2 text-green-500"></i>Símbolo de Moneda
                </label>
                <input type="text" name="currency_symbol" 
                       value="<?= htmlspecialchars($config['currency_symbol']['value'] ?? '$') ?>"
                       class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-green-100 focus:border-green-500 transition-all duration-300 text-lg text-center font-bold"
                       required>
            </div>
            
            <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg">
                <i class="fas fa-save mr-3"></i>Guardar Cambios
            </button>
        </form>
    </div>
    
    <!-- Configuración de Impuestos -->
    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
        <div class="flex items-center mb-6">
            <div class="w-12 h-12 bg-gradient-to-br from-red-400 to-red-600 rounded-xl flex items-center justify-center mr-4">
                <i class="fas fa-percentage text-2xl text-white"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold text-gray-800">📊 Configuración de Impuestos</h2>
                <p class="text-gray-600">Gestiona el sistema de impuestos (I.V.A.)</p>
            </div>
        </div>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="update_tax">
            
            <div class="flex items-center p-4 bg-gray-50 rounded-xl">
                <input type="checkbox" name="tax_enabled" id="tax_enabled" 
                       <?= ($config['tax_enabled']['value'] ?? true) ? 'checked' : '' ?>
                       class="h-5 w-5 text-red-600 focus:ring-red-500 border-gray-300 rounded">
                <label for="tax_enabled" class="ml-3 block text-sm font-semibold text-gray-700">
                    Habilitar sistema de impuestos
                </label>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-tag mr-2 text-red-500"></i>Nombre del Impuesto
                </label>
                <input type="text" name="tax_name" 
                       value="<?= htmlspecialchars($config['tax_name']['value'] ?? 'I.V.A.') ?>"
                       placeholder="I.V.A."
                       class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-red-100 focus:border-red-500 transition-all duration-300 text-lg"
                       required>
                <p class="text-sm text-gray-500 mt-2 flex items-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    Nombre que aparecerá en facturas y reportes
                </p>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-calculator mr-2 text-red-500"></i>Tasa de Impuesto (%)
                </label>
                <input type="number" name="tax_rate" 
                       value="<?= htmlspecialchars($config['tax_rate']['value'] ?? '19.00') ?>"
                       step="0.01" min="0" max="100"
                       class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-red-100 focus:border-red-500 transition-all duration-300 text-lg text-center font-bold"
                       required>
                <p class="text-sm text-gray-500 mt-2 flex items-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    Porcentaje de impuesto por defecto (ej: 19.00 para 19%)
                </p>
            </div>
            
            <button type="submit" class="w-full bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg">
                <i class="fas fa-save mr-3"></i>Guardar Configuración de Impuestos
            </button>
        </form>
    </div>
    
    <!-- Configuración de Correo -->
    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
        <div class="flex items-center mb-6">
            <div class="w-12 h-12 bg-gradient-to-br from-purple-400 to-purple-600 rounded-xl flex items-center justify-center mr-4">
                <i class="fas fa-envelope text-2xl text-white"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold text-gray-800">📧 Conexión de Correo</h2>
                <p class="text-gray-600">Configura el servidor SMTP para envíos</p>
            </div>
        </div>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="update_email">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-server mr-2 text-purple-500"></i>Servidor SMTP
                    </label>
                    <input type="text" name="email_host" 
                           value="<?= htmlspecialchars($config['email_host']['value'] ?? '') ?>"
                           placeholder="smtp.gmail.com"
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-purple-100 focus:border-purple-500 transition-all duration-300">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-network-wired mr-2 text-purple-500"></i>Puerto
                    </label>
                    <input type="number" name="email_port" 
                           value="<?= htmlspecialchars($config['email_port']['value'] ?? '587') ?>"
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-purple-100 focus:border-purple-500 transition-all duration-300">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-user mr-2 text-purple-500"></i>Usuario
                </label>
                <input type="email" name="email_username" 
                       value="<?= htmlspecialchars($config['email_username']['value'] ?? '') ?>"
                       placeholder="usuario@gmail.com"
                       class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-purple-100 focus:border-purple-500 transition-all duration-300 text-lg">
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-lock mr-2 text-purple-500"></i>Contraseña
                </label>
                <input type="password" name="email_password" 
                       value="<?= htmlspecialchars($config['email_password']['value'] ?? '') ?>"
                       class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-purple-100 focus:border-purple-500 transition-all duration-300 text-lg">
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-shield-alt mr-2 text-purple-500"></i>Encriptación
                </label>
                <select name="email_encryption" class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-purple-100 focus:border-purple-500 transition-all duration-300 text-lg">
                    <option value="tls" <?= ($config['email_encryption']['value'] ?? '') === 'tls' ? 'selected' : '' ?>>🔒 TLS (Recomendado)</option>
                    <option value="ssl" <?= ($config['email_encryption']['value'] ?? '') === 'ssl' ? 'selected' : '' ?>>🔐 SSL</option>
                </select>
            </div>
            
            <div class="flex space-x-4">
                <button type="submit" class="flex-1 bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg">
                    <i class="fas fa-save mr-3"></i>Guardar
                </button>
                <button type="button" onclick="testEmail()" class="flex-1 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg">
                    <i class="fas fa-paper-plane mr-3"></i>Probar
                </button>
            </div>
        </form>
    </div>
    
    <!-- Configuración de Backup -->
    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
        <div class="flex items-center mb-6">
            <div class="w-12 h-12 bg-gradient-to-br from-red-400 to-red-600 rounded-xl flex items-center justify-center mr-4">
                <i class="fas fa-database text-2xl text-white"></i>
            </div>
            <div>
                <h2 class="text-2xl font-bold text-gray-800">💾 Sistema de Backup</h2>
                <p class="text-gray-600">Protege tus datos con respaldos automáticos</p>
            </div>
        </div>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="update_backup">
            
            <div class="flex items-center p-4 bg-gray-50 rounded-xl">
                <input type="checkbox" name="backup_enabled" id="backup_enabled" 
                       <?= ($config['backup_enabled']['value'] ?? false) ? 'checked' : '' ?>
                       class="h-5 w-5 text-red-600 focus:ring-red-500 border-gray-300 rounded">
                <label for="backup_enabled" class="ml-3 block text-sm font-semibold text-gray-700">
                    Habilitar backups automáticos
                </label>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-clock mr-2 text-red-500"></i>Frecuencia
                </label>
                <select name="backup_frequency" class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-red-100 focus:border-red-500 transition-all duration-300 text-lg">
                    <option value="daily" <?= ($config['backup_frequency']['value'] ?? '') === 'daily' ? 'selected' : '' ?>>📅 Diario</option>
                    <option value="weekly" <?= ($config['backup_frequency']['value'] ?? '') === 'weekly' ? 'selected' : '' ?>>📆 Semanal</option>
                    <option value="monthly" <?= ($config['backup_frequency']['value'] ?? '') === 'monthly' ? 'selected' : '' ?>>🗓️ Mensual</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-calendar mr-2 text-red-500"></i>Días de Retención
                </label>
                <input type="number" name="backup_retention" 
                       value="<?= htmlspecialchars($config['backup_retention']['value'] ?? '30') ?>"
                       min="1" max="365"
                       class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-red-100 focus:border-red-500 transition-all duration-300 text-lg">
            </div>
            
            <div class="flex space-x-4">
                <button type="submit" class="flex-1 bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg">
                    <i class="fas fa-save mr-3"></i>Guardar
                </button>
                <button type="button" onclick="createBackup()" class="flex-1 bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-600 hover:to-yellow-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg">
                    <i class="fas fa-download mr-3"></i>Crear Backup
                </button>
            </div>
        </form>
        
        <?php if (!empty($config['last_backup']['value'])): ?>
            <div class="mt-6 p-4 bg-green-50 rounded-xl border-l-4 border-green-500">
                <div class="text-sm text-green-700 flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    Último backup: <?= htmlspecialchars($config['last_backup']['value']) ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Nueva Sección: Envío de Reportes por WhatsApp -->
<div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 mb-8">
    <div class="flex items-center mb-6">
        <div class="w-12 h-12 bg-gradient-to-br from-green-400 to-green-600 rounded-xl flex items-center justify-center mr-4">
            <i class="fab fa-whatsapp text-2xl text-white"></i>
        </div>
        <div>
            <h2 class="text-2xl font-bold text-gray-800">📱 Envío de Reportes por WhatsApp</h2>
            <p class="text-gray-600">Genera y envía reportes PDF directamente por WhatsApp</p>
        </div>
    </div>
    
    <form method="POST" class="space-y-6">
        <input type="hidden" name="action" value="send_whatsapp_report">
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-phone mr-2 text-green-500"></i>Número de WhatsApp
                </label>
                <input type="tel" name="phone" 
                       placeholder="+57 300 123 4567"
                       class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-green-100 focus:border-green-500 transition-all duration-300 text-lg"
                       required>
                <p class="text-sm text-gray-500 mt-2">Incluye código de país (+57 para Colombia)</p>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-chart-bar mr-2 text-green-500"></i>Tipo de Reporte
                </label>
                <select name="report_type" class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-green-100 focus:border-green-500 transition-all duration-300 text-lg" required>
                    <option value="">Selecciona un reporte</option>
                    <option value="ventas">📊 Reporte de Ventas</option>
                    <option value="inventario">📦 Reporte de Inventario</option>
                    <option value="clientes">👥 Reporte de Clientes</option>
                    <option value="financiero">💰 Reporte Financiero</option>
                    <option value="general">📈 Reporte General</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-calendar mr-2 text-green-500"></i>Período
                </label>
                <select name="period" class="w-full px-6 py-4 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-green-100 focus:border-green-500 transition-all duration-300 text-lg" required>
                    <option value="">Selecciona período</option>
                    <option value="hoy">📅 Hoy</option>
                    <option value="semana">📆 Esta Semana</option>
                    <option value="mes">🗓️ Este Mes</option>
                    <option value="trimestre">📊 Este Trimestre</option>
                    <option value="año">📈 Este Año</option>
                </select>
            </div>
        </div>
        
        <div class="flex space-x-4">
            <button type="submit" class="flex-1 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg">
                <i class="fab fa-whatsapp mr-3"></i>Generar Enlace de WhatsApp
            </button>
            <button type="button" onclick="showWhatsAppPreview()" class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-bold py-4 px-6 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg">
                <i class="fas fa-eye mr-3"></i>Vista Previa
            </button>
        </div>
    </form>
    
    <?php if (isset($whatsapp_link)): ?>
        <div class="mt-6 p-6 bg-green-50 rounded-xl border-l-4 border-green-500">
            <h3 class="text-lg font-semibold text-green-800 mb-3">✅ Enlace Generado Exitosamente</h3>
            <div class="flex items-center space-x-4">
                <a href="<?= $whatsapp_link ?>" target="_blank" 
                   class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-semibold transition-colors flex items-center">
                    <i class="fab fa-whatsapp mr-2"></i>Abrir WhatsApp
                </a>
                <button onclick="copyToClipboard('<?= $whatsapp_link ?>')" 
                        class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-semibold transition-colors flex items-center">
                    <i class="fas fa-copy mr-2"></i>Copiar Enlace
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Información del Sistema Mejorada -->
<div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
    <div class="flex items-center mb-6">
        <div class="w-12 h-12 bg-gradient-to-br from-gray-400 to-gray-600 rounded-xl flex items-center justify-center mr-4">
            <i class="fas fa-info-circle text-2xl text-white"></i>
        </div>
        <div>
            <h2 class="text-2xl font-bold text-gray-800">ℹ️ Información del Sistema</h2>
            <p class="text-gray-600">Estado y configuración técnica del servidor</p>
        </div>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="text-center p-6 bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl border border-blue-200">
            <div class="w-16 h-16 bg-blue-500 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-code text-2xl text-white"></i>
            </div>
            <div class="text-3xl font-bold text-blue-600"><?= phpversion() ?></div>
            <div class="text-sm text-blue-700 font-semibold">Versión de PHP</div>
        </div>
        
        <div class="text-center p-6 bg-gradient-to-br from-green-50 to-green-100 rounded-xl border border-green-200">
            <div class="w-16 h-16 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-database text-2xl text-white"></i>
            </div>
            <div class="text-lg font-bold text-green-600">
                <?= extension_loaded('pdo_mysql') ? '✅ Disponible' : '❌ No disponible' ?>
            </div>
            <div class="text-sm text-green-700 font-semibold">Extensión PDO MySQL</div>
        </div>
        
        <div class="text-center p-6 bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl border border-purple-200">
            <div class="w-16 h-16 bg-purple-500 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-upload text-2xl text-white"></i>
            </div>
            <div class="text-lg font-bold text-purple-600">
                <?= ini_get('upload_max_filesize') ?>
            </div>
            <div class="text-sm text-purple-700 font-semibold">Límite de Subida</div>
        </div>
    </div>
</div>

<!-- Modal de Acciones Rápidas -->
<div id="quickActionsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-2xl font-bold text-gray-800">🚀 Acciones Rápidas</h3>
                    <button onclick="hideQuickActions()" class="text-gray-400 hover:text-gray-600 text-2xl">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div class="space-y-4">
                    <a href="?module=dashboard" class="flex items-center p-4 bg-blue-50 hover:bg-blue-100 rounded-xl transition-colors">
                        <i class="fas fa-home text-blue-500 mr-3 text-xl"></i>
                        <span class="font-semibold">Ir al Dashboard</span>
                    </a>
                    
                    <a href="?module=reports" class="flex items-center p-4 bg-green-50 hover:bg-green-100 rounded-xl transition-colors">
                        <i class="fas fa-chart-pie text-green-500 mr-3 text-xl"></i>
                        <span class="font-semibold">Ver Reportes</span>
                    </a>
                    
                    <a href="?module=analytics" class="flex items-center p-4 bg-purple-50 hover:bg-purple-100 rounded-xl transition-colors">
                        <i class="fas fa-chart-bar text-purple-500 mr-3 text-xl"></i>
                        <span class="font-semibold">Análisis</span>
                    </a>
                    
                    <button onclick="createBackup()" class="w-full flex items-center p-4 bg-red-50 hover:bg-red-100 rounded-xl transition-colors">
                        <i class="fas fa-download text-red-500 mr-3 text-xl"></i>
                        <span class="font-semibold">Crear Backup</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-ocultar mensajes mejorado
setTimeout(function() {
    const messages = document.querySelectorAll('.animate-pulse');
    messages.forEach(msg => {
        msg.style.transition = 'opacity 0.5s ease-out';
        msg.style.opacity = '0';
        setTimeout(() => msg.remove(), 500);
    });
}, 8000);

// Función para probar conexión de correo
function testEmail() {
    if (confirm('¿Deseas probar la conexión de correo electrónico?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="test_email">';
        document.body.appendChild(form);
        form.submit();
    }
}

// Función para crear backup
function createBackup() {
    if (confirm('¿Deseas crear un backup de la base de datos? Esto puede tomar unos minutos.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="create_backup">';
        document.body.appendChild(form);
        form.submit();
    }
}

// Funciones para el modal de acciones rápidas
function showQuickActions() {
    document.getElementById('quickActionsModal').classList.remove('hidden');
}

function hideQuickActions() {
    document.getElementById('quickActionsModal').classList.add('hidden');
}

// Función para mostrar vista previa de WhatsApp
function showWhatsAppPreview() {
    const phone = document.querySelector('input[name="phone"]').value;
    const reportType = document.querySelector('select[name="report_type"]').value;
    const period = document.querySelector('select[name="period"]').value;
    
    if (!phone || !reportType || !period) {
        alert('Por favor completa todos los campos para ver la vista previa');
        return;
    }
    
    const message = `Hola! Necesito el siguiente reporte:\n\n📊 Tipo: ${reportType.charAt(0).toUpperCase() + reportType.slice(1)}\n📅 Período: ${period.charAt(0).toUpperCase() + period.slice(1)}\n🏢 Sistema: SoftConta 3.0\n\nPor favor, genera y envía el PDF correspondiente.`;
    
    alert('Vista Previa del Mensaje:\n\n' + message);
}

// Función para copiar al portapapeles
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert('Enlace copiado al portapapeles');
    }, function(err) {
        console.error('Error al copiar: ', err);
        // Fallback para navegadores antiguos
        const textArea = document.createElement('textarea');
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
        alert('Enlace copiado al portapapeles');
    });
}

// Cerrar modal al hacer clic fuera
document.getElementById('quickActionsModal').addEventListener('click', function(e) {
    if (e.target === this) {
        hideQuickActions();
    }
});
</script>
