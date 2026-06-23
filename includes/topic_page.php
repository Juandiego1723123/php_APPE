<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];

$stmt = $conn->prepare('SELECT t.*, c.* FROM temas t JOIN contenidos c ON c.tema_id = t.id WHERE t.slug = ? LIMIT 1');
$stmt->bind_param('s', $topicSlug);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) { header('Location: index.php'); exit; }

$qstmt = $conn->prepare('SELECT id FROM quizzes WHERE tema_id = ? LIMIT 1');
$qstmt->bind_param('i', $data['id']);
$qstmt->execute();
$quiz = $qstmt->get_result()->fetch_assoc();
$qstmt->close();

$prog = $conn->prepare('INSERT INTO progreso (usuario_id, tema_id, porcentaje) VALUES (?,?,10)
                        ON DUPLICATE KEY UPDATE porcentaje = IF(porcentaje < 10, 10, porcentaje)');
$prog->bind_param('ii', $uid, $data['id']);
$prog->execute();
$prog->close();

$basePath  = '..';
$activeNav = 'topics';

$sections = [
    ['icon' => 'arrow-right', 'title' => 'Definition',      'content' => $data['definicion'],      'type' => 'text'],
    ['icon' => 'filter',      'title' => 'Structure',        'content' => $data['estructura'],      'type' => 'structure'],
    ['icon' => 'arrow-right', 'title' => 'Examples',         'content' => $data['ejemplos'],        'type' => 'text'],
    ['icon' => 'arrow-right', 'title' => 'Common Changes',   'content' => $data['cambios_comunes'], 'type' => 'text'],
    ['icon' => 'arrow-right', 'title' => 'Common Mistakes',  'content' => $data['errores_comunes'], 'type' => 'text'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title><?= htmlspecialchars($data['nombre']) ?> — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
<div class="topic-page">

    <div class="page-header">
        <a href="index.php" class="back-btn"><?= icon('arrow-left', 18) ?></a>
    </div>

    <div class="topic-hero">
        <div class="topic-hero-icon" style="background:<?= $data['color'] ?>22">
            <?= topic_icon($data['slug'], 32) ?>
        </div>
        <h1><?= htmlspecialchars($data['nombre']) ?></h1>
        <p><?= htmlspecialchars($data['descripcion']) ?></p>
    </div>

    <div class="content-sections">
        <?php foreach ($sections as $i => $sec): ?>
        <div class="content-card <?= $i === 0 ? 'open' : '' ?>">
            <div class="content-card-header">
                <div class="content-card-icon"><?= icon($sec['icon'], 16) ?></div>
                <h3><?= $sec['title'] ?></h3>
                <span class="content-card-chevron"><?= icon('chevron-down', 16) ?></span>
            </div>
            <div class="content-card-body">
                <?php if ($sec['type'] === 'structure'): ?>
                    <div class="structure-box"><?= htmlspecialchars($sec['content']) ?></div>
                <?php else: ?>
                    <div class="content-text"><?= htmlspecialchars($sec['content']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($quiz): ?>
    <div style="padding:20px 20px 0">
        <a href="../quiz/quiz.php?quiz_id=<?= $quiz['id'] ?>" class="btn btn-primary" style="margin-bottom:8px">
            Take Quiz
        </a>
    </div>
    <?php endif; ?>

    <div style="height:30px"></div>
</div>

<?php include '../includes/bottom_nav.php'; ?>
</div>
<script src="../js/app.js"></script>
</body>
</html>
