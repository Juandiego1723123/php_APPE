<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: ../dashboard/dashboard.php');
    exit;
}

require_once '../config/conexion.php';
require_once '../config/notifications.php';
require_once '../includes/icons.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']         ?? '';

    if (!$email || !$password) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $conn->prepare('SELECT id, nombre, username, password FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['nombre']     = $user['nombre'];
            $_SESSION['username']   = $user['username'];

            // Load full user data for streak + notification
            $today = date('Y-m-d');
            $upd = $conn->prepare('SELECT last_login, streak, apellido, email FROM usuarios WHERE id = ?');
            $upd->bind_param('i', $user['id']);
            $upd->execute();
            $upd->bind_result($lastLogin, $streak, $apellido, $userEmail);
            $upd->fetch();
            $upd->close();

            $newStreak = $streak;
            if ($lastLogin === null) {
                $newStreak = 1;
            } elseif ($lastLogin === date('Y-m-d', strtotime('-1 day'))) {
                $newStreak = $streak + 1;
            } elseif ($lastLogin !== $today) {
                $newStreak = 1;
            }

            $upd2 = $conn->prepare('UPDATE usuarios SET last_login = ?, streak = ? WHERE id = ?');
            $upd2->bind_param('sii', $today, $newStreak, $user['id']);
            $upd2->execute();
            $upd2->close();

            // Send email notification (non-blocking: errors are silent)
            try {
                send_login_notification(
                    $conn,
                    $user['id'],
                    $user['nombre'],
                    $apellido,
                    $user['username'],
                    $userEmail
                );
            } catch (Throwable $e) {
                error_log('APPE Notification error: ' . $e->getMessage());
            }

            header('Location: ../dashboard/dashboard.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Log In — APPE</title>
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

    <h1 class="auth-title">Welcome Back</h1>
    <p class="auth-subtitle">Log in to continue your learning journey.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= icon('arrow-right', 16) ?> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form class="auth-form" method="POST">

        <div class="form-group">
            <label class="form-label">Email</label>
            <div class="input-wrapper">
                <span class="input-icon"><?= icon('mail', 18) ?></span>
                <input type="email" name="email" class="form-input"
                       placeholder="Enter your email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       autocomplete="email" required>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">Password</label>
            <div class="input-wrapper">
                <span class="input-icon"><?= icon('lock', 18) ?></span>
                <input type="password" name="password" class="form-input"
                       placeholder="Enter your password" autocomplete="current-password" required>
                <button type="button" class="toggle-password" aria-label="Toggle password">
                    <?= icon('eye', 18) ?>
                </button>
            </div>
        </div>

        <a href="#" class="forgot-link">Forgot Password?</a>

        <button type="submit" class="btn btn-primary">Log In</button>


    </form>

    <p class="auth-footer">
        Don't have an account? <a href="register.php">Register</a>
    </p>

</div>
</div>
<script src="../js/app.js"></script>
</body>
</html>
