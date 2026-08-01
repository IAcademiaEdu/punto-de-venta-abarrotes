<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (!user()) { http_response_code(401); echo json_encode(['error'=>'Sesión vencida']); exit; }
$code=trim($_GET['code']??'');
$st=$pdo->prepare('SELECT id,nombre,codigo_barras,precio_venta,stock,unidad_medida FROM products WHERE activo=1 AND (codigo_barras=? OR sku=?) LIMIT 1');
$st->execute([$code,$code]);$product=$st->fetch();
if(!$product){http_response_code(404);echo json_encode(['error'=>'Producto no encontrado']);exit;}
echo json_encode($product,JSON_UNESCAPED_UNICODE|JSON_NUMERIC_CHECK);
