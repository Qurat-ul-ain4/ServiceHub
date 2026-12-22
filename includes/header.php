<?php

require_once __DIR__ . '/../config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!headers_sent()){
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: microphone=(self), camera=(), geolocation=()');
    if(isset($_SESSION['user_id']))header('Cache-Control: private, no-store');
}
$pageTitle = $pageTitle ?? APP_NAME;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="manifest" href="/servicehub-push.php?asset=manifest">
    <link rel="apple-touch-icon" href="/servicehub-push.php?asset=small">
    <meta name="theme-color" content="#102841">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($pageTitle) ?> | <?= APP_NAME ?>
    </title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet"
          href="<?= BASE_URL ?>/assets/css/style.css?v=20261221-3">
</head>

<body class="app-body">

<?php require_once __DIR__ . '/navbar.php'; ?>

<aside class="alert alert-warning text-center mb-0 rounded-0 small" role="note">
 <strong>Test mode</strong> · New bookings are previews only. Do not pay anyone.
 <span lang="ur" dir="rtl">صرف مشق ہے۔ رقم نہ دیں۔</span>
 <span lang="ps" dir="rtl">یوازې تمرین دی. پیسې مه ورکوئ.</span>
 <a class="alert-link" href="/help.php#terms">Payment policy</a>
</aside>
