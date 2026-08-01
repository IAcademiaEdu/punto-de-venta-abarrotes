<?php
require dirname(__DIR__).'/lib/SimplePdf.php';
$rows=[];for($i=1;$i<=65;$i++)$rows[]=['Producto '.$i,$i,number_format($i*17.35,2),number_format($i*8.10,2)];
file_put_contents(__DIR__.'/sample-report.pdf',SimplePdf::render('REPORTE DE UTILIDAD - CONTROL DE CALIDAD',['Producto','Unidades','Ventas','Costo'],$rows));
