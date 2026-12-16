<?php
/**
 * AJ Shopping Store - Product Details Page
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$productId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.status = 'active' 
    LIMIT 1");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php');
    exit;
}

// Fetch related products: same category, exclude current, limit 4
$relatedStmt = $pdo->prepare("SELECT p.*, c.name AS category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'active' 
      AND p.id != ? 
      AND p.category_id = ?
    ORDER BY RAND()
    LIMIT 4");
$relatedStmt->execute([$productId, $product['category_id']]);
$relatedProducts = $relatedStmt->fetchAll();

// If fewer than 4 related in same category, fill with other products
if (count($relatedProducts) < 4) {
    $exclude = array_merge([$productId], array_column($relatedProducts, 'id'));
    $placeholders = implode(',', array_fill(0, count($exclude), '?'));
    $fillStmt = $pdo->prepare("SELECT p.*, c.name AS category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'active' 
          AND p.id NOT IN ($placeholders)
        ORDER BY RAND()
        LIMIT " . (4 - count($relatedProducts)));
    $fillStmt->execute($exclude);
    $relatedProducts = array_merge($relatedProducts, $fillStmt->fetchAll());
}

// Fetch verified reviews for this product
$stmtProdRev = $pdo->prepare("SELECT * FROM product_reviews WHERE product_id = ? AND status = 'approved' ORDER BY id DESC");
$stmtProdRev->execute([$productId]);
$prodReviews = $stmtProdRev->fetchAll();
if (empty($prodReviews)) {
    $stmtProdRev = $pdo->query("SELECT * FROM product_reviews WHERE status = 'approved' ORDER BY id DESC LIMIT 3");
    $prodReviews = $stmtProdRev->fetchAll();
}

$pageTitle = htmlspecialchars($product['name']) . ' - AJ Shopping Store';
require_once __DIR__ . '/includes/header.php';
?>

<main class="app-container" style="padding-top: 1rem;">
    <!-- Breadcrumb & Back Navigation -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.75rem;">
        <nav class="breadcrumb-nav" style="padding: 0;">
            <a href="index.php">Home</a>
            <span class="breadcrumb-sep">›</span>
            <a href="index.php?category=<?php echo urlencode($product['category_name'] ?? ''); ?>#products"><?php echo htmlspecialchars($product['category_name'] ?: 'Catalog'); ?></a>
            <span class="breadcrumb-sep">›</span>
            <span class="breadcrumb-current"><?php echo htmlspecialchars($product['name']); ?></span>
        </nav>
        <a href="index.php" onclick="if(window.history.length > 1 && document.referrer && document.referrer.includes(window.location.host)){ window.history.back(); return false; }" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 700; padding: 0.45rem 1rem; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); text-transform: none;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Back</span>
        </a>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 0; align-items: start; background: #fff; border-radius: var(--radius-sm); box-shadow: var(--shadow-sm); overflow: hidden;">
        <!-- Product Image -->
        <div style="background: #fff; display: flex; align-items: center; justify-content: center; position: relative; min-height: 400px; padding: 2rem; border-right: 1px solid var(--border);">
            <?php if (!empty($product['image'])): ?>
                <img src="<?php echo htmlspecialchars($product['image']); ?>"
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     style="max-width: 100%; max-height: 380px; object-fit: contain;">
            <?php else: ?>
                <div style="font-size: 7rem; line-height: 1;">
                    <?php echo htmlspecialchars($product['icon'] ?: '📦'); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($product['badge'])): ?>
                <span class="badge badge-gold" style="position: absolute; top: 1rem; left: 1rem;">
                    <?php echo htmlspecialchars($product['badge']); ?>
                </span>
            <?php endif; ?>
        </div>

        <!-- Product Info -->
        <div style="padding: 1.75rem 2rem;">
            <div style="font-size: 0.78rem; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 0.35rem;">
                <?php echo htmlspecialchars($product['category_name'] ?: 'General'); ?>
            </div>

            <h1 style="font-size: 1.35rem; font-weight: 600; line-height: 1.3; margin-bottom: 1rem; color: var(--text-main);">
                <?php echo htmlspecialchars($product['name']); ?>
            </h1>

            <div style="display: flex; align-items: baseline; gap: 0.6rem; margin-bottom: 0.5rem;">
                <span style="font-family: 'Space Grotesk', sans-serif; font-size: 1.85rem; font-weight: 800; color: var(--text-main);">₹<?php echo number_format($product['price'], 0); ?></span>
                <span style="font-size: 0.9rem; color: var(--text-secondary); text-decoration: line-through;">₹<?php echo number_format($product['price'] * 1.4, 0); ?></span>
                <span style="font-size: 0.85rem; color: var(--success); font-weight: 600;">28% off</span>
            </div>

            <div style="margin-bottom: 1.25rem;">
                <?php if ($product['stock'] > 5): ?>
                    <span class="stock-badge stock-in">✓ In Stock (<?php echo $product['stock']; ?> available)</span>
                <?php elseif ($product['stock'] > 0): ?>
                    <span class="stock-badge" style="background: #fff3e0; color: #e65100;">⚠ Only <?php echo $product['stock']; ?> left — Hurry!</span>
                <?php else: ?>
                    <span class="stock-badge stock-out">✗ Currently Unavailable</span>
                <?php endif; ?>
            </div>

            <!-- Highlights -->
            <div style="padding: 1rem 0; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); margin-bottom: 1.25rem;">
                <div style="font-weight: 700; font-size: 0.82rem; margin-bottom: 0.5rem; color: var(--text-main);">Highlights</div>
                <div style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.8;">
                    <?php echo nl2br(htmlspecialchars($product['description'] ?: 'Premium quality product available at AJ Shopping Store.')); ?>
                </div>
            </div>

            <!-- Delivery Info -->
            <div style="display: flex; gap: 1.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.82rem; color: var(--text-secondary);">
                    <span style="font-size: 1.1rem;">🚚</span> <strong style="color: var(--text-main);">Free Delivery</strong>
                </div>
                <div style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.82rem; color: var(--text-secondary);">
                    <span style="font-size: 1.1rem;">↩️</span> <strong style="color: var(--text-main);">7 Day Returns</strong>
                </div>
                <div style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.82rem; color: var(--text-secondary);">
                    <span style="font-size: 1.1rem;">💳</span> <strong style="color: var(--text-main);">Pay on Delivery</strong>
                </div>
            </div>

            <!-- Action Buttons -->
            <form action="cart_action.php" method="POST" style="margin: 0;">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <input type="hidden" name="return_url" value="cart.php">
                <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
                    <label style="font-size: 0.82rem; font-weight: 600;">Qty:</label>
                    <input type="number" name="quantity" value="1" min="1" max="<?php echo max(1, $product['stock']); ?>" style="width: 55px; padding: 0.4rem 0.5rem; text-align: center; border: 1px solid var(--border); border-radius: 2px; font-size: 0.9rem; outline: none;" <?php echo $product['stock'] < 1 ? 'disabled' : ''; ?>>
                </div>
                <div style="display: flex; gap: 0.75rem;">
                    <button type="submit" class="btn btn-addcart" style="flex: 1; padding: 0.85rem 1.5rem; font-size: 0.95rem;" <?php echo $product['stock'] < 1 ? 'disabled' : ''; ?>>
                        🛒 <?php echo $product['stock'] < 1 ? 'OUT OF STOCK' : 'ADD TO CART'; ?>
                    </button>
                    <button type="submit" class="btn btn-buynow" style="flex: 1; padding: 0.85rem 1.5rem; font-size: 0.95rem;" <?php echo $product['stock'] < 1 ? 'disabled' : ''; ?>>
                        ⚡ BUY NOW
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<!-- Related Products Section -->
<?php if (!empty($relatedProducts)): ?>
<section class="app-container" style="padding-top: 0; padding-bottom: 3rem;">
    <div class="related-section">
        <div class="related-header">
            <div>
                <div class="catalog-eyebrow">🔗 More Products</div>
                <h2 class="catalog-title" style="font-size: 1.5rem;">You May Also Like</h2>
            </div>
            <a href="index.php#products" class="btn btn-secondary btn-sm" style="border-radius: 999px; font-weight: 600;">
                View All →
            </a>
        </div>

        <div class="products-grid" style="grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1.25rem;">
            <?php foreach ($relatedProducts as $rel): ?>
                <div class="product-card">
                    <a href="product.php?id=<?php echo $rel['id']; ?>" style="text-decoration: none; color: inherit;">
                        <div class="product-thumb <?php echo !empty($rel['image']) ? 'has-image' : ''; ?>">
                            <?php if (!empty($rel['image'])): ?>
                                <img src="<?php echo htmlspecialchars($rel['image']); ?>"
                                     alt="<?php echo htmlspecialchars($rel['name']); ?>"
                                     style="width:100%;height:100%;object-fit:cover;display:block;">
                            <?php else: ?>
                                <span style="font-size:2.5rem;"><?php echo htmlspecialchars($rel['icon'] ?: '📦'); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($rel['badge'])): ?>
                                <span class="badge badge-gold product-badge"><?php echo htmlspecialchars($rel['badge']); ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="product-body">
                        <div class="product-category"><?php echo htmlspecialchars($rel['category_name'] ?: 'Catalog'); ?></div>
                        <h3 class="product-title">
                            <a href="product.php?id=<?php echo $rel['id']; ?>"><?php echo htmlspecialchars($rel['name']); ?></a>
                        </h3>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:auto;padding-top:0.85rem;">
                            <span class="product-price">₹<?php echo number_format($rel['price'], 2); ?></span>
                            <a href="product.php?id=<?php echo $rel['id']; ?>" class="btn btn-secondary btn-sm" style="font-size:0.78rem; padding:0.35rem 0.75rem;">
                                View →
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Customer Reviews Section on Product Details -->
<section class="app-container customer-reviews-section" style="padding-top: 1rem; padding-bottom: 3.5rem;" id="reviews">
    <div class="ref-section-header">
        <div class="header-left-part">
            <h2 class="ref-section-title">
                <span class="pink-vertical-bar"></span>
                Customer Ratings &amp; Reviews
            </h2>
            <p class="ref-section-subtitle">Verified feedback from real shoppers</p>
        </div>
        <div>
            <?php if (is_logged_in()): ?>
                <a href="#write-review" class="view-all-pill-btn">
                    <span>✍️ Write a Review</span>
                </a>
            <?php else: ?>
                <a href="login.php?redirect=<?php echo urlencode('product.php?id=' . $productId . '#reviews'); ?>" class="view-all-pill-btn">
                    <span>Sign In to Review</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reviews Grid -->
    <div class="reviews-cards-grid" style="margin-bottom: 2.5rem;">
        <?php foreach ($prodReviews as $rev): 
            $initials = strtoupper(substr($rev['customer_name'], 0, 1) . substr(strstr($rev['customer_name'], ' ') ?: ' ', 1, 1));
            if (empty(trim($initials))) $initials = 'AJ';
            $ratingStars = str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']);
            $dateFormatted = date('M d, Y', strtotime($rev['created_at']));
        ?>
            <div class="review-card">
                <div class="review-card-top">
                    <div class="reviewer-avatar"><?php echo htmlspecialchars($initials); ?></div>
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
                <p class="review-comment">"<?php echo nl2br(htmlspecialchars($rev['comment'])); ?>"</p>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Inline Write Review Form (for logged-in shoppers) -->
    <?php if (is_logged_in()): ?>
    <div id="write-review" style="background: #ffffff; border-radius: 20px; padding: 2rem; border: 1px solid #e2e8f0; max-width: 720px; box-shadow: 0 4px 16px rgba(16,42,67,0.04);">
        <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--navy-deep); margin-bottom: 0.35rem;">Write Your Review for this Product</h3>
        <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1.25rem;">Your honest rating helps fellow shoppers make the right choice</p>
        
        <form action="review_action.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
            <input type="hidden" name="return_url" value="product.php?id=<?php echo $productId; ?>#reviews">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="display:block; font-size:0.85rem; font-weight:700; margin-bottom:4px;">Rating (1 to 5 Stars) *</label>
                    <select name="rating" class="form-control" style="font-weight:700;">
                        <option value="5">★★★★★ 5 Stars - Excellent</option>
                        <option value="4">★★★★☆ 4 Stars - Very Good</option>
                        <option value="3">★★★☆☆ 3 Stars - Average</option>
                        <option value="2">★★☆☆☆ 2 Stars - Below Average</option>
                        <option value="1">★☆☆☆☆ 1 Star - Poor</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:0.85rem; font-weight:700; margin-bottom:4px;">Your Name *</label>
                    <input type="text" name="customer_name" class="form-control" required value="<?php echo htmlspecialchars(current_user()['name'] ?? ''); ?>">
                </div>
            </div>

            <div style="margin-bottom: 1rem;">
                <label style="display:block; font-size:0.85rem; font-weight:700; margin-bottom:4px;">Headline</label>
                <input type="text" name="title" class="form-control" placeholder="e.g. Highly recommended product!">
            </div>

            <div style="margin-bottom: 1.25rem;">
                <label style="display:block; font-size:0.85rem; font-weight:700; margin-bottom:4px;">Review Comments *</label>
                <textarea name="comment" rows="3" class="form-control" required placeholder="Write your experience..."></textarea>
            </div>

            <button type="submit" class="hero-pink-btn" style="padding: 0.65rem 1.75rem;">
                <span>Submit Product Review</span>
                <span class="btn-arrow">→</span>
            </button>
        </form>
    </div>
    <?php endif; ?>
</section>

<style>
@media (max-width: 850px) {
    main.app-container > div[style*="grid-template-columns"] {
        grid-template-columns: 1fr !important;
        padding: 1.5rem !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
