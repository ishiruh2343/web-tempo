<?php
require_once __DIR__ . '/includes/admin_bootstrap.php';
requireAdmin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'site';

    if ($action === 'site') {
        setSetting('site_title',            trim($_POST['site_title'] ?? ''));
        setSetting('dashboard_title',       trim($_POST['dashboard_title'] ?? ''));
        setSetting('dashboard_description', trim($_POST['dashboard_description'] ?? ''));
        flash('success', 'Configuración del sitio guardada.');
    }

    if ($action === 'maintenance') {
        setSetting('maintenance_title',   trim($_POST['maintenance_title'] ?? ''));
        setSetting('maintenance_message', trim($_POST['maintenance_message'] ?? ''));
        flash('success', 'Página de mantenimiento actualizada.');
    }

    if ($action === 'banning') {
        setSetting('ban_default_message', trim($_POST['ban_default_message'] ?? ''));
        flash('success', 'Mensaje de baneo por defecto actualizado.');
    }

    if ($action === 'change_password') {
        $current  = $_POST['current_password'] ?? '';
        $new      = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $admin    = getCurrentAdmin();

        if (!password_verify($current, $admin['password'])) {
            flash('error', 'La contraseña actual es incorrecta.');
        } elseif ($new !== $confirm) {
            flash('error', 'Las contraseñas nuevas no coinciden.');
        } elseif (strlen($new) < 4) {
            flash('error', 'La contraseña debe tener al menos 4 caracteres.');
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $db->prepare("UPDATE admin_users SET password=? WHERE id=?")->execute([$hash, $_SESSION['admin_id']]);
            flash('success', 'Contraseña de administrador actualizada.');
        }
    }

    redirect(BASE_URL . '/admin/settings.php');
}

$maintenanceMode = getSetting('maintenance_mode') === '1';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ajustes — Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<script>window.adminBase = '<?= BASE_URL ?>/admin';</script>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-wrapper">
    <div class="topbar">
        <div class="topbar-title">⚙️ Configuración</div>
        <div class="topbar-actions">
            <button class="maintenance-toggle <?= $maintenanceMode ? 'active' : '' ?>" onclick="toggleMaintenance()">
                <span class="toggle-pill"></span>
                <span>🔧 <?= $maintenanceMode ? 'Mantenimiento Activo' : 'Mantenimiento' ?></span>
            </button>
        </div>
    </div>

    <div class="admin-content">
        <?= showFlash() ?>

        <div class="page-header">
            <div>
                <h1>⚙️ Configuración del Sitio</h1>
                <p>Personaliza textos, mensajes y ajustes del sistema.</p>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;" class="responsive-grid">

            <!-- Site Settings -->
            <div>
                <div class="card">
                    <div class="card-header">
                        <h3>🌐 Información del Sitio</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="site">
                            <div class="form-group">
                                <label class="form-label">Nombre del Sitio</label>
                                <input type="text" name="site_title" class="form-control" value="<?= h(getSetting('site_title')) ?>" placeholder="CommissionHub">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Título del Dashboard (bienvenida al usuario)</label>
                                <input type="text" name="dashboard_title" class="form-control" value="<?= h(getSetting('dashboard_title')) ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Descripción del Dashboard</label>
                                <textarea name="dashboard_description" class="form-control" rows="4"><?= h(getSetting('dashboard_description')) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">💾 Guardar</button>
                        </form>
                    </div>
                </div>

                <!-- Admin Password -->
                <div class="card">
                    <div class="card-header">
                        <h3>🔐 Cambiar Contraseña Admin</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">
                            <div class="form-group">
                                <label class="form-label">Contraseña Actual</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nueva Contraseña</label>
                                <input type="password" name="new_password" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirmar Nueva Contraseña</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-warning">🔑 Cambiar Contraseña</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right column -->
            <div>
                <!-- Maintenance Mode -->
                <div class="card" style="border: <?= $maintenanceMode ? '2px solid #ef4444' : '1px solid #e2e8f0' ?>;">
                    <div class="card-header" style="background:<?= $maintenanceMode ? '#fef2f2' : 'white' ?>;">
                        <h3>🔧 Modo Mantenimiento</h3>
                        <span class="status-badge" style="color:<?= $maintenanceMode ? '#b91c1c' : '#15803d' ?>;background:<?= $maintenanceMode ? '#fef2f2' : '#f0fdf4' ?>;">
                            <?= $maintenanceMode ? '⚠ ACTIVO' : '✓ Inactivo' ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <p style="margin-bottom:1.25rem;font-size:.9rem;color:#64748b;">
                            Cuando el modo mantenimiento está activo, los usuarios verán una página de mantenimiento. El panel de administración siempre permanece accesible.
                        </p>
                        <form method="POST" style="margin-bottom:1.5rem;">
                            <input type="hidden" name="action" value="maintenance">
                            <div class="form-group">
                                <label class="form-label">Título de la página de mantenimiento</label>
                                <input type="text" name="maintenance_title" class="form-control" value="<?= h(getSetting('maintenance_title')) ?>" placeholder="🔧 En Mantenimiento">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Mensaje de mantenimiento</label>
                                <textarea name="maintenance_message" class="form-control" rows="4" placeholder="Mensaje para los usuarios..."><?= h(getSetting('maintenance_message')) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-outline">💾 Guardar Texto</button>
                        </form>

                        <form method="POST" action="<?= BASE_URL ?>/admin/ajax/maintenance.php">
                            <input type="hidden" name="action" value="toggle">
                        </form>
                        <button onclick="toggleMaintenance()" class="btn <?= $maintenanceMode ? 'btn-success' : 'btn-danger' ?>" style="width:100%;justify-content:center;">
                            <?= $maintenanceMode ? '✅ Desactivar Mantenimiento' : '🔧 Activar Mantenimiento' ?>
                        </button>
                    </div>
                </div>

                <!-- Ban message -->
                <div class="card">
                    <div class="card-header">
                        <h3>🚫 Mensaje de Baneo por Defecto</h3>
                    </div>
                    <div class="card-body">
                        <p style="margin-bottom:1rem;font-size:.875rem;color:#64748b;">Mensaje que verán los usuarios baneados al intentar iniciar sesión (puede personalizarse por usuario).</p>
                        <form method="POST">
                            <input type="hidden" name="action" value="banning">
                            <div class="form-group">
                                <label class="form-label">Mensaje por defecto</label>
                                <textarea name="ban_default_message" class="form-control" rows="3"><?= h(getSetting('ban_default_message')) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">💾 Guardar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.responsive-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; }
@media (max-width:900px) { .responsive-grid { grid-template-columns:1fr; } }
</style>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
