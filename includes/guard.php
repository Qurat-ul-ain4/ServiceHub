<?php
require_once __DIR__.'/../config/database.php';
function requireHubRole($role){
    if(empty($_SESSION['user_id'])){header('Location: /auth/login.php');exit;}
    $q=$GLOBALS['pdo']->prepare('SELECT role FROM users WHERE id=?');
    $q->execute([(int)$_SESSION['user_id']]);
    if(($_SESSION['role']??'')!==$role||$q->fetchColumn()!==$role){http_response_code(403);exit('Access denied.');}
    header('Cache-Control: private, no-store');
}
