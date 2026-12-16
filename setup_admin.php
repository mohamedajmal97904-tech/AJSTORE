<?php
/**
 * AJ Shopping Store - Secure First Admin Account Setup Tool
 * Allows initializing the primary Administrator account securely.
 * Auto-locks once an admin is present unless authorized with SETUP_SECRET_KEY.
 * Can also be executed directly via PHP CLI.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Define a secret key for overriding / resetting admin if needed
define('SETUP_SECRET_KEY', 'AJ_STORE_SECURE_INIT_2026');

// Check CLI invocation
$is_cli = (php_sapi_name() === 'cli');

// Count existing admins
$admin_count = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    $admin_count = (int)$stmt->fetchColumn();
} catch (PDOException $e) {
    die("Database check failed: " . $e->getMessage());
}

$message = '';
$message_type = '';

// Handle CLI execution
if ($is_cli) {
    echo "=== AJ Shopping Store - CLI Admin Provisioning ===\n";
    $name = "AJ Store Administrator";
    $email = "admin@ajstore.com";
    $pass = "Password@123";

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);
    $existing = $check->fetch();

    if ($existing) {
        $update = $pdo->prepare("UPDATE users SET password = ?, role = 'admin', status = 'active' WHERE email = ?");
        $update->execute([$hash, $email]);
        echo "[SUCCESS] Updated existing user {$email} to Admin with password: {$pass}\n";
    } else {
        $insert = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'admin', 'active')");
        $insert->execute([$name, $email, $hash]);
        echo "[SUCCESS] Created new Admin: {$email} with password: {$pass}\n";
    }
    exit(0);
}

// Handle Web POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $secret_key = trim($_POST['secret_key'] ?? '');

    // If an admin already exists, verify the secret security key
    if ($admin_count > 0 && $secret_key !== SETUP_SECRET_KEY) {
        $message = "Security Error: An admin account is already initialized. A valid Setup Secret Key is required to proceed.";
        $message_type = "danger";
    } else {
        if ($action === 'quick_admin') {
            // Quick default admin creation
            $admin_name = 'AJ Store Administrator';
            $admin_email = 'admin@ajstore.com';
            $admin_pass = 'Password@123';
        } else {
            // Custom admin form
            $admin_name = trim($_POST['name'] ?? '');
            $admin_email = trim($_POST['email'] ?? '');
            $admin_pass = $_POST['password'] ?? '';
        }

        if (empty($admin_name) || empty($admin_email) || empty($admin_pass)) {
            $message = "All fields are required to create the administrator account.";
            $message_type = "danger";
        } elseif (!filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
            $message = "Please provide a valid admin email address.";
        } elseif (strlen($admin_pass) < 6) {
            $message = "Password must be at least 6 characters.";
        } else {
            try {
                $hash = password_hash($admin_pass, PASSWORD_DEFAULT);
                $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $check->execute([$admin_email]);
                $existing = $check->fetch();

                if ($existing) {
                    $update = $pdo->prepare("UPDATE users SET name = ?, password = ?, role = 'admin', status = 'active' WHERE id = ?");
                    $update->execute([$admin_name, $hash, $existing['id']]);
                    $message = "Admin account successfully updated! You can now log in.";
                } else {
                    $insert = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'admin', 'active')");
                    $insert->execute([$admin_name, $admin_email, $hash]);
                    $message = "Primary Admin account created successfully! You can now log in.";
                }
                $message_type = "success";
                
                // Recount admins
                $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
                $admin_count = (int)$stmt->fetchColumn();
            } catch (PDOException $e) {
                $message = "Database error: " . $e->getMessage();
                $message_type = "danger";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup Wizard - AJ Shopping Store</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-wrapper" style="max-width: 520px;">
    <div class="brand-header">
        <div class="brand-badge" style="color: var(--admin-purple); border-color: #ddd6fe;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            System Initialization
        </div>
        <h1 class="brand-title">Admin Account Provisioning</h1>
        <p class="brand-subtitle">Secure first-time administrator account creation</p>
    </div>

    <div class="auth-card">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <span><?php echo htmlspecialchars($message); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($admin_count > 0): ?>
            <div class="alert alert-info" style="align-items: flex-start;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0; margin-top: 2px;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <div>
                    <strong>Admin System Active</strong><br>
                    There are already <strong><?php echo $admin_count; ?></strong> authorized administrator account(s) in the database.
                    Public creation is locked. To create an additional admin or update, enter the setup secret key below.
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                <span>No Administrator account exists yet. Initialize your primary Admin below.</span>
            </div>
        <?php endif; ?>

        <form action="setup_admin.php" method="POST">
            <input type="hidden" name="action" value="custom_admin">

            <?php if ($admin_count > 0): ?>
                <div class="form-group">
                    <label for="secret_key" class="form-label">
                        <span>Setup Secret Key</span>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">(Default: <code>AJ_STORE_SECURE_INIT_2026</code>)</span>
                    </label>
                    <input 
                        type="password" 
                        id="secret_key" 
                        name="secret_key" 
                        class="form-input" 
                        placeholder="Enter setup secret key"
                        required
                    >
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="name" class="form-label">Administrator Name</label>
                <input 
                    type="text" 
                    id="name" 
                    name="name" 
                    class="form-input" 
                    value="AJ Store Administrator" 
                    required
                >
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Administrator Email</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-input" 
                    value="admin@ajstore.com" 
                    required
                >
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Admin Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-input" 
                    value="Password@123" 
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, var(--admin-purple) 0%, #6d28d9 100%);">
                <?php echo ($admin_count > 0) ? 'Update / Provision Admin Account' : 'Initialize First Admin Account'; ?>
            </button>
        </form>

        <div style="margin-top: 1.5rem; text-align: center; border-top: 1px solid var(--border); padding-top: 1.25rem;">
            <a href="login.php" class="btn btn-secondary" style="width: 100%;">
                &larr; Go to Login Portal
            </a>
        </div>
    </div>
</div>

</body>
</html>
