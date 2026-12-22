<?php

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../config/database.php';

// Total registered users
$totalUsers = (int) $pdo->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

// Total providers
$totalProviders = (int) $pdo->query(
    "SELECT COUNT(*) FROM provider_profiles"
)->fetchColumn();

// Pending provider applications
$pendingProviders = (int) $pdo->query(
    "SELECT COUNT(*) FROM provider_profiles
     WHERE approval_status = 'pending'"
)->fetchColumn();

// Total bookings
$totalBookings = (int) $pdo->query(
    "SELECT COUNT(*) FROM bookings"
)->fetchColumn();
$totalServices = (int) $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
$totalReviews = (int) $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();

$pageTitle = 'Admin Dashboard';

require_once __DIR__ . '/../includes/header.php';

?>

<main class="container py-5">
    <div class="d-flex gap-2 flex-wrap mb-4">
      <a class="btn btn-primary" href="/help.php#tickets">Support inbox</a>
      <a class="btn btn-outline-primary" href="/help.php#checks">Identity checks</a>
      <a class="btn btn-outline-primary" href="/admin/records.php">Encrypted backup</a>
    </div>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div><span class="section-kicker">Overview</span><h1 class="fw-bold mb-1">Admin Dashboard</h1><p class="text-muted mb-0">Welcome back. Here’s what’s happening on ServiceHub.</p></div>
        <a href="categories.php" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Add a category</a>
    </div>
    <div class="row g-3 mb-5">
        <?php $stats = [
            ['Users', $totalUsers, 'bi-people', 'users.php'],
            ['Providers', $totalProviders, 'bi-briefcase', 'providers.php'],
            ['Awaiting approval', $pendingProviders, 'bi-hourglass-split', 'providers.php'],
            ['Service listings', $totalServices, 'bi-grid', '../index.php#services'],
            ['Bookings', $totalBookings, 'bi-calendar-check', 'bookings.php'],
            ['Reviews', $totalReviews, 'bi-chat-heart', 'reviews.php']
        ]; ?>
        <?php foreach ($stats as [$label, $value, $icon, $link]): ?>
            <div class="col-6 col-md-4 col-xl-2"><a class="dashboard-stat d-block text-decoration-none h-100" href="<?= $link ?>"><span class="stat-icon"><i class="bi <?= $icon ?>"></i></span><div class="stat-value"><?= (int) $value ?></div><div class="stat-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></div></a></div>
        <?php endforeach; ?>
    </div>
    <div class="section-heading"><span class="section-kicker">Quick access</span><h2>Manage your marketplace</h2><p class="text-muted mb-0">Choose a section to review or update.</p></div>
    <div class="row g-3">
        <?php $links = [
            ['Users', 'Edit user details and search accounts.', 'bi-people', 'users.php'],
            ['Providers', 'Review applications and approval status.', 'bi-person-workspace', 'providers.php'],
            ['Categories', 'Add and organize service categories.', 'bi-tags', 'categories.php'],
            ['Bookings', 'Track requests and update booking status.', 'bi-calendar2-week', 'bookings.php'],
            ['Reviews', 'Read and moderate customer feedback.', 'bi-chat-square-heart', 'reviews.php']
        ]; ?>
        <?php foreach ($links as [$title, $description, $icon, $href]): ?>
            <div class="col-md-6 col-lg"><a class="feature-card d-block text-decoration-none" href="<?= $href ?>"><span class="category-icon mb-3"><i class="bi <?= $icon ?>"></i></span><h3><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?><i class="bi bi-arrow-up-right float-end"></i></h3><p class="text-muted mb-0"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p></a></div>
        <?php endforeach; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
