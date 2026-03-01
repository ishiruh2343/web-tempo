<?php
require_once __DIR__ . '/includes/functions.php';

// If maintenance is off, redirect home
if (getSetting('maintenance_mode') !== '1') {
    redirect(BASE_URL . '/index.php');
}

$title   = getSetting('maintenance_title',   '🔧 En Mantenimiento');
$message = getSetting('maintenance_message', 'Estamos realizando tareas de mantenimiento. Disculpa las molestias.');
$siteTitle = getSetting('site_title', 'CommissionHub');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($siteTitle) ?> — Mantenimiento</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="maintenance-page">
    <div class="maintenance-card">
        <div class="maint-icon">⚙️</div>
        <h1><?= h($title) ?></h1>
        <p><?= nl2br(h($message)) ?></p>
        <div style="margin-top:2rem;padding:.875rem 1.5rem;background:rgba(255,255,255,.08);border-radius:12px;display:inline-block;font-size:.875rem;opacity:.75;">
            ¿Eres administrador? <a href="<?= BASE_URL ?>/admin/index.php" style="color:#a5b4fc;">Acceder al panel →</a>
        </div>
    </div>
</div>
</body>
</html>
