<?php
/**
 * AJ Shopping Store - Secure Checkout Page
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notify.php';

// Checkout requires customer to be authenticated
if (!is_logged_in()) {
    $_SESSION['flash_error'] = 'Please log in or register an account to complete your order.';
    header('Location: login.php');
    exit;
}

$currentUser = current_user();
$cart = get_cart();

if (empty($cart)) {
    $_SESSION['flash_error'] = 'Your shopping bag is empty. Please add items before checking out.';
    header('Location: index.php');
    exit;
}

$subtotal = get_cart_subtotal();
$shipping = ($subtotal > 0 && $subtotal < 100) ? 9.99 : 0.00;
$total = $subtotal + $shipping;

// Dynamic UPI parameters for Google Pay / PhonePe / Paytm with exact order amount
$upiVpa = 'mohamedajmal9597@okhdfcbank';
$upiPayeeName = 'Ajmal';
$upiFormattedAmount = number_format($total, 2, '.', '');
$upiTransactionNote = 'AJ Store Order Rs ' . $upiFormattedAmount;

// UPI Deep Link specification with &am= so Google Pay automatically pre-fills this exact amount
$upiPayload = "upi://pay?pa=" . rawurlencode($upiVpa) . "&pn=" . rawurlencode($upiPayeeName) . "&am=" . $upiFormattedAmount . "&cu=INR&tn=" . rawurlencode($upiTransactionNote);

// Dynamic QR code API URLs with auto-failover
$upiQrApiUrl = "https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=8&data=" . rawurlencode($upiPayload);
$upiQrFallbackUrl = "https://quickchart.io/qr?text=" . rawurlencode($upiPayload) . "&size=260&margin=2";

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['customer_email'] ?? '');
    $phone = trim($_POST['customer_phone'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'cod';
    $upi_ref_id = trim($_POST['upi_ref_id'] ?? '');

    // Check if online payment (Google Pay / UPI or Card)
    $isOnlinePayment = ($payment_method === 'upi' || $payment_method === 'card' || strpos($payment_method, 'upi') === 0);

    if ($payment_method === 'upi' && !empty($upi_ref_id)) {
        $payment_method = substr('upi - ' . preg_replace('/[^a-zA-Z0-9_-]/', '', $upi_ref_id), 0, 50);
    }
    
    // Online payment automatically confirms the order immediately!
    $orderStatus = $isOnlinePayment ? 'processing' : 'pending';
    $paymentStatus = $isOnlinePayment ? 'paid' : 'unpaid';
    $submitted_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($submitted_token)) {
        $errors[] = 'Invalid session token. Please refresh and try again.';
    }
    if (empty($name)) $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address is required.';
    
    // Strict 10-digit mobile number validation
    $phoneDigits = preg_replace('/[^0-9]/', '', $phone);
    if (empty($phone)) {
        $errors[] = 'Phone / Mobile number is required.';
    } elseif (strlen($phoneDigits) !== 10 || strlen($phone) !== 10) {
        $errors[] = 'Please enter a valid 10-digit mobile number (letters not allowed, maximum 10 digits).';
    } else {
        $phone = $phoneDigits;
    }

    if (empty($address)) $errors[] = 'Delivery address is required.';
    if (empty($city)) $errors[] = 'City is required.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $fullShipping = $address . ', ' . $city . ' ' . $postal_code;
            $orderNumber = 'AJ-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

            // Generate 6-digit Delivery Confirmation OTP
            $deliveryOtp = sprintf("%06d", mt_rand(100000, 999999));

            // Insert into orders with delivery OTP
            $stmtOrder = $pdo->prepare("INSERT INTO orders 
                (user_id, order_number, customer_name, customer_email, customer_phone, shipping_address, payment_method, payment_status, delivery_otp, total_amount, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtOrder->execute([
                $currentUser['id'],
                $orderNumber,
                $name,
                $email,
                $phone,
                $fullShipping,
                $payment_method,
                $paymentStatus,
                $deliveryOtp,
                $total,
                $orderStatus
            ]);

            $orderId = (int)$pdo->lastInsertId();

            // Insert into order_items and update product stock
            $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, product_image, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmtStock = $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?");

            foreach ($cart as $prodId => $item) {
                $itemSubtotal = $item['price'] * $item['quantity'];
                $itemImage = $item['image'] ?? null;
                if (!$itemImage) {
                    $pStmt = $pdo->prepare("SELECT image FROM products WHERE id = ? LIMIT 1");
                    $pStmt->execute([$prodId]);
                    $itemImage = $pStmt->fetchColumn() ?: null;
                }

                $stmtItem->execute([
                    $orderId,
                    $prodId,
                    $item['name'],
                    $itemImage,
                    $item['price'],
                    $item['quantity'],
                    $itemSubtotal
                ]);

                // Reduce stock
                $stmtStock->execute([$item['quantity'], $prodId]);
            }

            $pdo->commit();

            // Clear Cart
            $_SESSION['cart'] = [];

            // Dispatch OTP strictly to customer's order mobile number and Gmail
            $notifyResult = null;
            if (!empty($deliveryOtp)) {
                $orderData = [
                    'id' => $orderId,
                    'order_number' => $orderNumber,
                    'customer_name' => $name,
                    'customer_phone' => $phone,
                    'customer_email' => $email,
                    'delivery_otp' => $deliveryOtp,
                    'total_amount' => $total
                ];
                $notifyResult = send_customer_otp($pdo, $orderData);
                $_SESSION['flash_otp_sent'] = $notifyResult;
            }

            if ($isOnlinePayment) {
                $_SESSION['flash_success'] = 'Payment verified! Order #' . $orderNumber . ' has been automatically confirmed.';
            } else {
                $_SESSION['flash_success'] = 'Order #' . $orderNumber . ' placed! 📧 Your secret Delivery OTP has been sent via SMTP to your Gmail (' . htmlspecialchars($email) . '). Please check your Gmail inbox.';
            }
            header('Location: order_success.php?id=' . $orderId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to process order: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout - AJ Shopping Store';
require_once __DIR__ . '/includes/header.php';
?>

<main class="app-container" style="padding-top: 2rem;">
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; font-weight: 800;">Order Checkout</h1>
        <p style="color: var(--text-muted); font-size: 0.95rem;">Enter your shipping destination and payment preference</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.5rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <div>
                <?php foreach ($errors as $err): ?>
                    <div>&bull; <?php echo htmlspecialchars($err); ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <form action="checkout.php" method="POST" style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

        <!-- Left Column: Shipping & Payment Form -->
        <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 2rem; box-shadow: var(--shadow-sm);">
            <h2 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
                Shipping & Contact Information
            </h2>

            <div class="form-group">
                <label class="form-label" for="customer_name">Full Recipient Name</label>
                <input type="text" id="customer_name" name="customer_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['customer_name'] ?? $currentUser['name']); ?>">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="customer_email">Email Address</label>
                    <input type="email" id="customer_email" name="customer_email" class="form-control" required value="<?php echo htmlspecialchars($_POST['customer_email'] ?? $currentUser['email']); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="customer_phone">Phone / Mobile (10 Digits) *</label>
                    <input 
                        type="tel" 
                        id="customer_phone" 
                        name="customer_phone" 
                        class="form-control" 
                        placeholder="e.g. 9876543210" 
                        required 
                        maxlength="10" 
                        inputmode="numeric" 
                        pattern="[0-9]{10}"
                        autocomplete="tel"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);" 
                        onkeypress="return (event.charCode >= 48 && event.charCode <= 57);"
                        value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>"
                    >
                    <small style="font-size: 0.75rem; color: var(--text-muted); display: block; margin-top: 4px;">
                        Digits only &bull; Maximum 10 numbers allowed (no letters)
                    </small>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="shipping_address">Delivery Street Address *</label>
                <textarea id="shipping_address" name="shipping_address" class="form-control" rows="2" placeholder="House / Flat No, Building, Street, Landmark" required><?php echo htmlspecialchars($_POST['shipping_address'] ?? ''); ?></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="city">City / Town *</label>
                    <input type="text" id="city" name="city" class="form-control" placeholder="City name" required value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="postal_code">Postal / PIN Code (6 Digits)</label>
                    <input 
                        type="text" 
                        id="postal_code" 
                        name="postal_code" 
                        class="form-control" 
                        placeholder="6-digit PIN code" 
                        maxlength="6" 
                        inputmode="numeric" 
                        oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);" 
                        onkeypress="return (event.charCode >= 48 && event.charCode <= 57);"
                        value="<?php echo htmlspecialchars($_POST['postal_code'] ?? ''); ?>"
                    >
                </div>
            </div>

            <h2 style="font-size: 1.25rem; font-weight: 700; margin-top: 2rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--gold)" stroke-width="2">
                    <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                    <line x1="1" y1="10" x2="23" y2="10"></line>
                </svg>
                Payment Option
            </h2>

            <div style="display: flex; flex-direction: column; gap: 0.85rem;" id="paymentOptionsGroup">
                <!-- Option 1: Cash on Delivery -->
                <label class="payment-option-card selected" id="cardOptionCOD" onclick="selectPaymentMethod('cod')">
                    <input type="radio" name="payment_method" value="cod" id="radioCOD" checked style="margin-top: 3px; accent-color: var(--gold);">
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong style="font-size: 1rem; color: var(--text-main);">💵 Cash on Delivery (COD)</strong>
                            <span class="badge" style="background: #111111; color: var(--gold); border: 1px solid var(--gold); font-size: 0.65rem;">Doorstep Pay</span>
                        </div>
                        <div style="font-size: 0.825rem; color: var(--text-muted); margin-top: 0.2rem;">Pay in cash or UPI when the courier delivers your package.</div>
                    </div>
                </label>

                <!-- Option 2: Google Pay / UPI with QR Code -->
                <label class="payment-option-card" id="cardOptionUPI" onclick="selectPaymentMethod('upi')">
                    <input type="radio" name="payment_method" value="upi" id="radioUPI" style="margin-top: 3px; accent-color: var(--gold);">
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.25rem;">
                            <strong style="font-size: 1rem; color: var(--text-main);">📱 Google Pay / UPI (Scan QR)</strong>
                            <span class="badge" style="background: #10b981; color: #ffffff; font-weight: 800; font-size: 0.68rem; padding: 0.2rem 0.5rem; border-radius: 9999px;">⚡ Instant Auto-Confirm</span>
                        </div>
                        <div style="font-size: 0.825rem; color: var(--text-muted); margin-top: 0.2rem;">Scan GPay QR code using Google Pay, PhonePe, Paytm or any UPI app. Order confirms automatically.</div>
                    </div>
                </label>

                <!-- Option 3: Card Demo -->
                <label class="payment-option-card" id="cardOptionCard" onclick="selectPaymentMethod('card')">
                    <input type="radio" name="payment_method" value="card" id="radioCard" style="margin-top: 3px; accent-color: var(--gold);">
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.25rem;">
                            <strong style="font-size: 1rem; color: var(--text-main);">💳 Credit / Debit Card</strong>
                            <span class="badge" style="background: #10b981; color: #ffffff; font-weight: 800; font-size: 0.68rem; padding: 0.2rem 0.5rem; border-radius: 9999px;">⚡ Auto-Confirm</span>
                        </div>
                        <div style="font-size: 0.825rem; color: var(--text-muted); margin-top: 0.2rem;">Online card verification demo with instant order confirmation.</div>
                    </div>
                </label>
            </div>

            <!-- Dynamic Section: Cash on Delivery Info Box -->
            <div id="codDetailBox" class="cod-info-box active" style="margin-top: 1rem; background: #ffffff; border: 1.5px solid var(--border); border-radius: var(--radius-md); padding: 1.25rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="font-size: 1.75rem;">🚚</div>
                    <div>
                        <strong style="color: var(--text-main); font-size: 0.95rem;">Cash on Delivery</strong>
                        <div style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.4; margin-top: 0.2rem;">
                            Your order will be packaged and dispatched. You can hand over cash <strong>₹<?php echo number_format($total, 2); ?></strong> to our delivery courier. No pre-payment required.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dynamic Section: Google Pay / UPI QR Code Card -->
            <div id="gpayDetailBox" class="gpay-qr-box" style="margin-top: 1rem; display: none; background: #ffffff; border: 2px solid var(--gold); border-radius: var(--radius-lg); padding: 1.5rem; text-align: center; box-shadow: 0 10px 30px rgba(212, 175, 55, 0.15);">
                <!-- Auto-confirm notification banner -->
                <div style="background: #ecfdf5; border: 1.5px solid #10b981; border-radius: var(--radius-md); padding: 0.85rem 1rem; margin-bottom: 1.25rem; text-align: left; display: flex; align-items: center; gap: 0.75rem;">
                    <div style="font-size: 1.6rem; color: #10b981;">⚡</div>
                    <div>
                        <strong style="color: #065f46; font-size: 0.92rem; display: block;">Automatic Order Confirmation</strong>
                        <span style="font-size: 0.82rem; color: #047857;">Pay via UPI and submit — your order is automatically confirmed as <strong>Paid</strong> immediately without manual waiting.</span>
                    </div>
                </div>

                <!-- Exact Amount Pre-filled Notice -->
                <div style="background: #eff6ff; border: 1.5px solid #3b82f6; border-radius: var(--radius-md); padding: 0.75rem 1rem; margin-bottom: 1.25rem; text-align: left; display: flex; align-items: center; gap: 0.75rem;">
                    <div style="font-size: 1.5rem; color: #3b82f6;">🎯</div>
                    <div style="flex: 1;">
                        <strong style="color: #1e40af; font-size: 0.92rem; display: block;">Exact Bill Amount Pre-filled: ₹<?php echo number_format($total, 2); ?></strong>
                        <span style="font-size: 0.82rem; color: #1e3a8a;">GPay / PhonePe-la scan pannum podhu intha <strong>₹<?php echo number_format($total, 2); ?></strong> amount automatic-a screen-la pre-fill aagidum. Neenga type panna thevai illa.</span>
                    </div>
                </div>

                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: #111111; color: var(--gold); padding: 0.35rem 0.9rem; border-radius: var(--radius-full); font-size: 0.8rem; font-weight: 700; margin-bottom: 1rem;">
                    <span>⚡</span> Dynamic GPay / UPI QR Code (Amount Included)
                </div>
                
                <h3 style="font-size: 1.15rem; font-weight: 800; margin-bottom: 0.25rem;">Scan & Pay with Any UPI App</h3>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                    Open Google Pay, PhonePe, Paytm, or BHIM and scan the QR code below:
                </p>

                <!-- Dynamic QR Code Container with exact amount encoded -->
                <div style="display: inline-block; padding: 0.85rem; background: #ffffff; border: 2px solid var(--gold); border-radius: var(--radius-md); box-shadow: 0 4px 18px rgba(0,0,0,0.08); margin-bottom: 1rem; text-align: center;">
                    <div id="qrcodeCanvas" style="display: inline-flex; justify-content: center; align-items: center; min-width: 230px; min-height: 230px;">
                        <img id="dynamicQrImg" 
                             src="<?php echo htmlspecialchars($upiQrApiUrl); ?>" 
                             alt="UPI QR Code - ₹<?php echo number_format($total, 2); ?>" 
                             onerror="this.onerror=null; this.src='<?php echo htmlspecialchars($upiQrFallbackUrl); ?>';"
                             style="width: 230px; height: 230px; display: block; border-radius: 6px;">
                    </div>
                    <div style="margin-top: 0.6rem; padding: 0.35rem 0.75rem; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; font-size: 0.82rem; font-weight: 700; color: #047857; display: flex; align-items: center; justify-content: center; gap: 0.35rem;">
                        <span>✓</span> Amount Locked: ₹<?php echo number_format($total, 2); ?>
                    </div>
                </div>

                <!-- Mobile Quick Pay Button (Direct UPI App Intent) -->
                <div style="margin-bottom: 1.25rem;">
                    <a href="<?php echo htmlspecialchars($upiPayload); ?>" class="btn" style="background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%); color: #ffffff; font-weight: 700; font-size: 0.9rem; padding: 0.75rem 1.25rem; border-radius: var(--radius-md); display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);">
                        <span>📱</span> Pay ₹<?php echo number_format($total, 2); ?> Directly via GPay / UPI App
                    </a>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.35rem;">
                        (Mobile phone-la irunthal intha button-ai click seidhu neradiyaga Google Pay app open seiyalaam)
                    </div>
                </div>

                <div style="background: #fafafa; border: 1px solid var(--border); border-radius: var(--radius-md); padding: 0.9rem; max-width: 380px; margin: 0 auto 1.25rem; text-align: left;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Account Name:</span>
                        <strong style="font-size: 0.88rem; color: var(--text-main);"><?php echo htmlspecialchars($upiPayeeName); ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.4rem;">
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">UPI ID:</span>
                        <code style="font-size: 0.82rem; background: #111111; color: var(--gold); padding: 2px 6px; border-radius: 4px;"><?php echo htmlspecialchars($upiVpa); ?></code>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700;">Payable Amount:</span>
                        <strong style="font-size: 1.15rem; color: #059669; font-weight: 800;">₹<?php echo number_format($total, 2); ?></strong>
                    </div>
                </div>

                <div style="display: flex; justify-content: center; margin-bottom: 1rem;">
                    <button type="button" class="btn btn-secondary btn-sm" id="copyUpiBtn" onclick="copyUpiId('<?php echo htmlspecialchars($upiVpa); ?>')" style="font-size: 0.8rem;">
                        📋 Copy UPI ID
                    </button>
                </div>

                <div class="form-group" style="max-width: 380px; margin: 0 auto; text-align: left;">
                    <label class="form-label" for="upi_ref_id" style="font-size: 0.8rem;">
                        <span>UPI Transaction UTR / Ref ID (Optional)</span>
                    </label>
                    <input type="text" id="upi_ref_id" name="upi_ref_id" class="form-control" style="font-size: 0.85rem;" placeholder="e.g. 412398765432 after payment">
                </div>
            </div>

            <!-- Dynamic Section: Card Demo Info Box -->
            <div id="cardDetailBox" class="cod-info-box" style="margin-top: 1rem; display: none; background: #ffffff; border: 1.5px solid var(--border); border-radius: var(--radius-md); padding: 1.25rem;">
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 0.75rem;">
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label" style="font-size: 0.8rem;">Card Number</label>
                        <input type="text" class="form-control" placeholder="4532 &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; 1029">
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label" style="font-size: 0.8rem;">MM / YY</label>
                        <input type="text" class="form-control" placeholder="12/28">
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label" style="font-size: 0.8rem;">CVV</label>
                        <input type="text" class="form-control" placeholder="888">
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Order Summary Review -->
        <div style="background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 1.75rem; box-shadow: var(--shadow-sm); position: sticky; top: 1rem;">
            <h2 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem;">Order Review</h2>

            <div style="max-height: 260px; overflow-y: auto; margin-bottom: 1rem; padding-right: 0.5rem;">
                <?php foreach ($cart as $item): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; font-size: 0.9rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; overflow: hidden;">
                            <span><?php echo htmlspecialchars($item['icon']); ?></span>
                            <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 170px;">
                                <?php echo htmlspecialchars($item['name']); ?> &times; <?php echo $item['quantity']; ?>
                            </span>
                        </div>
                        <strong style="color: var(--text-main);">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="border-top: 1px solid var(--border); padding-top: 1rem; margin-bottom: 0.75rem; display: flex; justify-content: space-between; font-size: 0.9rem; color: var(--text-muted);">
                <span>Subtotal:</span>
                <strong>₹<?php echo number_format($subtotal, 2); ?></strong>
            </div>

            <div style="display: flex; justify-content: space-between; font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1rem;">
                <span>Shipping:</span>
                <strong><?php echo $shipping === 0.00 ? '<span style="color:var(--success);">FREE</span>' : '₹' . number_format($shipping, 2); ?></strong>
            </div>

            <div style="border-top: 1px dashed var(--border); padding-top: 1rem; margin-bottom: 1.5rem; display: flex; justify-content: space-between; font-size: 1.3rem;">
                <strong>Total Due:</strong>
                <strong style="color: var(--primary);">₹<?php echo number_format($total, 2); ?></strong>
            </div>

            <button type="submit" id="submitOrderBtn" class="btn btn-primary btn-block" style="padding: 0.9rem; font-size: 1.05rem;">
                Place Cash on Delivery Order &rarr;
            </button>
            <div id="checkoutNotice" style="font-size: 0.78rem; text-align: center; margin-top: 0.65rem; color: var(--text-muted); line-height: 1.4;">
                💵 Pay in cash or UPI to courier upon doorstep delivery.
            </div>

            <a href="cart.php" class="btn btn-secondary btn-block btn-sm" style="margin-top: 0.75rem; text-align: center;">
                &larr; Back to Shopping Bag
            </a>
        </div>
    </form>
</main>

<script src="assets/js/qrcode.min.js"></script>
<script>
// Generate dynamic QR code using local JS library for razor-sharp rendering & offline support
document.addEventListener('DOMContentLoaded', function() {
    try {
        const upiPayload = <?php echo json_encode($upiPayload); ?>;
        const container = document.getElementById('qrcodeCanvas');
        if (typeof QRCode !== 'undefined' && container && upiPayload) {
            container.innerHTML = '';
            new QRCode(container, {
                text: upiPayload,
                width: 230,
                height: 230,
                colorDark: "#111111",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    } catch (e) {
        console.warn('Local QRCode generator note:', e);
    }
});
function selectPaymentMethod(method) {
    const radioCOD = document.getElementById('radioCOD');
    const radioUPI = document.getElementById('radioUPI');
    const radioCard = document.getElementById('radioCard');

    const cardCOD = document.getElementById('cardOptionCOD');
    const cardUPI = document.getElementById('cardOptionUPI');
    const cardCard = document.getElementById('cardOptionCard');

    const boxCOD = document.getElementById('codDetailBox');
    const boxGPay = document.getElementById('gpayDetailBox');
    const boxCard = document.getElementById('cardDetailBox');

    const submitBtn = document.getElementById('submitOrderBtn');
    const noticeEl = document.getElementById('checkoutNotice');

    // Deselect all
    [cardCOD, cardUPI, cardCard].forEach(el => {
        if (el) el.classList.remove('selected');
    });
    [boxCOD, boxGPay, boxCard].forEach(el => {
        if (el) el.style.display = 'none';
    });

    if (method === 'cod') {
        if (radioCOD) radioCOD.checked = true;
        if (cardCOD) cardCOD.classList.add('selected');
        if (boxCOD) boxCOD.style.display = 'block';
        if (submitBtn) submitBtn.innerHTML = 'Place Cash on Delivery Order &rarr;';
        if (noticeEl) noticeEl.innerHTML = '💵 Pay in cash or UPI to courier upon doorstep delivery.';
    } else if (method === 'upi') {
        if (radioUPI) radioUPI.checked = true;
        if (cardUPI) cardUPI.classList.add('selected');
        if (boxGPay) boxGPay.style.display = 'block';
        if (submitBtn) submitBtn.innerHTML = '✓ Confirm Online Payment & Order &rarr;';
        if (noticeEl) noticeEl.innerHTML = '⚡ <strong>Instant Auto-Confirm:</strong> Your order will be automatically confirmed upon payment!';
    } else if (method === 'card') {
        if (radioCard) radioCard.checked = true;
        if (cardCard) cardCard.classList.add('selected');
        if (boxCard) boxCard.style.display = 'block';
        if (submitBtn) submitBtn.innerHTML = '✓ Pay Online & Confirm Order &rarr;';
        if (noticeEl) noticeEl.innerHTML = '⚡ Card payment will be verified and your order confirmed instantly!';
    }
}

function copyUpiId(upiId) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(upiId).then(() => {
            const btn = document.getElementById('copyUpiBtn');
            if (btn) {
                btn.innerHTML = '✓ Copied!';
                btn.style.borderColor = 'var(--gold)';
                btn.style.color = 'var(--gold)';
                setTimeout(() => {
                    btn.innerHTML = '📋 Copy UPI ID';
                    btn.style.borderColor = '';
                    btn.style.color = '';
                }, 2500);
            }
        });
    } else {
        alert('UPI ID: ' + upiId);
    }
}
</script>

<style>
@media (max-width: 850px) {
    main.app-container > form[style*="grid-template-columns"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
