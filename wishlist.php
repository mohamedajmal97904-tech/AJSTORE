<?php
/**
 * AJ Shopping Store - Dedicated Wishlist Page
 * Displays user's saved wishlist products bookmarked from the catalog.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'My Saved Wishlist - AJ Shopping Store';
require_once __DIR__ . '/includes/header.php';

// Fetch all active products so client-side wishlist can render instantly
$stmtAll = $pdo->query("SELECT p.*, c.name as category_name, c.slug as category_slug 
                        FROM products p 
                        LEFT JOIN categories c ON p.category_id = c.id 
                        WHERE p.status = 'active' 
                        ORDER BY p.id DESC");
$dbProducts = $stmtAll->fetchAll();

$wishlistCatalog = [];
foreach ($dbProducts as $p) {
    $price = (float)$p['price'];
    $origPrice = round($price * 1.35);
    $img = !empty($p['image']) ? $p['image'] : 'assets/images/products/headphones.jpg';
    $stock = (int)$p['stock'];

    $wishlistCatalog[(string)$p['id']] = [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'category' => $p['category_name'] ?? 'General',
        'price' => $price,
        'origPrice' => $origPrice,
        'discount' => '-26%',
        'rating' => '4.6',
        'reviews' => '(1.8k)',
        'stock' => $stock,
        'image' => $img,
        'url' => 'product.php?id=' . (int)$p['id']
    ];
}
?>

<main class="app-container" style="padding-top: 2rem; padding-bottom: 4rem; min-height: 65vh;">
    <!-- Breadcrumb -->
    <nav style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: var(--navy-muted); margin-bottom: 1.25rem;">
        <a href="index.php" style="color: var(--navy-muted); text-decoration: none;">Home</a>
        <span>/</span>
        <span style="color: var(--navy-dark); font-weight: 700;">My Wishlist</span>
    </nav>

    <!-- Flash Messages (e.g. from Cart Add action) -->
    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; padding: 0.85rem 1.25rem; font-size: 0.95rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <div><strong><?php echo htmlspecialchars($_SESSION['flash_success']); ?></strong></div>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.5rem; padding: 0.85rem 1.25rem; font-size: 0.95rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <div><strong><?php echo htmlspecialchars($_SESSION['flash_error']); ?></strong></div>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem; border-bottom: 2px solid #f1f5f9; padding-bottom: 1.25rem;">
        <div>
            <div style="display: inline-flex; align-items: center; gap: 0.4rem; background: #F5F0FF; color: #7200FF; padding: 4px 12px; border-radius: 9999px; font-size: 0.8rem; font-weight: 800; margin-bottom: 0.5rem; border: 1px solid #DDD6FE;">
                <span>❤️</span> Saved Items
            </div>
            <h1 style="font-size: 2.1rem; font-weight: 800; color: #090817; margin: 0; line-height: 1.2;">
                My Saved Wishlist
            </h1>
            <p style="color: #64748b; font-size: 0.95rem; margin: 0.35rem 0 0 0;">
                Review and buy your favourite shortlisted products before they run out of stock.
            </p>
        </div>
        <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
            <span id="wishlistHeaderCountBadge" class="badge" style="background: #eff6ff; color: #1d4ed8; font-size: 0.85rem; padding: 6px 14px; font-weight: 800; border-radius: 9999px; border: 1px solid #bfdbfe;">
                0 Items
            </span>
            <button type="button" onclick="clearAllWishlistItems()" id="btnClearAllWishlist" class="btn btn-secondary btn-sm" style="display: none; color: #ef4444; border-color: #fecdd3; font-weight: 700;">
                🗑 Clear All
            </button>
            <a href="index.php" class="btn btn-secondary btn-sm" style="font-weight: 700;">
                &larr; Continue Shopping
            </a>
        </div>
    </div>

    <!-- Active Wishlist Grid -->
    <div id="wishlistProductsGrid" class="products-grid" style="margin-bottom: 3rem;">
        <!-- Injected via JavaScript from LocalStorage -->
    </div>

    <!-- Empty Wishlist State -->
    <div id="wishlistEmptyBox" style="display: none; background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 4rem 2rem; text-align: center; max-width: 600px; margin: 3rem auto; box-shadow: var(--shadow-sm);">
        <div style="width: 84px; height: 84px; background: #F5F0FF; color: #7200FF; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.75rem; margin: 0 auto 1.5rem auto; box-shadow: 0 8px 20px rgba(114, 0, 255, 0.16);">
            ❤️
        </div>
        <h2 style="font-size: 1.6rem; font-weight: 800; color: #090817; margin-bottom: 0.5rem;">
            Your Wishlist is Empty
        </h2>
        <p style="color: #64748b; line-height: 1.6; margin-bottom: 2rem; font-size: 0.95rem; max-width: 440px; margin-left: auto; margin-right: auto;">
            Explore our store catalog and tap the <strong>heart icon</strong> on any product to save it here for later!
        </p>
        <a href="index.php" class="hero-purple-btn" style="padding: 0.85rem 2.5rem; font-weight: 800; font-size: 1rem;">
            Explore Store Catalog &rarr;
        </a>
    </div>
</main>

<!-- Catalog Data JSON for client-side rendering -->
<script>
window.AJWishlistCatalogData = <?php echo json_encode($wishlistCatalog, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;

const wishlistStorageKey = 'aj-store-wishlist';

function getStoredWishlistIds() {
    try {
        const stored = JSON.parse(window.localStorage.getItem(wishlistStorageKey) || '[]');
        return Array.isArray(stored) ? Array.from(new Set(stored.map(String))) : [];
    } catch (e) {
        return [];
    }
}

function calculateWishlistSum(ids) {
    const catalog = window.AJWishlistCatalogData || {};
    const prices = window.AJProductPrices || {};
    let total = 0;
    ids.forEach(id => {
        const sid = String(id);
        if (prices[sid] !== undefined) total += parseFloat(prices[sid]) || 0;
        else if (catalog[sid]) total += parseFloat(catalog[sid].price) || 0;
    });
    return total;
}

function setStoredWishlistIds(ids) {
    try {
        window.localStorage.setItem(wishlistStorageKey, JSON.stringify(ids));
        // Sync header notification count badge
        document.querySelectorAll('[data-wishlist-count]').forEach(el => {
            el.textContent = String(ids.length);
            el.style.display = ids.length === 0 ? 'none' : 'inline-flex';
        });
        return true;
    } catch (e) {
        return false;
    }
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderWishlistPage() {
    const ids = getStoredWishlistIds();
    const grid = document.getElementById('wishlistProductsGrid');
    const emptyBox = document.getElementById('wishlistEmptyBox');
    const countBadge = document.getElementById('wishlistHeaderCountBadge');
    const clearBtn = document.getElementById('btnClearAllWishlist');
    const catalog = window.AJWishlistCatalogData || {};

    if (!grid || !emptyBox) return;

    // Filter valid products from catalog
    const savedProducts = [];
    ids.forEach(id => {
        if (catalog[id]) {
            savedProducts.push(catalog[id]);
        }
    });

    // Update total amount & count badge & clear button
    const totalCount = savedProducts.length;
    let totalWishlistAmount = 0;
    savedProducts.forEach(p => {
        totalWishlistAmount += parseFloat(p.price) || 0;
    });

    if (countBadge) {
        if (totalCount > 0) {
            countBadge.textContent = 'Total: ₹' + Math.round(totalWishlistAmount).toLocaleString('en-IN') + ' (' + totalCount + (totalCount === 1 ? ' item' : ' items') + ')';
        } else {
            countBadge.textContent = '0 Items';
        }
    }

    if (totalCount === 0) {
        grid.style.display = 'none';
        grid.innerHTML = '';
        emptyBox.style.display = 'block';
        if (clearBtn) clearBtn.style.display = 'none';
        return;
    }

    grid.style.display = 'grid';
    emptyBox.style.display = 'none';
    if (clearBtn) clearBtn.style.display = 'inline-flex';

    // Generate HTML for product cards
    let html = '';
    savedProducts.forEach(p => {
        const stockPill = p.stock > 5 
            ? `<span class="stock-pill in-stock">✓ In Stock (${p.stock} available)</span>`
            : (p.stock > 0 
                ? `<span class="stock-pill low-stock">🔥 Only ${p.stock} left!</span>` 
                : `<span class="stock-pill out-stock">✗ Sold Out</span>`);

        const addCartBtn = p.stock < 1 
            ? `<button type="submit" class="card-btn-addcart" disabled style="opacity:0.5; cursor:not-allowed;">Out of Stock</button>`
            : `<button type="submit" class="card-btn-addcart">+ Add to Cart</button>`;

        html += `
            <article class="mock-product-card" id="wishlist-card-${p.id}" data-product-id="${p.id}" style="transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
                <span class="card-discount-tag">${p.discount}</span>

                <!-- Floating Heart (Saved / Remove) -->
                <div class="card-floating-actions">
                    <button type="button" class="card-wishlist-btn is-saved active" onclick="removeSingleWishlistItem(${p.id})" title="Remove from Wishlist" aria-label="Remove ${escapeHtml(p.name)} from wishlist">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="#7200FF" stroke="#7200FF" stroke-width="2">
                            <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"></path>
                        </svg>
                    </button>
                </div>

                <!-- Product Thumbnail Link -->
                <a href="${p.url}" class="card-thumb-wrap">
                    <img src="${p.image}" alt="${escapeHtml(p.name)}" loading="lazy" class="card-thumb-img">
                </a>

                <!-- Details -->
                <div class="card-details">
                    <h3 class="card-item-title">
                        <a href="${p.url}">${escapeHtml(p.name)}</a>
                    </h3>

                    <div class="card-rating-row">
                        <span class="star-icon">★</span>
                        <span class="rating-val">${p.rating}</span>
                        <span class="review-count">${p.reviews}</span>
                    </div>

                    <div class="card-price-row">
                        <span class="card-cur-price">₹${Number(p.price).toLocaleString('en-IN')}</span>
                        <span class="card-old-price">₹${Number(p.origPrice).toLocaleString('en-IN')}</span>
                    </div>

                    <div class="card-stock-row">
                        ${stockPill}
                    </div>

                    <!-- Add to Cart Form -->
                    <form action="cart_action.php" method="POST" class="card-add-form" style="margin-top: 0.65rem;">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="${p.id}">
                        <input type="hidden" name="quantity" value="1">
                        <input type="hidden" name="return_url" value="wishlist.php">
                        ${addCartBtn}
                    </form>
                </div>
            </article>
        `;
    });

    grid.innerHTML = html;
}

function removeSingleWishlistItem(id) {
    const card = document.getElementById('wishlist-card-' + id);
    if (card) {
        card.style.opacity = '0';
        card.style.transform = 'scale(0.8)';
        setTimeout(() => {
            const currentIds = getStoredWishlistIds().filter(i => String(i) !== String(id));
            setStoredWishlistIds(currentIds);
            renderWishlistPage();
        }, 220);
    } else {
        const currentIds = getStoredWishlistIds().filter(i => String(i) !== String(id));
        setStoredWishlistIds(currentIds);
        renderWishlistPage();
    }
}

function clearAllWishlistItems() {
    if (confirm('Are you sure you want to remove all saved products from your wishlist?')) {
        setStoredWishlistIds([]);
        renderWishlistPage();
    }
}

document.addEventListener('DOMContentLoaded', renderWishlistPage);
window.addEventListener('storage', renderWishlistPage);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

