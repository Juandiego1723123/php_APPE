<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];

$oq = $conn->prepare('SELECT COALESCE(AVG(porcentaje),0) AS overall FROM progreso WHERE usuario_id = ?');
$oq->bind_param('i', $uid);
$oq->execute();
$overall = round($oq->get_result()->fetch_assoc()['overall']);
$oq->close();

$tq = $conn->prepare('
    SELECT t.id, t.nombre, t.slug, t.color,
           COALESCE(p.porcentaje, 0) AS porcentaje,
           COALESCE(p.completado, 0) AS completado
    FROM temas t
    LEFT JOIN progreso p ON p.tema_id = t.id AND p.usuario_id = ?
    ORDER BY t.orden
');
$tq->bind_param('i', $uid);
$tq->execute();
$topics = $tq->get_result()->fetch_all(MYSQLI_ASSOC);
$tq->close();

$basePath  = '..';
$activeNav = 'progress';

function topicSlugToFile(string $slug): string { return str_replace('-', '_', $slug); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Progress — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="progress-page">

    <div class="page-header" style="padding-bottom:4px">
        <a href="../dashboard/dashboard.php" class="back-btn"><?= icon('arrow-left', 18) ?></a>
        <h2 style="font-size:1.1rem">Progress</h2>
    </div>

    <div class="progress-overall">
        <h2>Overall Progress</h2>
        <div class="circular-progress" data-circle-progress="<?= $overall ?>">
            <svg width="120" height="120" viewBox="0 0 120 120">
                <defs>
                    <linearGradient id="orangeGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FF6B3D"/>
                        <stop offset="100%" stop-color="#FF3D2E"/>
                    </linearGradient>
                </defs>
                <circle class="circle-bg" cx="60" cy="60" r="52"/>
                <circle class="circle-fill" cx="60" cy="60" r="52"
                        stroke-dasharray="326.7" stroke-dashoffset="326.7"/>
            </svg>
            <div class="circle-text">
                <span><?= $overall ?>%</span>
                <small>complete</small>
            </div>
        </div>
    </div>

    <div class="topics-progress stagger">
        <?php foreach ($topics as $t):
            $pct      = round($t['porcentaje']);
            $pctColor = $t['completado'] ? 'var(--green)' : 'var(--text-orange)';
        ?>
        <a href="../temas/<?= topicSlugToFile($t['slug']) ?>.php"
           class="topic-progress-card" style="text-decoration:none;color:inherit">
            <div class="topic-progress-header">
                <div class="topic-progress-icon" style="background:<?= $t['color'] ?>22">
                    <?= topic_icon($t['slug'], 20) ?>
                </div>
                <div class="topic-progress-info">
                    <h4><?= htmlspecialchars($t['nombre']) ?></h4>
                    <span class="topic-progress-pct" style="color:<?= $pctColor ?>"><?= $pct ?>%</span>
                </div>
                <span class="badge <?= $t['completado'] ? 'badge-green' : 'badge-orange' ?>">
                    <?= $t['completado'] ? 'Done' : ($pct > 0 ? 'In Progress' : 'Not started') ?>
                </span>
            </div>
            <div class="progress-bar-track">
                <div class="progress-bar-fill <?= $t['completado'] ? 'green' : '' ?>"
                     style="width:<?= $pct ?>%"></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <div style="padding:20px">
        <a href="historial.php" class="btn btn-ghost"><?= icon('history', 18) ?> View Full History</a>
    </div>

</div>
<?php include '../includes/bottom_nav.php'; ?>
</div>
<script src="../js/app.js"></script>
</body>
</html>
