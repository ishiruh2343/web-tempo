<?php
// admin/includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$admin = getCurrentAdmin();
$siteTitle = getSetting('site_title', 'CommissionHub');
$maintenanceMode = getSetting('maintenance_mode') === '1';

// Count pending orders
$db = getDB();
$pendingCount = $db->query("SELECT COUNT(*) FROM commissions WHERE status = 'requested'")->fetchColumn();
?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="brand">
            <div class="brand-icon">🎨</div>
            <div>
                <div><?= h($siteTitle) ?></div>
                <span class="brand-subtitle">Panel Admin</span>
            </div>
        </div>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-section-title">Principal</div>
        <ul class="sidebar-nav">
            <li>
                <a href="<?= BASE_URL ?>/admin/index.php" class="<?= $currentPage === 'index' ? 'active' : '' ?>">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-section-title">Gestión</div>
        <ul class="sidebar-nav">
            <li>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="<?= in_array($currentPage, ['orders','order-detail']) ? 'active' : '' ?>">
                    <span class="nav-icon">📋</span> Pedidos
                    <?php if ($pendingCount > 0): ?>
                    <span class="sidebar-badge"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/users.php" class="<?= $currentPage === 'users' ? 'active' : '' ?>">
                    <span class="nav-icon">👥</span> Usuarios
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/files.php" class="<?= $currentPage === 'files' ? 'active' : '' ?>">
                    <span class="nav-icon">📁</span> Archivos
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/catalog.php" class="<?= $currentPage === 'catalog' ? 'active' : '' ?>">
                    <span class="nav-icon">🛍️</span> Catálogo
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-section-title">Configuración</div>
        <ul class="sidebar-nav">
            <li>
                <a href="<?= BASE_URL ?>/admin/settings.php" class="<?= $currentPage === 'settings' ? 'active' : '' ?>">
                    <span class="nav-icon">⚙️</span> Ajustes del Sitio
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>/admin/about-editor.php" class="<?= $currentPage === 'about-editor' ? 'active' : '' ?>">
                    <span class="nav-icon">ℹ️</span> Sobre Nosotros
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-bottom">
        <div class="sidebar-user">
            <div class="avatar"><?= strtoupper(substr($admin['username'] ?? 'A', 0, 1)) ?></div>
            <div class="user-info">
                <div class="user-name"><?= h($admin['username'] ?? 'Admin') ?></div>
                <div class="user-role">Administrador</div>
            </div>
            <a href="<?= BASE_URL ?>/admin/logout.php" class="logout-btn" title="Cerrar sesión">🚪</a>
        </div>
    </div>
</aside>
