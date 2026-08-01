<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

$required = [
    ['sales','monto_devuelto'],['sales','estado_pago'],['sales','operacion_clave'],
    ['sale_items','subtotal'],['sale_items','descuento'],['purchase_items','lote'],['users','two_factor_enabled'],
];
$ok = true;
$st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
foreach ($required as [$table,$column]) { $st->execute([$table,$column]); if (!(bool)$st->fetchColumn()) { $ok=false; break; } }
foreach (['sale_item_batches','folio_sequences'] as $table) { $check=$pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$check->execute([$table]);if(!(bool)$check->fetchColumn()){$ok=false;break;} }
http_response_code($ok ? 200 : 503);
header('Content-Type: text/plain; charset=utf-8');
echo $ok ? 'OK' : 'NO DISPONIBLE';
