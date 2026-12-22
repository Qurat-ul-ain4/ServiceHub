<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__.'/../includes/pilot.php';
header('Cache-Control: private, no-store');
header('X-Frame-Options: SAMEORIGIN');
if($_SERVER['REQUEST_METHOD']==='POST'){
    foreach($_POST as $input)if(!is_string($input)||strpos($input,chr(0))!==false){http_response_code(400);exit('Invalid form data.');}
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect already logged-in users
if (isset($_SESSION['user_id'])) {
    $roleHome = [
        'admin' => '/admin/dashboard.php',
        'provider' => '/provider/dashboard.php',
        'customer' => '/customer/dashboard.php'
    ];
    header('Location: ' . BASE_URL . ($roleHome[$_SESSION['role'] ?? ''] ?? '/index.php'));
    exit;
}

$error = '';
$email = '';

$registered = isset($_GET['registered']);
$loggedOut = isset($_GET['logged_out']);

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = 'Please enter your email and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif(!pilotThrottle($pdo,'login',$email)){
            $error='Too many attempts. Try again in 15 minutes.';
        } else {

            // Find account
            $stmt = $pdo->prepare(
                "SELECT id, full_name, email, password, role
                 FROM users
                 WHERE email = :email
                 LIMIT 1"
            );

            $stmt->execute(['email' => $email]);

            $user = $stmt->fetch();

            // Verify password
            if ($user && password_verify($password, $user['password'])) {

                // Regenerate session ID after login
                session_regenerate_id(true);

                // Store authenticated user information
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Generate a fresh CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // Redirect according to role
                $roleHome = [
                    'admin' => '/admin/dashboard.php',
                    'provider' => '/provider/dashboard.php',
                    'customer' => '/customer/dashboard.php'
                ];
                header('Location: ' . BASE_URL . ($roleHome[$user['role']] ?? '/index.php'));

                exit;

            } else {
                $error = 'Incorrect email or password.';
            }
        }
    }
}

$pageTitle = 'Login';

require_once __DIR__ . '/../includes/header.php';

?>

<main class="auth-shell">
<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-md-6 col-lg-5">

            <div class="card auth-card">

                <div class="card-body p-4">

                    <h2 class="text-center mb-4">
                        <span class="auth-icon mx-auto"><i class="bi bi-person-check"></i></span>
                        Login to ServiceHub
                    </h2>

                    <?php if ($registered): ?>
                        <div class="alert alert-success">
                            Registration successful! You can now log in.
                        </div>
                    <?php endif; ?>

                    <?php if ($loggedOut): ?>
                        <div class="alert alert-success">
                            You have been logged out. Please sign in again.
                        </div>
                    <?php endif; ?>

                    <?php if ($error !== ''): ?>

                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                        </div>

                    <?php endif; ?>

                    <form method="POST" action="">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                        >

                        <div class="mb-3">

                            <label for="email" class="form-label">
                                Email Address
                            </label>

                            <input
                                type="email"
                                name="email"
                                id="email"
                                class="form-control"
                                value="<?= htmlspecialchars($email) ?>"
                                placeholder="Enter your email"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label for="password" class="form-label">
                                Password
                            </label>

                            <div class="input-group">
                                <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                                <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>

                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Login
                        </button>

                    </form>

                    <p class="text-center mt-3 mb-0">
                        Don't have an account?
                        <a href="<?= BASE_URL ?>/auth/register.php">
                            Register here
                        </a>
                    </p>

                </div>

            </div>

        </div>

    </div>

</div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
