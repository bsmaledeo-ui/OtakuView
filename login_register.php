<?php
session_start();
require_once 'config.php';

// ── REGISTER ──────────────────────────────────────────────────────────────────
if (isset($_POST['register'])) {
    $name     = trim($_POST['register_name']     ?? '');
    $email    = strtolower(trim($_POST['register_email']    ?? ''));
    $year     = trim($_POST['register_year']     ?? '');
    $major    = trim($_POST['register_major']    ?? '');
    $password = $_POST['register_password'] ?? '';
    $role     = 'user'; // force user role always

    $errors = [];

    if ($name === '')     $errors[] = 'Full name is required.';
    if ($email === '')    $errors[] = 'Email is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (empty($errors)) {
        // Check duplicate email
        $check = pg_query_params($conn, 'SELECT id FROM users WHERE email = $1', [$email]);
        if ($check && pg_num_rows($check) > 0) {
            $errors[] = 'An account with that email already exists.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $res  = pg_query_params(
            $conn,
            'INSERT INTO users (name, email, year_level, major, password, role, created_at)
             VALUES ($1, $2, $3, $4, $5, $6, now())',
            [$name, $email, $year, $major, $hash, $role]
        );

        if ($res === false) {
            $errors[] = 'Registration failed. Please try again.';
        } else {
            // Auto-login after registration
            $_SESSION['email']      = $email;
            $_SESSION['name']       = $name;
            $_SESSION['role']       = $role;
            $_SESSION['year_level'] = $year;
            $_SESSION['major']      = $major;
            header('Location: index.php');
            exit();
        }
    }

    $_SESSION['errors'] = $errors;
    header('Location: register.php');
    exit();
}

// ── LOGIN ─────────────────────────────────────────────────────────────────────
if (isset($_POST['login'])) {
    $email    = strtolower(trim($_POST['login_email']    ?? ''));
    $password = $_POST['login_password'] ?? '';
    $errors   = [];

    if ($email === '')    $errors[] = 'Email is required.';
    if ($password === '') $errors[] = 'Password is required.';

    if (empty($errors)) {
        $res = pg_query_params(
            $conn,
            'SELECT id, name, email, password, role, year_level, major FROM users WHERE email = $1',
            [$email]
        );

        if (!$res || pg_num_rows($res) === 0) {
            $errors[] = 'Invalid email or password.';
        } else {
            $user = pg_fetch_assoc($res);
            if (!password_verify($password, $user['password'])) {
                $errors[] = 'Invalid email or password.';
            } else {
                $_SESSION['email']      = $user['email'];
                $_SESSION['name']       = $user['name'];
                $_SESSION['role']       = strtolower($user['role']);
                $_SESSION['year_level'] = $user['year_level'] ?? '';
                $_SESSION['major']      = $user['major'] ?? '';

                if (strtolower($user['role']) === 'admin') {
                    header('Location: admin_page.php');
                } else {
                    header('Location: index.php');
                }
                exit();
            }
        }
    }

    $_SESSION['errors'] = $errors;
    header('Location: login.php');
    exit();
}

// Fallback
header('Location: login.php');
exit();
?>
