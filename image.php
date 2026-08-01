<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';require_login();
$name=basename((string)($_GET['f']??''));$path=__DIR__.'/storage/products/'.$name;
if($name===''||!is_file($path)){http_response_code(404);exit;}
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){http_response_code(415);exit;}
header('Content-Type: '.$mime);header('Content-Length: '.filesize($path));header('Cache-Control: private, max-age=86400');readfile($path);
