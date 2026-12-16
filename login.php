<?php
/**
 * AJ Shopping Store - Single Unified Login Page
 * Handles authentication for BOTH Admin and Customer accounts with automatic role redirection.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect immediately based on role
if (is_logged_in()) {
    if (is_admin()) {
        header('Location: admin/dashboard.php');
    } elseif (($_SESSION['user_role'] ?? '') === 'supplier') {
        header('Location: supplier/index.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$error_message = '';
$success_message = '';

// Check query param messages
if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success_message = 'Account registered successfully! Please log in with your credentials.';
} elseif (isset($_GET['logged_out']) && $_GET['logged_out'] === '1') {
    $success_message = 'You have been safely logged out.';
} elseif (isset($_GET['error'])) {
    if ($_GET['error'] === 'admin_required') {
        $error_message = 'Access restricted: Please log in with an Administrator account.';
    } elseif ($_GET['error'] === 'supplier_required') {
        $error_message = 'Access restricted: Please log in with a Supplier account.';
    } elseif ($_GET['error'] === 'auth_required') {
        $error_message = 'Please log in to continue.';
    } elseif ($_GET['error'] === 'access_denied') {
        $error_message = 'You do not have access to this area.';
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['username'] ?? $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $submitted_token = $_POST['csrf_token'] ?? '';

    // Verify CSRF
    if (!verify_csrf_token($submitted_token)) {
        $error_message = 'Invalid security session. Please refresh and try again.';
    } elseif (empty($login_input) || empty($password)) {
        $error_message = 'Please fill in both Username/Email and Password.';
    } else {
        try {
            // Fetch ALL matching users by email or name (case-insensitive)
            // Priority: admin > supplier > customer — so supplier login is never blocked by a same-name customer
            $stmt = $pdo->prepare("SELECT id, name, email, password, role, status FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(name) = LOWER(?) ORDER BY FIELD(role, 'admin', 'supplier', 'customer'), id ASC");
            $stmt->execute([$login_input, $login_input]);
            $matchingUsers = $stmt->fetchAll();

            $user = null;
            foreach ($matchingUsers as $candidate) {
                if (password_verify($password, $candidate['password'])) {
                    $user = $candidate;
                    break; // First password match wins (admin/supplier has priority due to ORDER BY)
                }
            }

            if ($user) {
                // Verify account is active
                if ($user['status'] !== 'active') {
                    $error_message = 'Your account has been deactivated. Please contact support.';
                } else {
                    // Prevent session fixation attack
                    session_regenerate_id(true);

                    // Set session variables
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role']; // 'admin', 'supplier', or 'customer'
                    $_SESSION['logged_in'] = true;

                    // Role-based redirection
                    if ($user['role'] === 'admin') {
                        header('Location: admin/dashboard.php');
                    } elseif ($user['role'] === 'supplier') {
                        header('Location: supplier/index.php');
                    } else {
                        header('Location: index.php');
                    }
                    exit;
                }
            } else {
                $error_message = 'Invalid credentials. If you are a customer, please register an account first.';
            }
        } catch (PDOException $e) {
            $error_message = 'Database error during login. Please ensure the database is running.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AJ Shopping Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body class="auth-page-bg">

<div class="auth-wrapper">
    <!-- Left Brand Panel -->
    <div class="auth-brand-panel">
        <div>
            <div class="auth-brand-icon">🛒</div>
            <h1 class="auth-brand-title">AJ Shopping<br>Store</h1>
            <p class="auth-brand-sub">Unified Login Portal — Customers, Admins & Suppliers access through a single secure gateway.</p>
            <div class="auth-brand-features">
                <div class="auth-feature"><span class="auth-feature-icon">🔐</span> Secure Authentication</div>
                <div class="auth-feature"><span class="auth-feature-icon">👥</span> Multi-Role Access</div>
                <div class="auth-feature"><span class="auth-feature-icon">🛡️</span> 100% Safe & Trusted</div>
            </div>
        </div>
    </div>

    <!-- Right Form Panel -->
    <div class="auth-form-panel">
        <div class="auth-form-box">
            <div class="auth-form-header">
                <h2>Welcome Back</h2>
                <p>Sign in with your credentials</p>
            </div>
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

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span><?php echo htmlspecialchars($success_message); ?></span>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" autocomplete="on">
            <!-- CSRF Protection -->
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

            <div class="form-group">
                <label for="username" class="form-label">Username, Supplier Name, or Email</label>
                <div class="form-input-wrapper">
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="form-input" 
                        placeholder="Enter your name, username, or email" 
                        required 
                        value="<?php echo htmlspecialchars($_POST['username'] ?? $_POST['email'] ?? ''); ?>"
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">
                    <span>Password</span>
                </label>
                <div class="form-input-wrapper">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-input" 
                        placeholder="Enter your password" 
                        required
                    >
                    <button type="button" class="toggle-password" id="togglePasswordBtn" aria-label="Toggle password visibility">
                        Show
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full" id="loginBtn" style="padding: 0.85rem; font-size: 0.95rem;">
                Sign In
            </button>
        </form>

        <div class="auth-footer-link">
            <p>New to AJ Store? <a href="register.php">Create an account</a></p>
        </div>
        </div>
    </div>
</div>

<script>
    // Password visibility toggle
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('password');

    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', () => {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleBtn.textContent = isPassword ? 'Hide' : 'Show';
        });
    }
</script>

</body>
</html>
