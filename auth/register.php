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
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';
$success = '';
$vault=shPrivateKey();

$fullName = '';
$email = '';
$phone = '';
$role = 'customer';
$businessName = '';
$description = '';
$location = '';
$experienceYears = '0';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = 'Invalid request. Please refresh the page.';

    } else {

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? 'customer';

        $businessName = trim($_POST['business_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $experienceYears = trim($_POST['experience_years'] ?? '0');

        // Validate common fields
        if (
            $fullName === '' ||
            $email === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {
            $error = 'Please complete all required fields.';

        } elseif (empty($_POST['terms'])) {
            $error='Read and accept the service terms to register.';
        } elseif ($role==='provider' && (!pilotNumber($phone)||$location===''||strlen($location)>150)) {
            $error='Providers need a Pakistani mobile number and service area (up to 150 characters).';
        } elseif ($role==='provider' && empty($_POST['id_review'])) {
            $error='Agree to show your original CNIC for manual review.';
        } elseif ($role==='provider' && !$vault && (isset($_POST['cnic'])||isset($_POST['private_address'])||isset($_POST['wallet']))) {
            $error='Private storage unavailable. Do not submit identity details.';
        } elseif ($role==='provider' && $vault && !shPrivateFields($_POST)) {
            $error='Check your CNIC, Easypaisa number, private address and consent.';
        } elseif (strlen($fullName) > 100) {
            $error = 'Name must not exceed 100 characters.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';

        } elseif (strlen($email) > 150) {
            $error = 'Email address is too long.';

        } elseif (strlen($password) < 8) {
            $error = 'Password must contain at least 8 characters.';

        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';

        } elseif (!in_array($role, ['customer', 'provider'], true)) {
            $error = 'Invalid account type.';

        } elseif (strlen($phone) > 20) {
            $error = 'Phone number must not exceed 20 characters.';

        } elseif (
            $role === 'provider' &&
            ($businessName === '' || strlen($businessName) > 150)
        ) {
            $error = 'Enter a valid business name (maximum 150 characters).';

        } elseif (
            $role === 'provider' &&
            (
                !ctype_digit($experienceYears) ||
                (int) $experienceYears > 100
            )
        ) {
            $error = 'Enter valid experience years between 0 and 100.';

        } elseif (!pilotThrottle($pdo,'register',$email)) {
            $error='Too many attempts. Try again in 15 minutes.';
        } else {

            try {

                // Check whether email already exists
                $checkEmail = $pdo->prepare(
                    "SELECT id FROM users WHERE email = :email LIMIT 1"
                );

                $checkEmail->execute(['email' => $email]);

                if ($checkEmail->fetch()) {

                    $error = 'An account with this email already exists.';

                } else {

                    // Securely hash password
                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    if($role==='provider'){
                        pilotSchema($pdo);
                        if($vault)$pdo->exec("CREATE TABLE IF NOT EXISTS sh_provider_private (provider_id BIGINT PRIMARY KEY, payload TEXT NOT NULL, consent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
                    }
                    // Start database transaction
                    $pdo->beginTransaction();

                    // Insert user
                    $insertUser = $pdo->prepare(
                        "INSERT INTO users
                        (full_name, email, password, phone, role)
                        VALUES
                        (:full_name, :email, :password, :phone, :role)"
                    );

                    $insertUser->execute([
                        'full_name' => $fullName,
                        'email' => $email,
                        'password' => $hashedPassword,
                        'phone' => $phone !== '' ? $phone : null,
                        'role' => $role
                    ]);

                    $userId = (int) $pdo->lastInsertId();

                    // Create provider profile if account is a provider
                    if ($role === 'provider') {

                        $insertProfile = $pdo->prepare(
                            "INSERT INTO provider_profiles
                            (
                                user_id,
                                business_name,
                                description,
                                location,
                                experience_years,
                                approval_status
                            )
                            VALUES
                            (
                                :user_id,
                                :business_name,
                                :description,
                                :location,
                                :experience_years,
                                'pending'
                            )"
                        );

                        $insertProfile->execute([
                            'user_id' => $userId,
                            'business_name' => $businessName,
                            'description' => $description !== '' ? $description : null,
                            'location' => $location !== '' ? $location : null,
                            'experience_years' => (int) $experienceYears
                        ]);
                        $pid=(int)$pdo->lastInsertId();
                        if($vault){
                            $sealed=shProtect($vault,$pid,shPrivateFields($_POST));
                            $pdo->prepare('INSERT INTO sh_provider_private(provider_id,payload) VALUES(?,?)')->execute([$pid,$sealed]);
                        }
                        $profile=pilotProvider($pdo,$pid);
                        $pdo->prepare("INSERT INTO sh_checks(provider_id,fingerprint,stage) VALUES(?,?,'requested')")->execute([$pid,pilotFingerprint($profile)]);
                    }

                    // Commit transaction
                    $pdo->commit();

                    // Rotate CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header(
                        'Location: ' . BASE_URL . '/auth/login.php?registered=1'
                    );
                    exit;
                }

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('ServiceHub registration failed');

                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Register';

require_once __DIR__ . '/../includes/header.php';

?>

<main class="auth-shell">
<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-md-7 col-lg-6">

                <div class="card auth-card">

                <div class="card-body p-4">

                    <h2 class="text-center mb-4">
                        <span class="auth-icon mx-auto"><i class="bi bi-person-plus"></i></span>
                        Create ServiceHub Account
                    </h2>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                        >

                        <div class="mb-3">

                            <label class="form-label" for="full_name">
                                Full Name *
                            </label>

                            <input
                                type="text"
                                name="full_name"
                                id="full_name"
                                class="form-control"
                                maxlength="100"
                                value="<?= htmlspecialchars($fullName) ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label" for="email">
                                Email Address *
                            </label>

                            <input
                                type="email"
                                name="email"
                                id="email"
                                class="form-control"
                                maxlength="150"
                                value="<?= htmlspecialchars($email) ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label" for="phone">
                                Phone Number
                            </label>

                            <input
                                type="text"
                                name="phone"
                                id="phone" placeholder="03XXXXXXXXX · required for providers"
                                class="form-control"
                                maxlength="20"
                                value="<?= htmlspecialchars($phone) ?>"
                            >

                        </div>

                        <div class="mb-3">

                            <label class="form-label" for="role">
                                Register As *
                            </label>

                            <select
                                name="role"
                                id="role"
                                class="form-select"
                                required
                            >

                                <option
                                    value="customer"
                                    <?= $role === 'customer' ? 'selected' : '' ?>
                                >
                                    Customer
                                </option>

                                <option
                                    value="provider"
                                    <?= $role === 'provider' ? 'selected' : '' ?>
                                >
                                    Service Provider
                                </option>

                            </select>

                        </div>

                        <!-- Provider Information -->
                        <div id="providerFields"
                            style="<?= $role === 'provider' ? '' : 'display:none;' ?>">

                            <hr>

                            <h5>Business Information</h5>

                            <div class="mb-3">

                                <label class="form-label" for="business_name">
                                    Business Name *
                                </label>

                                <input
                                    type="text"
                                    name="business_name"
                                    id="business_name"
                                    class="form-control"
                                    maxlength="150"
                                    value="<?= htmlspecialchars($businessName) ?>"
                                >

                            </div>

                            <div class="mb-3">

                                <label class="form-label" for="description">
                                    Business Description
                                </label>

                                <textarea
                                    name="description"
                                    id="description"
                                    class="form-control"
                                    rows="3"
                                ><?= htmlspecialchars($description) ?></textarea>

                            </div>

                            <div class="mb-3">

                                <label class="form-label" for="location">
                                    Service area · include your city (required)
                                </label>

                                <input
                                    type="text"
                                    name="location"
                                    id="location" placeholder="e.g. Mingora, Swat, KPK"
                                    class="form-control"
                                    maxlength="150"
                                    value="<?= htmlspecialchars($location) ?>"
                                >

                            </div>

                            <div class="mb-3">

                                <label class="form-label" for="experience_years">
                                    Experience (Years)
                                </label>

                                <input
                                    type="number"
                                    name="experience_years"
                                    id="experience_years"
                                    class="form-control"
                                    min="0"
                                    max="100"
                                    value="<?= htmlspecialchars($experienceYears) ?>"
                                >

                            </div>

                            <div class="border rounded-3 p-3 mb-3">
                                <strong>Identity review · شناخت کی تصدیق</strong>
                                <p>Use your full legal name. Enter only your public service area above. Never put your CNIC, wallet or home address in the public description.</p>
                                <label><input name="id_review" type="checkbox" value="1"> I agree to show my original CNIC in person. The admin will check my name, phone and area before approval.</label>
                                <?php if($vault): ?>
                                <fieldset class="mt-3">
                                <legend class="h6">Private provider information</legend>
                                <label>CNIC number<input class="form-control" autocomplete="off" name="cnic" maxlength="15" inputmode="numeric"></label>
                                <label>Easypaisa number<input class="form-control" autocomplete="off" name="wallet" maxlength="11" inputmode="tel" placeholder="03XXXXXXXXX"></label>
                                <label>Private address<textarea class="form-control" autocomplete="off" name="private_address" maxlength="200"></textarea></label>
                                <p>No PIN, OTP or ID photo. Entering a wallet does not verify ownership or activate payouts.</p>
                                <label><input type="checkbox" name="private_consent" value="1"> I consent to encrypted storage for review and future payout setup. See the privacy notice.</label>
                                </fieldset>
                                <?php else: ?>
                                <p class="small mt-2 mb-0">Private uploads are off. Keep your CNIC number, address and wallet offline. We save the review request and result.</p>
                                <?php endif; ?>
                            </div>

                        </div>

                        <div class="mb-3">

                            <label class="form-label" for="password">
                                Password *
                            </label>

                            <div class="input-group">
                                <input type="password" name="password" id="password" class="form-control" minlength="8" required>
                                <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>

                        </div>

                        <div class="mb-3">

                            <label class="form-label" for="confirm_password">
                                Confirm Password *
                            </label>

                            <div class="input-group">
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" minlength="8" required>
                                <button class="btn btn-outline-secondary" type="button" data-toggle-password="#confirm_password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>

                        </div>

                        <label class="d-block mb-3 small"><input type="checkbox" name="terms" required> I accept the <a target="_blank" rel="noopener" href="/help.php#terms">service terms</a> and have read the <a target="_blank" rel="noopener" href="/help.php#privacy">privacy notice</a>.</label>
                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Create Account
                        </button>

                    </form>

                    <p class="text-center mt-3 mb-0">

                        Already have an account?

                        <a href="<?= BASE_URL ?>/auth/login.php">
                            Login here
                        </a>

                    </p>

                </div>

            </div>

        </div>

    </div>

</div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
