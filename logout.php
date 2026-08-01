<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: '.(user()?'app.php?p=dashboard':'index.php'));
    exit;
}
verify_csrf();
$mode = ($_POST['mode'] ?? '') === 'switch' ? 'switch' : 'logout';
if (user()) audit($mode === 'switch' ? 'cambiar_usuario' : 'cierre_sesion', 'users', user()['id']);
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Clear-Site-Data: "cache", "cookies", "storage"');
header('Location: index.php?session='.$mode);
