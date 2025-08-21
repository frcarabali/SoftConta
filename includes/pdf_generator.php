<?php
/**
 * Generador de PDFs para SoftConta 3.0
 * Utiliza TCPDF para generar reportes profesionales
 */

require_once 'functions.php';

class SoftContaPDFGenerator {
    private $pdf;
    private $company_name;
    private $company_logo;
    private $currency_symbol;
    
    public function __construct() {
        // Obtener configuración de la empresa
        $config = getSystemConfig();
        $this->company_name = $config['company_name']['value'] ?? 'SoftConta';
        $this->company_logo = $config['company_logo']['value'] ?? '';
        $this->currency_symbol = $config['currency_symbol']['value'] ?? '$';
        
        // Inicializar TCPDF
        $this->initPDF();
    }
    
    private function initPDF() {
        // Crear nueva instancia de TCPDF
        $this->pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        // Configurar información del documento
        $this->pdf->SetCreator('SoftConta 3.0');
        $this->pdf->SetAuthor($this->company_name);
        $this->pdf->SetTitle('Reporte del Sistema');
        $this->pdf->SetSubject('Reporte Generado por SoftConta');
        
        // Configurar márgenes
        $this->pdf->SetMargins(15, 15, 15);
        $this->pdf->SetHeaderMargin(5);
        $this->pdf->SetFooterMargin(10);
        
        // Configurar saltos de página automáticos
        $this->pdf->SetAutoPageBreak(TRUE, 25);
        
        // Configurar fuente
        $this->pdf->SetFont('helvetica', '', 10);
        
        // Configurar encabezado y pie de página
        $this->pdf->setHeaderFont(Array('helvetica', '', 10));
        $this->pdf->setFooterFont(Array('helvetica', '', 8));
        
        // Configurar colores
        $this->pdf->SetHeaderData('', 0, $this->company_name, 'Reporte Generado el ' . date('d/m/Y H:i:s'));
        $this->pdf->setFooterData(array(0,64,0), array(128,128,128));
        
        // Configurar encabezado y pie de página
        $this->pdf->setPrintHeader(true);
        $this->pdf->setPrintFooter(true);
        
        // Configurar fuente por defecto
        $this->pdf->SetDefaultMonospacedFont('courier');
        
        // Configurar espaciado
        $this->pdf->SetMargins(15, 15, 15);
        $this->pdf->SetHeaderMargin(5);
        $this->pdf->SetFooterMargin(10);
        
        // Configurar saltos de página automáticos
        $this->pdf->SetAutoPageBreak(TRUE, 25);
        
        // Configurar factor de escala de imagen
        $this->pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
    }
    
    /**
     * Generar reporte de ventas
     */
    public function generateSalesReport($date_from, $date_to, $status = '') {
        $this->pdf->AddPage();
        
        // Título del reporte
        $this->pdf->SetFont('helvetica', 'B', 20);
        $this->pdf->Cell(0, 10, 'REPORTE DE VENTAS', 0, 1, 'C');
        $this->pdf->Ln(5);
        
        // Información del período
        $this->pdf->SetFont('helvetica', '', 12);
        $this->pdf->Cell(0, 8, 'Período: ' . date('d/m/Y', strtotime($date_from)) . ' - ' . date('d/m/Y', strtotime($date_to)), 0, 1, 'C');
        if ($status) {
            $this->pdf->Cell(0, 8, 'Estado: ' . ucfirst($status), 0, 1, 'C');
        }
        $this->pdf->Ln(10);
        
        // Obtener datos de ventas
        $sales_data = generateSalesReport($date_from, $date_to, $status);
        
        // Resumen estadístico
        $this->pdf->SetFont('helvetica', 'B', 14);
        $this->pdf->Cell(0, 10, 'RESUMEN ESTADÍSTICO', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->Cell(60, 8, 'Total de Ventas:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($sales_data['total_sales']), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Ingresos Totales:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($sales_data['total_revenue'], 2), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Venta Promedio:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($sales_data['average_sale'], 2), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Productos Vendidos:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($sales_data['total_items']), 0, 1);
        
        $this->pdf->Ln(15);
        
        // Tabla de ventas
        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->Cell(0, 10, 'DETALLE DE VENTAS', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        // Encabezados de tabla
        $this->pdf->SetFont('helvetica', 'B', 9);
        $this->pdf->SetFillColor(240, 240, 240);
        $this->pdf->Cell(25, 8, 'ID', 1, 0, 'C', true);
        $this->pdf->Cell(50, 8, 'Cliente', 1, 0, 'C', true);
        $this->pdf->Cell(30, 8, 'Fecha', 1, 0, 'C', true);
        $this->pdf->Cell(30, 8, 'Estado', 1, 0, 'C', true);
        $this->pdf->Cell(35, 8, 'Total', 1, 1, 'C', true);
        
        // Datos de ventas
        $this->pdf->SetFont('helvetica', '', 8);
        if (!empty($sales_data['sales'])) {
            foreach ($sales_data['sales'] as $sale) {
                $this->pdf->Cell(25, 8, '#' . $sale['id'], 1, 0, 'C');
                $this->pdf->Cell(50, 8, substr($sale['client_name'], 0, 20), 1, 0, 'L');
                $this->pdf->Cell(30, 8, date('d/m/Y', strtotime($sale['date'])), 1, 0, 'C');
                $this->pdf->Cell(30, 8, ucfirst($sale['status']), 1, 0, 'C');
                $this->pdf->Cell(35, 8, $this->currency_symbol . ' ' . number_format($sale['total'], 2), 1, 1, 'R');
            }
        } else {
            $this->pdf->Cell(170, 8, 'No hay datos de ventas para el período seleccionado', 1, 1, 'C');
        }
        
        return $this->pdf;
    }
    
    /**
     * Generar reporte de inventario
     */
    public function generateInventoryReport($category = '') {
        $this->pdf->AddPage();
        
        // Título del reporte
        $this->pdf->SetFont('helvetica', 'B', 20);
        $this->pdf->Cell(0, 10, 'REPORTE DE INVENTARIO', 0, 1, 'C');
        $this->pdf->Ln(5);
        
        // Información del reporte
        $this->pdf->SetFont('helvetica', '', 12);
        $this->pdf->Cell(0, 8, 'Generado el: ' . date('d/m/Y H:i:s'), 0, 1, 'C');
        if ($category) {
            $this->pdf->Cell(0, 8, 'Categoría: ' . $category, 0, 1, 'C');
        }
        $this->pdf->Ln(10);
        
        // Obtener datos de inventario
        $inventory_data = generateInventoryReport($category);
        
        // Resumen estadístico
        $this->pdf->SetFont('helvetica', 'B', 14);
        $this->pdf->Cell(0, 10, 'RESUMEN ESTADÍSTICO', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->Cell(60, 8, 'Total de Productos:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($inventory_data['total_products']), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Valor Total:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($inventory_data['total_value'], 2), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Stock Bajo:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($inventory_data['low_stock_count']), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Sin Stock:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($inventory_data['out_of_stock_count']), 0, 1);
        
        $this->pdf->Ln(15);
        
        // Tabla de inventario
        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->Cell(0, 10, 'DETALLE DE PRODUCTOS', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        // Encabezados de tabla
        $this->pdf->SetFont('helvetica', 'B', 8);
        $this->pdf->SetFillColor(240, 240, 240);
        $this->pdf->Cell(60, 8, 'Producto', 1, 0, 'C', true);
        $this->pdf->Cell(30, 8, 'Categoría', 1, 0, 'C', true);
        $this->pdf->Cell(25, 8, 'Stock', 1, 0, 'C', true);
        $this->pdf->Cell(30, 8, 'Precio', 1, 0, 'C', true);
        $this->pdf->Cell(30, 8, 'Valor Total', 1, 1, 'C', true);
        
        // Datos de productos
        $this->pdf->SetFont('helvetica', '', 7);
        if (!empty($inventory_data['products'])) {
            foreach ($inventory_data['products'] as $product) {
                $this->pdf->Cell(60, 8, substr($product['name'], 0, 25), 1, 0, 'L');
                $this->pdf->Cell(30, 8, substr($product['category'], 0, 12), 1, 0, 'C');
                $this->pdf->Cell(25, 8, $product['stock'], 1, 0, 'C');
                $this->pdf->Cell(30, 8, $this->currency_symbol . ' ' . number_format($product['price'], 2), 1, 0, 'R');
                $this->pdf->Cell(30, 8, $this->currency_symbol . ' ' . number_format($product['stock'] * $product['price'], 2), 1, 1, 'R');
            }
        } else {
            $this->pdf->Cell(175, 8, 'No hay productos disponibles', 1, 1, 'C');
        }
        
        return $this->pdf;
    }
    
    /**
     * Generar reporte de clientes
     */
    public function generateClientsReport($date_from, $date_to) {
        $this->pdf->AddPage();
        
        // Título del reporte
        $this->pdf->SetFont('helvetica', 'B', 20);
        $this->pdf->Cell(0, 10, 'REPORTE DE CLIENTES', 0, 1, 'C');
        $this->pdf->Ln(5);
        
        // Información del período
        $this->pdf->SetFont('helvetica', '', 12);
        $this->pdf->Cell(0, 8, 'Período: ' . date('d/m/Y', strtotime($date_from)) . ' - ' . date('d/m/Y', strtotime($date_to)), 0, 1, 'C');
        $this->pdf->Ln(10);
        
        // Obtener datos de clientes
        $clients_data = generateClientsReport($date_from, $date_to);
        
        // Resumen estadístico
        $this->pdf->SetFont('helvetica', 'B', 14);
        $this->pdf->Cell(0, 10, 'RESUMEN ESTADÍSTICO', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->Cell(60, 8, 'Total de Clientes:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($clients_data['total_clients']), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Clientes Activos:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($clients_data['active_clients']), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Ingresos Totales:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($clients_data['total_revenue'], 2), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Valor Promedio:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($clients_data['average_client_value'], 2), 0, 1);
        
        $this->pdf->Ln(15);
        
        // Tabla de clientes
        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->Cell(0, 10, 'DETALLE DE CLIENTES', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        // Encabezados de tabla
        $this->pdf->SetFont('helvetica', 'B', 9);
        $this->pdf->SetFillColor(240, 240, 240);
        $this->pdf->Cell(60, 8, 'Cliente', 1, 0, 'C', true);
        $this->pdf->Cell(30, 8, 'Compras', 1, 0, 'C', true);
        $this->pdf->Cell(40, 8, 'Total Gastado', 1, 0, 'C', true);
        $this->pdf->Cell(40, 8, 'Última Compra', 1, 1, 'C', true);
        
        // Datos de clientes
        $this->pdf->SetFont('helvetica', '', 8);
        if (!empty($clients_data['clients'])) {
            foreach ($clients_data['clients'] as $client) {
                $this->pdf->Cell(60, 8, substr($client['name'], 0, 25), 1, 0, 'L');
                $this->pdf->Cell(30, 8, number_format($client['purchase_count']), 1, 0, 'C');
                $this->pdf->Cell(40, 8, $this->currency_symbol . ' ' . number_format($client['total_spent'], 2), 1, 0, 'R');
                $this->pdf->Cell(40, 8, $client['last_purchase'] ? date('d/m/Y', strtotime($client['last_purchase'])) : 'Nunca', 1, 1, 'C');
            }
        } else {
            $this->pdf->Cell(170, 8, 'No hay clientes disponibles', 1, 1, 'C');
        }
        
        return $this->pdf;
    }
    
    /**
     * Generar reporte financiero
     */
    public function generateFinancialReport($date_from, $date_to) {
        $this->pdf->AddPage();
        
        // Título del reporte
        $this->pdf->SetFont('helvetica', 'B', 20);
        $this->pdf->Cell(0, 10, 'REPORTE FINANCIERO', 0, 1, 'C');
        $this->pdf->Ln(5);
        
        // Información del período
        $this->pdf->SetFont('helvetica', '', 12);
        $this->pdf->Cell(0, 8, 'Período: ' . date('d/m/Y', strtotime($date_from)) . ' - ' . date('d/m/Y', strtotime($date_to)), 0, 1, 'C');
        $this->pdf->Ln(10);
        
        // Obtener datos financieros
        $financial_data = generateFinancialReport($date_from, $date_to);
        
        // Resumen estadístico
        $this->pdf->SetFont('helvetica', 'B', 14);
        $this->pdf->Cell(0, 10, 'RESUMEN FINANCIERO', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->Cell(60, 8, 'Ingresos Totales:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($financial_data['total_income'], 2), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Gastos Totales:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($financial_data['total_expenses'], 2), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Beneficio Neto:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($financial_data['net_profit'], 2), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Margen de Beneficio:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($financial_data['profit_margin'], 1) . '%', 0, 1);
        
        $this->pdf->Ln(15);
        
        // Tabla de transacciones
        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->Cell(0, 10, 'DETALLE DE TRANSACCIONES', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        // Encabezados de tabla
        $this->pdf->SetFont('helvetica', 'B', 8);
        $this->pdf->SetFillColor(240, 240, 240);
        $this->pdf->Cell(30, 8, 'Fecha', 1, 0, 'C', true);
        $this->pdf->Cell(25, 8, 'Tipo', 1, 0, 'C', true);
        $this->pdf->Cell(60, 8, 'Descripción', 1, 0, 'C', true);
        $this->pdf->Cell(30, 8, 'Categoría', 1, 0, 'C', true);
        $this->pdf->Cell(30, 8, 'Monto', 1, 1, 'C', true);
        
        // Datos de transacciones
        $this->pdf->SetFont('helvetica', '', 7);
        if (!empty($financial_data['transactions'])) {
            foreach ($financial_data['transactions'] as $transaction) {
                $this->pdf->Cell(30, 8, date('d/m/Y', strtotime($transaction['date'])), 1, 0, 'C');
                $this->pdf->Cell(25, 8, $transaction['type'] === 'income' ? 'Ingreso' : 'Gasto', 1, 0, 'C');
                $this->pdf->Cell(60, 8, substr($transaction['description'], 0, 30), 1, 0, 'L');
                $this->pdf->Cell(30, 8, substr($transaction['category'], 0, 12), 1, 0, 'C');
                $this->pdf->Cell(30, 8, ($transaction['type'] === 'income' ? '+' : '-') . $this->currency_symbol . ' ' . number_format($transaction['amount'], 2), 1, 1, 'R');
            }
        } else {
            $this->pdf->Cell(175, 8, 'No hay transacciones disponibles', 1, 1, 'C');
        }
        
        return $this->pdf;
    }
    
    /**
     * Generar reporte general
     */
    public function generateGeneralReport($date_from, $date_to) {
        $this->pdf->AddPage();
        
        // Título del reporte
        $this->pdf->SetFont('helvetica', 'B', 20);
        $this->pdf->Cell(0, 10, 'REPORTE GENERAL DEL SISTEMA', 0, 1, 'C');
        $this->pdf->Ln(5);
        
        // Información del período
        $this->pdf->SetFont('helvetica', '', 12);
        $this->pdf->Cell(0, 8, 'Período: ' . date('d/m/Y', strtotime($date_from)) . ' - ' . date('d/m/Y', strtotime($date_to)), 0, 1, 'C');
        $this->pdf->Cell(0, 8, 'Generado el: ' . date('d/m/Y H:i:s'), 0, 1, 'C');
        $this->pdf->Ln(10);
        
        // Obtener datos generales
        $sales_data = generateSalesReport($date_from, $date_to);
        $inventory_data = generateInventoryReport();
        $clients_data = generateClientsReport($date_from, $date_to);
        $financial_data = generateFinancialReport($date_from, $date_to);
        
        // Resumen general
        $this->pdf->SetFont('helvetica', 'B', 14);
        $this->pdf->Cell(0, 10, 'RESUMEN GENERAL', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->Cell(60, 8, 'Total de Ventas:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($sales_data['total_sales']), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Ingresos Totales:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($sales_data['total_revenue'], 2), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Total de Productos:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($inventory_data['total_products']), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Total de Clientes:', 0, 0);
        $this->pdf->Cell(0, 8, number_format($clients_data['total_clients']), 0, 1);
        
        $this->pdf->Cell(60, 8, 'Beneficio Neto:', 0, 0);
        $this->pdf->Cell(0, 8, $this->currency_symbol . ' ' . number_format($financial_data['net_profit'], 2), 0, 1);
        
        $this->pdf->Ln(15);
        
        // Gráfico de resumen (texto)
        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->Cell(0, 10, 'ANÁLISIS DEL PERÍODO', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->MultiCell(0, 8, 'Este reporte general proporciona una visión completa del rendimiento del sistema durante el período especificado, incluyendo métricas de ventas, inventario, clientes y finanzas.', 0, 'L');
        
        $this->pdf->Ln(10);
        
        // Recomendaciones
        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->Cell(0, 10, 'RECOMENDACIONES', 0, 1, 'L');
        $this->pdf->Ln(5);
        
        $this->pdf->SetFont('helvetica', '', 10);
        if ($inventory_data['low_stock_count'] > 0) {
            $this->pdf->MultiCell(0, 8, '• Revisar productos con stock bajo para evitar desabastecimiento.', 0, 'L');
        }
        if ($financial_data['net_profit'] < 0) {
            $this->pdf->MultiCell(0, 8, '• Analizar gastos para mejorar la rentabilidad del negocio.', 0, 'L');
        }
        if ($sales_data['total_sales'] == 0) {
            $this->pdf->MultiCell(0, 8, '• Implementar estrategias de venta para aumentar los ingresos.', 0, 'L');
        }
        
        return $this->pdf;
    }
    
    /**
     * Generar PDF y devolver como string
     */
    public function generatePDF($report_type, $date_from = null, $date_to = null, $category = null, $status = null) {
        switch ($report_type) {
            case 'sales':
                $this->generateSalesReport($date_from, $date_to, $status);
                break;
            case 'inventory':
                $this->generateInventoryReport($category);
                break;
            case 'clients':
                $this->generateClientsReport($date_from, $date_to);
                break;
            case 'financial':
                $this->generateFinancialReport($date_from, $date_to);
                break;
            case 'general':
                $this->generateGeneralReport($date_from, $date_to);
                break;
            default:
                throw new Exception('Tipo de reporte no válido');
        }
        
        return $this->pdf->Output('', 'S');
    }
    
    /**
     * Descargar PDF
     */
    public function downloadPDF($report_type, $date_from = null, $date_to = null, $category = null, $status = null) {
        $filename = 'reporte_' . $report_type . '_' . date('Y-m-d_H-i-s') . '.pdf';
        
        switch ($report_type) {
            case 'sales':
                $this->generateSalesReport($date_from, $date_to, $status);
                break;
            case 'inventory':
                $this->generateInventoryReport($category);
                break;
            case 'clients':
                $this->generateClientsReport($date_from, $date_to);
                break;
            case 'financial':
                $this->generateFinancialReport($date_from, $date_to);
                break;
            case 'general':
                $this->generateGeneralReport($date_from, $date_to);
                break;
            default:
                throw new Exception('Tipo de reporte no válido');
        }
        
        $this->pdf->Output($filename, 'D');
    }
}

/**
 * Función helper para generar PDFs
 */
function generatePDFReport($report_type, $date_from = null, $date_to = null, $category = null, $status = null) {
    try {
        $generator = new SoftContaPDFGenerator();
        return $generator->generatePDF($report_type, $date_from, $date_to, $category, $status);
    } catch (Exception $e) {
        error_log('Error generando PDF: ' . $e->getMessage());
        return false;
    }
}

/**
 * Función helper para descargar PDFs
 */
function downloadPDFReport($report_type, $date_from = null, $date_to = null, $category = null, $status = null) {
    try {
        $generator = new SoftContaPDFGenerator();
        $generator->downloadPDF($report_type, $date_from, $date_to, $category, $status);
    } catch (Exception $e) {
        error_log('Error descargando PDF: ' . $e->getMessage());
        return false;
    }
}
?>
