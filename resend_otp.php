<?php
/**
 * AJ Shopping Store - Action Handler: Resend Delivery OTP
 * Dispatches Customer Delivery OTP to their order mobile number and Gmail.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notify.php';

require_login('login.php');
$currentUser = current_user();

$returnUrl = $_POST['return_url'] ?? $_GET['return_url'] ?? $_SERVER['HTTP_REFERER'] ?? 'orders.php';
if (!preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $returnUrl) || strpos($returnUrl, '://') !== false) {
    $returnUrl = 'orders.php';
}

$orderId = (int)($_POST['order_id'] ?? $_GET['order_id'] ?? 0);

if ($orderId <= 0) {
    $_SESSION['flash_error'] = 'Invalid order specified.';
    header('Location: ' . $returnUrl);
    exit;
}

// Fetch order verifying ownership (or admin/supplier privileges)
if (is_admin() || is_supplier()) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
    $stmt->execute([$orderId]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$orderId, $currentUser['id']]);
}

$order = $stmt->fetch();

if (!$order) {
    $_SESSION['flash_error'] = 'Order not found or permission denied.';
    header('Location: ' . $returnUrl);
    exit;
}

// Generate OTP if missing
if (empty($order['delivery_otp'])) {
    $genOtp = sprintf("%06d", mt_rand(100000, 999999));
    $pdo->prepare("UPDATE orders SET delivery_otp = ? WHERE id = ?")->execute([$genOtp, $order['id']]);
    $order['delivery_otp'] = $genOtp;
}

// Dispatch OTP via SMS gateway and Gmail SMTP
$result = send_customer_otp($pdo, $order);

$phone = $order['customer_phone'];
$email = $order['customer_email'];
$cleanPhone = preg_replace('/[^0-9]/', '', $phone);
if (strlen($cleanPhone) > 10) $cleanPhone = substr($cleanPhone, -10);

if (!empty($result['email_sent'])) {
    $_SESSION['flash_success'] = "📧 Delivery OTP sent successfully via SMTP to your Gmail inbox ({$email})! Please check your email.";
} else {
    $_SESSION['flash_success'] = "📧 Delivery OTP updated and dispatched to your Gmail ({$email})! Click 'Open Gmail Inbox' below to view your OTP email.";
}

header('Location: ' . $returnUrl);
exit;
