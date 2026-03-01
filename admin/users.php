<?php
require_once __DIR__ . '/includes/admin_bootstrap.php';
requireAdmin();

$db = getDB();

// Handle actions
$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $email    = trim($_POST['email'] ?? '');

    if ($username && $password) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO users (username, password, email) VALUES (?, ?, ?)")
               ->execute([$username, $hash, $email]);
            flash('success', "Usuario '$username' creado correctamente.");
        } catch (Exception $e) {
            flash('error', 'El nombre de usuario ya existe.');
        }
    }
    redirect(BASE_URL . '/admin/users.php');
}

if ($action === 'edit') {
    $id       = intval($_POST['user_id']);
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $banMsg   = trim($_POST['ban_message'] ?? '');

    try {
        if ($password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("UPDATE users SET username=?, email=?, password=? WHERE id=?")
               ->execute([$username, $email, $hash, $id]);
        } else {
            $db->prepare("UPDATE users SET username=?, email=? WHERE id=?")
               ->execute([$username, $email, $id]);
        }
        if ($banMsg) {
            $db->prepare("UPDATE users SET ban_message=? WHERE id=?")->execute([$banMsg, $id]);
        }
        flash('success', 'Usuario actualizado.');
    } catch (Exception $e) {
        flash('error', 'Error: ' . $e->getMessage());
    }
    redirect(BASE_URL . '/admin/users.php');
}

if ($action === 'ban') {
    $id  = intval($_POST['user_id']);
    $ban = intval($_POST['banned']);
    $db->prepare("UPDATE users SET banned=? WHERE id=?")->execute([$ban, $id]);
    flash('success', $ban ? 'Usuario baneado.' : 'Usuario desbaneado.');
    redirect(BASE_URL . '/admin/users.php');
}

if ($action === 'delete') {
    $id = intval($_POST['user_id']);
    $db->prepare("DELETE FROM commissions WHERE user_id=?")->execute([$id]);
    $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    flash('success', 'Usuario eliminado.');
    redirect(BASE_URL . '/admin/users.php');
}

$search = trim($_GET['q'] ?? '');
if ($search) {
    $stmt = $db->prepare("SELECT * FROM users WHERE username LIKE ? OR email LIKE ? ORDER BY created_at DESC");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC");
}
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Usuarios — Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<script>window.adminBase = '<?= BASE_URL ?>/admin';</script>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-wrapper">
    <div class="topbar">
        <div class="topbar-title">👥 Gestión de Usuarios</div>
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
                <h1>👥 Usuarios</h1>
                <p>Gestiona las cuentas de los clientes.</p>
            </div>
            <button class="btn btn-primary" onclick="openModal('modal-create-user')">
                ➕ Nuevo Usuario
            </button>
        </div>

        <!-- Search -->
        <form method="GET" style="margin-bottom:1.5rem;display:flex;gap:.75rem;">
            <input type="text" name="q" class="form-control" placeholder="Buscar por nombre o email..." value="<?= h($search) ?>" style="max-width:350px;">
            <button type="submit" class="btn btn-outline">🔍 Buscar</button>
            <?php if ($search): ?><a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline">✕ Limpiar</a><?php endif; ?>
        </form>

        <div class="card">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Usuario</th>
                            <th>Email</th>
                            <th>Estado</th>
                            <th>Comisiones</th>
                            <th>Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:2rem;color:#64748b;">No se encontraron usuarios.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($users as $u):
                            $commCount = $db->prepare("SELECT COUNT(*) FROM commissions WHERE user_id = ?");
                            $commCount->execute([$u['id']]);
                            $numComm = $commCount->fetchColumn();
                        ?>
                        <tr>
                            <td class="text-muted text-sm"><?= $u['id'] ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:.75rem;">
                                    <div style="width:34px;height:34px;background:linear-gradient(135deg,#6366f1,#a855f7);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:.8rem;flex-shrink:0;">
                                        <?= strtoupper(substr($u['username'],0,1)) ?>
                                    </div>
                                    <strong><?= h($u['username']) ?></strong>
                                </div>
                            </td>
                            <td class="text-muted"><?= h($u['email'] ?: '—') ?></td>
                            <td>
                                <?php if ($u['banned']): ?>
                                <span class="status-badge" style="color:#b91c1c;background:#fef2f2;">
                                    <span class="status-dot" style="background:#ef4444;"></span> Baneado
                                </span>
                                <?php else: ?>
                                <span class="status-badge" style="color:#15803d;background:#f0fdf4;">
                                    <span class="status-dot" style="background:#22c55e;"></span> Activo
                                </span>
                                <?php endif; ?>
                            </td>
                            <td><?= $numComm ?></td>
                            <td class="text-muted text-sm"><?= formatDate($u['created_at']) ?></td>
                            <td>
                                <div style="display:flex;gap:.35rem;flex-wrap:wrap;">
                                    <button class="btn btn-outline btn-xs" onclick="editUser(<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)">✏️</button>

                                    <?php if ($u['banned']): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="ban">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <input type="hidden" name="banned" value="0">
                                        <button type="submit" class="btn btn-success btn-xs" title="Desbanear">✓ Desbanear</button>
                                    </form>
                                    <?php else: ?>
                                    <button class="btn btn-warning btn-xs" onclick="banUser(<?= $u['id'] ?>)" title="Banear">🚫 Banear</button>
                                    <?php endif; ?>

                                    <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar usuario <?= h($u['username']) ?> y todas sus comisiones? Esta acción no se puede deshacer.')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-xs" title="Eliminar">🗑️</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal-overlay" id="modal-create-user">
    <div class="modal">
        <div class="modal-header">
            <h3>➕ Nuevo Usuario</h3>
            <button class="modal-close" onclick="closeModal('modal-create-user')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nombre de Usuario *</label>
                    <input type="text" name="username" class="form-control" required placeholder="ej: usuario123">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="email@ejemplo.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Contraseña *</label>
                    <input type="password" name="password" class="form-control" required placeholder="Mínimo 6 caracteres">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-create-user')">Cancelar</button>
                <button type="submit" class="btn btn-primary">✅ Crear Usuario</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal-overlay" id="modal-edit-user">
    <div class="modal">
        <div class="modal-header">
            <h3>✏️ Editar Usuario</h3>
            <button class="modal-close" onclick="closeModal('modal-edit-user')">✕</button>
        </div>
        <form method="POST" id="edit-user-form">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="user_id" id="edit-user-id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nombre de Usuario *</label>
                    <input type="text" name="username" id="edit-username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="edit-email" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Nueva Contraseña <span style="font-weight:400;color:#64748b;">(dejar vacío para no cambiar)</span></label>
                    <input type="password" name="password" class="form-control" placeholder="Nueva contraseña...">
                </div>
                <div class="form-group">
                    <label class="form-label">Mensaje de Baneo personalizado</label>
                    <textarea name="ban_message" id="edit-ban-message" class="form-control" rows="3" placeholder="Mensaje que verá el usuario si es baneado..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit-user')">Cancelar</button>
                <button type="submit" class="btn btn-primary">💾 Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- Ban User Modal -->
<div class="modal-overlay" id="modal-ban-user">
    <div class="modal">
        <div class="modal-header">
            <h3>🚫 Banear Usuario</h3>
            <button class="modal-close" onclick="closeModal('modal-ban-user')">✕</button>
        </div>
        <form method="POST" id="ban-user-form">
            <input type="hidden" name="action" value="ban">
            <input type="hidden" name="user_id" id="ban-user-id">
            <input type="hidden" name="banned" value="1">
            <div class="modal-body">
                <p style="margin-bottom:1.25rem;color:#64748b;">El usuario no podrá iniciar sesión y verá el mensaje indicado.</p>
                <div class="form-group">
                    <label class="form-label">Mensaje de Baneo</label>
                    <textarea name="ban_message" id="ban-message-input" class="form-control" rows="3" placeholder="Tu cuenta ha sido suspendida..."><?= h(getSetting('ban_default_message')) ?></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-ban-user')">Cancelar</button>
                <button type="submit" class="btn btn-danger">🚫 Confirmar Baneo</button>
            </div>
        </form>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
function editUser(u) {
    document.getElementById('edit-user-id').value = u.id;
    document.getElementById('edit-username').value = u.username;
    document.getElementById('edit-email').value = u.email || '';
    document.getElementById('edit-ban-message').value = u.ban_message || '';
    openModal('modal-edit-user');
}

function banUser(id) {
    document.getElementById('ban-user-id').value = id;
    openModal('modal-ban-user');
}
</script>
</body>
</html>
