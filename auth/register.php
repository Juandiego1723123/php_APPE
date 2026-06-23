<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: ../dashboard/dashboard.php');
    exit;
}

require_once '../config/conexion.php';
require_once '../includes/icons.php';

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre']   ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']         ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($nombre) < 2)   $errors[] = 'Name must be at least 2 characters.';
    if (strlen($apellido) < 2) $errors[] = 'Last name must be at least 2 characters.';
    if (strlen($username) < 3) $errors[] = 'Username must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id FROM usuarios WHERE email = ? OR username = ? LIMIT 1');
        $stmt->bind_param('ss', $email, $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = 'Email or username already in use.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ins = $conn->prepare('INSERT INTO usuarios (nombre, apellido, username, email, password) VALUES (?,?,?,?,?)');
            $ins->bind_param('sssss', $nombre, $apellido, $username, $email, $hashed);
            if ($ins->execute()) {
                $success = 'Account created! You can now log in.';
            } else {
                $errors[] = 'Something went wrong. Please try again.';
            }
            $ins->close();
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Register — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="auth-page">

    <div class="auth-top">
        <a href="../index.php" class="back-btn"><?= icon('arrow-left', 18) ?></a>
        <span class="auth-logo">APPE</span>
        <div style="width:40px"></div>
    </div>

    <h1 class="auth-title">Create Account</h1>
    <p class="auth-subtitle">Join APPE and start your English learning journey today.</p>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= icon('shield-check', 16) ?> <?= htmlspecialchars($success) ?> <a href="login.php" style="color:inherit;text-decoration:underline;">Log in now</a></div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert alert-error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
    <?php endif; ?>

    <form class="auth-form" method="POST" id="registerForm" novalidate>

        <div class="form-group">
            <label class="form-label">Full Name</label>
            <div class="input-wrapper">
                <span class="input-icon"><?= icon('user-line', 18) ?></span>
                <input type="text" name="nombre" class="form-input"
                       placeholder="Enter your first name"
                       value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" autocomplete="given-name">
            </div>
            <span class="form-error" data-error="nombre"></span>
        </div>

        <div class="form-group">
            <label class="form-label">Last Name</label>
            <div class="input-wrapper">
                <span class="input-icon"><?= icon('user-line', 18) ?></span>
                <input type="text" name="apellido" class="form-input"
                       placeholder="Enter your last name"
                       value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>" autocomplete="family-name">
            </div>
            <span class="form-error" data-error="apellido"></span>
        </div>

        <div class="form-group">
            <label class="form-label">Username</label>
            <div class="input-wrapper">
                <span class="input-icon"><?= icon('at-sign', 18) ?></span>
                <input type="text" name="username" class="form-input"
                       placeholder="Choose a username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" autocomplete="username">
            </div>
            <span class="form-error" data-error="username"></span>
        </div>

        <div class="form-group">
            <label class="form-label">Email</label>
            <div class="input-wrapper">
                <span class="input-icon"><?= icon('mail', 18) ?></span>
                <input type="email" name="email" class="form-input"
                       placeholder="Enter your email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="email">
            </div>
            <span class="form-error" data-error="email"></span>
        </div>

        <div class="form-group">
            <label class="form-label">Password</label>
            <div class="input-wrapper">
                <span class="input-icon"><?= icon('lock', 18) ?></span>
                <input type="password" name="password" class="form-input"
                       placeholder="Create a password" autocomplete="new-password">
                <button type="button" class="toggle-password" aria-label="Toggle password">
                    <?= icon('eye', 18) ?>
                </button>
            </div>
            <span class="form-error" data-error="password"></span>
        </div>

        <div class="form-group">
            <label class="form-label">Confirm Password</label>
            <div class="input-wrapper">
                <span class="input-icon"><?= icon('lock', 18) ?></span>
                <input type="password" name="confirm_password" class="form-input"
                       placeholder="Confirm your password" autocomplete="new-password">
                <button type="button" class="toggle-password" aria-label="Toggle password">
                    <?= icon('eye', 18) ?>
                </button>
            </div>
            <span class="form-error" data-error="confirm_password"></span>
        </div>

        <div class="security-note">
            <span class="security-icon"><?= icon('shield-check', 28) ?></span>
            <div>
                <strong>Your data is safe with us.</strong>
                <p>We never share your information with anyone.</p>
            </div>
        </div>

        <button type="submit" class="btn btn-primary"
                onclick="return validateRegisterForm()">Register</button>
    </form>

    <p class="auth-footer">
        Already have an account? <a href="login.php">Log in</a>
    </p>

</div>
</div>
<script src="../js/app.js"></script>
</body>
</html>
