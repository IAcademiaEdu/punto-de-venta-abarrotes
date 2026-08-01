<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require_admin();
$result=null;$error=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 try{
  if(empty($_FILES['archivo']['tmp_name'])||$_FILES['archivo']['size']>2_000_000)throw new RuntimeException('Selecciona un CSV de máximo 2 MB.');
  $fh=fopen($_FILES['archivo']['tmp_name'],'r');if(!$fh)throw new RuntimeException('No se pudo leer el archivo.');
  $header=fgetcsv($fh);$expected=['codigo_barras','sku','nombre','categoria','precio_compra','precio_venta','stock','stock_minimo','unidad_medida'];
  $header=array_map(fn($v)=>strtolower(trim((string)$v)),$header?:[]);
  if($header!==$expected)throw new RuntimeException('Las columnas no coinciden con la plantilla.');
  $pdo->beginTransaction();$count=0;
  $sql="INSERT INTO products(codigo_barras,sku,nombre,categoria,precio_compra,precio_venta,stock,stock_minimo,unidad_medida) VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE nombre=VALUES(nombre),categoria=VALUES(categoria),precio_compra=VALUES(precio_compra),precio_venta=VALUES(precio_venta),stock_minimo=VALUES(stock_minimo),unidad_medida=VALUES(unidad_medida)";
  $st=$pdo->prepare($sql);
  while(($row=fgetcsv($fh))!==false){if(count($row)!==9)throw new RuntimeException('Una fila tiene un número incorrecto de columnas.');$row=array_map('trim',$row);if($row[2]==='')continue;$row[0]=$row[0]?:null;$row[1]=$row[1]?:null;$st->execute($row);$count++;if($count>5000)throw new RuntimeException('El límite es de 5,000 productos por importación.');}
  fclose($fh);$pdo->commit();audit('importar','products',null,['filas'=>$count]);$result="$count productos procesados correctamente.";
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Importar productos</title><link rel="stylesheet" href="assets/css/app.css"></head><body><main style="grid-column:auto;max-width:760px;margin:auto"><a href="app.php?p=productos">← Volver a productos</a><form method="post" enctype="multipart/form-data" class="panel form-card" style="margin-top:18px"><input type="hidden" name="csrf" value="<?=csrf()?>"><p class="eyebrow">CARGA MASIVA</p><h1>Importar productos</h1><?php if($result):?><div class="alert success"><?=e($result)?></div><?php endif?><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif?><p>Usa un archivo CSV UTF-8 con estas columnas, exactamente en este orden:</p><pre class="csv-example">codigo_barras,sku,nombre,categoria,precio_compra,precio_venta,stock,stock_minimo,unidad_medida</pre><label>Archivo CSV<input type="file" name="archivo" accept=".csv,text/csv" required></label><button class="primary">Procesar archivo</button></form></main></body></html>
