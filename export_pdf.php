<?php
/**
 * Exportador de Reportes a PDF
 * SoftConta 3.0
 */

// Incluir librerías necesarias
require_once 'includes/functions.php';
require_once 'includes/pdf_generator.php';

// Verificar que se haya enviado una solicitud POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?module=reports');
    exit;
}

// Obtener parámetros del reporte
$report_type = $_POST['type'] ?? 'sales';
$date_from = $_POST['date_from'] ?? date('Y-m-01');
$date_to = $_POST['date_to'] ?? date('Y-m-d');
$category = $_POST['category'] ?? '';
$status = $_POST['status'] ?? '';

// Validar tipo de reporte
$valid_types = ['sales', 'inventory', 'clients', 'financial', 'general'];
if (!in_array($report_type, $valid_types)) {
    $report_type = 'sales';
}

try {
    // Generar y descargar el PDF
    downloadPDFReport($report_type, $date_from, $date_to, $category, $status);
} catch (Exception $e) {
    // En caso de error, redirigir con mensaje
    $error_message = urlencode('Error al generar PDF: ' . $e->getMessage());
    header('Location: index.php?module=reports&error=' . $error_message);
    exit;
}
?>
