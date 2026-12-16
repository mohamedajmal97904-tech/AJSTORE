<?php
/**
 * AJ Shopping Store - Customer Order Details
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login('login.php');
$currentUser = current_user();

$orderId = (int)($_GET['id'] ?? 0);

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

$stmtItems = $pdo->prepare("SELECT oi.*, COALESCE(oi.product_image, p.image) AS display_image, p.icon 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?");
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();

$pageTitle = 'Order Details #' . $order['order_number'] . ' - AJ Shopping Store';
require_once __DIR__ . '/includes/header.php';
?>

<main class="app-container" style="padding-top: 2rem; max-width: 800px;">
    <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.85rem; font-weight: 800;">Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Placed on <?php echo date('F d, Y \a\t H:i', strtotime($order['created_at'])); ?></p>
        </div>
        <div style="display: flex; gap: 0.75rem; align-items: center;">
            <?php if ($order['status'] === 'pending' || $order['status'] === 'processing'): ?>
                <form action="order_cancel.php" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to cancel this order? This will cancel the delivery and restore stock.');">
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <input type="hidden" name="redirect" value="order_details.php?id=<?php echo $order['id']; ?>">
                    <button type="submit" class="btn btn-danger btn-sm">
                        ✕ Cancel Order
                    </button>
                </form>
            <?php endif; ?>
            <a href="orders.php" class="btn btn-secondary btn-sm">&larr; Back to Order List</a>
        </div>
    </div>

    <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 2rem; box-shadow: var(--shadow-sm); margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); padding-bottom: 1rem; margin-bottom: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 0.9rem; color: var(--text-muted);">Order Status:</span>
                <?php 
                $status = $order['status'];
                $isPaid = (($order['payment_status'] ?? '') === 'paid' || $status === 'processing');
                $badgeStyle = 'background: #64748b; color: #fff;';
                $statusText = ucfirst($status);
                if ($status === 'completed') {
                    $badgeStyle = 'background: #10b981; color: #fff;';
                    $statusText = 'Completed & Delivered';
                } elseif ($status === 'processing') {
                    $badgeStyle = 'background: #10b981; color: #fff;';
                    $statusText = '✓ Confirmed & Processing';
                } elseif ($status === 'pending') {
                    $badgeStyle = 'background: #f59e0b; color: #fff;';
                    $statusText = 'Pending (Cash on Delivery)';
                } elseif ($status === 'cancelled') {
                    $badgeStyle = 'background: #ef4444; color: #fff;';
                    $statusText = 'Cancelled';
                }
                ?>
                <span class="badge" style="<?php echo $badgeStyle; ?> font-size: 0.85rem; font-weight: 700; padding: 0.35rem 0.85rem; border-radius: 9999px;">
                    <?php echo htmlspecialchars($statusText); ?>
                </span>
            </div>
            <div>
                <span style="font-size: 0.85rem; color: var(--text-muted);">Payment:</span>
                <strong style="text-transform: uppercase; font-size: 0.9rem;"><?php echo htmlspecialchars($order['payment_method']); ?></strong>
                <?php if ($isPaid): ?>
                    <span class="badge" style="background: #10b981; color: #ffffff; font-size: 0.75rem; padding: 2px 7px; border-radius: 4px; margin-left: 4px;">✓ Paid Online</span>
                <?php else: ?>
                    <span class="badge" style="background: #f59e0b; color: #ffffff; font-size: 0.75rem; padding: 2px 7px; border-radius: 4px; margin-left: 4px;">Pay on Delivery</span>
                <?php endif; ?>
            </div>
        </div>

        <?php 
        // Ensure active COD order has delivery OTP
        if (empty($order['delivery_otp']) && $order['status'] !== 'completed' && $order['status'] !== 'cancelled') {
            $genOtp = sprintf("%06d", mt_rand(100000, 999999));
            $pdo->prepare("UPDATE orders SET delivery_otp = ? WHERE id = ?")->execute([$genOtp, $order['id']]);
            $order['delivery_otp'] = $genOtp;
        }
        ?>

        <?php if (!empty($order['delivery_otp'])): ?>
            <?php if ($order['status'] !== 'completed' && $order['status'] !== 'cancelled'): ?>
                <div style="background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%); border: 2px solid #3b82f6; padding: 1.5rem; border-radius: var(--radius-md); margin-bottom: 2rem; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.12); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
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
                            <input type="hidden" name="return_url" value="order_details.php?id=<?php echo $order['id']; ?>">
                            <button type="submit" class="btn btn-sm" style="background: #0f172a; color: #fff; font-weight: 700; font-size: 0.82rem; padding: 8px 16px; border: none; cursor: pointer; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; width: 100%;">
                                <span>🔄</span> Resend OTP to Gmail
                            </button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 0.85rem 1.25rem; border-radius: var(--radius-md); margin-bottom: 2rem; display: flex; align-items: center; gap: 0.6rem; color: #166534; font-size: 0.9rem;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span>
                        <strong>Delivery Verified & Completed:</strong> Order was delivered and confirmed by supplier.
                    </span>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
            <div>
                <h3 style="font-size: 0.9rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.5rem;">Shipping Address</h3>
                <div style="font-weight: 600;"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                <div style="color: var(--text-muted); margin-top: 0.25rem; line-height: 1.5;">
                    <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                </div>
            </div>
            <div>
                <h3 style="font-size: 0.9rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.5rem;">Contact Information</h3>
                <div>Email: <?php echo htmlspecialchars($order['customer_email']); ?></div>
                <div>Phone: <?php echo htmlspecialchars($order['customer_phone']); ?></div>
            </div>
        </div>

        <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">Items In This Order</h3>
        <div class="table-container" style="border: none;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 80px;">Product</th>
                        <th>Item Description</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th style="text-align: right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <div style="width: 56px; height: 56px; border-radius: var(--radius-sm); border: 1px solid var(--border); overflow: hidden; background: #f8fafc; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-sm);">
                                    <?php if (!empty($item['display_image'])): ?>
                                        <img src="<?php echo htmlspecialchars($item['display_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                    <?php else: ?>
                                        <span style="font-size: 1.6rem;"><?php echo htmlspecialchars($item['icon'] ?: '📦'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <a href="product.php?id=<?php echo (int)$item['product_id']; ?>" style="font-weight: 700; color: var(--text-main); text-decoration: none; font-size: 0.95rem; transition: var(--transition);" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-main)'">
                                    <?php echo htmlspecialchars($item['product_name']); ?>
                                </a>
                            </td>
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

        <div style="display: flex; justify-content: flex-end; border-top: 1px solid var(--border); padding-top: 1.25rem; margin-top: 1rem;">
            <div style="width: 250px; text-align: right;">
                <div style="font-size: 1.35rem;">
                    Total: <strong style="color: var(--primary);">₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
