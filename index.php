<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>APPE — AI-Powered English Platform</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
</head>
<body>
<div class="app-wrapper">
    <div class="splash-page">

        <!-- Animated blobs -->
        <div class="splash-orb-1"></div>
        <div class="splash-orb-2"></div>
        <div class="splash-orb-3"></div>

        <!-- Logo centered -->
        <div class="splash-logo-wrapper">
            <div class="splash-logo">
                <span>A</span><span>P</span><span>P</span><span>E</span>
            </div>
            <div class="splash-logo-glow">APPE</div>
        </div>

        <!-- Content bottom -->
        <div class="splash-content fade-in">
            <h1 class="splash-title">
                Build Your English
                <span class="highlight">Confidence</span>
            </h1>

            <p class="splash-desc">
                Learn grammar, practice quizzes and improve your English effortlessly.
            </p>

            <a href="auth/register.php" class="btn btn-primary">
                Start Learning
            </a>

            <p class="splash-login-link">
                Already have an account? <a href="auth/login.php">Log In</a>
            </p>
        </div>

    </div>
</div>
</body>
</html>
