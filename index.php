<?php
session_start();
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['logged_in'] = true;
        $_SESSION['username'] = $username;
        header("Location: dashboard.php");
        exit();
    } else {
        $error = 'Invalid username or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — WarrantyVault</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    <div class="login-split">

        <!-- Left Panel -->
        <div class="login-panel-left">
            <div class="lp-brand">
                <div class="lp-logo">⚙</div>
                <span class="lp-brand-name">WarrantyVault</span>
            </div>
            <div class="lp-hero">
                <h2>Never miss a <span>warranty</span> again.</h2>
                <p>Track all your product warranties in one place. Get alerted before they expire and store your bills securely.</p>
            </div>
            <div class="lp-stats">
                <div class="lp-stat">
                    <span class="lp-stat-num">100%</span>
                    <span class="lp-stat-label">Secure</span>
                </div>
                <div class="lp-stat">
                    <span class="lp-stat-num">∞</span>
                    <span class="lp-stat-label">Products</span>
                </div>
                <div class="lp-stat">
                    <span class="lp-stat-num">v2.0</span>
                    <span class="lp-stat-label">Latest</span>
                </div>
            </div>
        </div>

        <!-- Right Panel -->
        <div class="login-panel-right">
            <div>
                <h3>Welcome back, <span>Admin</span> 👋</h3>
                <p style="font-size:0.83rem;color:var(--text3);margin-top:6px;">Sign in to manage your warranty records</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <span>⚠</span>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" style="display:flex;flex-direction:column;gap:16px;">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username"
                           placeholder="Enter your username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           required autofocus autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           placeholder="Enter your password"
                           required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary btn-full" style="margin-top:4px;padding:12px;">
                    Sign In →
                </button>
            </form>

            <div class="login-hint-box">
                <span>🔑</span>
                Default: admin / admin123
            </div>
        </div>

    </div>
</body>
</html>