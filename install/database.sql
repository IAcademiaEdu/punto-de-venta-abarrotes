-- Abarrotes Control · MySQL 5.7+ / MariaDB 10.3+
-- Selecciona en phpMyAdmin la base creada en cPanel y luego importa este archivo.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,nombre VARCHAR(100) NOT NULL,email VARCHAR(150) NOT NULL UNIQUE,
 username VARCHAR(60) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,rol ENUM('dueno','admin','cajero','almacenista','contador') NOT NULL DEFAULT 'cajero',
 nombre_ticket VARCHAR(80) NULL,telefono VARCHAR(30) NULL,auth_pin_hash VARCHAR(255) NULL,two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0,two_factor_secret TEXT NULL,recovery_code_hashes TEXT NULL,
 activo TINYINT(1) NOT NULL DEFAULT 1,must_change_password TINYINT(1) NOT NULL DEFAULT 1,session_version INT UNSIGNED NOT NULL DEFAULT 1,ultimo_acceso DATETIME NULL,creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,codigo_barras VARCHAR(64) NULL UNIQUE,sku VARCHAR(64) NULL UNIQUE,nombre VARCHAR(200) NOT NULL,
 descripcion TEXT NULL,categoria VARCHAR(100) NULL,precio_compra DECIMAL(12,2) NOT NULL DEFAULT 0,precio_venta DECIMAL(12,2) NOT NULL DEFAULT 0,
 stock DECIMAL(12,3) NOT NULL DEFAULT 0,stock_minimo DECIMAL(12,3) NOT NULL DEFAULT 5,unidad_medida VARCHAR(20) NOT NULL DEFAULT 'pieza',
 foto VARCHAR(255) NULL,activo TINYINT(1) NOT NULL DEFAULT 1,creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_products_code(codigo_barras),INDEX idx_products_name(nombre),INDEX idx_products_stock(stock)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,folio VARCHAR(30) NOT NULL UNIQUE,subtotal DECIMAL(12,2) NOT NULL,
 descuento DECIMAL(12,2) NOT NULL DEFAULT 0,descuento_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 0,total DECIMAL(12,2) NOT NULL,monto_devuelto DECIMAL(12,2) NOT NULL DEFAULT 0,
 metodo_pago ENUM('efectivo','tarjeta','mercado_pago','transferencia','mixto') NOT NULL DEFAULT 'efectivo',
 estado_pago ENUM('confirmado','pendiente','rechazado','reembolsado_parcial','reembolsado') NOT NULL DEFAULT 'confirmado',referencia_pago VARCHAR(120) NULL,operacion_clave CHAR(36) NULL UNIQUE,
 pagado_con DECIMAL(12,2) NOT NULL DEFAULT 0,cambio DECIMAL(12,2) NOT NULL DEFAULT 0,usuario_id INT UNSIGNED NOT NULL,
 cajero_nombre VARCHAR(100) NOT NULL,cash_session_id BIGINT UNSIGNED NULL,notas TEXT NULL,estado ENUM('completada','parcial','cancelada','pendiente') DEFAULT 'completada',
 cancelado_en DATETIME NULL,cancelado_por INT UNSIGNED NULL,motivo_cancelacion VARCHAR(255) NULL,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_sales_user FOREIGN KEY(usuario_id) REFERENCES users(id),
 INDEX idx_sales_date(creado_en),INDEX idx_sales_status(estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,venta_id BIGINT UNSIGNED NOT NULL,producto_id INT UNSIGNED NOT NULL,
 cantidad DECIMAL(12,3) NOT NULL,precio_unitario DECIMAL(12,2) NOT NULL,costo_unitario DECIMAL(12,2) NOT NULL DEFAULT 0,subtotal DECIMAL(12,2) NOT NULL,descuento DECIMAL(12,2) NOT NULL DEFAULT 0,total DECIMAL(12,2) NOT NULL,
 CONSTRAINT fk_items_sale FOREIGN KEY(venta_id) REFERENCES sales(id),CONSTRAINT fk_items_product FOREIGN KEY(producto_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,producto_id INT UNSIGNED NOT NULL,tipo ENUM('entrada','salida','ajuste','venta','devolucion','compra') NOT NULL,
 cantidad DECIMAL(12,3) NOT NULL,stock_anterior DECIMAL(12,3) NOT NULL,stock_nuevo DECIMAL(12,3) NOT NULL,motivo VARCHAR(255) NULL,referencia VARCHAR(80) NULL,
 usuario_id INT UNSIGNED NOT NULL,creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_log_product FOREIGN KEY(producto_id) REFERENCES products(id),CONSTRAINT fk_log_user FOREIGN KEY(usuario_id) REFERENCES users(id),
 INDEX idx_log_date(creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,clave VARCHAR(80) NOT NULL UNIQUE,valor TEXT NULL,
 actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cfdi_invoices (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,venta_id BIGINT UNSIGNED NULL,cliente_id INT UNSIGNED NULL,uuid VARCHAR(50) NULL UNIQUE,rfc_receptor VARCHAR(13) NULL,
 nombre_receptor VARCHAR(200) NULL,uso_cfdi VARCHAR(5) NULL,regimen_receptor VARCHAR(5) NULL,codigo_postal VARCHAR(5) NULL,
 total DECIMAL(12,2) NULL,estado ENUM('pendiente','timbrada','cancelada','error') DEFAULT 'pendiente',pac VARCHAR(80) NULL,
 xml_file VARCHAR(255) NULL,pdf_file VARCHAR(255) NULL,respuesta_pac TEXT NULL,creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_cfdi_sale FOREIGN KEY(venta_id) REFERENCES sales(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NULL,accion VARCHAR(50) NOT NULL,entidad VARCHAR(50) NOT NULL,
 entidad_id BIGINT NULL,detalles JSON NULL,ip VARCHAR(45) NULL,creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_audit_user FOREIGN KEY(user_id) REFERENCES users(id),INDEX idx_audit_date(creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,identifier VARCHAR(190) NOT NULL,exitoso TINYINT(1) NOT NULL DEFAULT 0,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX idx_login_guard(identifier,creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,selector CHAR(16) NOT NULL UNIQUE,
 token_hash CHAR(64) NOT NULL,expires_at DATETIME NOT NULL,used_at DATETIME NULL,created_ip VARCHAR(45) NULL,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_reset_user FOREIGN KEY(user_id) REFERENCES users(id),INDEX idx_reset_expiry(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suspended_sales (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,nombre VARCHAR(100) NOT NULL,items_json JSON NOT NULL,usuario_id INT UNSIGNED NOT NULL,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_suspended_user FOREIGN KEY(usuario_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_returns (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,venta_id BIGINT UNSIGNED NOT NULL,producto_id INT UNSIGNED NOT NULL,cantidad DECIMAL(12,3) NOT NULL,
 monto DECIMAL(12,2) NOT NULL,motivo VARCHAR(255) NOT NULL,referencia_reembolso VARCHAR(120) NULL,usuario_id INT UNSIGNED NOT NULL,creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_return_sale FOREIGN KEY(venta_id) REFERENCES sales(id),CONSTRAINT fk_return_product FOREIGN KEY(producto_id) REFERENCES products(id),CONSTRAINT fk_return_user FOREIGN KEY(usuario_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cash_sessions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,usuario_id INT UNSIGNED NOT NULL,fondo_inicial DECIMAL(12,2) NOT NULL DEFAULT 0,
 efectivo_esperado DECIMAL(12,2) NULL,efectivo_contado DECIMAL(12,2) NULL,diferencia DECIMAL(12,2) NULL,
 estado ENUM('abierta','cerrada') NOT NULL DEFAULT 'abierta',abierto_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,cerrado_en DATETIME NULL,
 notas_cierre TEXT NULL,CONSTRAINT fk_cash_user FOREIGN KEY(usuario_id) REFERENCES users(id),INDEX idx_cash_status(usuario_id,estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cash_movements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,cash_session_id BIGINT UNSIGNED NOT NULL,usuario_id INT UNSIGNED NOT NULL,
 tipo ENUM('ingreso','retiro') NOT NULL,monto DECIMAL(12,2) NOT NULL,concepto VARCHAR(255) NOT NULL,creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_cm_session FOREIGN KEY(cash_session_id) REFERENCES cash_sessions(id),CONSTRAINT fk_cm_user FOREIGN KEY(usuario_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suppliers (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,nombre VARCHAR(180) NOT NULL,giro VARCHAR(180) NULL,contacto VARCHAR(120) NULL,telefono VARCHAR(30) NULL,
 email VARCHAR(150) NULL,rfc VARCHAR(13) NULL,direccion VARCHAR(255) NULL,sitio_web VARCHAR(255) NULL,notas TEXT NULL,verificado_en DATE NULL,
 activo TINYINT(1) NOT NULL DEFAULT 1,creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchases (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,folio VARCHAR(30) NOT NULL UNIQUE,proveedor_id INT UNSIGNED NOT NULL,total DECIMAL(12,2) NOT NULL,
 usuario_id INT UNSIGNED NOT NULL,referencia VARCHAR(100) NULL,notas TEXT NULL,creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_purchase_supplier FOREIGN KEY(proveedor_id) REFERENCES suppliers(id),CONSTRAINT fk_purchase_user FOREIGN KEY(usuario_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchase_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,compra_id BIGINT UNSIGNED NOT NULL,producto_id INT UNSIGNED NOT NULL,
 cantidad DECIMAL(12,3) NOT NULL,costo_unitario DECIMAL(12,2) NOT NULL,total DECIMAL(12,2) NOT NULL,lote VARCHAR(80) NULL,caducidad DATE NULL,
 CONSTRAINT fk_pi_purchase FOREIGN KEY(compra_id) REFERENCES purchases(id),CONSTRAINT fk_pi_product FOREIGN KEY(producto_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,rfc VARCHAR(13) NOT NULL UNIQUE,nombre VARCHAR(200) NOT NULL,regimen_fiscal VARCHAR(3) NOT NULL,
 codigo_postal VARCHAR(5) NOT NULL,uso_cfdi VARCHAR(4) NOT NULL,email VARCHAR(150) NULL,activo TINYINT(1) NOT NULL DEFAULT 1,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_batches (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,producto_id INT UNSIGNED NOT NULL,lote VARCHAR(80) NOT NULL,
 cantidad_inicial DECIMAL(12,3) NOT NULL,cantidad_disponible DECIMAL(12,3) NOT NULL,caducidad DATE NULL,notas VARCHAR(255) NULL,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_batch_product FOREIGN KEY(producto_id) REFERENCES products(id),UNIQUE KEY uq_product_batch(producto_id,lote),INDEX idx_batch_expiry(caducidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_item_batches (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,venta_item_id BIGINT UNSIGNED NOT NULL,lote_id BIGINT UNSIGNED NOT NULL,
 cantidad DECIMAL(12,3) NOT NULL,cantidad_devuelta DECIMAL(12,3) NOT NULL DEFAULT 0,
 CONSTRAINT fk_sib_item FOREIGN KEY(venta_item_id) REFERENCES sale_items(id),CONSTRAINT fk_sib_batch FOREIGN KEY(lote_id) REFERENCES product_batches(id),INDEX idx_sib_item(venta_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_counts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,producto_id INT UNSIGNED NOT NULL,existencia_sistema DECIMAL(12,3) NOT NULL,
 existencia_contada DECIMAL(12,3) NOT NULL,diferencia DECIMAL(12,3) NOT NULL,usuario_id INT UNSIGNED NOT NULL,notas VARCHAR(255) NULL,
 creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_count_product FOREIGN KEY(producto_id) REFERENCES products(id),CONSTRAINT fk_count_user FOREIGN KEY(usuario_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS folio_sequences (
 tipo VARCHAR(40) PRIMARY KEY,ultimo INT UNSIGNED NOT NULL DEFAULT 0,actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings(clave,valor) VALUES
 ('nombre_tienda','Mi Abarrote'),('razon_social',''),('rfc_tienda',''),('regimen_fiscal',''),('direccion_tienda',''),('direccion_sucursal',''),
 ('telefono_tienda',''),('email_tienda',''),('mensaje_ticket','¡Gracias por su compra!'),('color_primario','#176b47'),
 ('moneda','MXN'),('zona_horaria','America/Mazatlan'),('iva_porcentaje','16'),('logo_tienda',''),('pac_proveedor',''),
 ('pago_efectivo','1'),('pago_tarjeta','1'),('pago_mercado_pago','1'),('pago_transferencia','1'),('terminal_tarjeta',''),('tarjeta_instrucciones',''),
 ('mercado_pago_alias',''),('mercado_pago_link',''),('banco_nombre',''),('banco_titular',''),('banco_cuenta',''),('banco_clabe',''),('transferencia_concepto','')
ON DUPLICATE KEY UPDATE clave=VALUES(clave);

SET FOREIGN_KEY_CHECKS=1;
