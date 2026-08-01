<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
if (!class_exists('ZipArchive')) throw new RuntimeException('ZipArchive no está disponible.');

$directory = dirname(__DIR__) . '/storage/backups';
if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new RuntimeException('No se pudo crear el directorio de respaldos.');
$file = $directory . '/automatico-' . date('Y-m-d-His') . '.zip';
$zip = new ZipArchive();
if ($zip->open($file, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('No se pudo crear el ZIP.');
$sql = "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n";
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $safe = str_replace('`', '``', $table);
    $create = $pdo->query("SHOW CREATE TABLE `$safe`")->fetch(PDO::FETCH_NUM);
    $sql .= "\nDROP TABLE IF EXISTS `$safe`;\n{$create[1]};\n";
    $rows = $pdo->query("SELECT * FROM `$safe`");
    while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
        $columns = array_map(fn($column) => '`'.str_replace('`','``',$column).'`', array_keys($row));
        $values = array_map(fn($value) => $value === null ? 'NULL' : $pdo->quote((string)$value), array_values($row));
        $sql .= "INSERT INTO `$safe`(".implode(',',$columns).') VALUES('.implode(',',$values).");\n";
    }
}
$zip->addFromString('database.sql', $sql."SET FOREIGN_KEY_CHECKS=1;\n");
foreach (glob(dirname(__DIR__).'/storage/products/*') ?: [] as $productFile) if (is_file($productFile)) $zip->addFile($productFile, 'products/'.basename($productFile));
$zip->addFromString('LEEME.txt', 'Respaldo automático '.date(DATE_ATOM).'. No contiene config.php ni credenciales.');
$zip->close();
chmod($file, 0640);

$backups = glob($directory.'/automatico-*.zip') ?: [];
usort($backups, fn($a,$b) => filemtime($b) <=> filemtime($a));
foreach (array_slice($backups, 14) as $old) unlink($old);
echo basename($file).' '.filesize($file)." bytes\n";
