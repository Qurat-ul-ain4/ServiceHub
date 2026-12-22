<?php
require_once __DIR__.'/app.php';
try {
    if(!getenv('DB_USER'))throw new RuntimeException();
    $pdo=new PDO('mysql:host='.(getenv('DB_HOST')?:'localhost').';dbname='.(getenv('DB_NAME')?:'servicehub').';charset=utf8mb4',
        getenv('DB_USER'),getenv('DB_PASSWORD')?:'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
}catch(Throwable $e){http_response_code(503);exit('Service temporarily unavailable. Check database configuration.');}
