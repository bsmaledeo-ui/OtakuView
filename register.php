<?php
session_start();
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);

// Already logged in — redirect appropriately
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
    <title>Register — OtakuView</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="register.css">
</head>
<body>

<div class="auth-bg">
    <div class="auth-grid"></div>
    <div class="auth-bg-blob"></div>
</div>

<div class="auth-wrapper">
    <!-- Left form panel -->
    <div class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-header">
                <div class="eyebrow">New account</div>
                <h1>Join OtakuView</h1>
                <p>Create your free account and start exploring.</p>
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

            <form method="POST" action="login_register.php" autocomplete="off" novalidate id="registerForm">
                <input type="hidden" name="register_role" value="user">

                <!-- Full name -->
                <div class="field-group">
                    <label for="register_name">Full name</label>
                    <div class="field-wrap">
                        <span class="field-icon">👤</span>
                        <input class="field-input" type="text" id="register_name" name="register_name"
                               placeholder="e.g. Brian Maledeo" required autocomplete="name">
                    </div>
                </div>

                <!-- Email -->
                <div class="field-group">
                    <label for="register_email">Email address</label>
                    <div class="field-wrap">
                        <span class="field-icon">✉</span>
                        <input class="field-input" type="email" id="register_email" name="register_email"
                               placeholder="you@example.com" required autocomplete="email">
                    </div>
                </div>

                <!-- Year & Major side by side -->
                <div class="field-row">
                    <div class="field-group" style="margin-bottom:0;">
                        <label for="register_year">Year Level</label>
                        <div class="field-wrap">
                            <span class="field-icon">🎓</span>
                            <input class="field-input" type="text" id="register_year" name="register_year"
                                   placeholder="e.g. 2nd Year" autocomplete="off">
                        </div>
                    </div>
                    <div class="field-group" style="margin-bottom:0;">
                        <label for="register_major">Major</label>
                        <div class="field-wrap">
                            <span class="field-icon">📚</span>
                            <input class="field-input" type="text" id="register_major" name="register_major"
                                   placeholder="e.g. CompE" autocomplete="off">
                        </div>
                    </div>
                </div>

                <!-- Password -->
                <div class="field-group" style="margin-top:16px;">
                    <label for="register_password">Password</label>
                    <div class="field-wrap">
                        <span class="field-icon">🔒</span>
                        <input class="field-input" type="password" id="register_password" name="register_password"
                               placeholder="Min. 6 characters" required autocomplete="new-password">
                    </div>
                    <div class="password-strength">
                        <div class="password-strength-fill" id="strengthFill"></div>
                    </div>
                    <div class="strength-hint" id="strengthHint">Enter a password</div>
                </div>

                <button type="submit" name="register" value="1" class="auth-btn">
                    <span>Create Account →</span>
                </button>
            </form>

            <div class="auth-divider">or</div>

            <div class="auth-footer-link">
                Already have an account?
                <a href="login.php">Sign in →</a>
            </div>

        </div>
    </div>

    <!-- Right branding panel -->
    <div class="auth-brand">
        <div class="brand-logo">OTAKUVIEW</div>
        <h2 class="brand-headline">
            Discover.<br>Review.<br><span>Share.</span>
        </h2>
        <p class="brand-sub">
            Browse hundreds of curated anime reviews, submit your own thoughts, and track what's trending — all for free.
        </p>

        
    </div>
</div>

<script src="register.js"></script>
</body>
</html>
