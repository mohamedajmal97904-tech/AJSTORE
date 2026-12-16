<?php
/**
 * AJ Shopping Store - Customer Registration
 * Strictly registers users with the 'customer' role.
 * Security Note: No role selector is provided to prevent privilege escalation.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    if (is_admin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $submitted_token = $_POST['csrf_token'] ?? '';

    // Verify CSRF
    if (!verify_csrf_token($submitted_token)) {
        $error_message = 'Security validation failed. Please refresh and try again.';
    } elseif (empty($name) || empty($email) || empty($password)) {
        $error_message = 'Please fill out all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please provide a valid email address.';
    } elseif (strlen($password) < 6) {
        $error_message = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Passwords do not match.';
    } else {
        try {
            // Check if email already exists
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $checkStmt->execute([$email]);

            if ($checkStmt->fetch()) {
                $error_message = 'An account with this email already exists. Please log in.';
            } else {
                // Prevent customer from registering with a name that belongs to a supplier or admin
                $nameCheck = $pdo->prepare("SELECT id, role FROM users WHERE LOWER(name) = LOWER(?) AND role IN ('supplier', 'admin') LIMIT 1");
                $nameCheck->execute([$name]);
                $existingSupplier = $nameCheck->fetch();

                if ($existingSupplier) {
                    $error_message = 'This username is already taken by a ' . $existingSupplier['role'] . ' account. Please choose a different name.';
                } else {
                    // Securely hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // STRICT SECURITY ENFORCEMENT:
                    // Hardcode 'customer' role; ignore any client-side attempts to inject role
                    $role = 'customer';
                    $status = 'active';

                    $insertStmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
                    $insertStmt->execute([$name, $email, $hashed_password, $role, $status]);

                    header('Location: login.php?registered=1');
                    exit;
                }
            }
        } catch (PDOException $e) {
            $error_message = 'Database registration error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration - AJ Shopping Store</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-wrapper">
    <div style="margin-bottom: 1.25rem;">
        <a href="index.php" onclick="if(window.history.length > 1 && document.referrer && document.referrer.includes(window.location.host)){ window.history.back(); return false; }" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem; border-radius: var(--radius-full); font-weight: 600; padding: 0.45rem 1rem;">
            ← Back to Store
        </a>
    </div>

    <div class="brand-header">
        <div class="brand-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--gold)" stroke-width="2">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7.5" r="4"></circle>
                <polyline points="17 11 19 13 23 9"></polyline>
            </svg>
            AJ <span style="color: var(--gold);">Store</span> &bull; Membership
        </div>
        <h1 class="brand-title">Create Account</h1>
        <p class="brand-subtitle">Join AJ Shopping Store for premium deals & fast delivery</p>
    </div>

    <div class="auth-card">
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?php echo htmlspecialchars($error_message); ?></span>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

            <div class="form-group">
                <label for="name" class="form-label">Full Name</label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    class="form-input" 
                    placeholder="e.g. Sarah Connor" 
                    required 
                    value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                >
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Email Address</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-input" 
                    placeholder="you@example.com" 
                    required 
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                >
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-input" 
                    placeholder="At least 6 characters" 
                    required
                >
            </div>

            <div class="form-group">
                <label for="confirm_password" class="form-label">Confirm Password</label>
                <input 
                    type="password" 
                    id="confirm_password" 
                    name="confirm_password" 
                    class="form-input" 
                    placeholder="Re-enter your password" 
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Create Customer Account
            </button>
        </form>

        <div class="auth-footer">
            <p>Already have an account? <a href="login.php">Sign in here</a></p>
        </div>
    </div>
</div>

</body>
</html>
