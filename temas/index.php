<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];

$tq = $conn->prepare('
    SELECT t.id, t.nombre, t.slug, t.color, t.descripcion,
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
$activeNav = 'topics';

function topicSlugToFile(string $slug): string { return str_replace('-', '_', $slug); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Topics — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="topics-page">

    <div class="page-header" style="padding-bottom:20px">
        <a href="../dashboard/dashboard.php" class="back-btn"><?= icon('arrow-left', 18) ?></a>
        <h2 style="font-size:1.1rem">All Topics</h2>
    </div>

    <div class="topics-grid stagger">
        <?php foreach ($topics as $t):
            $pct = round($t['porcentaje']);
        ?>
        <a href="<?= topicSlugToFile($t['slug']) ?>.php" class="topic-big-card">
            <div class="topic-big-header">
                <div class="topic-big-icon" style="background:<?= $t['color'] ?>22">
                    <?= topic_icon($t['slug'], 28) ?>
                </div>
                <div>
                    <div class="topic-big-name"><?= htmlspecialchars($t['nombre']) ?></div>
                    <div class="topic-big-sub"><?= $pct ?>% completed</div>
                </div>
                <span class="badge <?= $t['completado'] ? 'badge-green' : 'badge-orange' ?>" style="margin-left:auto">
                    <?= $t['completado'] ? 'Done' : ($pct > 0 ? 'In Progress' : 'New') ?>
                </span>
            </div>
            <p style="font-size:0.82rem;color:var(--text-secondary);margin-bottom:12px;line-height:1.6">
                <?= htmlspecialchars($t['descripcion']) ?>
            </p>
            <div class="progress-bar-track">
                <div class="progress-bar-fill <?= $t['completado'] ? 'green' : '' ?>"
                     style="width:<?= $pct ?>%"></div>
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
