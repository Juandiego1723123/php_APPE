<?php
require_once __DIR__ . '/icons.php';

$base   = $basePath ?? '..';
$active = $activeNav ?? '';

$navItems = [
    ['id' => 'home',     'icon' => 'home',        'label' => 'Home',     'href' => "$base/dashboard/dashboard.php"],
    ['id' => 'topics',   'icon' => 'book',         'label' => 'Topics',   'href' => "$base/temas/index.php"],
    ['id' => 'videos',   'icon' => 'play-circle',  'label' => 'Videos',   'href' => "$base/videos/index.php"],
    ['id' => 'quiz',     'icon' => 'clipboard',    'label' => 'Quiz',     'href' => "$base/quiz/index.php"],
    ['id' => 'profile',  'icon' => 'user',         'label' => 'Profile',  'href' => "$base/profile/perfil.php"],
];
?>
<nav class="bottom-nav">
    <?php foreach ($navItems as $item):
        $isActive = $active === $item['id'];
    ?>
    <a href="<?= $item['href'] ?>"
       class="nav-item <?= $isActive ? 'active' : '' ?>">
        <?= icon($item['icon'], 22) ?>
        <span><?= $item['label'] ?></span>
        <?php if ($isActive): ?><div class="nav-dot"></div><?php endif; ?>
    </a>
    <?php endforeach; ?>
</nav>
