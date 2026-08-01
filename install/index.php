<?php
declare(strict_types=1);
$root=dirname(__DIR__);$done=is_file($root.'/config.php');$error='';$success=false;
if($_SERVER['REQUEST_METHOD']==='POST'&&!$done){
 try{
  $host=trim($_POST['db_host']);$name=trim($_POST['db_name']);$dbUser=trim($_POST['db_user']);$dbPass=(string)$_POST['db_pass'];
  $admin=trim($_POST['admin_name']);$email=strtolower(trim($_POST['admin_email']));$username=strtolower(trim($_POST['admin_user']));$password=(string)$_POST['admin_password'];$url=rtrim(trim($_POST['base_url']),'/');
  if(strlen($password)<12||!preg_match('/[A-Z]/',$password)||!preg_match('/[a-z]/',$password)||!preg_match('/\d/',$password))throw new RuntimeException('La contraseña debe tener 12 caracteres, mayúscula, minúscula y número.');
  $pdo=new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4",$dbUser,$dbPass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
  $sql=file_get_contents(__DIR__.'/database.sql');if($sql===false)throw new RuntimeException('No se encontró el esquema de base de datos.');
  $pdo->exec($sql);
  $pdo->prepare("INSERT INTO users(nombre,email,username,password_hash,rol,must_change_password) VALUES(?,?,?,?,\'dueno\',0)")->execute([$admin,$email,$username,password_hash($password,PASSWORD_DEFAULT)]);
  $config=['db'=>['host'=>$host,'name'=>$name,'user'=>$dbUser,'pass'=>$dbPass,'charset'=>'utf8mb4'],'app'=>['name'=>'Abarrotes Control','base_url'=>$url,'timezone'=>'America/Mazatlan','production'=>true]];
  $content="<?php\ndeclare(strict_types=1);\n\nreturn ".var_export($config,true).";\n";
  if(file_put_contents($root.'/config.php',$content,LOCK_EX)===false)throw new RuntimeException('No se pudo crear config.php. Revisa los permisos de la carpeta.');
  $success=true;
 }catch(Throwable $e){$error=$e->getMessage();}
}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalar Abarrotes Control</title><link rel="stylesheet" href="../assets/css/app.css"></head><body class="login-page"><main class="login-card installer"><div class="brand-mark">AC</div><p class="eyebrow">INSTALACIÓN SEGURA</p><h1>Abarrotes Control</h1>
<?php if($done||$success):?><div class="alert success">La instalación terminó. Por seguridad, elimina la carpeta <b>install</b> del hosting.</div><a class="primary full" href="../index.php">Entrar al sistema</a>
<?php else:?><p class="muted">Conecta la base de datos y crea al administrador principal.</p><?php if($error):?><div class="alert error"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></div><?php endif?><form method="post"><h2>Base de datos</h2><div class="form-grid"><label>Servidor<input name="db_host" value="localhost" required></label><label>Nombre de base<input name="db_name" required></label><label>Usuario MySQL<input name="db_user" required></label><label>Contraseña MySQL<input type="password" name="db_pass"></label></div><h2>Administrador</h2><div class="form-grid"><label>Nombre completo<input name="admin_name" required></label><label>Correo<input type="email" name="admin_email" required></label><label>Usuario<input name="admin_user" required></label><label>Contraseña segura<input type="password" name="admin_password" minlength="12" required></label></div><label>URL del subdominio<input type="url" name="base_url" placeholder="https://inventario.tudominio.com" required></label><button class="primary full">Instalar sistema</button></form><?php endif?></main></body></html>
