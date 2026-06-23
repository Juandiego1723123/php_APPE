<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];
$vid = (int)($_GET['id'] ?? 0);

if (!$vid) { header('Location: index.php'); exit; }

// Load video + topic
$stmt = $conn->prepare('
    SELECT v.*, t.nombre AS tema_nombre, t.slug AS tema_slug, t.color AS tema_color
    FROM videos v JOIN temas t ON t.id = v.tema_id
    WHERE v.id = ?
');
$stmt->bind_param('i', $vid);
$stmt->execute();
$video = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$video) { header('Location: index.php'); exit; }

// Related videos from same topic
$rel = $conn->prepare('
    SELECT id, titulo, youtube_id, duracion FROM videos
    WHERE tema_id = ? AND id != ?
    ORDER BY orden LIMIT 4
');
$rel->bind_param('ii', $video['tema_id'], $vid);
$rel->execute();
$related = $rel->get_result()->fetch_all(MYSQLI_ASSOC);
$rel->close();

$basePath  = '..';
$activeNav = 'videos';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title><?= htmlspecialchars($video['titulo']) ?> — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/videos.css">
</head>
<body>
<div class="app-wrapper">
<div class="video-player-page">

    <!-- Header -->
    <div class="page-header" style="padding-bottom:16px">
        <a href="index.php" class="back-btn"><?= icon('arrow-left', 18) ?></a>
        <span style="font-size:0.95rem;font-weight:600;letter-spacing:-0.01em">Video Lesson</span>
    </div>

    <!-- YouTube Player -->
    <div class="yt-player-wrap">
        <iframe
            src="https://www.youtube.com/embed/<?= htmlspecialchars($video['youtube_id']) ?>?rel=0&modestbranding=1&color=white"
            title="<?= htmlspecialchars($video['titulo']) ?>"
            frameborder="0"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
            loading="lazy">
        </iframe>
    </div>

    <!-- Video Info -->
    <div class="video-player-info">

        <!-- Topic tag + duration -->
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px">
            <span class="video-topic-tag" style="color:<?= $video['tema_color'] ?>;border-color:<?= $video['tema_color'] ?>44">
                <?= topic_icon($video['tema_slug'], 14) ?>
                <?= htmlspecialchars($video['tema_nombre']) ?>
            </span>
            <span style="font-size:0.75rem;color:var(--text-muted)"><?= htmlspecialchars($video['duracion']) ?></span>
        </div>

        <h1 class="video-player-title"><?= htmlspecialchars($video['titulo']) ?></h1>
        <p class="video-player-desc"><?= htmlspecialchars($video['descripcion']) ?></p>

        <!-- CTA -->
        <?php
        // Find quiz for this topic
        $qs = $conn->prepare('SELECT id FROM quizzes WHERE tema_id = ? LIMIT 1');
        $qs->bind_param('i', $video['tema_id']);
        $qs->execute();
        $quiz = $qs->get_result()->fetch_assoc();
        $qs->close();
        ?>
        <?php if ($quiz): ?>
        <a href="../quiz/quiz.php?quiz_id=<?= $quiz['id'] ?>" class="btn btn-primary" style="margin-top:8px">
            Test your knowledge
        </a>
        <?php endif; ?>
    </div>

    <!-- Related Videos -->
    <?php if (!empty($related)): ?>
    <div class="related-videos">
        <div class="section-header" style="padding:0 20px">
            <span class="section-title">More from <?= htmlspecialchars($video['tema_nombre']) ?></span>
        </div>
        <div class="related-list">
            <?php foreach ($related as $r): ?>
            <a href="ver.php?id=<?= $r['id'] ?>" class="related-card">
                <div class="related-thumb">
                    <img src="https://img.youtube.com/vi/<?= htmlspecialchars($r['youtube_id']) ?>/mqdefault.jpg"
                         alt="<?= htmlspecialchars($r['titulo']) ?>"
                         loading="lazy">
                    <div class="video-play-btn video-play-btn--sm">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="white"><path d="M8 5v14l11-7z"/></svg>
                    </div>
                    <span class="video-duration"><?= htmlspecialchars($r['duracion']) ?></span>
                </div>
                <div class="related-info">
                    <h4><?= htmlspecialchars($r['titulo']) ?></h4>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div style="height:20px"></div>
</div>
<?php include '../includes/bottom_nav.php'; ?>
</div>
<script src="../js/app.js"></script>
</body>
</html>
