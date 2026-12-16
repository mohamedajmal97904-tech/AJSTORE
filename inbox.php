<?php
/**
 * AJ Shopping Store - Virtual Customer Gmail Inbox
 * Displays the dispatched OTP confirmation email for the customer's order.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login('login.php');
$currentUser = current_user();

$orderId = (int)($_GET['id'] ?? $_GET['order_id'] ?? 0);

if (is_admin() || is_supplier()) {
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

$customerName = htmlspecialchars($order['customer_name']);
$orderNumber = htmlspecialchars($order['order_number']);
$email = htmlspecialchars($order['customer_email']);
$phone = htmlspecialchars($order['customer_phone']);
$otp = htmlspecialchars($order['delivery_otp']);
$amount = number_format((float)$order['total_amount'], 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gmail Inbox - Delivery OTP for Order #<?php echo $orderNumber; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: #f6f8fc;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: #202124;
        }
        .gmail-header {
            background: #ffffff;
            border-bottom: 1px solid #e0e0e0;
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .gmail-logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.25rem;
            font-weight: 700;
            color: #ea4335;
            text-decoration: none;
        }
        .mail-wrapper {
            max-width: 720px;
            margin: 2rem auto;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(60,64,67,0.15), 0 4px 8px rgba(60,64,67,0.08);
            overflow: hidden;
            border: 1px solid #dadce0;
        }
        .mail-meta {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #f1f3f4;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .sender-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #0f172a;
            color: #f59e0b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>

<div class="gmail-header">
    <a href="inbox.php?id=<?php echo $orderId; ?>" class="gmail-logo">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
            <polyline points="22,6 12,13 2,6"></polyline>
        </svg>
        <span>Gmail &bull; Customer Inbox</span>
    </a>
    <div style="display: flex; align-items: center; gap: 0.75rem;">
        <span style="font-size: 0.85rem; color: #5f6368;">Account: <strong><?php echo $email; ?></strong></span>
        <a href="order_details.php?id=<?php echo $orderId; ?>" class="btn btn-secondary btn-sm" style="font-size: 0.82rem; padding: 5px 12px; text-decoration: none; border-radius: 4px; background: #f1f3f4; color: #3c4043; border: 1px solid #dadce0;">
            &larr; Back to Order
        </a>
    </div>
</div>

<main style="padding: 1rem;">
    <div class="mail-wrapper">
        <!-- Mail Header -->
        <div class="mail-meta">
            <div style="display: flex; gap: 1rem; align-items: center;">
                <div class="sender-avatar">AJ</div>
                <div>
                    <h2 style="font-size: 1.15rem; margin: 0 0 0.25rem 0; font-weight: 700; color: #202124;">
                        🔐 Your Cash on Delivery (COD) OTP for Order #<?php echo $orderNumber; ?> - AJ Store
                    </h2>
                    <div style="font-size: 0.85rem; color: #5f6368;">
                        From: <strong>AJ Shopping Store</strong> &lt;no-reply@ajstore.com&gt; &bull; To: &lt;<?php echo $email; ?>&gt;
                    </div>
                </div>
            </div>
            <div style="font-size: 0.78rem; color: #5f6368; white-space: nowrap;">
                Just now &bull; Inbox
            </div>
        </div>

        <!-- Mail Body Content -->
        <div style="padding: 2rem;">
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                <div style="background: #0f172a; padding: 22px; text-align: center; color: #ffffff;">
                    <h2 style="margin: 0; color: #f59e0b; font-size: 1.5rem; letter-spacing: 0.5px;">AJ Shopping Store</h2>
                    <p style="margin: 6px 0 0; color: #94a3b8; font-size: 13px;">Cash on Delivery Delivery Verification</p>
                </div>
                
                <div style="padding: 25px; background: #ffffff; color: #1e293b;">
                    <h3 style="margin-top: 0; font-size: 1.15rem; color: #0f172a;">Hello <?php echo $customerName; ?>,</h3>
                    <p style="font-size: 0.95rem; line-height: 1.5; color: #475569;">
                        Thank you for your order! Your order <strong>#<?php echo $orderNumber; ?></strong> has been registered with Cash on Delivery (COD).
                    </p>
                    
                    <div style="background: #fffbeb; border: 2px dashed #f59e0b; border-radius: 8px; padding: 22px; text-align: center; margin: 24px 0;">
                        <div style="font-size: 13px; font-weight: 800; color: #b45309; text-transform: uppercase; letter-spacing: 0.5px;">
                            Your 6-Digit Delivery Confirmation OTP
                        </div>
                        <div style="font-size: 38px; font-weight: 900; letter-spacing: 8px; color: #0f172a; font-family: monospace; margin: 12px 0;">
                            <?php echo $otp; ?>
                        </div>
                        <div style="font-size: 15px; color: #78350f;">
                            Total Cash Due: <strong style="color: #0f172a; font-size: 1.1rem;">₹<?php echo $amount; ?></strong>
                        </div>
                    </div>

                    <div style="background: #eff6ff; border-left: 4px solid #3b82f6; padding: 12px 16px; border-radius: 4px; margin-bottom: 20px;">
                        <p style="font-size: 0.88rem; line-height: 1.5; color: #1e3a8a; margin: 0;">
                            <strong>Doorstep Delivery Notice:</strong> When our delivery supplier arrives at your doorstep, please check your parcel, pay the cash, and tell them this <strong>6-digit OTP (<?php echo $otp; ?>)</strong>. The supplier will enter this OTP into their terminal to confirm the order receipt.
                        </p>
                    </div>

                    <p style="font-size: 0.85rem; color: #64748b; line-height: 1.5; margin-bottom: 0;">
                        Do not share this OTP with anyone until your parcel is delivered and inspected.
                    </p>
                </div>
                
                <div style="background: #f8fafc; padding: 14px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0;">
                    AJ Store &bull; Fast Doorstep Delivery &bull; Recipient: +91 <?php echo $phone; ?> &bull; Email: <?php echo $email; ?>
                </div>
            </div>

            <!-- Actions footer -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 2rem; border-top: 1px solid #f1f3f4; padding-top: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                <a href="order_details.php?id=<?php echo $orderId; ?>" class="btn btn-primary" style="background: #0f172a; text-decoration: none; padding: 8px 20px; font-weight: 700; font-size: 0.88rem; border-radius: 6px;">
                    &larr; Back to Order Details
                </a>
                <a href="https://mail.google.com/" target="_blank" style="font-size: 0.85rem; color: #ea4335; text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <span>Open External Gmail App &nearr;</span>
                </a>
            </div>
        </div>
    </div>
</main>

</body>
</html>
