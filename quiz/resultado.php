<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ../temas/index.php'); exit; }

$quizId  = (int)($_POST['quiz_id'] ?? 0);
$score   = (int)($_POST['score']   ?? 0);
$total   = (int)($_POST['total']   ?? 0);
$percent = (float)($_POST['percent'] ?? 0);

if (!$quizId || !$total) { header('Location: ../temas/index.php'); exit; }

$ins = $conn->prepare('INSERT INTO resultados (usuario_id, quiz_id, puntaje, total_preguntas, porcentaje) VALUES (?,?,?,?,?)');
$ins->bind_param('iiiid', $uid, $quizId, $score, $total, $percent);
$ins->execute();
$ins->close();

$tq = $conn->prepare('SELECT tema_id FROM quizzes WHERE id = ? LIMIT 1');
$tq->bind_param('i', $quizId);
$tq->execute();
$tq->bind_result($temaId);
$tq->fetch();
$tq->close();

if ($temaId) {
    $completed = $percent >= 100 ? 1 : 0;
    $pp = $conn->prepare('
        INSERT INTO progreso (usuario_id, tema_id, porcentaje, completado) VALUES (?,?,?,?)
        ON DUPLICATE KEY UPDATE
            porcentaje = GREATEST(porcentaje, VALUES(porcentaje)),
            completado = IF(VALUES(completado)=1, 1, completado)
    ');
    $pp->bind_param('iidd', $uid, $temaId, $percent, $completed);
    $pp->execute();
    $pp->close();
}

$pct     = round($percent);
$message = $pct >= 80 ? 'Excellent work! Keep it up.' : ($pct >= 50 ? 'Good effort! Keep practicing.' : 'Keep going, you\'ll get there.');
$resultIcon = $pct >= 80 ? 'trophy' : 'target';

$basePath  = '..';
$activeNav = 'quiz';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Result — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="result-page">

    <div class="result-icon">
        <?= icon($resultIcon, 38) ?>
    </div>

    <h1 class="result-title">Congratulations!</h1>
    <p class="result-subtitle"><?= htmlspecialchars($message) ?></p>

    <div class="result-stats">
        <div class="result-stat">
            <div class="result-stat-value"><?= $score ?>/<?= $total ?></div>
            <div class="result-stat-label">Score</div>
        </div>
        <div class="result-stat">
            <div class="result-stat-value"><?= $pct ?>%</div>
            <div class="result-stat-label">Accuracy</div>
        </div>
    </div>

    <div class="result-actions">
        <a href="quiz.php?quiz_id=<?= $quizId ?>" class="btn btn-outline">Try Again</a>
        <a href="../dashboard/dashboard.php"        class="btn btn-primary">Back Home</a>
        <a href="../historial/historial.php"        class="btn btn-ghost">View History</a>
    </div>

</div>
</div>
<script src="../js/app.js"></script>
</body>
</html>
