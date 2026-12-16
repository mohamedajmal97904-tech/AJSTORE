<?php
/**
 * AJ Shopping Store - Order Placement Success Screen
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login('login.php');
$currentUser = current_user();

$orderId = (int)($_GET['id'] ?? 0);

// Fetch order ensuring it belongs to current customer (or admin)
if (is_admin()) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
    $stmt->execute([$orderId]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$orderId, $currentUser['id']]);
}

$order = $stmt->fetch();

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Fetch order items with product images
$stmtItems = $pdo->prepare("SELECT oi.*, COALESCE(oi.product_image, p.image) AS display_image, p.icon 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?");
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();

$pageTitle = 'Order Confirmed - AJ Shopping Store';
require_once __DIR__ . '/includes/header.php';
?>

<main class="app-container" style="padding-top: 3rem; max-width: 750px;">
    <?php
    $isPaid = (($order['payment_status'] ?? '') === 'paid' || $order['status'] === 'processing');
    ?>

    <!-- Confirmation Banner -->
    <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 3rem 2rem; text-align: center; box-shadow: var(--shadow-sm); margin-bottom: 2rem;">
        <div style="width: 72px; height: 72px; background: var(--success-light); color: var(--success); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>

        <?php if ($isPaid): ?>
            <span class="badge" style="background: #10b981; color: #ffffff; font-size: 0.9rem; font-weight: 700; padding: 0.4rem 1.25rem; border-radius: 9999px; margin-bottom: 0.75rem; display: inline-block;">
                ⚡ Online Payment Verified &bull; Order Confirmed Automatically
            </span>
            <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem;">Payment Successful! Order Confirmed</h1>
            <p style="color: var(--text-muted); font-size: 1rem; max-width: 550px; margin: 0 auto 1.5rem;">
                Your online payment of <strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong> was received. Your order is automatically confirmed and is now being packaged for delivery!
            </p>
        <?php else: ?>
            <span class="badge badge-success" style="font-size: 0.9rem; padding: 0.35rem 1rem; margin-bottom: 0.75rem;">
                Cash on Delivery Order Placed
            </span>
            <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem;">Thank You For Your Order!</h1>
            <p style="color: var(--text-muted); font-size: 1rem; max-width: 500px; margin: 0 auto 1.5rem;">
                We have received your order. Please prepare cash or UPI <strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong> upon courier doorstep delivery.
            </p>
        <?php endif; ?>

        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-top: 1rem;">
            <div style="background: var(--bg-main); display: inline-block; padding: 0.75rem 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border);">
                <span style="font-size: 0.82rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Order Tracking Number</span><br>
                <strong style="font-size: 1.25rem; color: var(--primary); font-family: monospace;"><?php echo htmlspecialchars($order['order_number']); ?></strong>
            </div>
        </div>

        <?php if (!empty($order['delivery_otp']) && $order['status'] !== 'completed' && $order['status'] !== 'cancelled'): ?>
            <div style="background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%); border: 2px solid #3b82f6; padding: 1.5rem; border-radius: var(--radius-md); margin-top: 2rem; text-align: left; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.12); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
                <div style="flex: 1; min-width: 280px;">
                    <div style="font-size: 0.85rem; font-weight: 800; color: #1d4ed8; text-transform: uppercase; letter-spacing: 0.5px; display: flex; align-items: center; gap: 0.5rem;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        Delivery Confirmation OTP Dispatched via Gmail
                    </div>
                    <div style="margin: 0.75rem 0 0.4rem 0; display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        <span style="font-size: 1.1rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.4rem;">
                            📧 Sent to Gmail: <span style="color: #2563eb;"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                        </span>
                        <span class="badge" style="background: #10b981; color: #ffffff; font-size: 0.75rem; padding: 3px 8px; border-radius: 4px; font-weight: 700;">
                            ✓ SENT VIA SMTP
                        </span>
                    </div>
                    <p style="font-size: 0.88rem; color: #475569; margin-top: 0.35rem; line-height: 1.5;">
                        Security Notice: Your secret 6-digit OTP is <strong>not shown on screen</strong>. It has been sent directly to your Gmail inbox. When our delivery courier arrives at your doorstep, please check your Gmail and tell them the OTP to receive your parcel.
                    </p>
                    <div style="font-size: 0.82rem; color: #1e3a8a; margin-top: 0.5rem; background: #eff6ff; padding: 5px 10px; border-radius: 4px; border: 1px solid #bfdbfe; display: inline-block;">
                        📩 Tip: Click <strong>"Open Gmail Inbox"</strong> to read your dispatched OTP email.
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.5rem; min-width: 200px;">
                    <a href="inbox.php?id=<?php echo $order['id']; ?>" target="_blank" class="btn btn-sm" style="background: #ea4335; color: #fff; font-weight: 700; font-size: 0.85rem; padding: 10px 18px; text-decoration: none; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; box-shadow: 0 2px 6px rgba(234, 67, 53, 0.25);">
                        <span>📧</span> Open Gmail Inbox &nearr;
                    </a>
                    <form action="resend_otp.php" method="POST" style="margin: 0;">
                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                        <input type="hidden" name="return_url" value="order_success.php?id=<?php echo $order['id']; ?>">
                        <button type="submit" class="btn btn-sm" style="background: #0f172a; color: #fff; font-weight: 700; font-size: 0.82rem; padding: 8px 16px; border: none; cursor: pointer; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; width: 100%;">
                            <span>🔄</span> Resend OTP to Gmail
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Order Details Card -->
    <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 2rem; box-shadow: var(--shadow-sm); margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); padding-bottom: 1rem; margin-bottom: 1.5rem;">
            <h2 style="font-size: 1.25rem; font-weight: 700;">Order Information</h2>
            <?php if ($isPaid): ?>
                <span class="badge" style="background: #10b981; color: #ffffff; font-weight: 700; padding: 0.35rem 0.85rem; border-radius: 9999px; font-size: 0.85rem;">
                    ✓ Confirmed & Processing
                </span>
            <?php else: ?>
                <span class="badge" style="background: #f59e0b; color: #ffffff; font-weight: 700; padding: 0.35rem 0.85rem; border-radius: 9999px; font-size: 0.85rem;">
                    Pending Courier Delivery
                </span>
            <?php endif; ?>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem; font-size: 0.95rem;">
            <div>
                <strong style="color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase;">Customer & Contact:</strong>
                <div style="font-weight: 600; margin-top: 0.25rem;"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                <div style="color: var(--text-muted);"><?php echo htmlspecialchars($order['customer_email']); ?></div>
                <div style="color: var(--text-muted);"><?php echo htmlspecialchars($order['customer_phone']); ?></div>
            </div>
            <div>
                <strong style="color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase;">Shipping To:</strong>
                <div style="margin-top: 0.25rem; line-height: 1.5; color: var(--text-main);">
                    <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                </div>
                <div style="margin-top: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">
                    Payment Method: <strong style="text-transform: uppercase;"><?php echo htmlspecialchars($order['payment_method']); ?></strong>
                    <?php if ($isPaid): ?>
                        <span class="badge" style="background: #10b981; color: #ffffff; font-size: 0.72rem; padding: 2px 7px; border-radius: 4px; margin-left: 4px;">✓ Paid Online</span>
                    <?php else: ?>
                        <span class="badge" style="background: #64748b; color: #ffffff; font-size: 0.72rem; padding: 2px 7px; border-radius: 4px; margin-left: 4px;">Pay on Delivery</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">Items Purchased</h3>
        <div class="table-container" style="border: none; margin-bottom: 1.5rem;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">Product</th>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th style="text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <div style="width: 48px; height: 48px; border-radius: var(--radius-sm); border: 1px solid var(--border); overflow: hidden; background: #f8fafc; display: flex; align-items: center; justify-content: center;">
                                    <?php if (!empty($item['display_image'])): ?>
                                        <img src="<?php echo htmlspecialchars($item['display_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                    <?php else: ?>
                                        <span style="font-size: 1.4rem;"><?php echo htmlspecialchars($item['icon'] ?: '📦'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td>₹<?php echo number_format($item['price'], 2); ?></td>
                            <td>&times; <?php echo $item['quantity']; ?></td>
                            <td style="text-align: right; font-weight: 700; color: var(--primary);">
                                ₹<?php echo number_format($item['subtotal'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="display: flex; justify-content: flex-end; border-top: 1px solid var(--border); padding-top: 1rem;">
            <div style="width: 250px;">
                <div style="display: flex; justify-content: space-between; font-size: 1.25rem;">
                    <strong><?php echo $isPaid ? 'Total Paid:' : 'Total Due:'; ?></strong>
                    <strong style="color: var(--primary);">₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                </div>
            </div>
        </div>
    </div>

    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
        <a href="orders.php" class="btn btn-primary" style="padding: 0.75rem 1.75rem;">View Order History</a>
        <?php if ($order['status'] === 'pending' || $order['status'] === 'processing'): ?>
            <form action="order_cancel.php" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to cancel this order?');">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                <input type="hidden" name="redirect" value="orders.php">
                <button type="submit" class="btn btn-danger" style="padding: 0.75rem 1.5rem;">
                    Cancel Order
                </button>
            </form>
        <?php endif; ?>
        <a href="index.php" class="btn btn-secondary" style="padding: 0.75rem 1.75rem;">Continue Shopping</a>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
