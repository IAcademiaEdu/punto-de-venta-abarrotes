<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require_once __DIR__.'/lib/Totp.php';
if(empty($_SESSION['pending_2fa']['id'])||time()-(int)($_SESSION['pending_2fa']['started']??0)>300){unset($_SESSION['pending_2fa']);header('Location: index.php');exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$pending=&$_SESSION['pending_2fa'];$pending['attempts']=(int)($pending['attempts']??0)+1;if($pending['attempts']>5){unset($_SESSION['pending_2fa']);header('Location: index.php');exit;}
    $st=$pdo->prepare('SELECT * FROM users WHERE id=? AND activo=1 AND two_factor_enabled=1');$st->execute([$pending['id']]);$found=$st->fetch();$code=strtoupper(trim($_POST['code']??''));$valid=false;$recoveryUsed=false;
    if($found){$secret=totp_decrypt((string)$found['two_factor_secret'],$config);$valid=totp_verify($secret,preg_replace('/\D/','',$code));if(!$valid){$hashes=json_decode((string)$found['recovery_code_hashes'],true)?:[];foreach($hashes as $index=>$hash)if(password_verify($code,$hash)){$valid=true;$recoveryUsed=true;unset($hashes[$index]);$pdo->prepare('UPDATE users SET recovery_code_hashes=? WHERE id=?')->execute([json_encode(array_values($hashes)),$found['id']]);break;}}}
    if($valid){unset($_SESSION['pending_2fa']);session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$found['id'],'nombre'=>$found['nombre'],'rol'=>$found['rol'],'must_change'=>(int)$found['must_change_password'],'session_version'=>(int)$found['session_version'],'must_setup_2fa'=>false];$pdo->prepare('UPDATE users SET ultimo_acceso=NOW() WHERE id=?')->execute([$found['id']]);audit('inicio_sesion_2fa','users',(int)$found['id'],['recovery'=>$recoveryUsed]);go(!empty($found['must_change_password'])?'perfil':'dashboard');}
    usleep(350000);$error='Código incorrecto o vencido.';
}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verificación · Abarrotes Control</title><link rel="stylesheet" href="assets/css/app.css?v=20260731-4"></head><body class="login-page"><main class="login-card"><div class="brand-mark">2FA</div><p class="eyebrow">SEGUNDO FACTOR</p><h1>Confirma tu identidad</h1><p class="muted">Escribe el código de seis dígitos de Google Authenticator o uno de tus códigos de recuperación.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif?><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><label>Código<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="16" required autofocus></label><button class="primary full">Verificar e ingresar</button></form><div class="login-links"><a href="index.php">Cancelar e iniciar de nuevo</a></div></main></body></html>
