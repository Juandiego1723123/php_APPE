<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];

$stmt = $conn->prepare('SELECT nombre, apellido, username, streak FROM usuarios WHERE id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header('Location: ../auth/login.php');
    exit;
}

$stats = ['quizzes' => 0, 'avg' => 0, 'streak' => $user['streak'] ?? 0, 'lessons' => 0];

$sq = $conn->prepare('SELECT COUNT(*) as total, COALESCE(AVG(porcentaje),0) as avg FROM resultados WHERE usuario_id = ?');
$sq->bind_param('i', $uid);
$sq->execute();
$row = $sq->get_result()->fetch_assoc();
$sq->close();
$stats['quizzes'] = (int)$row['total'];
$stats['avg']     = round($row['avg']);

$sl = $conn->prepare('SELECT COUNT(*) as total FROM progreso WHERE usuario_id = ? AND porcentaje > 0');
$sl->bind_param('i', $uid);
$sl->execute();
$row = $sl->get_result()->fetch_assoc();
$sl->close();
$stats['lessons'] = (int)$row['total'];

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

$continueTopic = null;
foreach ($topics as $t) {
    if ($t['porcentaje'] > 0 && $t['porcentaje'] < 100) {
        if (!$continueTopic || $t['porcentaje'] > $continueTopic['porcentaje']) {
            $continueTopic = $t;
        }
    }
}
if (!$continueTopic && !empty($topics)) $continueTopic = $topics[0];

$basePath  = '..';
$activeNav = 'home';

function topicSlugToFile(string $slug): string { return str_replace('-', '_', $slug); }
function topicAction(array $t): array {
    $pct = (float)$t['porcentaje'];
    if ($pct === 0.0) return ['label' => 'Start',    'class' => 'start'];
    if ($pct >= 100)  return ['label' => 'Review',   'class' => 'review'];
    return                   ['label' => 'Continue', 'class' => 'continue'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Dashboard — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="dashboard-page">

    <!-- Top bar -->
    <div class="dashboard-top">
        <div class="dashboard-greeting">
            <h2>Hey, <?= htmlspecialchars($user['nombre']) ?></h2>
            <p>Ready to learn?</p>
        </div>
        <a href="../profile/perfil.php" class="user-avatar-btn">
            <?= strtoupper(substr($user['nombre'], 0, 1) . substr($user['apellido'], 0, 1)) ?>
        </a>
    </div>

    <!-- Search -->
    <div class="search-bar">
        <span class="search-icon"><?= icon('search', 18) ?></span>
        <input type="text" id="searchInput" placeholder="Search topics...">
        <button class="filter-btn"><?= icon('filter', 16) ?></button>
    </div>

    <!-- Continue Learning -->
    <?php if ($continueTopic): ?>
    <div class="section">
        <div class="section-header">
            <span class="section-title">Continue Learning</span>
            <a href="../temas/index.php" class="view-all">View All</a>
        </div>
        <div class="continue-card">
            <div class="continue-icon">
                <?= topic_icon($continueTopic['slug'], 28) ?>
            </div>
            <div class="continue-info">
                <h3><?= htmlspecialchars($continueTopic['nombre']) ?></h3>
                <p class="continue-pct"><?= round($continueTopic['porcentaje']) ?>% completed</p>
                <div class="progress-bar-track">
                    <div class="progress-bar-fill" style="width:<?= round($continueTopic['porcentaje']) ?>%"></div>
                </div>
            </div>
            <a href="../temas/<?= topicSlugToFile($continueTopic['slug']) ?>.php" class="continue-btn">Continue</a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Your Progress -->
    <div class="section">
        <div class="section-header">
            <span class="section-title">Your Progress</span>
        </div>
        <div class="stats-grid stagger">
            <div class="stat-card">
                <div class="stat-icon"><?= icon('calendar-check', 24) ?></div>
                <span class="stat-value" data-counter="<?= $stats['quizzes'] ?>">0</span>
                <span class="stat-label">Quizzes Taken</span>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><?= icon('target', 24) ?></div>
                <span class="stat-value" data-counter="<?= $stats['avg'] ?>" data-suffix="%">0%</span>
                <span class="stat-label">Average Score</span>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><?= icon('fire', 24) ?></div>
                <span class="stat-value" data-counter="<?= $stats['streak'] ?>" data-suffix=" days">0 days</span>
                <span class="stat-label">Streak</span>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><?= icon('trending-up', 24) ?></div>
                <span class="stat-value" data-counter="<?= $stats['lessons'] ?>">0</span>
                <span class="stat-label">Lessons Done</span>
            </div>
        </div>
    </div>

    <!-- Topics -->
    <div class="section">
        <div class="section-header">
            <span class="section-title">Topics</span>
            <a href="../temas/index.php" class="view-all">View All</a>
        </div>
        <div class="topic-list stagger">
            <?php foreach ($topics as $t):
                $action   = topicAction($t);
                $pct      = round($t['porcentaje']);
                $pctColor = $t['completado'] ? '#27AE60' : '#FF6B3D';
            ?>
            <a href="../temas/<?= topicSlugToFile($t['slug']) ?>.php"
               class="topic-card" data-searchable>
                <div class="topic-icon-box" style="background:<?= $t['color'] ?>22">
                    <?= topic_icon($t['slug'], 22) ?>
                </div>
                <div class="topic-info">
                    <h4><?= htmlspecialchars($t['nombre']) ?></h4>
                    <p class="topic-pct" style="color:<?= $pctColor ?>"><?= $pct ?>% completed</p>
                    <div class="progress-bar-track">
                        <div class="progress-bar-fill <?= $t['completado'] ? 'green' : '' ?>"
                             style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
                <span class="topic-action <?= $action['class'] ?>"><?= $action['label'] ?> ›</span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Popular Topics -->
    <div class="section">
        <div class="section-header">
            <span class="section-title">Popular Topics</span>
            <a href="../temas/index.php" class="view-all">View All</a>
        </div>
        <div class="popular-grid">
            <?php foreach ($topics as $t): ?>
            <a href="../temas/<?= topicSlugToFile($t['slug']) ?>.php" class="popular-item">
                <div class="popular-icon" style="background:<?= $t['color'] ?>22">
                    <?= topic_icon($t['slug'], 22) ?>
                </div>
                <span class="popular-label"><?= htmlspecialchars($t['nombre']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<?php include '../includes/bottom_nav.php'; ?>
</div>
<script src="../js/app.js"></script>
</body>
</html>
