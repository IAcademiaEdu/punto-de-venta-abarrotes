<?php
declare(strict_types=1);

$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('Falta config.php. Copia config.example.php y agrega los datos de MySQL.');
}
$config = require $configFile;
date_default_timezone_set($config['app']['timezone'] ?? 'America/Mazatlan');
ini_set('display_errors', ($config['app']['production'] ?? true) ? '0' : '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/logs/php-errors.log');

session_name('abarrotes_session');
ini_set('session.use_only_cookies','1');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']),
    'httponly' => true, 'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (!empty($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > 7200) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
if(!empty($_SERVER['HTTPS'])) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header("Permissions-Policy: camera=(self), geolocation=(), microphone=()");
$cspNonce=base64_encode(random_bytes(18));
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; img-src 'self' data: blob:; style-src 'self' 'nonce-$cspNonce' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self' 'nonce-$cspNonce'; connect-src 'self'");

try {
    $db = $config['db'];
    $pdo = new PDO(
        "mysql:host={$db['host']};dbname={$db['name']};charset={$db['charset']}",
        $db['user'], $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(503);
    exit('No fue posible conectar con la base de datos.');
}

try {
    $migration=$pdo->prepare("SELECT valor FROM settings WHERE clave='schema_payment_methods_v1'");
    $migration->execute();
    if($migration->fetchColumn()!=='1'){
        $pdo->exec("ALTER TABLE sales MODIFY metodo_pago ENUM('efectivo','tarjeta','mercado_pago','transferencia','mixto') NOT NULL DEFAULT 'efectivo'");
        $pdo->prepare("INSERT INTO settings(clave,valor) VALUES('schema_payment_methods_v1','1') ON DUPLICATE KEY UPDATE valor='1'")->execute();
    }
} catch(Throwable $e) {
    error_log('Migración de métodos de pago: '.$e->getMessage());
}

try {
    $migration=$pdo->prepare("SELECT valor FROM settings WHERE clave='schema_suppliers_catalog_v1'");
    $migration->execute();
    if($migration->fetchColumn()!=='1'){
        $pdo->exec("ALTER TABLE suppliers ADD COLUMN giro VARCHAR(180) NULL AFTER nombre, ADD COLUMN direccion VARCHAR(255) NULL AFTER rfc, ADD COLUMN sitio_web VARCHAR(255) NULL AFTER direccion, ADD COLUMN notas TEXT NULL AFTER sitio_web, ADD COLUMN verificado_en DATE NULL AFTER notas");
        $pdo->prepare("INSERT INTO settings(clave,valor) VALUES('schema_suppliers_catalog_v1','1') ON DUPLICATE KEY UPDATE valor='1'")->execute();
    }
} catch(Throwable $e) {
    error_log('Migración de catálogo de proveedores: '.$e->getMessage());
}

try {
    $migration=$pdo->prepare("SELECT valor FROM settings WHERE clave='schema_operations_v2'");
    $migration->execute();
    if($migration->fetchColumn()!=='1'){
        $columnExists=function(string $table,string $column)use($pdo):bool{$st=$pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');$st->execute([$table,$column]);return (bool)$st->fetchColumn();};
        if(!$columnExists('sales','monto_devuelto'))$pdo->exec("ALTER TABLE sales ADD COLUMN monto_devuelto DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER total");
        if(!$columnExists('sales','estado_pago'))$pdo->exec("ALTER TABLE sales ADD COLUMN estado_pago ENUM('confirmado','pendiente','rechazado','reembolsado_parcial','reembolsado') NOT NULL DEFAULT 'confirmado' AFTER metodo_pago");
        if(!$columnExists('sales','referencia_pago'))$pdo->exec("ALTER TABLE sales ADD COLUMN referencia_pago VARCHAR(120) NULL AFTER estado_pago");
        if(!$columnExists('sales','operacion_clave')){$pdo->exec("ALTER TABLE sales ADD COLUMN operacion_clave CHAR(36) NULL AFTER referencia_pago");$pdo->exec("ALTER TABLE sales ADD UNIQUE KEY uq_sales_operation(operacion_clave)");}
        if(!$columnExists('sale_items','subtotal')){$pdo->exec("ALTER TABLE sale_items ADD COLUMN subtotal DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER costo_unitario, ADD COLUMN descuento DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER subtotal");$pdo->exec("UPDATE sale_items si JOIN sales s ON s.id=si.venta_id SET si.subtotal=si.total,si.descuento=ROUND(CASE WHEN s.subtotal>0 THEN si.total*s.descuento/s.subtotal ELSE 0 END,2),si.total=si.total-ROUND(CASE WHEN s.subtotal>0 THEN si.total*s.descuento/s.subtotal ELSE 0 END,2)");}
        if(!$columnExists('sale_returns','referencia_reembolso'))$pdo->exec("ALTER TABLE sale_returns ADD COLUMN referencia_reembolso VARCHAR(120) NULL AFTER motivo");
        if(!$columnExists('purchase_items','lote'))$pdo->exec("ALTER TABLE purchase_items ADD COLUMN lote VARCHAR(80) NULL AFTER total, ADD COLUMN caducidad DATE NULL AFTER lote");
        $pdo->exec("CREATE TABLE IF NOT EXISTS sale_item_batches (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,venta_item_id BIGINT UNSIGNED NOT NULL,lote_id BIGINT UNSIGNED NOT NULL,cantidad DECIMAL(12,3) NOT NULL,cantidad_devuelta DECIMAL(12,3) NOT NULL DEFAULT 0,CONSTRAINT fk_sib_item FOREIGN KEY(venta_item_id) REFERENCES sale_items(id),CONSTRAINT fk_sib_batch FOREIGN KEY(lote_id) REFERENCES product_batches(id),INDEX idx_sib_item(venta_item_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS folio_sequences (tipo VARCHAR(40) PRIMARY KEY,ultimo INT UNSIGNED NOT NULL DEFAULT 0,actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->prepare("INSERT INTO settings(clave,valor) VALUES('schema_operations_v2','1') ON DUPLICATE KEY UPDATE valor='1'")->execute();
    }
} catch(Throwable $e) {
    error_log('Migración de operaciones v2: '.$e->getMessage());
}

try {
    $migration=$pdo->prepare("SELECT valor FROM settings WHERE clave='schema_2fa_v1'");$migration->execute();
    if($migration->fetchColumn()!=='1'){$st=$pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');$st->execute(['users','two_factor_enabled']);if(!(bool)$st->fetchColumn())$pdo->exec("ALTER TABLE users ADD COLUMN two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER auth_pin_hash, ADD COLUMN two_factor_secret TEXT NULL AFTER two_factor_enabled, ADD COLUMN recovery_code_hashes TEXT NULL AFTER two_factor_secret");$pdo->prepare("INSERT INTO settings(clave,valor) VALUES('schema_2fa_v1','1') ON DUPLICATE KEY UPDATE valor='1'")->execute();}
} catch(Throwable $e) { error_log('Migración de autenticación de dos factores: '.$e->getMessage()); }

try {
    $migration=$pdo->prepare("SELECT valor FROM settings WHERE clave='schema_2fa_optional_v1'");$migration->execute();
    if($migration->fetchColumn()!=='1'){$pdo->exec('UPDATE users SET two_factor_enabled=0,two_factor_secret=NULL,recovery_code_hashes=NULL');unset($_SESSION['totp_setup_secret'],$_SESSION['recovery_codes']);$pdo->prepare("INSERT INTO settings(clave,valor) VALUES('schema_2fa_optional_v1','1') ON DUPLICATE KEY UPDATE valor='1'")->execute();}
} catch(Throwable $e) { error_log('Desactivación inicial de autenticación de dos factores: '.$e->getMessage()); }

function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('La sesión venció. Regresa e inténtalo de nuevo.');
    }
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!user()) { header('Location: index.php'); exit; } }
function can(string $permission): bool {
    $matrix = [
        'dueno'=>['*'],
        'admin'=>['products.manage','inventory.manage','sales.manage','sales.cancel','sales.discount','purchases.manage','suppliers.manage','customers.manage','cfdi.manage','reports.view','users.manage','audit.view','settings.manage','backups.manage'],
        'cajero'=>['sales.create','sales.view','cash.manage','products.view'],
        'almacenista'=>['products.view','products.manage','inventory.manage','purchases.manage','suppliers.manage'],
        'contador'=>['sales.view','customers.manage','cfdi.manage','reports.view'],
    ];
    $grants=$matrix[user()['rol']??'']??[];
    return in_array('*',$grants,true)||in_array($permission,$grants,true);
}
function require_permission(string $permission): void { require_login(); if(!can($permission)){flash('error','No tienes permiso para realizar esta acción.');go('dashboard');} }
function require_admin(): void {$page=$_GET['p']??'';$map=['producto'=>'products.manage','cfdi'=>'cfdi.manage','proveedores'=>'suppliers.manage','clientes'=>'customers.manage','reportes'=>'reports.view','auditoria'=>'audit.view','configuracion'=>'settings.manage','usuarios'=>'users.manage'];require_permission($map[$page]??'users.manage');}
function flash(string $type, string $message): void { $_SESSION['flash'][] = [$type, $message]; }
function go(string $page, array $params = []): never {
    $query = http_build_query(['p' => $page] + $params);
    header("Location: app.php?$query"); exit;
}
function money(mixed $value): string { return '$' . number_format((float)$value, 2); }
function next_folio(PDO $pdo,string $type,string $prefix): string {$day=date('Ymd');$key=$type.':'.$day;$pdo->prepare('INSERT IGNORE INTO folio_sequences(tipo,ultimo) VALUES(?,0)')->execute([$key]);$st=$pdo->prepare('SELECT ultimo FROM folio_sequences WHERE tipo=? FOR UPDATE');$st->execute([$key]);$next=(int)$st->fetchColumn()+1;$pdo->prepare('UPDATE folio_sequences SET ultimo=? WHERE tipo=?')->execute([$next,$key]);return $prefix.$day.str_pad((string)$next,5,'0',STR_PAD_LEFT);}
function payment_label(string $method): string { return ['efectivo'=>'Efectivo','tarjeta'=>'Tarjeta de crédito o débito','mercado_pago'=>'Mercado Pago','transferencia'=>'Transferencia bancaria','mixto'=>'Pago mixto'][$method]??ucfirst(str_replace('_',' ',$method)); }
function setting(string $key, string $fallback = ''): string {
    global $pdo;
    $st = $pdo->prepare('SELECT valor FROM settings WHERE clave=?');
    $st->execute([$key]);
    return (string)($st->fetchColumn() ?: $fallback);
}
function audit(string $action, string $entity, ?int $entityId = null, array $details = []): void {
    global $pdo;
    $st = $pdo->prepare('INSERT INTO audit_log(user_id,accion,entidad,entidad_id,detalles,ip) VALUES(?,?,?,?,?,?)');
    $st->execute([user()['id'] ?? null, $action, $entity, $entityId, json_encode($details, JSON_UNESCAPED_UNICODE), $_SERVER['REMOTE_ADDR'] ?? null]);
}
if(!empty($_SESSION['user']['id'])){$st=$pdo->prepare('SELECT activo,session_version,rol,nombre FROM users WHERE id=?');$st->execute([$_SESSION['user']['id']]);$fresh=$st->fetch();if(!$fresh||!$fresh['activo']||(int)$fresh['session_version']!==(int)($_SESSION['user']['session_version']??0)){$_SESSION=[];session_regenerate_id(true);header('Location: index.php');exit;}$_SESSION['user']['rol']=$fresh['rol'];$_SESSION['user']['nombre']=$fresh['nombre'];$_SESSION['user']['must_setup_2fa']=false;}
