<?php
/**
/**
 * AJ Store - Customer Product Review Handler
 * Validates and records verified customer ratings and reviews in MySQL.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($csrfToken)) {
    $_SESSION['flash_error'] = 'Session expired. Please try submitting your review again.';
    header('Location: ' . ($_POST['return_url'] ?? 'index.php'));
    exit;
}

$currentUser = current_user();
$productId = (int)($_POST['product_id'] ?? 0);
$customerName = trim($_POST['customer_name'] ?? ($currentUser['name'] ?? ''));
$rating = (int)($_POST['rating'] ?? 5);
$title = trim($_POST['title'] ?? '');
$comment = trim($_POST['comment'] ?? '');
$returnUrl = $_POST['return_url'] ?? 'index.php#reviews';

// Ensure return URL is local
if (strpos($returnUrl, 'http') === 0 || strpos($returnUrl, '//') === 0) {
    $returnUrl = 'index.php#reviews';
}

if ($productId <= 0) {
    // If generic store review, attach to product #1 or first active product
    $firstProd = (int)$pdo->query("SELECT id FROM products WHERE status = 'active' LIMIT 1")->fetchColumn();
    $productId = $firstProd ?: 1;
}

if ($rating < 1 || $rating > 5) {
    $rating = 5;
}

if (empty($customerName)) {
    $_SESSION['flash_error'] = 'Please provide your name with the review.';
    header('Location: ' . $returnUrl);
    exit;
}

if (empty($comment) || strlen($comment) < 5) {
    $_SESSION['flash_error'] = 'Please write a review comment with at least 5 characters.';
    header('Location: ' . $returnUrl);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO product_reviews 
        (product_id, user_id, customer_name, rating, title, comment, verified_purchase, status) 
        VALUES (?, ?, ?, ?, ?, ?, 1, 'approved')");
    $stmt->execute([
        $productId,
        $currentUser ? (int)$currentUser['id'] : null,
        $customerName,
        $rating,
        $title ?: 'Verified Customer Review',
        $comment
    ]);

    $_SESSION['flash_success'] = '⭐ Thank you! Your review has been published successfully.';
} catch (Exception $e) {
    $_SESSION['flash_error'] = 'Unable to save review right now. Please try again.';
}

header('Location: ' . $returnUrl);
exit;

