<?php
/**
 * AJ Shopping Store - Customer Order History
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login('login.php');
$currentUser = current_user();

// Fetch orders placed by this customer
$stmt = $pdo->prepare("SELECT id, order_number, customer_phone, delivery_otp, total_amount, status, payment_method, payment_status, created_at,
    (SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id) AS item_count
    FROM orders 
    WHERE user_id = ? 
    ORDER BY id DESC");
$stmt->execute([$currentUser['id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders - AJ Shopping Store';
require_once __DIR__ . '/includes/header.php';
?>

<main class="app-container" style="padding-top: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 2rem;">
        <div>
            <h1 style="font-size: 2rem; font-weight: 800;">My Order History</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Track and review all purchases placed with your account</p>
        </div>
        <a href="index.php" class="btn btn-secondary btn-sm">&larr; Back to Shop</a>
    </div>

    <?php if (empty($orders)): ?>
        <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 4rem 2rem; text-align: center; max-width: 600px; margin: 0 auto;">
            <div style="font-size: 4rem; margin-bottom: 1rem;">📦</div>
            <h2 style="font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem;">No Orders Yet</h2>
            <p style="color: var(--text-muted); margin-bottom: 2rem;">You haven't placed any orders yet. Discover our latest items!</p>
            <a href="index.php" class="btn btn-primary" style="padding: 0.75rem 2rem;">Start Shopping</a>
        </div>
    <?php else: ?>
        <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-sm);">
            <div class="table-container" style="border: none;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Payment</th>
                            <th>Total Amount</th>
                            <th>Order Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $ord): ?>
                            <tr>
                                <td>
                                    <strong style="color: var(--primary); font-family: monospace; font-size: 0.95rem;">
                                        <?php echo htmlspecialchars($ord['order_number']); ?>
                                    </strong>
                                    <?php if (!empty($ord['delivery_otp']) && $ord['status'] !== 'completed' && $ord['status'] !== 'cancelled'): ?>
                                        <div style="margin-top: 4px;">
                                            <span style="font-size: 0.72rem; font-weight: 700; color: #1e40af; background: #eff6ff; padding: 2px 6px; border-radius: 4px; border: 1px solid #bfdbfe; display: inline-block;">
                                                📧 OTP sent to Gmail
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="color: var(--text-muted); font-size: 0.9rem;">
                                    <?php echo date('M d, Y H:i', strtotime($ord['created_at'])); ?>
                                </td>
                                <td>
                                    <?php echo $ord['item_count']; ?> item<?php echo $ord['item_count'] > 1 ? 's' : ''; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.85rem; text-transform: uppercase;">
                                        <?php echo htmlspecialchars($ord['payment_method']); ?>
                                    </div>
                                    <?php if (($ord['payment_status'] ?? '') === 'paid'): ?>
                                        <?php if (strtolower($ord['payment_method']) === 'cod'): ?>
                                            <span class="badge" style="background: #10b981; color: #fff; font-size: 0.68rem; padding: 1px 5px; border-radius: 3px;">✓ Cash Paid</span>
                                        <?php else: ?>
                                            <span class="badge" style="background: #10b981; color: #fff; font-size: 0.68rem; padding: 1px 5px; border-radius: 3px;">✓ Paid Online</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge" style="background: #f59e0b; color: #fff; font-size: 0.68rem; padding: 1px 5px; border-radius: 3px;">Pay on Delivery</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight: 700;">
                                    ₹<?php echo number_format($ord['total_amount'], 2); ?>
                                </td>
                                <td>
                                    <?php 
                                    $status = $ord['status'];
                                    $badgeStyle = 'background: #64748b; color: #fff;';
                                    $statusText = ucfirst($status);
                                    if ($status === 'completed') {
                                        $badgeStyle = 'background: #10b981; color: #fff;';
                                        $statusText = '✓ Confirmed & Delivered';
                                    } elseif ($status === 'processing') {
                                        $badgeStyle = 'background: #10b981; color: #fff;';
                                        $statusText = '✓ Confirmed';
                                    } elseif ($status === 'pending') {
                                        $badgeStyle = 'background: #f59e0b; color: #fff;';
                                        $statusText = 'Pending (COD)';
                                    } elseif ($status === 'cancelled') {
                                        $badgeStyle = 'background: #ef4444; color: #fff;';
                                        $statusText = 'Cancelled';
                                    }
                                    ?>
                                    <span class="badge" style="<?php echo $badgeStyle; ?> font-size: 0.8rem; font-weight: 700; padding: 0.25rem 0.65rem; border-radius: 9999px;">
                                        <?php echo htmlspecialchars($statusText); ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                                        <a href="order_details.php?id=<?php echo $ord['id']; ?>" class="btn btn-secondary btn-sm" style="font-size: 0.8rem; padding: 0.35rem 0.75rem;">
                                            View Details &rarr;
                                        </a>
                                        <?php if ($ord['status'] === 'pending' || $ord['status'] === 'processing'): ?>
                                            <form action="order_cancel.php" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to cancel Order #<?php echo htmlspecialchars($ord['order_number']); ?>? This action cannot be undone.');">
                                                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                                                <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                                <input type="hidden" name="redirect" value="orders.php">
                                                <button type="submit" class="btn btn-danger btn-sm" style="font-size: 0.8rem; padding: 0.35rem 0.75rem;">
                                                    Cancel Order
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
