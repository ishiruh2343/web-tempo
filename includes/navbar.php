<?php
// includes/navbar.php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$user = getCurrentUser();
$siteTitle = getSetting('site_title', 'CommissionHub');
?>
<nav class="navbar">
    <div class="navbar-brand">
        <div class="brand-icon">🎨</div>
        <span><?= h($siteTitle) ?></span>
    </div>

    <ul class="navbar-nav">
        <li><a href="<?= BASE_URL ?>/dashboard.php" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            🏠 Inicio
        </a></li>
        <li><a href="<?= BASE_URL ?>/my-commissions.php" class="<?= $currentPage === 'my-commissions' ? 'active' : '' ?>">
            📋 Mis Comisiones
        </a></li>
        <li><a href="<?= BASE_URL ?>/downloads.php" class="<?= $currentPage === 'downloads' ? 'active' : '' ?>">
            📥 Descargas
        </a></li>
        <li><a href="<?= BASE_URL ?>/catalog.php" class="<?= $currentPage === 'catalog' ? 'active' : '' ?>">
            🛍️ Catálogo
        </a></li>
        <li><a href="<?= BASE_URL ?>/about.php" class="<?= $currentPage === 'about' ? 'active' : '' ?>">
            ℹ️ Sobre Nosotros
        </a></li>
    </ul>

    <div class="navbar-user">
        <div class="user-avatar" title="<?= h($user['username'] ?? '') ?>">
            <?= strtoupper(substr($user['username'] ?? 'U', 0, 1)) ?>
        </div>
        <span style="font-weight:600;font-size:.9rem;color:#1e293b;"><?= h($user['username'] ?? '') ?></span>
        <a href="<?= BASE_URL ?>/logout.php" class="btn-logout">Salir</a>
    </div>
</nav>
