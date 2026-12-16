<?php
/**
 * AJ Shopping Store - Cart Action Handler
 * Handles adding, updating, removing items in the shopping cart.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$returnUrl = $_POST['return_url'] ?? $_GET['return_url'] ?? 'cart.php';

// Safe return path check
if (strpos($returnUrl, 'http') === 0 || strpos($returnUrl, '//') === 0) {
    $returnUrl = 'cart.php';
}

if ($action === 'add') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    if ($productId > 0) {
        $stmt = $pdo->prepare("SELECT id, name, price, stock, icon, image, status FROM products WHERE id = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if ($product) {
            if ($product['stock'] < 1) {
                $_SESSION['flash_error'] = 'Sorry, this product is currently out of stock.';
            } else {
                if (isset($_SESSION['cart'][$productId])) {
                    $newQty = $_SESSION['cart'][$productId]['quantity'] + $quantity;
                    if ($newQty > $product['stock']) {
                        $newQty = $product['stock'];
                        $_SESSION['flash_error'] = 'Quantity adjusted to maximum available stock (' . $product['stock'] . ').';
                    } else {
                        $_SESSION['flash_success'] = 'Updated quantity for "' . htmlspecialchars($product['name']) . '" in your cart.';
                    }
                    $_SESSION['cart'][$productId]['quantity'] = $newQty;
                    // Ensure image is up to date
                    $_SESSION['cart'][$productId]['image'] = $product['image'] ?? null;
                } else {
                    $initialQty = min($quantity, $product['stock']);
                    $_SESSION['cart'][$productId] = [
                        'id' => $product['id'],
                        'name' => $product['name'],
                        'price' => (float)$product['price'],
                        'icon' => $product['icon'] ?: '📦',
                        'image' => $product['image'] ?? null,
                        'quantity' => $initialQty
                    ];
                    $_SESSION['flash_success'] = '"' . htmlspecialchars($product['name']) . '" added to your shopping cart!';
                }
            }
        } else {
            $_SESSION['flash_error'] = 'Selected product not found or unavailable.';
        }
    }
    header("Location: " . $returnUrl);
    exit;
}

if ($action === 'update') {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);

    if ($productId > 0 && isset($_SESSION['cart'][$productId])) {
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$productId]);
            $_SESSION['flash_success'] = 'Item removed from your cart.';
        } else {
            // Check stock
            $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $stock = (int)$stmt->fetchColumn();

            if ($quantity > $stock) {
                $_SESSION['cart'][$productId]['quantity'] = $stock;
                $_SESSION['flash_error'] = 'Adjusted to maximum available stock (' . $stock . ').';
            } else {
                $_SESSION['cart'][$productId]['quantity'] = $quantity;
                $_SESSION['flash_success'] = 'Cart updated successfully.';
            }
        }
    }
    header("Location: cart.php");
    exit;
}

if ($action === 'remove') {
    $productId = (int)($_POST['product_id'] ?? $_GET['product_id'] ?? 0);
    if ($productId > 0 && isset($_SESSION['cart'][$productId])) {
        unset($_SESSION['cart'][$productId]);
        $_SESSION['flash_success'] = 'Item removed from cart.';
    }
    header("Location: cart.php");
    exit;
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    $_SESSION['flash_success'] = 'Your cart has been emptied.';
    header("Location: cart.php");
    exit;
}

header("Location: cart.php");
exit;
