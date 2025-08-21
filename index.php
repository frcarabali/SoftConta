<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Obtener el módulo actual
$module = $_GET['module'] ?? 'dashboard';
$validModules = ['dashboard', 'clients', 'suppliers', 'products', 'financial', 'sales', 'analytics', 'agenda', 'reports'];

if (!in_array($module, $validModules)) {
    $module = 'dashboard';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SoftConta - Sistema de Gestión Administrativa</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/sweetalert2@11"></script>
</head>
<body class="bg-gray-50">
    <?php include 'includes/layout.php'; ?>
    
    <script src="assets/js/main.js"></script>
    <script src="assets/js/charts.js"></script>
</body>
</html>
