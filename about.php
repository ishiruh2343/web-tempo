<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
checkMaintenance();

$title   = getSetting('about_title',   'Sobre Nosotros');
$content = getSetting('about_content', '');
$extra   = getSetting('about_extra',   '');
$siteName = getSetting('site_title', 'CommissionHub');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($siteName) ?> — <?= h($title) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
.about-hero {
    background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4c1d95 100%);
    border-radius: var(--radius-lg);
    padding: 4rem 3rem;
    color: white;
    text-align: center;
    margin-bottom: 2.5rem;
    position: relative;
    overflow: hidden;
}
.about-hero::before {
    content: '';
    position: absolute;
    top: -60px; right: -60px;
    width: 250px; height: 250px;
    background: rgba(255,255,255,.05);
    border-radius: 50%;
}
.about-hero::after {
    content: '';
    position: absolute;
    bottom: -80px; left: -40px;
    width: 300px; height: 300px;
    background: rgba(255,255,255,.04);
    border-radius: 50%;
}
.about-hero h1 { font-size: 2.75rem; font-weight: 900; margin-bottom: 1rem; }
.about-hero .subtitle { font-size: 1.15rem; opacity: .85; max-width: 600px; margin: 0 auto; line-height: 1.8; }

.about-content-box {
    background: white;
    border-radius: var(--radius-lg);
    padding: 2.5rem 3rem;
    border: 1px solid var(--border);
    box-shadow: var(--shadow);
    font-size: 1.05rem;
    line-height: 1.9;
    color: var(--text);
    margin-bottom: 2rem;
    white-space: pre-wrap;
}

.about-extra-box {
    background: linear-gradient(135deg, #f5f3ff, #ede9fe);
    border: 1px solid #ddd6fe;
    border-radius: var(--radius-lg);
    padding: 2rem 2.5rem;
    color: var(--text);
    font-size: 1rem;
    line-height: 1.85;
    white-space: pre-wrap;
}
</style>
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="main-content">
    <div class="about-hero">
        <div style="font-size:3.5rem;margin-bottom:1.25rem;">🎨</div>
        <h1><?= h($title) ?></h1>
        <?php if ($content): ?>
        <p class="subtitle"><?= h(substr($content, 0, 200)) ?><?= strlen($content) > 200 ? '...' : '' ?></p>
        <?php endif; ?>
    </div>

    <?php if ($content): ?>
    <div class="about-content-box"><?= nl2br(h($content)) ?></div>
    <?php endif; ?>

    <?php if ($extra): ?>
    <div class="about-extra-box"><?= nl2br(h($extra)) ?></div>
    <?php endif; ?>

    <?php if (!$content && !$extra): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">ℹ️</div>
            <h3>Sección en preparación</h3>
            <p>El administrador aún no ha añadido contenido a esta sección.</p>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
