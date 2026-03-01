<?php
require_once __DIR__ . '/includes/admin_bootstrap.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
if (!$id) redirect(BASE_URL . '/admin/orders.php');

$db = getDB();

// Handle updates
$action = $_POST['action'] ?? '';

if ($action === 'update_status') {
    $status  = $_POST['status'] ?? '';
    $payment = $_POST['payment_status'] ?? '';
    $notes   = trim($_POST['admin_notes'] ?? '');
    $db->prepare("UPDATE commissions SET status=?, payment_status=?, admin_notes=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
       ->execute([$status, $payment, $notes, $id]);
    flash('success', 'Pedido actualizado correctamente.');
    redirect(BASE_URL . '/admin/order-detail.php?id=' . $id);
}

if ($action === 'update_description') {
    $desc = trim($_POST['description'] ?? '');
    $db->prepare("UPDATE commissions SET description=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
       ->execute([$desc, $id]);
    flash('success', 'Descripción actualizada.');
    redirect(BASE_URL . '/admin/order-detail.php?id=' . $id);
}

if ($action === 'add_phase') {
    $title = trim($_POST['phase_title'] ?? '');
    $desc  = trim($_POST['phase_desc'] ?? '');
    if ($title) {
        $db->prepare("INSERT INTO commission_phases (commission_id, title, description) VALUES (?, ?, ?)")
           ->execute([$id, $title, $desc]);
        flash('success', 'Fase/actualización añadida.');
    }
    redirect(BASE_URL . '/admin/order-detail.php?id=' . $id);
}

if ($action === 'delete_phase') {
    $phaseId = intval($_POST['phase_id']);
    $db->prepare("DELETE FROM commission_phases WHERE id=? AND commission_id=?")->execute([$phaseId, $id]);
    flash('success', 'Fase eliminada.');
    redirect(BASE_URL . '/admin/order-detail.php?id=' . $id);
}

// Get commission
$stmt = $db->prepare("
    SELECT c.*, u.username, u.email, p.name as product_name, p.current_price
    FROM commissions c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN products p ON c.product_id = p.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$c = $stmt->fetch();

if (!$c) {
    flash('error', 'Pedido no encontrado.');
    redirect(BASE_URL . '/admin/orders.php');
}

// Get phases
$phases = $db->prepare("SELECT * FROM commission_phases WHERE commission_id = ? ORDER BY created_at ASC");
$phases->execute([$id]);
$phases = $phases->fetchAll();

// Get user messages
$msgStmt = $db->prepare("SELECT um.*, u.username FROM user_messages um JOIN users u ON u.id = um.user_id WHERE um.commission_id = ? ORDER BY um.created_at ASC");
$msgStmt->execute([$id]);
$userMessages = $msgStmt->fetchAll();

// Mark unread messages as read
$db->prepare("UPDATE user_messages SET read_at = CURRENT_TIMESTAMP WHERE commission_id = ? AND read_at IS NULL")->execute([$id]);
$unreadCount = count(array_filter($userMessages, fn($m) => !$m['read_at']));

$si = getStatusInfo($c['status']);
$pi = getPaymentStatusInfo($c['payment_status']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pedido #<?= $id ?> — Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<script>window.adminBase = '<?= BASE_URL ?>/admin';</script>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-wrapper">
    <div class="topbar">
        <div class="topbar-title">📂 Pedido #<?= $id ?></div>
        <div class="topbar-actions">
            <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline btn-sm">← Volver</a>
            <button class="maintenance-toggle <?= getSetting('maintenance_mode') === '1' ? 'active' : '' ?>" onclick="toggleMaintenance()">
                <span class="toggle-pill"></span>
                <span>🔧 Mantenimiento</span>
            </button>
        </div>
    </div>

    <div class="admin-content">
        <?= showFlash() ?>

        <!-- Header -->
        <div style="background:white;border:1px solid #e2e8f0;border-radius:12px;padding:1.5rem;margin-bottom:1.5rem;display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
            <div>
                <div style="font-size:.8rem;color:#64748b;text-transform:uppercase;letter-spacing:.05em;font-weight:700;margin-bottom:.5rem;">Comisión</div>
                <div style="font-size:1.75rem;font-weight:800;">#<?= $id ?></div>
                <div style="color:#64748b;margin-top:.25rem;">
                    👤 <a href="<?= BASE_URL ?>/admin/orders.php?user=<?= urlencode($c['username']) ?>" style="color:#6366f1;font-weight:600;"><?= h($c['username']) ?></a>
                    <?php if ($c['email']): ?> · <?= h($c['email']) ?><?php endif; ?>
                </div>
                <div style="color:#94a3b8;font-size:.85rem;margin-top:.25rem;">
                    📅 <?= formatDate($c['created_at']) ?> · Actualizado: <?= formatDate($c['updated_at']) ?>
                </div>
                <?php if ($c['product_name']): ?>
                <div style="margin-top:.5rem;color:#64748b;">🛍️ Servicio: <strong><?= h($c['product_name']) ?></strong>
                    <?php if ($c['current_price']): ?>— €<?= number_format($c['current_price'], 2) ?><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <div style="display:flex;flex-direction:column;gap:.5rem;align-items:flex-end;">
                <span class="status-badge" style="color:<?= $si['text'] ?>;background:<?= $si['bg'] ?>;font-size:.9rem;padding:.4rem 1rem;">
                    <span class="status-dot" style="background:<?= $si['color'] ?>"></span>
                    <?= $si['label'] ?>
                </span>
                <span class="status-badge" style="color:<?= $pi['text'] ?>;background:<?= $pi['bg'] ?>;font-size:.9rem;padding:.4rem 1rem;">
                    <span class="status-dot" style="background:<?= $pi['color'] ?>"></span>
                    <?= $pi['label'] ?>
                </span>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;" class="responsive-grid">

            <!-- Left column -->
            <div>
                <!-- Update Status -->
                <div class="card">
                    <div class="card-header">
                        <h3>🔄 Cambiar Estado</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_status">
                            <div class="form-group">
                                <label class="form-label">Estado de la Comisión</label>
                                <select name="status" class="form-control">
                                    <option value="requested"   <?= $c['status']==='requested'   ?'selected':'' ?>>🔵 Comisión Solicitada</option>
                                    <option value="in_progress" <?= $c['status']==='in_progress' ?'selected':'' ?>>🟢 Comisión en Curso</option>
                                    <option value="in_review"   <?= $c['status']==='in_review'   ?'selected':'' ?>>🟡 Comisión en Revisión</option>
                                    <option value="cancelled"   <?= $c['status']==='cancelled'   ?'selected':'' ?>>🔴 Comisión Cancelada</option>
                                    <option value="completed"   <?= $c['status']==='completed'   ?'selected':'' ?>>🟣 Comisión Completada</option>
                                    <option value="paused"      <?= $c['status']==='paused'      ?'selected':'' ?>>🟠 Comisión Pausada</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Estado del Pago</label>
                                <select name="payment_status" class="form-control">
                                    <option value="awaiting"   <?= $c['payment_status']==='awaiting'   ?'selected':'' ?>>🔵 A la Espera de Pago</option>
                                    <option value="processing" <?= $c['payment_status']==='processing' ?'selected':'' ?>>🟡 Procesando Pago</option>
                                    <option value="completed"  <?= $c['payment_status']==='completed'  ?'selected':'' ?>>🟢 Pago Completado</option>
                                    <option value="rejected"   <?= $c['payment_status']==='rejected'   ?'selected':'' ?>>🔴 Pago Rechazado / Reembolsado</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Notas del Equipo <span style="font-weight:400;color:#64748b;">(visible para el cliente)</span></label>
                                <textarea name="admin_notes" class="form-control" rows="4" placeholder="Mensajes, notas o información adicional para el cliente..."><?= h($c['admin_notes']) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">💾 Guardar Cambios</button>
                        </form>
                    </div>
                </div>

                <!-- Description -->
                <div class="card">
                    <div class="card-header">
                        <h3>📝 Descripción del Cliente</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_description">
                            <div class="form-group">
                                <textarea name="description" class="form-control" rows="8"><?= h($c['description']) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-outline" style="width:100%;justify-content:center;">📝 Actualizar Descripción</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right column — Phases + User Messages -->
            <div>
                <!-- User Messages from client -->
                <?php if (!empty($userMessages)): ?>
                <div class="card" style="border-color:#bfdbfe;margin-bottom:1.5rem;">
                    <div class="card-header" style="background:#eff6ff;">
                        <h3 style="color:#1d4ed8;">✉️ Mensajes del Cliente
                            <?php if ($unreadCount > 0): ?>
                            <span style="background:#ef4444;color:white;border-radius:20px;padding:.1rem .6rem;font-size:.72rem;font-weight:800;margin-left:.4rem;"><?= $unreadCount ?> nuevo<?= $unreadCount !== 1 ? 's' : '' ?></span>
                            <?php endif; ?>
                        </h3>
                        <span style="font-size:.8rem;color:#3b82f6;font-weight:500;"><?= count($userMessages) ?> mensaje<?= count($userMessages) !== 1 ? 's' : '' ?></span>
                    </div>
                    <div class="card-body">
                        <div style="display:flex;flex-direction:column;gap:.75rem;">
                            <?php foreach ($userMessages as $um): ?>
                            <div style="background:<?= $um['read_at'] ? '#f8fafc' : '#eff6ff' ?>;border:1px solid <?= $um['read_at'] ? '#e2e8f0' : '#bfdbfe' ?>;border-radius:10px;padding:1rem 1.1rem;">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem;gap:.5rem;">
                                    <div style="display:flex;align-items:center;gap:.5rem;">
                                        <div style="width:26px;height:26px;background:linear-gradient(135deg,#6366f1,#a855f7);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:.7rem;font-weight:800;flex-shrink:0;"><?= strtoupper(substr($um['username'],0,1)) ?></div>
                                        <strong style="font-size:.85rem;color:#1e293b;"><?= h($um['username']) ?></strong>
                                    </div>
                                    <span style="font-size:.75rem;color:#94a3b8;"><?= formatDate($um['created_at']) ?></span>
                                </div>
                                <div style="font-size:.9rem;color:#1e293b;line-height:1.65;padding-left:2rem;"><?= nl2br(h($um['message'])) ?></div>
                                <?php if (!$um['read_at']): ?>
                                <div style="margin-top:.4rem;padding-left:2rem;font-size:.75rem;color:#3b82f6;font-weight:600;">🔵 Nuevo</div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h3>📌 Registro de Cambios / Fases</h3>
                        <button class="btn btn-primary btn-sm" onclick="openModal('modal-add-phase')">➕ Añadir</button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($phases)): ?>
                        <div style="text-align:center;padding:2rem;color:#94a3b8;">
                            <div style="font-size:2.5rem;margin-bottom:.75rem;">📝</div>
                            <p>Sin fases todavía. Añade actualizaciones sobre el progreso de la comisión.</p>
                        </div>
                        <?php else: ?>
                        <div class="phases-timeline">
                            <?php foreach (array_reverse($phases) as $phase): ?>
                            <div class="phase-item">
                                <div class="phase-dot"></div>
                                <div class="phase-card" style="flex:1;">
                                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem;">
                                        <h4><?= h($phase['title']) ?></h4>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar esta fase?')">
                                            <input type="hidden" name="action" value="delete_phase">
                                            <input type="hidden" name="phase_id" value="<?= $phase['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-xs" title="Eliminar">🗑️</button>
                                        </form>
                                    </div>
                                    <?php if ($phase['description']): ?>
                                    <p><?= nl2br(h($phase['description'])) ?></p>
                                    <?php endif; ?>
                                    <div class="phase-date">📅 <?= formatDate($phase['created_at']) ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Phase Modal -->
<div class="modal-overlay" id="modal-add-phase">
    <div class="modal">
        <div class="modal-header">
            <h3>📌 Añadir Fase / Actualización</h3>
            <button class="modal-close" onclick="closeModal('modal-add-phase')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_phase">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Título de la Fase *</label>
                    <input type="text" name="phase_title" class="form-control" required placeholder="ej: Boceto inicial enviado, Revisión completada...">
                </div>
                <div class="form-group">
                    <label class="form-label">Descripción <span style="font-weight:400;color:#64748b;">(opcional)</span></label>
                    <textarea name="phase_desc" class="form-control" rows="4" placeholder="Detalles adicionales sobre esta actualización..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-add-phase')">Cancelar</button>
                <button type="submit" class="btn btn-primary">📌 Añadir Fase</button>
            </div>
        </form>
    </div>
</div>

<style>
.responsive-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
@media (max-width: 900px) { .responsive-grid { grid-template-columns: 1fr; } }
.phases-timeline { position:relative;padding-left:1.5rem; }
.phases-timeline::before { content:'';position:absolute;left:7px;top:0;bottom:0;width:2px;background:#e2e8f0; }
.phase-item { position:relative;margin-bottom:1.25rem;display:flex;gap:.75rem; }
.phase-dot { position:absolute;left:-1.5rem;top:.35rem;width:14px;height:14px;background:#6366f1;border-radius:50%;border:2px solid white;box-shadow:0 0 0 2px #6366f1;flex-shrink:0; }
.phase-card { background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:1rem 1.25rem; }
.phase-card h4 { font-weight:700;font-size:.9rem;margin-bottom:.3rem; }
.phase-card p   { font-size:.85rem;color:#64748b; }
.phase-date     { font-size:.75rem;color:#94a3b8;margin-top:.5rem; }
</style>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
