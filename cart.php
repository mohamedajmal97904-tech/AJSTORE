<?php
/**
 * AJ Shopping Store - Shopping Cart View
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Shopping Cart - AJ Shopping Store';
require_once __DIR__ . '/includes/header.php';

$cart = get_cart();
$subtotal = get_cart_subtotal();
$shipping = ($subtotal > 0 && $subtotal < 100) ? 9.99 : 0.00;
$total = $subtotal + $shipping;
?>

<main class="app-container" style="padding-top: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 2rem;">
        <div>
            <h1 style="font-size: 2rem; font-weight: 800;">Shopping Bag</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Review your selected items before checking out</p>
        </div>
        <a href="index.php" class="btn btn-secondary btn-sm">&larr; Continue Shopping</a>
    </div>

    <?php if (empty($cart)): ?>
        <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 4rem 2rem; text-align: center; max-width: 600px; margin: 0 auto;">
            <div style="font-size: 4rem; margin-bottom: 1rem;">🛒</div>
            <h2 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem;">Your Cart is Empty</h2>
            <p style="color: var(--text-muted); margin-bottom: 2rem;">Looks like you haven't added any products to your bag yet.</p>
            <a href="index.php" class="btn btn-primary" style="padding: 0.75rem 2rem;">Explore Store Catalog</a>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
            <!-- Cart Items Table -->
            <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-sm);">
                <div class="table-container" style="border: none;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart as $id => $item): ?>
                                <?php $itemSubtotal = $item['price'] * $item['quantity']; ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                                            <?php 
                                            $itemImg = $item['image'] ?? '';
                                            if (empty($itemImg)) {
                                                // Check DB if missing in older cart session
                                                $stmtImg = $pdo->prepare("SELECT image FROM products WHERE id = ?");
                                                $stmtImg->execute([(int)$id]);
                                                $itemImg = $stmtImg->fetchColumn() ?: '';
                                                $_SESSION['cart'][$id]['image'] = $itemImg;
                                            }
                                            $imgUrl = getProductImage($itemImg);
                                            ?>
                                            <?php if ($imgUrl): ?>
                                                <img src="<?php echo htmlspecialchars($imgUrl); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 48px; height: 48px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border); background: #ffffff;">
                                            <?php else: ?>
                                                <span style="font-size: 1.75rem; background: var(--bg-main); width: 48px; height: 48px; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); border: 1px solid var(--border);">
                                                    <?php echo htmlspecialchars($item['icon'] ?? '📦'); ?>
                                                </span>
                                            <?php endif; ?>
                                            <div>
                                                <a href="product.php?id=<?php echo (int)$id; ?>" style="text-decoration: none; color: var(--text-main); font-weight: 600; font-size: 0.95rem;">
                                                    <?php echo htmlspecialchars($item['name']); ?>
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="font-weight: 600;">
                                        ₹<?php echo number_format($item['price'], 2); ?>
                                    </td>
                                    <td>
                                        <form action="cart_action.php" method="POST" style="display: flex; align-items: center; gap: 0.25rem;">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?php echo (int)$id; ?>">
                                            <button type="submit" name="quantity" value="<?php echo $item['quantity'] - 1; ?>" class="btn btn-secondary btn-sm" style="padding: 2px 8px;">-</button>
                                            <span style="min-width: 28px; text-align: center; font-weight: 700;"><?php echo $item['quantity']; ?></span>
                                            <button type="submit" name="quantity" value="<?php echo $item['quantity'] + 1; ?>" class="btn btn-secondary btn-sm" style="padding: 2px 8px;">+</button>
                                        </form>
                                    </td>
                                    <td style="font-weight: 700; color: var(--primary);">
                                        ₹<?php echo number_format($itemSubtotal, 2); ?>
                                    </td>
                                    <td>
                                        <a href="cart_action.php?action=remove&product_id=<?php echo (int)$id; ?>" class="btn btn-secondary btn-sm" style="color: var(--danger); border-color: var(--danger-light); padding: 4px 8px;" title="Remove Item">
                                            &times;
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="padding: 1.25rem 1.5rem; background: #fafafa; border-top: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                    <a href="cart_action.php?action=clear" class="btn btn-secondary btn-sm" style="color: var(--danger);" onclick="return confirm('Are you sure you want to empty your shopping cart?');">
                        Empty Shopping Cart
                    </a>
                    <span style="font-size: 0.85rem; color: var(--text-muted);">
                        Prices in INR (₹) &bull; Free shipping on orders over ₹100
                    </span>
                </div>
            </div>

            <!-- Order Summary Card -->
            <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.75rem; box-shadow: var(--shadow-sm);">
                <h2 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem;">Order Summary</h2>
                
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem; font-size: 0.95rem; color: var(--text-muted);">
                    <span>Items Subtotal:</span>
                    <strong style="color: var(--text-main);">₹<?php echo number_format($subtotal, 2); ?></strong>
                </div>

                <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem; font-size: 0.95rem; color: var(--text-muted);">
                    <span>Standard Shipping:</span>
                    <strong>
                        <?php if ($shipping === 0.00): ?>
                            <span style="color: var(--success); font-weight: 700;">FREE</span>
                        <?php else: ?>
                            ₹<?php echo number_format($shipping, 2); ?>
                        <?php endif; ?>
                    </strong>
                </div>

                <div style="border-top: 1px dashed var(--border); margin: 1.25rem 0;"></div>

                <div style="display: flex; justify-content: space-between; margin-bottom: 1.75rem; font-size: 1.25rem;">
                    <strong>Estimated Total:</strong>
                    <strong style="color: var(--primary);">₹<?php echo number_format($total, 2); ?></strong>
                </div>

                <a href="checkout.php" class="btn btn-primary btn-block" style="padding: 0.85rem; font-size: 1rem; text-align: center;">
                    Proceed to Checkout &rarr;
                </a>

                <div style="margin-top: 1.25rem; text-align: center; font-size: 0.8rem; color: var(--text-muted);">
                    🔒 256-Bit SSL Encrypted &bull; Secure Checkout
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<style>
@media (max-width: 850px) {
    main.app-container > div[style*="grid-template-columns"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
