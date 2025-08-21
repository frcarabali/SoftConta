-- Esquema de base de datos para Sistema de Gestión Administrativa
-- Compatible con MariaDB/MySQL

-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS herrajes_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE herrajes_erp;

-- Tabla de clientes
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(50) NOT NULL,
    address TEXT DEFAULT '',
    company VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clients_email (email),
    INDEX idx_clients_name (name)
);

-- Tabla de proveedores
CREATE TABLE IF NOT EXISTS suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(50) NOT NULL,
    address TEXT DEFAULT '',
    company VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_suppliers_email (email),
    INDEX idx_suppliers_name (name)
);

-- Tabla de productos
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT DEFAULT '',
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    min_stock INT NOT NULL DEFAULT 0,
    sku VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(100) NOT NULL DEFAULT 'General',
    supplier_id INT NULL,
    apply_tax BOOLEAN DEFAULT FALSE,
    tax_rate DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    CONSTRAINT positive_price CHECK (price >= 0),
    CONSTRAINT positive_cost CHECK (cost >= 0),
    CONSTRAINT positive_stock CHECK (stock >= 0),
    CONSTRAINT positive_min_stock CHECK (min_stock >= 0),
    CONSTRAINT positive_tax_rate CHECK (tax_rate >= 0),
    INDEX idx_products_sku (sku),
    INDEX idx_products_category (category),
    INDEX idx_products_stock (stock, min_stock),
    INDEX idx_products_tax (apply_tax, tax_rate)
);

-- Tabla de cuentas bancarias
CREATE TABLE IF NOT EXISTS bank_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    account_number VARCHAR(100) NOT NULL,
    bank_name VARCHAR(255) NOT NULL,
    balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabla de transacciones
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('income', 'expense') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'General',
    account_id INT NOT NULL,
    date DATE NOT NULL DEFAULT CURRENT_DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES bank_accounts(id) ON DELETE CASCADE,
    CONSTRAINT positive_amount CHECK (amount > 0),
    INDEX idx_transactions_type (type),
    INDEX idx_transactions_date (date),
    INDEX idx_transactions_account (account_id)
);

-- Tabla de ventas
CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    date DATE NOT NULL DEFAULT CURRENT_DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    CONSTRAINT positive_total CHECK (total >= 0),
    INDEX idx_sales_client (client_id),
    INDEX idx_sales_date (date),
    INDEX idx_sales_status (status)
);

-- Tabla de items de venta
CREATE TABLE IF NOT EXISTS sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    tax_amount DECIMAL(12,2) DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL,
    apply_tax BOOLEAN DEFAULT FALSE,
    tax_rate DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT positive_quantity CHECK (quantity > 0),
    CONSTRAINT positive_price CHECK (price >= 0),
    CONSTRAINT positive_subtotal CHECK (subtotal >= 0),
    CONSTRAINT positive_tax_amount CHECK (tax_amount >= 0),
    CONSTRAINT positive_total CHECK (total >= 0),
    CONSTRAINT positive_tax_rate CHECK (tax_rate >= 0),
    INDEX idx_sale_items_sale (sale_id),
    INDEX idx_sale_items_product (product_id)
);

-- Tabla de tareas/agenda
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT DEFAULT '',
    due_date DATETIME NOT NULL,
    completed BOOLEAN DEFAULT FALSE,
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tasks_due_date (due_date),
    INDEX idx_tasks_completed (completed)
);

-- Tabla de logs de auditoría
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(255) NOT NULL,
    table_name VARCHAR(100) NOT NULL,
    record_id VARCHAR(100) NOT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_timestamp (timestamp),
    INDEX idx_audit_table (table_name)
);

-- Tabla de configuración del sistema
CREATE TABLE IF NOT EXISTS system_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_key VARCHAR(100) NOT NULL UNIQUE,
    config_value TEXT NOT NULL,
    config_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description TEXT DEFAULT '',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_config_key (config_key)
);

-- Insertar configuraciones por defecto
INSERT INTO system_config (config_key, config_value, config_type, description) VALUES
('company_name', 'SoftConta', 'string', 'Nombre de la empresa'),
('company_logo', '', 'string', 'URL del logo de la empresa'),
('currency', 'COP', 'string', 'Tipo de moneda (COP, USD, EUR)'),
('currency_symbol', '$', 'string', 'Símbolo de la moneda'),
('email_host', '', 'string', 'Servidor SMTP para correo electrónico'),
('email_port', '587', 'number', 'Puerto SMTP'),
('email_username', '', 'string', 'Usuario del correo electrónico'),
('email_password', '', 'string', 'Contraseña del correo electrónico'),
('email_encryption', 'tls', 'string', 'Tipo de encriptación (tls, ssl)'),
('backup_enabled', '1', 'boolean', 'Habilitar backups automáticos'),
('backup_frequency', 'daily', 'string', 'Frecuencia de backup (daily, weekly, monthly)'),
('backup_retention', '30', 'number', 'Días de retención de backups'),
('system_version', '4.3.1', 'string', 'Versión del sistema'),
('theme_mode', 'light', 'string', 'Modo del tema (light, dark)'),
('tax_enabled', '1', 'boolean', 'Habilitar sistema de impuestos'),
('tax_name', 'I.V.A.', 'string', 'Nombre del impuesto'),
('tax_rate', '19.00', 'number', 'Tasa de impuesto por defecto (%)'),
('last_backup', '', 'string', 'Fecha del último backup realizado');

-- Insertar datos de ejemplo para cuentas bancarias
INSERT INTO bank_accounts (name, account_number, bank_name, balance) VALUES
('Cuenta Principal', '1234567890', 'Banco Nacional', 50000.00),
('Cuenta de Ahorros', '0987654321', 'Banco Nacional', 25000.00);

-- Insertar datos de ejemplo para proveedores
INSERT INTO suppliers (name, email, phone, company) VALUES
('Proveedor A', 'proveedor@a.com', '123-456-7890', 'Empresa A'),
('Proveedor B', 'proveedor@b.com', '098-765-4321', 'Empresa B');

-- Insertar datos de ejemplo para productos
INSERT INTO products (name, description, price, cost, stock, min_stock, sku, category, supplier_id) VALUES
('Producto 1', 'Descripción del producto 1', 100.00, 70.00, 50, 10, 'PROD-001', 'Electrónicos', 1),
('Producto 2', 'Descripción del producto 2', 150.00, 100.00, 30, 5, 'PROD-002', 'Ropa', 2),
('Producto 3', 'Descripción del producto 3', 75.50, 50.00, 100, 15, 'PROD-003', 'Hogar', 1);

-- Insertar datos de ejemplo para clientes
INSERT INTO clients (name, email, phone, company) VALUES
('Juan Pérez', 'juan@email.com', '555-123-4567', 'Empresa XYZ'),
('María García', 'maria@email.com', '555-987-6543', 'Compañía ABC'),
('Carlos López', 'carlos@email.com', '555-456-7890', 'Negocio 123');
