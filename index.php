<?php
/**
 * AJ Store - Customer Home / Storefront Catalog
 * Premium Royal Purple & Deep Black E-Commerce Storefront
 * Primary: #7200FF | Secondary: #090817 | Accent: #A020F0 | Soft: #F5F0FF
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Fetch all categories for navigation and round category pills
$stmtCats = $pdo->query("SELECT * FROM categories ORDER BY id ASC");
$categories = $stmtCats->fetchAll();

// Category visual thumbnails mapping
$categoryVisuals = [
    'electronics' => [
        'name' => 'Electronics',
        'image' => 'assets/images/products/computer_monitor.jpg',
        'icon' => '💻'
    ],
    'fashion' => [
        'name' => 'Fashion',
        'image' => 'assets/images/products/fashion_hoodie.jpg',
        'icon' => '👕'
    ],
    'footwear' => [
        'name' => 'Footwear',
        'image' => 'assets/images/products/footwear_sneakers.jpg',
        'icon' => '👟'
    ],
    'accessories' => [
        'name' => 'Accessories',
        'image' => 'assets/images/products/headphones.jpg',
        'icon' => '🎧'
    ],
    'wearables' => [
        'name' => 'Smart Watches',
        'image' => 'assets/images/products/smart_watch.jpg',
        'icon' => '⌚'
    ],
    'home-kitchen' => [
        'name' => 'Home & Kitchen',
        'image' => 'assets/images/products/air_fryer.jpg',
        'icon' => '🍳'
    ],
    'home-office' => [
        'name' => 'Home & Office',
        'image' => 'assets/images/products/chair_pad.jpg',
        'icon' => '🏠'
    ],
    'beauty' => [
        'name' => 'Beauty',
        'image' => 'assets/images/products/beauty_lipstick.jpg',
        'icon' => '💄'
    ],
    'gifts' => [
        'name' => 'Gifts',
        'image' => 'assets/images/products/luxury_gift_box.jpg',
        'icon' => '🎁'
    ],
    'audio-sound' => [
        'name' => 'Audio & Sound',
        'image' => 'assets/images/products/bluetooth_speaker.jpg',
        'icon' => '🔊'
    ],
];

// Fetch active products
$allProductsStmt = $pdo->query("SELECT p.*, c.name AS category_name, c.slug AS category_slug
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.status = 'active'
    ORDER BY p.id DESC");
$allProducts = $allProductsStmt->fetchAll();

// Pick Featured Products (matching top highlights)
$featuredSlugs = [
    'true-wireless-earbuds-charging-case',
    'fitness-smart-watch-amoled-display',
    '5g-smartphone-108mp-quad-camera',
    'waterproof-portable-bluetooth-speaker',
    'men-running-sports-sneakers'
];
$featuredProducts = [];
foreach ($featuredSlugs as $slug) {
    foreach ($allProducts as $p) {
        if ($p['slug'] === $slug) {
            $featuredProducts[] = $p;
            break;
        }
    }
}
if (count($featuredProducts) < 5) {
    foreach ($allProducts as $p) {
        if (!in_array($p, $featuredProducts, true)) {
            $featuredProducts[] = $p;
            if (count($featuredProducts) >= 5) break;
        }
    }
}

// Fetch Flash Deals Products (4 hot items)
$flashDeals = array_slice($allProducts, 0, 4);

// Fetch Customer Reviews
$stmtReviews = $pdo->query("SELECT r.*, p.name AS product_name 
    FROM product_reviews r
    LEFT JOIN products p ON r.product_id = p.id
    WHERE r.status = 'approved'
    ORDER BY r.id DESC 
    LIMIT 6");
$customerReviews = $stmtReviews->fetchAll();

// Function to render advanced product card
function renderAdvancedProductCard(array $item, array $overrides = []): void {
    $productUrl = 'product.php?id=' . (int)$item['id'];
    $image = !empty($item['image']) ? $item['image'] : 'assets/images/products/headphones.jpg';
    $price = (float)$item['price'];
    $origPrice = round($price * 1.35); // 25-35% discount
    $discountPercent = !empty($overrides['discount']) ? $overrides['discount'] : '-25%';
    $rating = !empty($overrides['rating']) ? $overrides['rating'] : '4.6';
    $reviews = !empty($overrides['reviews']) ? $overrides['reviews'] : '(1.8k)';
    $name = !empty($overrides['display_name']) ? $overrides['display_name'] : $item['name'];
    $stock = (int)$item['stock'];
    $rawDesc = !empty($item['description']) ? $item['description'] : 'Premium quality product available at AJ Store with fast delivery and 100% genuine guarantee.';
    ?>
    <article class="mock-product-card" 
             data-product-id="<?php echo (int)$item['id']; ?>"
             data-product-name="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>"
             data-product-image="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>"
             data-product-price="<?php echo number_format($price, 0); ?>"
             data-product-oldprice="<?php echo number_format($origPrice, 0); ?>"
             data-product-discount="<?php echo htmlspecialchars($discountPercent); ?>"
             data-product-stock="<?php echo $stock; ?>"
             data-product-rating="<?php echo $rating; ?>"
             data-product-reviews="<?php echo $reviews; ?>"
             data-product-desc="<?php echo htmlspecialchars($rawDesc, ENT_QUOTES, 'UTF-8'); ?>"
             data-product-url="<?php echo htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8'); ?>">
        <!-- Discount Tag -->
        <span class="card-discount-tag"><?php echo htmlspecialchars($discountPercent); ?></span>

        <!-- Floating Action Icons (Wishlist & Quick View) -->
        <div class="card-floating-actions">
            <button type="button" class="card-wishlist-btn wishlist-toggle" data-wishlist-toggle="<?php echo (int)$item['id']; ?>"
                    aria-label="Wishlist <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>" aria-pressed="false" title="Save to Wishlist">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"></path></svg>
            </button>
            <button type="button" class="card-quickview-btn" onclick="openQuickView(this)" aria-label="Quick view" title="Quick View">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
            </button>
        </div>

        <!-- Product Image Link -->
        <a href="<?php echo htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8'); ?>" class="card-thumb-wrap">
            <img src="<?php echo htmlspecialchars($image, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" class="card-thumb-img">
        </a>

        <!-- Body -->
        <div class="card-details">
            <h3 class="card-item-title">
                <a href="<?php echo htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </h3>

            <!-- Rating Stars -->
            <div class="card-rating-row">
                <span class="star-icon">★</span>
                <span class="rating-val"><?php echo $rating; ?></span>
                <span class="review-count"><?php echo $reviews; ?></span>
            </div>

            <!-- Price Row -->
            <div class="card-price-row">
                <span class="card-cur-price">₹<?php echo number_format($price, 0); ?></span>
                <span class="card-old-price">₹<?php echo number_format($origPrice, 0); ?></span>
            </div>

            <!-- Stock Status Pill -->
            <div class="card-stock-row">
                <?php if ($stock > 5): ?>
                    <span class="stock-pill in-stock">✓ In Stock (<?php echo $stock; ?> available)</span>
                <?php elseif ($stock > 0): ?>
                    <span class="stock-pill low-stock">🔥 Only <?php echo $stock; ?> left!</span>
                <?php else: ?>
                    <span class="stock-pill out-stock">✗ Sold Out</span>
                <?php endif; ?>
            </div>

            <!-- Add to Cart Form -->
            <form action="cart_action.php" method="POST" class="card-add-form" style="margin-top: 0.65rem;">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo (int)$item['id']; ?>">
                <input type="hidden" name="quantity" value="1">
                <input type="hidden" name="return_url" value="index.php#products">
                <button type="submit" class="card-btn-addcart" <?php echo $stock < 1 ? 'disabled style="opacity:0.5;"' : ''; ?>>
                    <?php echo $stock < 1 ? 'Out of Stock' : '+ Add to Cart'; ?>
                </button>
            </form>
        </div>
    </article>
    <?php
}

// Filter parameters
$search = trim($_GET['search'] ?? '');
$categorySlug = trim($_GET['category'] ?? '');

$sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'active'";
$params = [];

if (!empty($categorySlug)) {
    $sql .= " AND c.slug = ?";
    $params[] = $categorySlug;
}

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$sql .= " ORDER BY p.id DESC";
$stmtProd = $pdo->prepare($sql);
$stmtProd->execute($params);
$products = $stmtProd->fetchAll();

$selectedCategoryName = 'All Products';
foreach ($categories as $category) {
    if ($category['slug'] === $categorySlug) {
        $selectedCategoryName = $category['name'];
        break;
    }
}

$pageTitle = 'AJ Store - Shop Smart. Live Better.';
require_once __DIR__ . '/includes/header.php';
?>

<main class="store-canvas">
    <!-- Flash Messages (Cart / Review Success & Error) -->
    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="app-container" style="padding-top: 1rem;">
            <div class="alert alert-success" style="display:flex;align-items:center;gap:0.75rem;padding:0.9rem 1.25rem;border-radius:12px;background:#dcfce7;color:#166534;border:1px solid #bbf7d0;">
                <span style="font-size:1.3rem;">✅</span>
                <strong><?php echo htmlspecialchars($_SESSION['flash_success']); ?></strong>
            </div>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="app-container" style="padding-top: 1rem;">
            <div class="alert alert-danger" style="display:flex;align-items:center;gap:0.75rem;padding:0.9rem 1.25rem;border-radius:12px;background:#fee2e2;color:#991b1b;border:1px solid #fecaca;">
                <span style="font-size:1.3rem;">⚠️</span>
                <strong><?php echo htmlspecialchars($_SESSION['flash_error']); ?></strong>
            </div>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <?php if (empty($search)): ?>
    <!-- ==========================================================
         4. HERO BANNER CAROUSEL (Royal Purple & Deep Black Luxury UI)
         ========================================================== -->
    <section class="app-container" style="margin-top: 1.25rem;">
        <div class="hero-carousel-container" id="heroCarousel">
            <div class="hero-carousel-track" id="heroTrack">
                
                <!-- Slide 1: Upgrade Your Lifestyle (Reference Showcase) -->
                <div class="reference-hero-banner hero-slide active" data-slide-index="0">
                    <!-- Background Layers: Light Lavender Left Sweep + Deep Black/Purple Neon Right -->
                    <div class="hero-bg-split" aria-hidden="true">
                        <div class="hero-bg-light-sweep"></div>
                        <div class="hero-bg-neon-beams"></div>
                    </div>

                    <div class="hero-left-box">
                        <div class="hero-big-sale-tag">
                            <span class="sale-badge-icon">✦</span>
                            <span>BIG SALE 🔥</span>
                        </div>
                        <h1 class="hero-main-title">
                            Upgrade Your<br>
                            <span class="purple-gradient-text">Lifestyle</span>
                        </h1>
                        <p class="hero-subtext">Modern Products. Better Life.</p>
                        <div class="hero-btn-row">
                            <a href="#products" class="hero-purple-btn">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                                <span>Shop Now</span>
                                <span class="btn-arrow">→</span>
                            </a>
                        </div>
                    </div>

                    <!-- Center: 3D Tech Products on Futuristic Circular Glowing Platform -->
                    <div class="hero-showcase-visual">
                        <div class="hero-3d-platform-wrap">
                            <div class="hero-3d-glow-aura"></div>
                            <img src="assets/images/hero-3d-showcase.jpg"
                                 alt="3D Headphones, Smartphone, Smartwatch and Wireless Earbuds on Futuristic Glowing Platform"
                                 class="hero-3d-centerpiece" loading="eager">
                            <div class="hero-platform-ring"></div>
                        </div>
                    </div>

                    <!-- Right: Limited Time Offer & Purple Gradient Discount Badge -->
                    <div class="hero-right-badge-box">
                        <div class="limited-time-pill">
                            Limited<br>Time Offer
                        </div>
                        <div class="discount-burst-badge">
                            <span class="up-to-text">UP TO</span>
                            <span class="percent-text">70%</span>
                            <span class="off-text">OFF</span>
                        </div>
                    </div>
                </div>

                <!-- Slide 2: Fashion & Streetwear Fest -->
                <div class="reference-hero-banner hero-slide slide-fashion" data-slide-index="1">
                    <div class="hero-bg-split" aria-hidden="true">
                        <div class="hero-bg-light-sweep"></div>
                        <div class="hero-bg-neon-beams"></div>
                    </div>

                    <div class="hero-left-box">
                        <div class="hero-big-sale-tag">
                            <span class="sale-badge-icon">✦</span>
                            <span>FASHION FEST ✨</span>
                        </div>
                        <h1 class="hero-main-title">
                            Step Into<br>
                            <span class="purple-gradient-text">Pure Style</span>
                        </h1>
                        <p class="hero-subtext">Everyday Comfort. Signature Streetwear.</p>
                        <div class="hero-btn-row">
                            <a href="index.php?category=fashion#products" class="hero-purple-btn">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line></svg>
                                <span>Explore Fashion</span>
                                <span class="btn-arrow">→</span>
                            </a>
                        </div>
                    </div>

                    <div class="hero-showcase-visual">
                        <div class="hero-slide-collage">
                            <img src="assets/images/cat-fashion.jpg" alt="Fashion Collection" class="hero-collage-card main-card">
                            <img src="assets/images/products/footwear_sneakers.jpg" alt="Sneakers" class="hero-collage-card sub-card-a">
                            <img src="assets/images/cat-bags.jpg" alt="Minimalist Backpack" class="hero-collage-card sub-card-b">
                        </div>
                    </div>

                    <div class="hero-right-badge-box">
                        <div class="limited-time-pill">Season<br>Special</div>
                        <div class="discount-burst-badge">
                            <span class="up-to-text">FLAT</span>
                            <span class="percent-text">50%</span>
                            <span class="off-text">OFF</span>
                        </div>
                    </div>
                </div>

                <!-- Slide 3: Smart Wearables & Audio -->
                <div class="reference-hero-banner hero-slide slide-home" data-slide-index="2">
                    <div class="hero-bg-split" aria-hidden="true">
                        <div class="hero-bg-light-sweep"></div>
                        <div class="hero-bg-neon-beams"></div>
                    </div>

                    <div class="hero-left-box">
                        <div class="hero-big-sale-tag">
                            <span class="sale-badge-icon">✦</span>
                            <span>TECH &amp; HOME ⚡</span>
                        </div>
                        <h1 class="hero-main-title">
                            Smart Gear.<br>
                            <span class="purple-gradient-text">Better Living</span>
                        </h1>
                        <p class="hero-subtext">Next-Gen Audio, Wearables &amp; Smart Home.</p>
                        <div class="hero-btn-row">
                            <a href="index.php?category=electronics#products" class="hero-purple-btn">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line></svg>
                                <span>Shop Tech</span>
                                <span class="btn-arrow">→</span>
                            </a>
                        </div>
                    </div>

                    <div class="hero-showcase-visual">
                        <div class="hero-slide-collage">
                            <img src="assets/images/cat-electronics.jpg" alt="Wireless Headphones" class="hero-collage-card main-card">
                            <img src="assets/images/cat-accessories.jpg" alt="Smartwatch and Earbuds" class="hero-collage-card sub-card-a">
                            <img src="assets/images/cat-more.jpg" alt="Luxury Gift Boxes" class="hero-collage-card sub-card-b">
                        </div>
                    </div>

                    <div class="hero-right-badge-box">
                        <div class="limited-time-pill">Flash<br>Tech Deals</div>
                        <div class="discount-burst-badge">
                            <span class="up-to-text">UP TO</span>
                            <span class="percent-text">60%</span>
                            <span class="off-text">OFF</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Previous / Next Arrows -->
            <button type="button" class="hero-nav-chevron chevron-prev" onclick="prevHeroSlide()" aria-label="Previous Slide">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </button>
            <button type="button" class="hero-nav-chevron chevron-next" onclick="nextHeroSlide()" aria-label="Next Slide">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </button>

            <!-- Slider Indicators -->
            <div class="hero-dots-indicator" aria-label="Slide pagination">
                <button type="button" class="h-dot active" onclick="goToHeroSlide(0)" aria-label="Slide 1"></button>
                <button type="button" class="h-dot" onclick="goToHeroSlide(1)" aria-label="Slide 2"></button>
                <button type="button" class="h-dot" onclick="goToHeroSlide(2)" aria-label="Slide 3"></button>
            </div>
        </div>
    </section>

    <!-- ==========================================================
         5. SERVICE BENEFITS (5 Horizontal Cards with Purple Line Icons)
         ========================================================== -->
    <section class="app-container" style="margin-top: 1.35rem;" id="benefits">
        <div class="service-benefits-bar">
            <div class="benefit-card">
                <div class="benefit-icon-box">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                </div>
                <div class="benefit-text">
                    <strong>Free Shipping</strong>
                    <span>Above ₹999</span>
                </div>
            </div>

            <div class="benefit-card">
                <div class="benefit-icon-box">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 12 2 2 4-4"></path></svg>
                </div>
                <div class="benefit-text">
                    <strong>Secure Payment</strong>
                    <span>100% Safe</span>
                </div>
            </div>

            <div class="benefit-card">
                <div class="benefit-icon-box">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path><path d="m3.3 7 8.7 5 8.7-5"></path><path d="M12 22V12"></path></svg>
                </div>
                <div class="benefit-text">
                    <strong>Easy Returns</strong>
                    <span>Within 7 Days</span>
                </div>
            </div>

            <div class="benefit-card">
                <div class="benefit-icon-box">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>
                </div>
                <div class="benefit-text">
                    <strong>24/7 Support</strong>
                    <span>Always Here</span>
                </div>
            </div>

            <div class="benefit-card">
                <div class="benefit-icon-box">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5" rx="1"></rect><line x1="12" y1="22" x2="12" y2="7"></line><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"></path><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"></path></svg>
                </div>
                <div class="benefit-text">
                    <strong>Exciting Offers</strong>
                    <span>Save More</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ==========================================================
         6. SHOP BY CATEGORY (6 Image Cards with Purple Arrow Buttons)
         ========================================================== -->
    <section class="app-container" style="margin-top: 2rem;" id="categories">
        <div class="ref-section-header" style="margin-bottom: 1rem;">
            <div class="header-left-part">
                <h2 class="ref-section-title">
                    <span class="pink-vertical-bar"></span>
                    Shop by Category
                </h2>
            </div>
            <a href="#products" class="view-all-link-text">
                <span>View All Categories</span>
                <span class="pill-arrow">→</span>
            </a>
        </div>

        <div class="shop-category-grid">
            <?php
            $shopCategoryCards = [
                [
                    'title' => 'Electronics',
                    'slug' => 'electronics',
                    'url' => 'index.php?category=electronics#products',
                    'image' => 'assets/images/cat-electronics.jpg',
                    'bg' => 'linear-gradient(135deg, #DCEEFF 0%, #ECE7FF 100%)',
                    'blend' => false
                ],
                [
                    'title' => 'Fashion',
                    'slug' => 'fashion',
                    'url' => 'index.php?category=fashion#products',
                    'image' => 'assets/images/cat-fashion.jpg',
                    'bg' => 'linear-gradient(135deg, #FFE4EE 0%, #F4E9FF 100%)',
                    'blend' => false
                ],
                [
                    'title' => 'Accessories',
                    'slug' => 'accessories',
                    'url' => 'index.php?category=accessories#products',
                    'image' => 'assets/images/cat-accessories.jpg',
                    'bg' => 'linear-gradient(135deg, #E3ECFF 0%, #EAE2FF 100%)',
                    'blend' => false
                ],
                [
                    'title' => 'Home & Living',
                    'slug' => 'home-kitchen',
                    'url' => 'index.php?category=home-kitchen#products',
                    'image' => 'assets/images/products/led_light.jpg',
                    'bg' => 'linear-gradient(135deg, #FFF5DB 0%, #FFE9D6 100%)',
                    'blend' => true
                ],
                [
                    'title' => 'Bags',
                    'slug' => 'gifts',
                    'url' => 'index.php?category=accessories#products',
                    'image' => 'assets/images/cat-bags.jpg',
                    'bg' => 'linear-gradient(135deg, #DCFCE7 0%, #D9F2FF 100%)',
                    'blend' => false
                ],
                [
                    'title' => 'More',
                    'slug' => 'all',
                    'url' => 'index.php#products',
                    'image' => 'assets/images/cat-more.jpg',
                    'bg' => 'linear-gradient(135deg, #F5F0FF 0%, #EDE2FF 100%)',
                    'blend' => false
                ]
            ];
            foreach ($shopCategoryCards as $cCard):
            ?>
                <a href="<?php echo htmlspecialchars($cCard['url']); ?>"
                   class="shop-cat-card <?php echo $categorySlug === $cCard['slug'] ? 'selected-cat' : ''; ?>"
                   style="background: <?php echo $cCard['bg']; ?>;">
                    <div class="shop-cat-img-wrap">
                        <img src="<?php echo htmlspecialchars($cCard['image']); ?>"
                             alt="<?php echo htmlspecialchars($cCard['title']); ?>"
                             loading="lazy"
                             class="<?php echo $cCard['blend'] ? 'blend-multiply-img' : ''; ?>">
                    </div>
                    <div class="shop-cat-footer">
                        <span class="shop-cat-title"><?php echo htmlspecialchars($cCard['title']); ?></span>
                        <span class="shop-cat-arrow-btn" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ==========================================================
         4. FLASH DEALS SECTION WITH LIVE COUNTDOWN TIMER
         ========================================================== -->
    <section class="app-container" style="margin-top: 2.25rem;" id="flash-deals">
        <div class="flash-deals-banner">
            <div class="flash-deals-header">
                <div class="flash-title-group">
                    <div class="flash-badge-pill">
                        <span class="flash-icon">⚡</span>
                        <span>Flash Deals</span>
                    </div>
                    <h2 class="flash-title">Limited Time Offers</h2>
                    <p class="flash-subtitle">Grab massive discounts before the timer strikes zero!</p>
                </div>

                <!-- Real-Time Countdown Timer -->
                <div class="countdown-widget">
                    <div class="countdown-label">Ends In:</div>
                    <div class="countdown-clock">
                        <div class="countdown-box">
                            <span class="time-digit" id="timerHours">08</span>
                            <span class="time-label">HOURS</span>
                        </div>
                        <span class="time-colon">:</span>
                        <div class="countdown-box">
                            <span class="time-digit" id="timerMinutes">42</span>
                            <span class="time-label">MINUTES</span>
                        </div>
                        <span class="time-colon">:</span>
                        <div class="countdown-box">
                            <span class="time-digit" id="timerSeconds">19</span>
                            <span class="time-label">SECONDS</span>
                        </div>
                    </div>
                </div>

                <a href="#products" class="view-all-deals-btn">
                    <span>View All Deals</span>
                    <span class="btn-arrow">→</span>
                </a>
            </div>

            <!-- Flash Deals Products Row -->
            <div class="flash-products-grid">
                <?php 
                $flashDiscounts = ['-45%', '-40%', '-35%', '-50%'];
                $flashStockSold = [
                    ['avail' => 8, 'sold' => 32, 'pct' => '80%'],
                    ['avail' => 12, 'sold' => 28, 'pct' => '70%'],
                    ['avail' => 5, 'sold' => 45, 'pct' => '90%'],
                    ['avail' => 14, 'sold' => 26, 'pct' => '65%']
                ];
                foreach ($flashDeals as $idx => $fItem): 
                    $fDiscount = $flashDiscounts[$idx] ?? '-40%';
                    $fMeta = $flashStockSold[$idx] ?? ['avail' => 10, 'sold' => 20, 'pct' => '66%'];
                    $fPrice = (float)$fItem['price'];
                    $fOrig = round($fPrice * 1.45);
                    $fImage = !empty($fItem['image']) ? $fItem['image'] : 'assets/images/products/headphones.jpg';
                    $fUrl = 'product.php?id=' . (int)$fItem['id'];
                    $fDesc = !empty($fItem['description']) ? $fItem['description'] : 'Special limited-time promotional deal at AJ Store.';
                ?>
                    <div class="flash-deal-card mock-product-card"
                         data-product-id="<?php echo (int)$fItem['id']; ?>"
                         data-product-name="<?php echo htmlspecialchars($fItem['name'], ENT_QUOTES, 'UTF-8'); ?>"
                         data-product-image="<?php echo htmlspecialchars($fImage, ENT_QUOTES, 'UTF-8'); ?>"
                         data-product-price="<?php echo number_format($fPrice, 0); ?>"
                         data-product-oldprice="<?php echo number_format($fOrig, 0); ?>"
                         data-product-discount="<?php echo htmlspecialchars($fDiscount); ?>"
                         data-product-stock="<?php echo (int)$fItem['stock']; ?>"
                         data-product-rating="4.8"
                         data-product-reviews="(2.4k)"
                         data-product-desc="<?php echo htmlspecialchars($fDesc, ENT_QUOTES, 'UTF-8'); ?>"
                         data-product-url="<?php echo htmlspecialchars($fUrl, ENT_QUOTES, 'UTF-8'); ?>">
                        <span class="card-discount-tag flash-tag"><?php echo htmlspecialchars($fDiscount); ?></span>
                        
                        <div class="card-floating-actions">
                            <button type="button" class="card-wishlist-btn wishlist-toggle" data-wishlist-toggle="<?php echo (int)$fItem['id']; ?>" title="Wishlist">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"></path></svg>
                            </button>
                            <button type="button" class="card-quickview-btn" onclick="openQuickView(this)" title="Quick View">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>

                        <a href="<?php echo htmlspecialchars($fUrl, ENT_QUOTES, 'UTF-8'); ?>" class="card-thumb-wrap">
                            <img src="<?php echo htmlspecialchars($fImage, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($fItem['name'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" class="card-thumb-img">
                        </a>

                        <div class="card-details">
                            <h3 class="card-item-title">
                                <a href="<?php echo htmlspecialchars($fUrl, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($fItem['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </h3>

                            <div class="card-rating-row">
                                <span class="star-icon">★</span>
                                <span class="rating-val">4.8</span>
                                <span class="review-count">(2.4k)</span>
                            </div>

                            <div class="card-price-row">
                                <span class="card-cur-price">₹<?php echo number_format($fPrice, 0); ?></span>
                                <span class="card-old-price">₹<?php echo number_format($fOrig, 0); ?></span>
                            </div>

                            <!-- Deal Stock Progress Bar -->
                            <div class="deal-progress-box">
                                <div class="deal-progress-labels">
                                    <span>Available: <strong><?php echo $fMeta['avail']; ?></strong></span>
                                    <span>Claimed: <strong><?php echo $fMeta['sold']; ?></strong></span>
                                </div>
                                <div class="deal-progress-bar-track">
                                    <div class="deal-progress-bar-fill" style="width: <?php echo $fMeta['pct']; ?>;"></div>
                                </div>
                            </div>

                            <form action="cart_action.php" method="POST" class="card-add-form" style="margin-top: 0.65rem;">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?php echo (int)$fItem['id']; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="return_url" value="index.php#flash-deals">
                                <button type="submit" class="card-btn-addcart flash-btn-add">
                                    ⚡ Claim Deal &bull; Add to Cart
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ==========================================================
         5. FEATURED PRODUCTS SECTION
         ========================================================== -->
    <section class="app-container" style="margin-top: 2.25rem;" id="featured">
        <div class="ref-section-header">
            <div class="header-left-part">
                <h2 class="ref-section-title">
                    <span class="pink-vertical-bar"></span>
                    Featured Products
                </h2>
                <p class="ref-section-subtitle">Top curated picks for you</p>
            </div>
            <a href="index.php#products" class="view-all-pill-btn">
                <span>View All Products</span>
                <span class="pill-arrow">→</span>
            </a>
        </div>

        <div class="featured-products-layout">
            <div class="featured-cards-track">
                <?php 
                $overrides = [
                    ['discount' => '-25%', 'rating' => '4.5', 'reviews' => '(2.5k)', 'display_name' => 'Wireless Earbuds'],
                    ['discount' => '-40%', 'rating' => '4.6', 'reviews' => '(1.8k)', 'display_name' => 'Smart Watch'],
                    ['discount' => '-30%', 'rating' => '4.4', 'reviews' => '(1.2k)', 'display_name' => 'Realme Narzo 70 5G'],
                    ['discount' => '-20%', 'rating' => '4.5', 'reviews' => '(1.5k)', 'display_name' => 'JBL Bluetooth Speaker'],
                    ['discount' => '-35%', 'rating' => '4.6', 'reviews' => '(2.1k)', 'display_name' => 'Sports Shoes']
                ];
                foreach ($featuredProducts as $idx => $fItem) {
                    renderAdvancedProductCard($fItem, $overrides[$idx] ?? []);
                }
                ?>
            </div>

            <!-- Follow Us / Get Exclusive Offers Banner Card -->
            <div class="exclusive-offer-banner-card">
                <div class="exclusive-inner-content">
                    <h3 class="exclusive-headline">Follow Us<br>Get Exclusive<br>Offers!</h3>
                    <div class="exclusive-socials-row">
                        <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" class="ex-icon ig-color" title="Instagram">◎</a>
                        <a href="https://youtube.com" target="_blank" rel="noopener noreferrer" class="ex-icon yt-color" title="YouTube">▶</a>
                        <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" class="ex-icon fb-color" title="Facebook">f</a>
                        <a href="https://twitter.com" target="_blank" rel="noopener noreferrer" class="ex-icon x-color" title="Twitter X">𝕏</a>
                    </div>
                    <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" class="follow-now-pill-btn">
                        Follow Now →
                    </a>
                </div>
                <div class="exclusive-bag-art">
                    <div class="pink-gift-bag">
                        <span class="bag-handle"></span>
                        <span class="bag-logo">AJ</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ==========================================================
         6. COMPLETE CATALOG PRODUCTS SECTION
         ========================================================== -->
    <section class="app-container" style="margin-top: 2.5rem; margin-bottom: 2.5rem;" id="products">
        <div class="ref-section-header">
            <div class="header-left-part">
                <?php if (!empty($categorySlug)): ?>
                    <h2 class="ref-section-title"><span class="pink-vertical-bar"></span><?php echo htmlspecialchars($selectedCategoryName, ENT_QUOTES, 'UTF-8'); ?></h2>
                    <p class="ref-section-subtitle">Showing all items in <?php echo htmlspecialchars($selectedCategoryName, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php elseif (!empty($search)): ?>
                    <h2 class="ref-section-title"><span class="pink-vertical-bar"></span>Search Results: "<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"</h2>
                    <p class="ref-section-subtitle"><?php echo count($products); ?> matching items found</p>
                <?php else: ?>
                    <h2 class="ref-section-title"><span class="pink-vertical-bar"></span>Our Complete Collection</h2>
                    <p class="ref-section-subtitle">Browse <?php echo count($products); ?> premium products from MySQL database</p>
                <?php endif; ?>
            </div>

            <!-- Category Pills Bar -->
            <div class="catalog-category-filter-pills">
                <a href="index.php#products" class="cat-filter-pill <?php echo empty($categorySlug) ? 'active' : ''; ?>">All</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="index.php?category=<?php echo urlencode($cat['slug']); ?>#products" class="cat-filter-pill <?php echo $categorySlug === $cat['slug'] ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($search)): ?>
            <div style="margin-bottom: 1.25rem; font-size: 0.9rem; color: var(--navy-muted);">
                Showing results for: <strong>"<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"</strong>
                <a href="index.php#products" style="margin-left: 0.75rem; color: var(--pink); text-decoration: none; font-weight: 700;">&times; Clear Search</a>
            </div>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <div class="empty-products-box">
                <div style="font-size: 3rem; margin-bottom: 0.5rem;">🔍</div>
                <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--navy-deep);">No Products Found</h3>
                <p style="color: var(--navy-muted); margin-bottom: 1.25rem;">No items match your category filter or keyword.</p>
                <a href="index.php#products" class="hero-pink-btn" style="display: inline-block;">Reset All Filters</a>
            </div>
        <?php else: ?>
            <div class="catalog-products-grid">
                <?php foreach ($products as $item): ?>
                    <?php renderAdvancedProductCard($item); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- ==========================================================
         7. VERIFIED CUSTOMER REVIEWS SECTION
         ========================================================== -->
    <section class="app-container customer-reviews-section" style="margin-top: 2rem; margin-bottom: 3.5rem;" id="reviews">
        <div class="ref-section-header">
            <div class="header-left-part">
                <h2 class="ref-section-title">
                    <span class="pink-vertical-bar"></span>
                    Verified Customer Reviews
                </h2>
                <p class="ref-section-subtitle">Real feedback from genuine shoppers across India (4.9 ★ Rating)</p>
            </div>
            <div>
                <?php if (is_logged_in()): ?>
                    <button type="button" class="view-all-pill-btn" onclick="openReviewModal()">
                        <span>✍️ Write a Review</span>
                    </button>
                <?php else: ?>
                    <a href="login.php?redirect=index.php#reviews" class="view-all-pill-btn">
                        <span>Sign In to Review</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="reviews-cards-grid">
            <?php foreach ($customerReviews as $rev): 
                $initials = strtoupper(substr($rev['customer_name'], 0, 1) . substr(strstr($rev['customer_name'], ' ') ?: ' ', 1, 1));
                if (empty(trim($initials))) $initials = 'AJ';
                $ratingStars = str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']);
                $dateFormatted = date('M d, Y', strtotime($rev['created_at']));
            ?>
                <div class="review-card">
                    <div class="review-card-top">
                        <div class="reviewer-avatar">
                            <?php echo htmlspecialchars($initials); ?>
                        </div>
                        <div class="reviewer-meta">
                            <strong class="reviewer-name"><?php echo htmlspecialchars($rev['customer_name']); ?></strong>
                            <div class="reviewer-sub">
                                <span class="verified-buyer-badge">✓ Verified Buyer</span>
                                <span class="review-date"><?php echo $dateFormatted; ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="review-stars-row">
                        <span class="stars-gold"><?php echo $ratingStars; ?></span>
                        <span class="rating-num"><?php echo (int)$rev['rating']; ?>.0 / 5.0</span>
                    </div>

                    <?php if (!empty($rev['title'])): ?>
                        <h4 class="review-title"><?php echo htmlspecialchars($rev['title']); ?></h4>
                    <?php endif; ?>

                    <p class="review-comment">
                        "<?php echo nl2br(htmlspecialchars($rev['comment'])); ?>"
                    </p>

                    <?php if (!empty($rev['product_name'])): ?>
                        <div class="review-product-tag">
                            <span>Purchased:</span>
                            <strong><?php echo htmlspecialchars($rev['product_name']); ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<!-- ==========================================================
     MODAL 1: QUICK VIEW PRODUCT POPUP
     ========================================================== -->
<div class="aj-modal-overlay" id="quickViewModal" onclick="closeQuickViewOnOverlay(event)">
    <div class="aj-modal-dialog">
        <button type="button" class="aj-modal-close" onclick="closeQuickView()" aria-label="Close modal">&times;</button>
        <div class="quickview-body">
            <div class="quickview-image-col">
                <span class="quickview-discount-badge" id="qvDiscount">-30%</span>
                <img src="assets/images/products/headphones.jpg" alt="Product" id="qvImage" class="quickview-img">
            </div>
            <div class="quickview-info-col">
                <div class="quickview-brand-eyebrow">AJ Store &bull; Verified Quality</div>
                <h2 class="quickview-title" id="qvTitle">Product Name</h2>
                
                <div class="quickview-rating-row">
                    <span class="star-icon">★</span>
                    <strong id="qvRating">4.6</strong>
                    <span class="review-count" id="qvReviews">(1.8k reviews)</span>
                    <span class="quickview-divider">|</span>
                    <span class="quickview-stock-badge" id="qvStock">✓ In Stock</span>
                </div>

                <div class="quickview-price-box">
                    <span class="qv-cur-price" id="qvPrice">₹1,999</span>
                    <span class="qv-old-price" id="qvOldPrice">₹2,999</span>
                    <span class="qv-save-text" id="qvSave">You save 35%</span>
                </div>

                <p class="quickview-desc" id="qvDesc">
                    High quality product description loaded dynamically.
                </p>

                <div class="quickview-guarantees">
                    <span>🚚 Free Fast Delivery</span>
                    <span>🛡 100% Genuine</span>
                    <span>↩️ 7-Day Easy Returns</span>
                </div>

                <form action="cart_action.php" method="POST" class="quickview-cart-form">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" id="qvProductId" value="">
                    <input type="hidden" name="return_url" value="index.php">
                    <div class="quickview-qty-row">
                        <label for="qvQty">Quantity:</label>
                        <div class="qty-stepper">
                            <button type="button" onclick="stepQvQty(-1)">-</button>
                            <input type="number" id="qvQty" name="quantity" value="1" min="1" max="50">
                            <button type="button" onclick="stepQvQty(1)">+</button>
                        </div>
                    </div>
                    <div class="quickview-actions-row">
                        <button type="submit" class="qv-addcart-btn">
                            🛒 Add to Cart
                        </button>
                        <a href="product.php" id="qvDetailsLink" class="qv-viewdetails-btn">
                            Full Details →
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================================
     MODAL 2: WRITE CUSTOMER REVIEW POPUP
     ========================================================== -->
<div class="aj-modal-overlay" id="writeReviewModal" onclick="closeReviewModalOnOverlay(event)">
    <div class="aj-modal-dialog aj-modal-sm">
        <button type="button" class="aj-modal-close" onclick="closeReviewModal()" aria-label="Close modal">&times;</button>
        <div style="padding: 2rem;">
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <span style="font-size: 2.2rem;">⭐</span>
                <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--navy-deep); margin: 0.35rem 0;">Write a Customer Review</h2>
                <p style="font-size: 0.85rem; color: var(--navy-light);">Share your experience with AJ Store products & delivery</p>
            </div>

            <form action="review_action.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="return_url" value="index.php#reviews">
                
                <div class="form-group" style="margin-bottom: 1.15rem;">
                    <label class="form-label" style="font-weight: 700;">Rate Your Experience *</label>
                    <div class="star-rating-selector" id="starRatingSelector">
                        <span class="star-pick active" data-val="1">★</span>
                        <span class="star-pick active" data-val="2">★</span>
                        <span class="star-pick active" data-val="3">★</span>
                        <span class="star-pick active" data-val="4">★</span>
                        <span class="star-pick active" data-val="5">★</span>
                        <input type="hidden" name="rating" id="reviewRatingInput" value="5">
                        <span id="starRatingLabel" style="font-size:0.85rem; font-weight:700; color:var(--navy-deep); margin-left:8px;">5 Stars - Excellent</span>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label class="form-label" for="reviewCustomerName" style="font-weight: 700;">Your Name *</label>
                    <input type="text" id="reviewCustomerName" name="customer_name" class="form-control" required
                           value="<?php echo htmlspecialchars(current_user()['name'] ?? ''); ?>" placeholder="e.g. Ramesh Kumar">
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label class="form-label" for="reviewTitle" style="font-weight: 700;">Review Headline</label>
                    <input type="text" id="reviewTitle" name="title" class="form-control"
                           placeholder="e.g. Best headphones I have ever bought!">
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label class="form-label" for="reviewComment" style="font-weight: 700;">Review Comments *</label>
                    <textarea id="reviewComment" name="comment" rows="4" class="form-control" required
                              placeholder="Tell other shoppers about sound quality, comfort, packaging, and delivery speed..."></textarea>
                </div>

                <button type="submit" class="hero-pink-btn" style="width: 100%; justify-content: center; padding: 0.75rem;">
                    <span>Submit Verified Review</span>
                    <span class="btn-arrow">→</span>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Products JSON for storefront scripts -->
<script>
window.AJStoreProducts = <?php
echo json_encode(array_map(function ($item) {
    return [
        'id' => (int)$item['id'],
        'name' => $item['name'],
        'image' => $item['image'] ?? '',
        'icon' => $item['icon'] ?: '📦',
        'url' => 'product.php?id=' . (int)$item['id'],
    ];
}, $allProducts), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>;

/* ==========================================================
   HERO CAROUSEL CONTINUOUS HORIZONTAL LOOP LOGIC
   ========================================================== */
let currentHeroSlideIndex = 0;
const heroTrack = document.getElementById('heroTrack');
const heroSlides = document.querySelectorAll('.hero-slide');
const heroDots = document.querySelectorAll('.hero-dots-indicator .h-dot');
const totalHeroSlides = heroSlides.length || 3;
let heroAutoSlideTimer = null;

function updateHeroCarousel(animate = true) {
    if (!heroTrack) return;
    if (animate) {
        heroTrack.style.transition = 'transform 0.75s cubic-bezier(0.25, 1, 0.5, 1)';
    } else {
        heroTrack.style.transition = 'none';
    }
    const offset = -(currentHeroSlideIndex * 100);
    heroTrack.style.transform = `translateX(${offset}%)`;

    // Active dots highlight
    heroDots.forEach((dot, idx) => {
        dot.classList.toggle('active', idx === currentHeroSlideIndex);
    });

    // Update active slide class
    heroSlides.forEach((slide, idx) => {
        slide.classList.toggle('active', idx === currentHeroSlideIndex);
    });
}

function nextHeroSlide() {
    currentHeroSlideIndex = (currentHeroSlideIndex + 1) % totalHeroSlides;
    updateHeroCarousel(true);
}

function prevHeroSlide() {
    currentHeroSlideIndex = (currentHeroSlideIndex - 1 + totalHeroSlides) % totalHeroSlides;
    updateHeroCarousel(true);
}

function goToHeroSlide(index) {
    currentHeroSlideIndex = index;
    updateHeroCarousel(true);
    resetHeroTimer();
}

function startHeroAutoScroll() {
    stopHeroAutoScroll();
    // Continuously loop every 3.5 seconds
    heroAutoSlideTimer = setInterval(() => {
        nextHeroSlide();
    }, 3500);
}

function stopHeroAutoScroll() {
    if (heroAutoSlideTimer) {
        clearInterval(heroAutoSlideTimer);
        heroAutoSlideTimer = null;
    }
}

function resetHeroTimer() {
    stopHeroAutoScroll();
    startHeroAutoScroll();
}

// Start continuous looping
startHeroAutoScroll();

// Touch swipe support for mobile
let touchStartX = 0;
let touchEndX = 0;
const heroCarouselContainer = document.getElementById('heroCarousel');
if (heroCarouselContainer) {
    heroCarouselContainer.addEventListener('touchstart', e => {
        touchStartX = e.changedTouches[0].screenX;
    }, { passive: true });

    heroCarouselContainer.addEventListener('touchend', e => {
        touchEndX = e.changedTouches[0].screenX;
        if (touchStartX - touchEndX > 45) {
            nextHeroSlide();
            resetHeroTimer();
        } else if (touchEndX - touchStartX > 45) {
            prevHeroSlide();
            resetHeroTimer();
        }
    }, { passive: true });
}

/* ==========================================================
   FLASH DEALS LIVE COUNTDOWN TIMER
   ========================================================== */
function initFlashCountdown() {
    const hoursEl = document.getElementById('timerHours');
    const minsEl = document.getElementById('timerMinutes');
    const secsEl = document.getElementById('timerSeconds');
    if (!hoursEl || !minsEl || !secsEl) return;

    // Set countdown for 8 hours 42 mins from initial load
    let totalSeconds = (8 * 3600) + (42 * 60) + 15;

    setInterval(() => {
        totalSeconds--;
        if (totalSeconds < 0) totalSeconds = 24 * 3600; // loop next day

        const h = Math.floor(totalSeconds / 3600);
        const m = Math.floor((totalSeconds % 3600) / 60);
        const s = totalSeconds % 60;

        hoursEl.textContent = String(h).padStart(2, '0');
        minsEl.textContent = String(m).padStart(2, '0');
        secsEl.textContent = String(s).padStart(2, '0');
    }, 1000);
}
initFlashCountdown();

/* ==========================================================
   QUICK VIEW MODAL LOGIC
   ========================================================== */
function openQuickView(triggerBtn) {
    const card = triggerBtn.closest('.mock-product-card');
    if (!card) return;

    const modal = document.getElementById('quickViewModal');
    if (!modal) return;

    document.getElementById('qvTitle').textContent = card.dataset.productName || 'Product Details';
    document.getElementById('qvImage').src = card.dataset.productImage || 'assets/images/products/headphones.jpg';
    document.getElementById('qvPrice').textContent = '₹' + (card.dataset.productPrice || '999');
    document.getElementById('qvOldPrice').textContent = '₹' + (card.dataset.productOldprice || '1,499');
    document.getElementById('qvDiscount').textContent = card.dataset.productDiscount || '-30%';
    document.getElementById('qvSave').textContent = 'Save ' + (card.dataset.productDiscount || '30%');
    document.getElementById('qvRating').textContent = card.dataset.productRating || '4.6';
    document.getElementById('qvReviews').textContent = card.dataset.productReviews || '(1.8k reviews)';
    document.getElementById('qvDesc').textContent = card.dataset.productDesc || 'Premium e-commerce item with verified quality.';
    document.getElementById('qvProductId').value = card.dataset.productId || '1';
    document.getElementById('qvDetailsLink').href = card.dataset.productUrl || 'product.php';

    const stockNum = parseInt(card.dataset.productStock || '10', 10);
    const stockBadge = document.getElementById('qvStock');
    if (stockNum > 5) {
        stockBadge.textContent = '✓ In Stock (' + stockNum + ' available)';
        stockBadge.style.color = '#10b981';
    } else if (stockNum > 0) {
        stockBadge.textContent = '🔥 Only ' + stockNum + ' left!';
        stockBadge.style.color = '#f59e0b';
    } else {
        stockBadge.textContent = '✗ Out of Stock';
        stockBadge.style.color = '#ef4444';
    }

    document.getElementById('qvQty').value = '1';
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeQuickView() {
    const modal = document.getElementById('quickViewModal');
    if (modal) modal.classList.remove('show');
    document.body.style.overflow = '';
}

function closeQuickViewOnOverlay(e) {
    if (e.target.id === 'quickViewModal') closeQuickView();
}

function stepQvQty(change) {
    const input = document.getElementById('qvQty');
    if (!input) return;
    let val = parseInt(input.value || '1', 10) + change;
    if (val < 1) val = 1;
    input.value = val;
}

/* ==========================================================
   WRITE REVIEW MODAL LOGIC
   ========================================================== */
function openReviewModal() {
    const modal = document.getElementById('writeReviewModal');
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeReviewModal() {
    const modal = document.getElementById('writeReviewModal');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

function closeReviewModalOnOverlay(e) {
    if (e.target.id === 'writeReviewModal') closeReviewModal();
}

// Star Picker
const starPicks = document.querySelectorAll('.star-pick');
const ratingInput = document.getElementById('reviewRatingInput');
const ratingLabel = document.getElementById('starRatingLabel');
const labels = {
    1: '1 Star - Poor',
    2: '2 Stars - Fair',
    3: '3 Stars - Good',
    4: '4 Stars - Very Good',
    5: '5 Stars - Excellent'
};

starPicks.forEach(star => {
    star.addEventListener('click', function() {
        const val = parseInt(this.dataset.val, 10);
        if (ratingInput) ratingInput.value = val;
        if (ratingLabel) ratingLabel.textContent = labels[val] || (val + ' Stars');
        starPicks.forEach(s => {
            const sVal = parseInt(s.dataset.val, 10);
            s.classList.toggle('active', sVal <= val);
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
