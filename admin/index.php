<?php
require_once __DIR__ . '/includes/admin_bootstrap.php';

startSession();

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        redirect(BASE_URL . '/admin/index.php');
    } else {
        $error = 'Credenciales incorrectas.';
    }
}

// If not logged in, show login
if (!isAdminLoggedIn()) {
    $siteTitle = getSetting('site_title', 'CommissionHub');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($siteTitle) ?> — Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<style>
.admin-login-page { min-height:100vh; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#0f172a,#1e1b4b); }
.login-card { background:white; border-radius:16px; box-shadow:0 25px 50px rgba(0,0,0,.4); width:100%; max-width:400px; overflow:hidden; }
.login-header { background:linear-gradient(135deg,#4f46e5,#7c3aed); padding:2rem; text-align:center; color:white; }
.login-header .icon { font-size:2.5rem; margin-bottom:.75rem; }
.login-header h1 { font-size:1.5rem; font-weight:800; }
.login-header p { opacity:.8; font-size:.875rem; margin-top:.25rem; }
.login-body { padding:2rem; }
.error-box { background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:.875rem; color:#b91c1c; font-size:.875rem; margin-bottom:1.25rem; }
</style>
</head>
<body>
<div class="admin-login-page">
    <div class="login-card">
        <div class="login-header">
            <div class="icon">🛡️</div>
            <h1>Panel de Administración</h1>
            <p><?= h($siteTitle) ?></p>
        </div>
        <div class="login-body">
            <?php if (isset($error)): ?>
            <div class="error-box">⚠ <?= h($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="admin_login" value="1">
                <div class="form-group">
                    <label class="form-label">Usuario</label>
                    <input type="text" name="username" class="form-control" placeholder="Admin" required autocomplete="username">
                </div>
                <div class="form-group">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center;">
                    🔐 Acceder al Panel
                </button>
            </form>
            <p style="text-align:center;margin-top:1rem;font-size:.8rem;color:#94a3b8;">
                <a href="<?= BASE_URL ?>/index.php" style="color:#94a3b8;">← Volver al sitio</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>
    <?php
    exit;
}

requireAdmin();

$db = getDB();
$maintenanceMode = getSetting('maintenance_mode') === '1';

// Dashboard stats
$totalUsers       = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalCommissions = $db->query("SELECT COUNT(*) FROM commissions")->fetchColumn();
$pendingComm      = $db->query("SELECT COUNT(*) FROM commissions WHERE status = 'requested'")->fetchColumn();
$inProgressComm   = $db->query("SELECT COUNT(*) FROM commissions WHERE status = 'in_progress'")->fetchColumn();
$completedComm    = $db->query("SELECT COUNT(*) FROM commissions WHERE status = 'completed'")->fetchColumn();
$totalProducts    = $db->query("SELECT COUNT(*) FROM products WHERE active = 1")->fetchColumn();

// Recent orders
$recentOrders = $db->query("
    SELECT c.*, u.username, p.name as product_name
    FROM commissions c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN products p ON c.product_id = p.id
    ORDER BY c.created_at DESC LIMIT 8
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<script>window.adminBase = '<?= BASE_URL ?>/admin';</script>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-wrapper">
    <div class="topbar">
        <div class="topbar-title">📊 Dashboard</div>
        <div class="topbar-actions">
            <!-- Maintenance toggle -->
            <button class="maintenance-toggle <?= $maintenanceMode ? 'active' : '' ?>" onclick="toggleMaintenance()" title="Alternar modo mantenimiento">
                <span class="toggle-pill"></span>
                <span>🔧 <?= $maintenanceMode ? 'Mantenimiento Activo' : 'Mantenimiento' ?></span>
            </button>
            <a href="<?= BASE_URL ?>/dashboard.php" target="_blank" class="btn btn-outline btn-sm">↗ Ver Sitio</a>
        </div>
    </div>

    <div class="admin-content">
        <?= showFlash() ?>

        <?php if ($maintenanceMode): ?>
        <div class="flash flash-warning">
            <span class="flash-icon">⚠</span>
            <strong>Modo mantenimiento activo.</strong> El sitio solo es accesible desde este panel de administración.
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background:#eff0fe;">👥</div>
                <div class="stat-info">
                    <div class="stat-value" style="color:#6366f1;"><?= $totalUsers ?></div>
                    <div class="stat-label">Usuarios</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#fef3c7;">📋</div>
                <div class="stat-info">
                    <div class="stat-value" style="color:#d97706;"><?= $totalCommissions ?></div>
                    <div class="stat-label">Total Pedidos</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#dbeafe;">🔵</div>
                <div class="stat-info">
                    <div class="stat-value" style="color:#2563eb;"><?= $pendingComm ?></div>
                    <div class="stat-label">Solicitadas</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#dcfce7;">✅</div>
                <div class="stat-info">
                    <div class="stat-value" style="color:#16a34a;"><?= $completedComm ?></div>
                    <div class="stat-label">Completadas</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background:#fdf4ff;">🛍️</div>
                <div class="stat-info">
                    <div class="stat-value" style="color:#9333ea;"><?= $totalProducts ?></div>
                    <div class="stat-label">Productos</div>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="card">
            <div class="card-header">
                <h2>📋 Pedidos Recientes</h2>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline btn-sm">Ver todos →</a>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Usuario</th>
                            <th>Servicio</th>
                            <th>Estado</th>
                            <th>Pago</th>
                            <th>Fecha</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:2rem;color:#64748b;">Sin pedidos todavía.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($recentOrders as $o):
                            $si = getStatusInfo($o['status']);
                            $pi = getPaymentStatusInfo($o['payment_status']);
                        ?>
                        <tr>
                            <td><strong>#<?= $o['id'] ?></strong></td>
                            <td><?= h($o['username']) ?></td>
                            <td><?= h($o['product_name'] ?? 'Personalizado') ?></td>
                            <td>
                                <span class="status-badge" style="color:<?= $si['text'] ?>;background:<?= $si['bg'] ?>">
                                    <span class="status-dot" style="background:<?= $si['color'] ?>"></span>
                                    <?= $si['label'] ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge" style="color:<?= $pi['text'] ?>;background:<?= $pi['bg'] ?>">
                                    <span class="status-dot" style="background:<?= $pi['color'] ?>"></span>
                                    <?= $pi['label'] ?>
                                </span>
                            </td>
                            <td class="text-muted text-sm"><?= formatDate($o['created_at']) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/order-detail.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-xs">Ver</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
