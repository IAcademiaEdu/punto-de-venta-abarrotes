<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require_admin();
$type=$_GET['type']??'';
if(!in_array($type,['ventas','inventario'],true)){http_response_code(400);exit('Reporte inválido');}
audit('exportar',$type);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$type.'-'.date('Y-m-d').'.csv"');
$out=fopen('php://output','w');
fwrite($out,"\xEF\xBB\xBF");
if($type==='ventas'){
 fputcsv($out,['Folio','Fecha','Cajero','Método','Estado','Subtotal','Descuento','Total']);
 $rows=$pdo->query('SELECT folio,creado_en,cajero_nombre,metodo_pago,estado,subtotal,descuento,total FROM sales ORDER BY id DESC');
 foreach($rows as $r)fputcsv($out,array_values($r));
}else{
 fputcsv($out,['Código','SKU','Producto','Categoría','Costo','Precio','Stock','Mínimo','Unidad','Valor costo','Valor venta']);
 $rows=$pdo->query('SELECT codigo_barras,sku,nombre,categoria,precio_compra,precio_venta,stock,stock_minimo,unidad_medida,(stock*precio_compra) valor_costo,(stock*precio_venta) valor_venta FROM products WHERE activo=1 ORDER BY nombre');
 foreach($rows as $r)fputcsv($out,array_values($r));
}
fclose($out);
