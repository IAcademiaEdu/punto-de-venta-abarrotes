<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$findings = [];
$files = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

foreach ($iterator as $file) {
    if ($file->getExtension() === 'php' && !str_contains($file->getPathname(), '/scripts/security_audit.php')) {
        $files[] = $file->getPathname();
    }
}

foreach ($files as $file) {
    $code = file_get_contents($file);
    foreach ([
        '/\beval\s*\(/' => 'Uso de eval',
        '/\bshell_exec\s*\(/' => 'Ejecución de shell',
        '/(?<!->)\bexec\s*\(/' => 'Ejecución de shell',
        '/\bunserialize\s*\(/' => 'Deserialización insegura',
    ] as $pattern => $label) {
        if (preg_match($pattern, $code)) {
            $findings[] = ['alta', $label, $file];
        }
    }
    if (preg_match("/ini_set\(\s*'display_errors'\s*,\s*'1'\s*\)/", $code)) {
        $findings[] = ['media', 'Errores visibles', $file];
    }
}

echo "AUDITORÍA ESTÁTICA DE SEGURIDAD\n";
echo 'Archivos revisados: ' . count($files) . "\n";
if (!$findings) {
    echo "Sin patrones críticos detectados.\n";
}
foreach ($findings as [$level, $message, $file]) {
    echo strtoupper($level) . " - $message - " . str_replace($root . '/', '', $file) . "\n";
}
echo "\nRevisión manual requerida: HTTPS/HSTS, WAF, permisos, copias, correo y versión PHP.\n";
exit(array_filter($findings, fn($finding) => $finding[0] === 'alta') ? 1 : 0);
