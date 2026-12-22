<footer class="bg-dark text-white">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-6 col-lg-5">
                <div class="footer-brand"><i class="bi bi-tools me-2"></i>ServiceHub</div>
                <p class="mt-2 mb-0">Khyber Pakhtunkhwa pilot · Book local services in Urdu, Pashto or English.</p>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <strong class="text-white">Explore</strong>
                <a class="footer-link" href="<?= BASE_URL ?>/index.php#categories">Categories</a>
                <a class="footer-link" href="<?= BASE_URL ?>/index.php#services">Services</a>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <strong class="text-white">Your account</strong>
                <a class="footer-link" href="<?= BASE_URL ?>/auth/login.php">Login</a>
                <a class="footer-link" href="<?= BASE_URL ?>/auth/register.php">Become a provider</a>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-3 mt-3">
<a class="text-white" href="/help.php#tickets">Support &amp; complaints</a>
<a class="text-white" href="/help.php#checks">Provider checks</a>
<?php if(in_array($_SESSION['role']??'',['provider','customer'],true)): ?><a class="text-white" href="/help.php#receipts">Payment records</a><?php endif; ?>
<a class="text-white" href="/help.php#privacy">Privacy</a>
<a class="text-white" href="/help.php#terms">Terms</a>
</div>
<div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> ServiceHub. All rights reserved.</span>
            <span>Made for your neighborhood <i class="bi bi-heart-fill text-warning ms-1"></i></span>
        </div>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>
<script src="<?= BASE_URL ?>/assets/js/app.js?v=20261206-2"></script>

<script src="/assets/js/areas.js?v=1"></script>
</body>
</html>
