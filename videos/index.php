<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { header('Location: ../auth/login.php'); exit; }
require_once '../config/conexion.php';
require_once '../includes/icons.php';

$uid = (int)$_SESSION['usuario_id'];

// Load all topics with their videos
$stmt = $conn->prepare('
    SELECT t.id, t.nombre, t.slug, t.color,
           v.id AS vid_id, v.titulo, v.descripcion, v.youtube_id, v.duracion, v.orden,
           COALESCE(v.seccion, t.nombre) AS seccion_nombre
    FROM temas t
    LEFT JOIN videos v ON v.tema_id = t.id
    ORDER BY t.orden, v.orden
');
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Group by topic
$topics = [];
foreach ($rows as $row) {
    $tid = $row['id'];
    if (!isset($topics[$tid])) {
        $topics[$tid] = [
            'nombre' => $row['nombre'],
            'slug'   => $row['slug'],
            'color'  => $row['color'],
            'videos' => [],
        ];
    }
    if ($row['vid_id']) {
        $topics[$tid]['seccion'] = $row['seccion_nombre'];
        $topics[$tid]['videos'][] = [
            'id'          => $row['vid_id'],
            'titulo'      => $row['titulo'],
            'descripcion' => $row['descripcion'],
            'youtube_id'  => $row['youtube_id'],
            'duracion'    => $row['duracion'],
        ];
    }
}

$basePath  = '..';
$activeNav = 'videos';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Videos — APPE</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/videos.css">
</head>
<body>
<div class="app-wrapper">
<div class="videos-page">

    <!-- Header -->
    <div class="page-header" style="padding-bottom:0">
        <a href="../dashboard/dashboard.php" class="back-btn"><?= icon('arrow-left', 18) ?></a>
        <div>
            <h2 style="font-size:1.1rem;letter-spacing:-0.02em">Video Lessons</h2>
            <p style="font-size:0.75rem;color:var(--text-secondary);margin-top:1px">Learn with curated videos</p>
        </div>
    </div>

    <!-- Search -->
    <div class="search-bar" style="margin-top:16px">
        <span class="search-icon"><?= icon('search', 18) ?></span>
        <input type="text" id="searchInput" placeholder="Search videos...">
    </div>

    <!-- Topics & Videos -->
    <div class="videos-content">
        <?php foreach ($topics as $tid => $topic): ?>
        <?php if (empty($topic['videos'])) continue; ?>

        <!-- Topic Section -->
        <div class="video-topic-section" data-searchable>
            <div class="video-topic-header">
                <div class="video-topic-icon" style="background:<?= $topic['color'] ?>22">
                    <?= topic_icon($topic['slug'], 20) ?>
                </div>
                <div>
                    <h3 class="video-topic-name"><?= htmlspecialchars($topic['seccion'] ?? $topic['nombre']) ?></h3>
                    <span class="video-topic-count"><?= count($topic['videos']) ?> videos</span>
                </div>
                <span class="badge badge-orange" style="margin-left:auto"><?= count($topic['videos']) ?></span>
            </div>

            <!-- Video Cards -->
            <div class="video-list stagger">
                <?php foreach ($topic['videos'] as $v): ?>
                <a href="ver.php?id=<?= $v['id'] ?>" class="video-card">

                    <!-- Thumbnail -->
                    <div class="video-thumb">
                        <img src="https://img.youtube.com/vi/<?= htmlspecialchars($v['youtube_id']) ?>/mqdefault.jpg"
                             alt="<?= htmlspecialchars($v['titulo']) ?>"
                             loading="lazy"
                             onerror="this.src='../img/video-placeholder.jpg'">
                        <div class="video-play-btn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="white">
                                <path d="M8 5v14l11-7z"/>
                            </svg>
                        </div>
                        <span class="video-duration"><?= htmlspecialchars($v['duracion']) ?></span>
                    </div>

                    <!-- Info -->
                    <div class="video-info">
                        <h4 class="video-title"><?= htmlspecialchars($v['titulo']) ?></h4>
                        <p class="video-desc"><?= htmlspecialchars($v['descripcion']) ?></p>
                        <div class="video-meta">
                            <span class="video-topic-tag" style="color:<?= $topic['color'] ?>;border-color:<?= $topic['color'] ?>44">
                                <?= htmlspecialchars($topic['nombre']) ?>
                            </span>
                        </div>
                    </div>

                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</div>
<?php include '../includes/bottom_nav.php'; ?>
</div>
<script src="../js/app.js"></script>
<script>
// Search filter for videos
document.getElementById('searchInput').addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.video-card').forEach(card => {
        const text = card.textContent.toLowerCase();
        card.style.display = text.includes(q) ? '' : 'none';
    });
    document.querySelectorAll('.video-topic-section').forEach(sec => {
        const visible = [...sec.querySelectorAll('.video-card')].some(c => c.style.display !== 'none');
        sec.style.display = visible ? '' : 'none';
    });
});
</script>
</body>
</html>
