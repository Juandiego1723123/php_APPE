<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';

$uid    = (int)$_SESSION['usuario_id'];
$quizId = (int)($_GET['quiz_id'] ?? 0);

if (!$quizId) { header('Location: ../temas/index.php'); exit; }

// Load quiz
$stmt = $conn->prepare('SELECT q.*, t.nombre AS tema_nombre, t.slug AS tema_slug FROM quizzes q JOIN temas t ON t.id = q.tema_id WHERE q.id = ?');
$stmt->bind_param('i', $quizId);
$stmt->execute();
$quiz = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$quiz) { header('Location: ../temas/index.php'); exit; }

// Load questions
$pstmt = $conn->prepare('SELECT * FROM preguntas WHERE quiz_id = ? ORDER BY orden');
$pstmt->bind_param('i', $quizId);
$pstmt->execute();
$questions = $pstmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pstmt->close();

if (empty($questions)) { header('Location: ../temas/index.php'); exit; }

$basePath  = '..';
$activeNav = 'quiz';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title><?= htmlspecialchars($quiz['titulo']) ?> — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="quiz-page">

    <!-- Header -->
    <div class="quiz-header">
        <a href="../temas/index.php" class="back-btn">←</a>
        <div class="quiz-counter">
            <span id="quizCounter">Question 1/<?= count($questions) ?></span>
        </div>
        <div style="width:40px"></div>
    </div>

    <!-- Progress -->
    <div class="quiz-progress-wrap">
        <div class="progress-bar-track">
            <div class="progress-bar-fill" id="quizProgressBar" style="width:0%"></div>
        </div>
    </div>

    <!-- Question card -->
    <div class="quiz-question-card">
        <p class="quiz-question-text" id="quizQuestion"></p>
        <div class="options-list" id="optionsList"></div>
    </div>

    <!-- Next button -->
    <button class="btn btn-primary quiz-next-btn" id="quizNextBtn"
            onclick="nextQuestion()">Next →</button>

    <!-- Hidden form to submit result -->
    <form id="quizSubmitForm" method="POST" action="resultado.php" style="display:none">
        <input type="hidden" name="quiz_id" value="<?= $quizId ?>">
        <input type="hidden" name="score"   value="">
        <input type="hidden" name="total"   value="">
        <input type="hidden" name="percent" value="">
    </form>

    <!-- Quiz data for JS -->
    <div id="quizData" data-questions='<?= htmlspecialchars(json_encode($questions), ENT_QUOTES) ?>'></div>

</div>
</div>
<script src="../js/app.js"></script>
</body>
</html>
