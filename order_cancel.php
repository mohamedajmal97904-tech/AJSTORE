<?php
/**
 * AJ Shopping Store - Order Cancellation Handler
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login('login.php');
$currentUser = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: orders.php');
    exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);
$token = $_POST['csrf_token'] ?? '';
$redirect = $_POST['redirect'] ?? 'orders.php';

if (!verify_csrf_token($token)) {
    $_SESSION['flash_error'] = 'Security validation failed. Please try again.';
    header("Location: $redirect");
    exit;
}

// Fetch order: must belong to current user (unless admin)
if (is_admin()) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
    $stmt->execute([$orderId]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$orderId, $currentUser['id']]);
}

$order = $stmt->fetch();

if (!$order) {
    $_SESSION['flash_error'] = 'Order not found or permission denied.';
    header("Location: $redirect");
    exit;
}

// Check if order can be cancelled
if (in_array($order['status'], ['completed', 'cancelled'])) {
    $_SESSION['flash_error'] = 'This order cannot be cancelled because it is already ' . htmlspecialchars($order['status']) . '.';
    header("Location: $redirect");
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Update order status to 'cancelled'
    $stmtUpdate = $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
    $stmtUpdate->execute([$orderId]);

    // 2. Restore product stock
    $stmtItems = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $stmtItems->execute([$orderId]);
    $items = $stmtItems->fetchAll();

    $stmtRestore = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
    foreach ($items as $item) {
        $stmtRestore->execute([(int)$item['quantity'], (int)$item['product_id']]);
    }

    $pdo->commit();

    $_SESSION['flash_success'] = "Order #" . htmlspecialchars($order['order_number']) . " has been successfully cancelled.";
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = "Failed to cancel order: " . $e->getMessage();
}

header("Location: $redirect");
exit;

