<?php
/**
 * Ejemplo de uso de la configuración del sistema
 * Este archivo muestra cómo acceder a la configuración desde otros módulos
 */

// Incluir funciones
require_once 'includes/functions.php';

// Ejemplo 1: Obtener toda la configuración
$all_config = getSystemConfig();

// Ejemplo 2: Obtener configuración específica
$company_name = getSystemConfig('company_name');
$currency_symbol = getSystemConfig('currency_symbol');
$email_host = getSystemConfig('email_host');

// Ejemplo 3: Usar en formularios
function formatCurrencyWithSymbol($amount) {
    $symbol = getSystemConfig('currency_symbol') ?: '$';
    return $symbol . number_format($amount, 2, '.', ',');
}

// Ejemplo 4: Mostrar información de la empresa
function displayCompanyInfo() {
    $name = getSystemConfig('company_name') ?: 'SoftConta';
    $logo = getSystemConfig('company_logo');
    
    if ($logo) {
        echo "<img src='$logo' alt='$name' class='company-logo'>";
    }
    echo "<h1>$name</h1>";
}

// Ejemplo 5: Verificar si el backup está habilitado
function isBackupEnabled() {
    return getSystemConfig('backup_enabled') ?: false;
}

// Ejemplo 6: Obtener configuración de correo
function getEmailConfig() {
    return [
        'host' => getSystemConfig('email_host'),
        'port' => getSystemConfig('email_port'),
        'username' => getSystemConfig('email_username'),
        'password' => getSystemConfig('email_password'),
        'encryption' => getSystemConfig('email_encryption')
    ];
}

// Ejemplo 7: Crear backup programático
function scheduledBackup() {
    if (isBackupEnabled()) {
        $frequency = getSystemConfig('backup_frequency');
        $last_backup = getSystemConfig('last_backup');
        
        // Lógica para determinar si es momento de hacer backup
        $should_backup = false;
        
        if ($frequency === 'daily') {
            $should_backup = !$last_backup || date('Y-m-d') !== date('Y-m-d', strtotime($last_backup));
        } elseif ($frequency === 'weekly') {
            $should_backup = !$last_backup || date('W') !== date('W', strtotime($last_backup));
        } elseif ($frequency === 'monthly') {
            $should_backup = !$last_backup || date('Y-m') !== date('Y-m', strtotime($last_backup));
        }
        
        if ($should_backup) {
            $backup_file = createDatabaseBackup();
            if ($backup_file) {
                error_log("Backup automático creado: $backup_file");
            }
        }
    }
}

// Ejemplo 8: Validar configuración antes de usar
function validateEmailConfig() {
    $config = getEmailConfig();
    $required_fields = ['host', 'port', 'username', 'password'];
    
    foreach ($required_fields as $field) {
        if (empty($config[$field])) {
            return false;
        }
    }
    
    return true;
}

// Ejemplo 9: Configuración por defecto
function getDefaultConfig() {
    return [
        'company_name' => 'SoftConta',
        'currency' => 'COP',
        'currency_symbol' => '$',
        'email_port' => '587',
        'email_encryption' => 'tls',
        'backup_frequency' => 'daily',
        'backup_retention' => '30'
    ];
}

// Ejemplo 10: Restaurar configuración por defecto
function restoreDefaultConfig() {
    $defaults = getDefaultConfig();
    
    foreach ($defaults as $key => $value) {
        updateSystemConfig($key, $value);
    }
    
    return true;
}
?>
