<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__.'/includes/pilot.php';
$pageTitle = 'KPK services · Provider pilot';

$categories = $pdo->query(
    'SELECT id, category_name, description
     FROM categories
     ORDER BY category_name ASC'
)->fetchAll();

$services = $pdo->query(
    "SELECT s.id, s.category_id, s.service_name, s.description, s.price,
            c.category_name, pp.id AS provider_id,
            pp.business_name, pp.location,
            u.full_name AS provider_name,u.email,u.phone,
            (SELECT AVG(r.rating)
             FROM reviews r JOIN bookings rb ON rb.id=r.booking_id JOIN services rs ON rs.id=rb.service_id
             WHERE r.provider_id=pp.id AND rb.status='completed' AND LOWER(rs.service_name) NOT REGEXP '^(demo|sample|test|dummy)([ _-]|$)' AND LOWER(COALESCE(r.comment,'')) NOT LIKE 'demo review%') AS average_rating,
            (SELECT COUNT(*)
             FROM reviews r JOIN bookings rb ON rb.id=r.booking_id JOIN services rs ON rs.id=rb.service_id
             WHERE r.provider_id=pp.id AND rb.status='completed' AND LOWER(rs.service_name) NOT REGEXP '^(demo|sample|test|dummy)([ _-]|$)' AND LOWER(COALESCE(r.comment,'')) NOT LIKE 'demo review%') AS review_count
     FROM services s
     INNER JOIN categories c ON c.id = s.category_id
     INNER JOIN provider_profiles pp ON pp.id = s.provider_id
     INNER JOIN users u ON u.id = pp.user_id
     WHERE s.is_active = 1
       AND pp.approval_status = 'approved'
     ORDER BY s.created_at DESC,s.id DESC"
)->fetchAll();

$checks=[];
try {$checks=$pdo->query('SELECT provider_id,stage,fingerprint FROM sh_checks')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);}catch(Throwable $ignored){}
$services=array_values(array_filter($services,static function($x){return !pilotDemo($x);}));
$local=[];$other=[];
foreach($services as $listing){
    if(preg_match('/(?<![\p{L}])(?:ایبٹ آباد|ایبٹ اباد|ایبٹاباد|abbottabad|abbotabad|بنوں|بنو|bannu|کوہاٹ|کوهاټ|kohat|ہری پور|هري پور|haripur|مانسہرہ|مانسهره|mansehra|ڈیرہ اسماعیل خان|ډېره اسماعیل خان|dera ismail khan|d[. ]*i[. ]*khan|چترال|چترال|chitral|دیر|دير|dir|بونیر|بونېر|buner|شانگلہ|شانګله|shangla|ملاکنڈ|مالاکنڈ|ملاکنډ|malakand|مینگورہ|مينګوره|منگورہ|mingora|تیمرگرہ|تیمەرګره|timergara|بٹ خیلہ|بټ خېله|batkhela|ہنگو|هنګو|hangu|کرک|karak|لکی مروت|لکي مروت|lakki marwat|ٹانک|ټانک|tank|خیبر|خېبر|khyber|کرم|kurram|باجوڑ|باجوړ|bajaur|مہمند|مومند|mohmand|اورکزئی|اورکزی|orakzai|وزیرستان|وزيرستان|waziristan|بٹگرام|بټګرام|battagram|کوہستان|کوهستان|kohistan|تورغر|torghar|پاراچنار|parachinar|حویلیاں|havelian|کالام|kalam|جمرود|jamrud|شبقدر|shabqadar|درگئی|درګۍ|dargai|رسالپور|risalpur|پبی|پبۍ|pabbi|بشام|besham|مردان|mardan|پشاور|پېښور|پیښور|peshawar|نوشہرہ|نوښار|نوشہرې|nowshera|صوابی|صوابۍ|صوابې|swabi|سوات|swat|چارسدہ|چارسده|charsadda|charsada|kpk|kp|خیبر پختونخوا|خېبر پښتونخوا|khyber pakhtunkhwa)(?![\p{L}])/iu',(string)$listing['location'])) $local[]=$listing;
    else $other[]=$listing;
}
$services=array_merge($local,$other);
$kpCount=count($local);
foreach($services as $i=>$item){
    $services[$i]['checked']=pilotChecked($item,$checks[$item['provider_id']]??null);

    unset($services[$i]['email'],$services[$i]['phone']);
}
$options=[];
try {
    $options=$pdo->query('SELECT provider_id, women, urgent FROM sh_prefs')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
} catch (Throwable $ignored) {}
$catalog=[];
foreach($services as $listing){
    $catalog[]=array_intersect_key($listing,array_flip(['id','category_name','service_name','price','business_name','location']))+($options[$listing['provider_id']]??[]);
}
$publicReviews = $pdo->query(
    "SELECT r.rating, r.comment, s.service_name,
            pp.business_name,
            SUBSTRING_INDEX(cu.full_name, ' ', 1) AS reviewer_name
     FROM reviews r
     INNER JOIN bookings b ON b.id = r.booking_id
     INNER JOIN services s ON s.id = b.service_id
     INNER JOIN provider_profiles pp ON pp.id = r.provider_id
     INNER JOIN users cu ON cu.id = r.customer_id
     WHERE pp.approval_status='approved' AND b.status='completed' AND s.is_active=1
       AND LOWER(TRIM(s.service_name)) NOT REGEXP '^(demo|sample|test|dummy)([ _-]|$)'
       AND LOWER(TRIM(pp.business_name)) NOT REGEXP '^(demo|sample|test|dummy)([ _-]|$)'
       AND LOWER(COALESCE(r.comment,'')) NOT LIKE 'demo review%'
     ORDER BY r.created_at DESC, r.id DESC
     LIMIT 6"
)->fetchAll();

$categoryIcons = [
    'AC Repair' => 'bi-wind',
    'Beauty Services' => 'bi-stars',
    'Carpentry' => 'bi-hammer',
    'Cleaning' => 'bi-stars',
    'Electrical' => 'bi-lightning-charge',
    'Home Appliances' => 'bi-tv',
    'Painting' => 'bi-brush',
    'Plumbing' => 'bi-wrench'
];

require_once __DIR__ . '/includes/header.php';
?>

<main>
    <section class="hero-section bg-dark text-white">
        <div class="container">
            <div class="row align-items-center g-5 hero-grid">
                <div class="col-lg-7 fade-in">
                    <div class="eyebrow mb-3">
                        <i class="bi bi-geo-alt me-2"></i>
                        Khyber Pakhtunkhwa · Local services pilot
                    </div>

                    <h1>Find help in <span style="color:#ffc96b">KPK.</span></h1>

                    <p class="hero-copy mt-4">
                        Ask in Urdu, Pashto or English. Check each provider’s service area before booking.
                        Compare services, book a time, and track everything in one place.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="#sh-guide" class="btn btn-warning btn-lg">🎙 بولیں · خبرې وکړئ</a>
                        <a href="#services" class="btn btn-primary btn-lg">
                            <i class="bi bi-search me-2"></i>Explore services
                        </a>

                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-outline-light btn-lg">
                                Join as a provider <i class="bi bi-arrow-up-right ms-1"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-4 mt-4 text-white-50 small">
                        <span><i class="bi bi-shield-check text-info me-2"></i>Approved providers</span>
                        <span><i class="bi bi-calendar2-check text-info me-2"></i>Easy booking</span>
                        <span><i class="bi bi-chat-square-heart text-info me-2"></i>Reviews after visits</span>
                    </div>
                </div>

                <div class="col-lg-5 d-none d-md-block">
                    <div class="hero-art">
                        <div class="hero-art-top">
                            <span><i class="bi bi-stars me-2"></i>Explore service categories</span>
                            <i class="bi bi-three-dots"></i>
                        </div>

                        <div class="hero-service-preview">
                            <span class="hero-preview-icon"><i class="bi bi-wrench-adjustable"></i></span>
                            <span><strong>Home repairs</strong><br><small>Skilled hands for the little fixes</small></span>
                            <i class="bi bi-arrow-up-right ms-auto"></i>
                        </div>

                        <div class="hero-service-preview">
                            <span class="hero-preview-icon" style="color:#8b5ec7;background:#f1eafa">
                                <i class="bi bi-stars"></i>
                            </span>
                            <span><strong>Beauty &amp; care</strong><br><small>A little time just for you</small></span>
                            <i class="bi bi-arrow-up-right ms-auto"></i>
                        </div>

                        <div class="hero-service-preview">
                            <span class="hero-preview-icon" style="color:#c17a21;background:#fff3de">
                                <i class="bi bi-house-heart"></i>
                            </span>
                            <span><strong>Home cleaning</strong><br><small>Come back to a fresh space</small></span>
                            <i class="bi bi-arrow-up-right ms-auto"></i>
                        </div>

                        <div class="hero-rating">
                            <i class="bi bi-star-fill me-1"></i> Your local service hub
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container hero-search-wrap">
        <form class="hero-search" action="#services"
              onsubmit="document.getElementById('serviceSearch').dispatchEvent(new Event('input')); return false;">
            <i class="bi bi-search text-success fs-5"></i>
            <input id="serviceSearch" class="form-control" type="search"
                   placeholder="What do you need help with? Try plumbing, cleaning…"
                   aria-label="Search services">
            <a href="#services" class="btn btn-primary px-4">Find a service</a>
        </form>
    </div>

    <div class="container"><aside class="d-flex gap-3 align-items-center flex-wrap p-3 bg-white border rounded-4 mt-4">
<div class="me-auto"><strong>Work in KPK? · خیبر پختونخوا میں کام کرتے ہیں؟</strong><div class="text-muted small">Register as a provider, add your area and request a manual identity check.</div></div>
<a class="btn btn-outline-primary" href="<?= isset($_SESSION['user_id'])?'/help.php#checks':'/auth/register.php' ?>">Provider onboarding</a>
<a href="/help.php#checks">What the badge means</a>
</aside><section id="sh-guide"  aria-label="Voice booking"></section>
<script type="application/json" id="sh-data"><?= json_encode(['items'=>$catalog,'base'=>BASE_URL,'customer'=>($_SESSION['role']??'')==='customer','post'=>$_SERVER['REQUEST_METHOD']==='POST'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<script defer src="<?= BASE_URL ?>/assets/js/guide.js?v=3"></script></div>
    <section id="categories" class="container section-space pb-4">
        <div class="section-heading d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div>
                <span class="section-kicker">Browse by need</span>
                <h2>What can we help with?</h2>
                <p class="text-muted mb-0">Pick a category to see the right local services.</p>
            </div>
            <a class="btn btn-outline-primary" href="#services">
                View all services <i class="bi bi-arrow-down ms-1"></i>
            </a>
        </div>

        <div class="row g-3">
            <?php foreach ($categories as $category):
                $icon = $categoryIcons[$category['category_name']] ?? 'bi-grid';
            ?>
                <div class="col-6 col-lg-3">
                    <button type="button"
                            class="btn btn-light category-card w-100 border-0 text-start"
                            data-category-filter="<?= (int) $category['id'] ?>">
                        <span class="category-icon">
                            <i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i>
                        </span>
                        <span>
                            <h3><?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars($category['description'] ?? 'Browse local providers', ENT_QUOTES, 'UTF-8') ?></p>
                        </span>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="services" class="container section-space pt-4">
        <div class="section-heading d-flex flex-wrap align-items-end justify-content-between gap-3">
            <div>
                <span class="section-kicker">KPK first · More areas below</span>
                <h2>Service directory</h2>
                <p class="text-muted mb-0"><?= $kpCount? $kpCount.' listing(s) in KPK. Check the area shown on each card.':'No KPK listings yet. Other service areas may be shown below.' ?></p>
            </div>
            <button type="button" id="clearCategoryFilter" class="btn btn-outline-primary">
                <i class="bi bi-grid me-1"></i>All categories
            </button>
        </div>

        <?php if ($services): ?>
            <div id="serviceGrid" class="row g-4">
                <?php foreach ($services as $service):
                    $initial = preg_match('/^./u',$service['provider_name'],$first)?strtoupper($first[0]):'S';
                    $icon = $categoryIcons[$service['category_name']] ?? 'bi-tools';
                ?>
                    <div class="col-md-6 col-xl-4 service-item"
                         data-category="<?= (int) $service['category_id'] ?>"
                         data-search="<?= htmlspecialchars(
                             strtolower(
                                 $service['service_name'] . ' ' .
                                 $service['category_name'] . ' ' .
                                 $service['business_name'] . ' ' .
                                 $service['provider_name'] . ' ' .
                                 ($service['location'] ?? '')
                             ),
                             ENT_QUOTES,
                             'UTF-8'
                         ) ?>">
                        <article class="service-card">
                            <div class="service-card-top">
                                <span class="service-icon">
                                    <i class="bi <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i>
                                </span>
                                <span class="badge text-bg-light border">
                                    <?php if($service['checked']): ?><i class="bi bi-patch-check-fill text-success me-1"></i>Identity checked<?php else: ?>Approved listing<?php endif; ?>
                                </span>
                            </div>

                            <div class="card-body">
                                <span class="section-kicker mb-1">
                                    <?= htmlspecialchars($service['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                </span>

                                <h3 class="service-title">
                                    <?= htmlspecialchars($service['service_name'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>

                                <p class="service-description">
                                    <?= htmlspecialchars(
                                        $service['description'] ?? 'Friendly local service, booked around your schedule.',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </p>

                                <div class="service-provider">
                                    <span class="provider-avatar">
                                        <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span>
                                        <strong><?= htmlspecialchars($service['business_name'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                                        <small>
                                            <?= htmlspecialchars(
                                                $service['location'] ?: $service['provider_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </small>
                                    </span>
                                </div>

                                <div class="small mt-2" aria-label="Provider rating">
                                    <?php if ((int) $service['review_count'] > 0): ?>
                                        <span class="text-warning" aria-hidden="true">★</span>
                                        <strong><?= number_format((float) $service['average_rating'], 1) ?></strong>
                                        <span class="text-muted">
                                            (<?= (int) $service['review_count'] ?>
                                            review<?= (int) $service['review_count'] === 1 ? '' : 's' ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">No reviews yet</span>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mt-auto">
                                    <span class="service-price">
                                        PKR <?= number_format((float) $service['price'], 2) ?>
                                        <small> / service</small>
                                    </span>
                                </div>

                                <?php if (($_SESSION['role'] ?? '') === 'customer'): ?>
                                    <a class="btn btn-primary"
                                       href="<?= BASE_URL ?>/customer/book.php?service_id=<?= (int) $service['id'] ?>">
                                        Book this service <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                <?php elseif (!isset($_SESSION['user_id'])): ?>
                                    <a class="btn btn-primary" href="<?= BASE_URL ?>/auth/login.php">
                                        Login to book <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="noServiceMatch" class="empty-state mt-3 d-none">
                <span class="empty-state-icon"><i class="bi bi-search"></i></span>
                <h3 class="h5">No matching services</h3>
                <p class="text-muted mb-0">Try another keyword or choose a different category.</p>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-state-icon"><i class="bi bi-house-heart"></i></span>
                <h3 class="h5">Your next helpful hand is on the way</h3>
                <p class="text-muted">
                    There are no services listed just yet. Check back soon, or join as a provider and add the first one.
                </p>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/auth/register.php">
                    Become a provider <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        <?php endif; ?>
    </section>

    <section id="reviews" class="container section-space">
        <div class="section-heading">
            <span class="section-kicker">From the community</span>
            <h2>Customer reviews</h2>
            <p class="text-muted mb-0">Read feedback from customers who have completed a service.</p>
        </div>

        <?php if ($publicReviews): ?>
            <div class="row g-3">
                <?php foreach ($publicReviews as $review): ?>
                    <div class="col-md-6 col-xl-4">
                        <article class="card h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <strong>
                                        <?= htmlspecialchars($review['reviewer_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                    <span class="text-warning"
                                          aria-label="<?= (int) $review['rating'] ?> out of 5 stars">
                                        <?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', 5 - (int) $review['rating']) ?>
                                    </span>
                                </div>

                                <p class="small text-muted mb-2">
                                    <?= htmlspecialchars($review['service_name'], ENT_QUOTES, 'UTF-8') ?>
                                    · <?= htmlspecialchars($review['business_name'], ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <p class="mb-0">
                                    <?= $review['comment'] !== null && $review['comment'] !== ''
                                        ? nl2br(htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8'))
                                        : '<span class="text-muted">Rated without a written comment.</span>' ?>
                                </p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-light border">
                No customer reviews yet. Completed and reviewed bookings will appear here.
            </div>
        <?php endif; ?>
    </section>

    <section class="steps-band section-space">
        <div class="container">
            <div class="section-heading text-center">
                <span class="section-kicker">Simple from start to finish</span>
                <h2>Getting help takes three easy steps</h2>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <span class="step-number">1</span>
                        <h3>Find your service</h3>
                        <p class="text-muted mb-0">Browse local categories and compare service details.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="feature-card">
                        <span class="step-number">2</span>
                        <h3>Choose a time</h3>
                        <p class="text-muted mb-0">Send a booking request with your schedule and address.</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="feature-card">
                        <span class="step-number">3</span>
                        <h3>Get it done</h3>
                        <p class="text-muted mb-0">Track your booking and leave a review when the work is complete.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
