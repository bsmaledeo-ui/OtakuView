<?php
session_start();
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);

// Already logged in
if (!empty($_SESSION['email'])) {
    $role = strtolower($_SESSION['role'] ?? 'user');
    header('Location: ' . ($role === 'admin' ? 'admin_page.php' : 'index.php'));
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — OtakuView</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="login.css">
   
</head>
<body>

<div class="auth-bg">
    <div class="auth-grid"></div>
    <div class="auth-bg-blob"></div>
</div>

<div class="auth-wrapper">
    <!-- Left branding panel -->
    <div class="auth-brand">
        <div class="brand-logo">OTAKUVIEW</div>
        <h2 class="brand-headline">
            Your anime<br>journey<br><span>starts here.</span>
        </h2>
        <p class="brand-sub">
            Deep-dive reviews, honest ratings, and genre-spanning insights — all in one place for true anime enthusiasts.
        </p>
        
    </div>

    <!-- Right form panel -->
    <div class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-header">
                <div class="eyebrow">Welcome back</div>
                <h1>Sign in to OtakuView</h1>
                <p>Enter your credentials to continue.</p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="auth-error">
                <?php foreach ($errors as $err): ?>
                    <div class="auth-error-item">
                        <span>⚠</span>
                        <span><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="login_register.php" autocomplete="off" novalidate>

                <div class="field-group">
                    <label for="login_email">Email address</label>
                    <div class="field-wrap">
                        <span class="field-icon">✉</span>
                        <input
                            class="field-input"
                            type="email"
                            id="login_email"
                            name="login_email"
                            placeholder="you@example.com"
                            required
                            autocomplete="email"
                        >
                    </div>
                </div>

                <div class="field-group">
                    <label for="login_password">Password</label>
                    <div class="field-wrap">
                        <span class="field-icon">🔒</span>
                        <input
                            class="field-input"
                            type="password"
                            id="login_password"
                            name="login_password"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                        >
                    </div>
                </div>

                <button type="submit" name="login" value="1" class="auth-btn">
                    <span>Sign In →</span>
                </button>
            </form>

            <div class="auth-divider">or</div>

            <div class="auth-footer-link">
                Don't have an account?
                <a href="register.php">Create one free →</a>
            </div>

        </div>
    </div>
</div>

</body>
</html>