<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];

$stmt = $conn->prepare('
    SELECT q.id, q.titulo, t.nombre AS tema_nombre, t.slug, t.color,
           (SELECT COUNT(*) FROM preguntas WHERE quiz_id = q.id) AS total_preguntas,
           (SELECT MAX(r.porcentaje) FROM resultados r WHERE r.quiz_id = q.id AND r.usuario_id = ?) AS best_score
    FROM quizzes q
    JOIN temas t ON t.id = q.tema_id
    ORDER BY t.orden
');
$stmt->bind_param('i', $uid);
$stmt->execute();
$quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$basePath  = '..';
$activeNav = 'quiz';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Quiz — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="topics-page">

    <div class="page-header" style="padding-bottom:20px">
        <a href="../dashboard/dashboard.php" class="back-btn"><?= icon('arrow-left', 18) ?></a>
        <h2 style="font-size:1.1rem">Quizzes</h2>
    </div>

    <div class="topics-grid stagger">
        <?php foreach ($quizzes as $q):
            $best = $q['best_score'] !== null ? round($q['best_score']) : null;
        ?>
        <a href="quiz.php?quiz_id=<?= $q['id'] ?>" class="topic-big-card">
            <div class="topic-big-header">
                <div class="topic-big-icon" style="background:<?= $q['color'] ?>22">
                    <?= topic_icon($q['slug'], 28) ?>
                </div>
                <div>
                    <div class="topic-big-name"><?= htmlspecialchars($q['titulo']) ?></div>
                    <div class="topic-big-sub"><?= $q['total_preguntas'] ?> questions</div>
                </div>
                <?php if ($best !== null): ?>
                <span class="badge <?= $best >= 80 ? 'badge-green' : 'badge-orange' ?>" style="margin-left:auto">
                    Best: <?= $best ?>%
                </span>
                <?php else: ?>
                <span class="badge badge-orange" style="margin-left:auto">New</span>
                <?php endif; ?>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-top:4px">
                <span class="btn btn-sm" style="background:var(--grad-primary);color:#fff;padding:8px 20px">
                    <?= $best !== null ? 'Try Again' : 'Start Quiz' ?> →
                </span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

</div>
<?php include '../includes/bottom_nav.php'; ?>
</div>
<script src="../js/app.js"></script>
</body>
</html>
