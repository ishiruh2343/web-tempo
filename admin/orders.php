<?php
require_once __DIR__ . '/includes/admin_bootstrap.php';
requireAdmin();

$db = getDB();

// Build filters
$filterUser   = trim($_GET['user'] ?? '');
$filterId     = intval($_GET['id'] ?? 0);
$filterStatus = $_GET['status'] ?? '';
$filterPay    = $_GET['payment'] ?? '';

$where = ['1=1'];
$params = [];

if ($filterUser) {
    $where[] = 'u.username LIKE ?';
    $params[] = "%$filterUser%";
}
if ($filterId) {
    $where[] = 'c.id = ?';
    $params[] = $filterId;
}
if ($filterStatus) {
    $where[] = 'c.status = ?';
    $params[] = $filterStatus;
}
if ($filterPay) {
    $where[] = 'c.payment_status = ?';
    $params[] = $filterPay;
}

$whereStr = implode(' AND ', $where);
$stmt = $db->prepare("
    SELECT c.*, u.username, p.name as product_name,
           (SELECT COUNT(*) FROM user_messages um WHERE um.commission_id = c.id AND um.read_at IS NULL) as unread_msgs
    FROM commissions c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN products p ON c.product_id = p.id
    WHERE $whereStr
    ORDER BY c.created_at DESC
");
$stmt->execute($params);
$commissions = $stmt->fetchAll();

$users = $db->query("SELECT id, username FROM users ORDER BY username")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pedidos — Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<script>window.adminBase = '<?= BASE_URL ?>/admin';</script>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-wrapper">
    <div class="topbar">
        <div class="topbar-title">📋 Gestor de Pedidos</div>
        <div class="topbar-actions">
            <button class="maintenance-toggle <?= getSetting('maintenance_mode') === '1' ? 'active' : '' ?>" onclick="toggleMaintenance()">
                <span class="toggle-pill"></span>
                <span>🔧 Mantenimiento</span>
            </button>
        </div>
    </div>

    <div class="admin-content">
        <?= showFlash() ?>

        <div class="page-header">
            <div>
                <h1>📋 Pedidos</h1>
                <p><?= count($commissions) ?> comision<?= count($commissions) !== 1 ? 'es' : '' ?> encontrada<?= count($commissions) !== 1 ? 's' : '' ?>.</p>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" class="filter-bar">
            <div class="form-group">
                <label class="form-label">ID de Pedido</label>
                <input type="number" name="id" class="form-control" placeholder="ej: 42" value="<?= $filterId ?: '' ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Usuario</label>
                <input type="text" name="user" class="form-control" placeholder="Nombre de usuario..." value="<?= h($filterUser) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Estado Comisión</label>
                <select name="status" class="form-control">
                    <option value="">Todos</option>
                    <option value="requested"   <?= $filterStatus==='requested'   ?'selected':'' ?>>🔵 Solicitada</option>
                    <option value="in_progress" <?= $filterStatus==='in_progress' ?'selected':'' ?>>🟢 En Curso</option>
                    <option value="in_review"   <?= $filterStatus==='in_review'   ?'selected':'' ?>>🟡 En Revisión</option>
                    <option value="cancelled"   <?= $filterStatus==='cancelled'   ?'selected':'' ?>>🔴 Cancelada</option>
                    <option value="completed"   <?= $filterStatus==='completed'   ?'selected':'' ?>>🟣 Completada</option>
                    <option value="paused"      <?= $filterStatus==='paused'      ?'selected':'' ?>>🟠 Pausada</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Estado Pago</label>
                <select name="payment" class="form-control">
                    <option value="">Todos</option>
                    <option value="awaiting"   <?= $filterPay==='awaiting'   ?'selected':'' ?>>🔵 Esperando</option>
                    <option value="processing" <?= $filterPay==='processing' ?'selected':'' ?>>🟡 Procesando</option>
                    <option value="completed"  <?= $filterPay==='completed'  ?'selected':'' ?>>🟢 Completado</option>
                    <option value="rejected"   <?= $filterPay==='rejected'   ?'selected':'' ?>>🔴 Rechazado</option>
                </select>
            </div>
            <div style="display:flex;gap:.5rem;align-self:flex-end;">
                <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline">✕ Limpiar</a>
            </div>
        </form>

        <!-- Legend -->
        <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1.5rem;">
            <?php
            $statuses = ['requested','in_progress','in_review','cancelled','completed','paused'];
            foreach ($statuses as $s):
                $si = getStatusInfo($s);
            ?>
            <span class="status-badge" style="color:<?= $si['text'] ?>;background:<?= $si['bg'] ?>">
                <span class="status-dot" style="background:<?= $si['color'] ?>"></span>
                <?= $si['label'] ?>
            </span>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Usuario</th>
                            <th>Servicio</th>
                            <th>Estado Comisión</th>
                            <th>Estado Pago</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($commissions)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:2rem;color:#64748b;">No se encontraron pedidos con los filtros aplicados.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($commissions as $c):
                            $si = getStatusInfo($c['status']);
                            $pi = getPaymentStatusInfo($c['payment_status']);
                        ?>
                        <tr>
                            <td><strong>#<?= $c['id'] ?></strong></td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/orders.php?user=<?= urlencode($c['username']) ?>" style="color:#6366f1;font-weight:600;">
                                    <?= h($c['username']) ?>
                                </a>
                            </td>
                            <td><?= h($c['product_name'] ?? 'Personalizado') ?></td>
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
                            <td class="text-muted text-sm"><?= formatDate($c['created_at']) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/order-detail.php?id=<?= $c['id'] ?>" class="btn btn-primary btn-xs">📂 Abrir</a>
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
