<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];

$stmt = $conn->prepare('
    SELECT r.puntaje, r.total_preguntas, r.porcentaje, r.fecha,
           q.titulo AS quiz_titulo, t.nombre AS tema_nombre, t.icono, t.color
    FROM resultados r
    JOIN quizzes q ON q.id = r.quiz_id
    JOIN temas t ON t.id = q.tema_id
    WHERE r.usuario_id = ?
    ORDER BY r.fecha DESC
');
$stmt->bind_param('i', $uid);
$stmt->execute();
$historial = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$basePath  = '..';
$activeNav = 'progress';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>History — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="historial-page">

    <div class="page-header" style="padding-bottom:20px">
        <a href="../dashboard/dashboard.php" class="back-btn">←</a>
        <h2 style="font-size:1.1rem">Quiz History</h2>
    </div>

    <?php if (empty($historial)): ?>
    <div style="padding:60px 24px;text-align:center;color:var(--text-muted)">
        <div style="color:var(--text-muted);margin-bottom:12px"><?= icon('history', 48) ?></div>
        <p>No quiz attempts yet.</p>
        <a href="../temas/index.php" class="btn btn-primary" style="margin-top:20px;max-width:200px">Start Learning</a>
    </div>
    <?php else: ?>
    <div class="historial-list stagger">
        <?php foreach ($historial as $h):
            $pct  = round($h['porcentaje']);
            $color = $pct >= 80 ? 'var(--green)' : ($pct >= 50 ? 'var(--text-orange)' : 'var(--red)');
        ?>
        <div class="historial-card">
            <div class="historial-score-circle" style="background:<?= $color ?>">
                <?= $h['puntaje'] ?>/<?= $h['total_preguntas'] ?>
            </div>
            <div class="historial-info">
                <h4><?= htmlspecialchars($h['tema_nombre']) ?></h4>
                <small><?= date('M d, Y · h:i A', strtotime($h['fecha'])) ?></small>
            </div>
            <div class="historial-badge">
                <span class="badge <?= $pct >= 80 ? 'badge-green' : 'badge-orange' ?>"><?= $pct ?>%</span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>
<?php include '../includes/bottom_nav.php'; ?>
</div>
<script src="../js/app.js"></script>
</body>
</html>
