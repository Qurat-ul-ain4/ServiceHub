<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">

        <a class="navbar-brand fw-bold d-flex align-items-center"
           href="<?= BASE_URL ?>/index.php">
            <span class="brand-mark"><i class="bi bi-tools"></i></span> ServiceHub
        </a>

        <button class="navbar-toggler"
                type="button"
                aria-label="Toggle navigation" aria-controls="mainNavbar" data-bs-toggle="collapse"
                data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/index.php">
                        <i class="bi bi-house-door me-1"></i>Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/index.php#services">
                        <i class="bi bi-grid me-1"></i>Services
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/index.php#reviews">
                        <i class="bi bi-chat-square-heart me-1"></i>Reviews
                    </a>
                </li>

                <li class="nav-item"><a class="nav-link" href="/help.php"><i class="bi bi-life-preserver me-1"></i>Help &amp; trust</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php">
                                <i class="bi bi-speedometer2 me-1"></i>Admin Dashboard
                            </a>
                        </li>
                    <?php elseif (($_SESSION['role'] ?? '') === 'provider'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/provider/dashboard.php">
                                <i class="bi bi-briefcase me-1"></i>Provider Dashboard
                            </a>
                        </li>
                    <?php elseif (($_SESSION['role'] ?? '') === 'customer'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/customer/dashboard.php">
                                <i class="bi bi-calendar-check me-1"></i>My Bookings
                            </a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item">
                        <a class="btn btn-outline-light ms-lg-2"
                           href="<?= BASE_URL ?>/auth/logout.php">
                            <i class="bi bi-box-arrow-right me-1"></i>Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/auth/login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-primary ms-lg-2"
                           href="<?= BASE_URL ?>/auth/register.php">
                            <i class="bi bi-person-plus me-1"></i>Register
                        </a>
                    </li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>
