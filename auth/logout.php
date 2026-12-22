<?php
require_once __DIR__.'/../config/app.php';
if($_SERVER['REQUEST_METHOD']==='POST'&&is_string($_POST['csrf_token']??null)&&hash_equals($_SESSION['csrf_token'],$_POST['csrf_token'])){
    $_SESSION=[];session_destroy();header('Location: /auth/login.php?logged_out=1');exit;
}
$pageTitle='Sign out';require __DIR__.'/../includes/header.php';
?>
<form class="container py-5" method="post">
<input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">
<button class="btn btn-primary">Confirm sign out</button></form>
<?php require __DIR__.'/../includes/footer.php'; ?>
