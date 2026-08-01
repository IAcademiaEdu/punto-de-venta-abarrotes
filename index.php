<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
if (user()) go('dashboard');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $key = strtolower(trim($_POST['usuario'] ?? ''));
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $accountGuard = 'a:'.hash('sha256',$key);$ipGuard='i:'.hash('sha256',$ip);
    $st = $pdo->prepare("SELECT GREATEST(SUM(identifier=?),SUM(identifier=?)) FROM login_attempts WHERE identifier IN (?,?) AND exitoso=0 AND creado_en >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $st->execute([$accountGuard,$ipGuard,$accountGuard,$ipGuard]);
    if ((int)$st->fetchColumn() >= 5) {
        $error = 'Acceso bloqueado temporalmente. Espera 15 minutos.';
    } else {
    $st = $pdo->prepare('SELECT * FROM users WHERE (username=? OR email=?) AND activo=1 LIMIT 1');
    $st->execute([$key, $key]);
    $found = $st->fetch();
    if ($found && password_verify($_POST['password'] ?? '', $found['password_hash'])) {
        $pdo->prepare('INSERT INTO login_attempts(identifier,exitoso) VALUES(?,1),(?,1)')->execute([$accountGuard,$ipGuard]);
        $pdo->prepare('DELETE FROM login_attempts WHERE identifier IN (?,?) OR creado_en<DATE_SUB(NOW(),INTERVAL 30 DAY)')->execute([$accountGuard,$ipGuard]);
        session_regenerate_id(true);
        if(!empty($found['two_factor_enabled'])){$_SESSION['pending_2fa']=['id'=>(int)$found['id'],'started'=>time(),'attempts'=>0];header('Location: two_factor.php');exit;}
        $_SESSION['user'] = ['id'=>(int)$found['id'],'nombre'=>$found['nombre'],'rol'=>$found['rol'],'must_change'=>(int)($found['must_change_password'] ?? 0),'session_version'=>(int)($found['session_version']??1)];
        $pdo->prepare('UPDATE users SET ultimo_acceso=NOW() WHERE id=?')->execute([$found['id']]);
        audit('inicio_sesion', 'users', (int)$found['id']);
        go(!empty($found['must_change_password'])?'perfil':'dashboard');
    }
    $pdo->prepare('INSERT INTO login_attempts(identifier,exitoso) VALUES(?,0),(?,0)')->execute([$accountGuard,$ipGuard]);
    usleep(350000);
    $error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Acceso · Abarrotes Control</title><link rel="stylesheet" href="assets/css/app.css"></head>
<body class="login-page"><main class="login-card">
<div class="brand-mark">AC</div><p class="eyebrow">CONTROL DE INVENTARIO</p><h1>Tu tienda, bajo control.</h1>
<p class="muted">Ventas, existencias y movimientos en un solo lugar.</p>
<?php if(($_GET['session']??'')==='switch'):?><div class="alert success">Sesión cerrada. Ingresa con el usuario que deseas utilizar.</div><?php elseif(($_GET['session']??'')==='logout'):?><div class="alert success">Tu sesión se cerró correctamente.</div><?php endif?>
<?php if ($error): ?><div class="alert error"><?=e($error)?></div><?php endif ?>
<form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>">
<label>Usuario o correo<input name="usuario" autocomplete="username" required autofocus></label>
<label>Contraseña<input type="password" name="password" autocomplete="current-password" required></label>
<button class="primary full">Entrar al sistema</button></form>
<div class="login-links"><a href="forgot.php">Recuperar contraseña</a><br><a href="legal/privacidad.php">Privacidad</a><span>·</span><a href="legal/terminos.php">Términos</a><span>·</span><a href="legal/ia.php">Uso de IA</a></div>
</main></body></html>
