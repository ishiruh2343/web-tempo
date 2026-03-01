<?php
require_once __DIR__ . '/includes/admin_bootstrap.php';
requireAdmin();

$db = getDB();

$uploadDir = PROJECT_ROOT . '/assets/uploads/files/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$action = $_POST['action'] ?? '';

// ---- UPLOAD FILE ----
if ($action === 'upload') {
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $file        = $_FILES['file'];
        $origName    = $file['name'];
        $mimeType    = mime_content_type($file['tmp_name']) ?: $file['type'];
        $size        = $file['size'];
        $description = trim($_POST['description'] ?? '');
        $ext         = pathinfo($origName, PATHINFO_EXTENSION);
        $storedName  = uniqid('file_') . ($ext ? '.' . $ext : '');

        if (move_uploaded_file($file['tmp_name'], $uploadDir . $storedName)) {
            $db->prepare("INSERT INTO files (original_name, stored_name, file_size, mime_type, description) VALUES (?,?,?,?,?)")
               ->execute([$origName, $storedName, $size, $mimeType, $description]);
            flash('success', "Archivo '$origName' subido correctamente.");
        } else {
            flash('error', 'Error al mover el archivo. Verifica los permisos de la carpeta uploads/files/.');
        }
    } else {
        $errorCodes = [1=>'Demasiado grande (php.ini)',2=>'Demasiado grande (formulario)',3=>'Subida incompleta',4=>'No se seleccionó archivo'];
        flash('error', 'Error de subida: ' . ($errorCodes[$_FILES['file']['error'] ?? 4] ?? 'Desconocido'));
    }
    redirect(BASE_URL . '/admin/files.php');
}

// ---- DELETE FILE ----
if ($action === 'delete_file') {
    $fid = intval($_POST['file_id']);
    $stmt = $db->prepare("SELECT stored_name FROM files WHERE id=?");
    $stmt->execute([$fid]);
    $f = $stmt->fetch();
    if ($f) {
        @unlink($uploadDir . $f['stored_name']);
        $db->prepare("DELETE FROM user_files WHERE file_id=?")->execute([$fid]);
        $db->prepare("DELETE FROM files WHERE id=?")->execute([$fid]);
        flash('success', 'Archivo eliminado.');
    }
    redirect(BASE_URL . '/admin/files.php');
}

// ---- ASSIGN FILE TO USER ----
if ($action === 'assign') {
    $fileId = intval($_POST['file_id']);
    $userId = intval($_POST['user_id']);
    try {
        $db->prepare("INSERT OR IGNORE INTO user_files (user_id, file_id) VALUES (?,?)")->execute([$userId, $fileId]);
        flash('success', 'Archivo asignado al usuario.');
    } catch (Exception $e) {
        flash('error', 'Error al asignar: ' . $e->getMessage());
    }
    redirect(BASE_URL . '/admin/files.php?tab=assign&file_id=' . $fileId);
}

// ---- REVOKE FILE FROM USER ----
if ($action === 'revoke') {
    $fileId = intval($_POST['file_id']);
    $userId = intval($_POST['user_id']);
    $db->prepare("DELETE FROM user_files WHERE user_id=? AND file_id=?")->execute([$userId, $fileId]);
    flash('success', 'Acceso revocado.');
    redirect(BASE_URL . '/admin/files.php?tab=assign&file_id=' . $fileId);
}

// ---- DATA ----
$files = $db->query("SELECT f.*, COUNT(uf.user_id) as assigned_count FROM files f LEFT JOIN user_files uf ON uf.file_id = f.id GROUP BY f.id ORDER BY f.uploaded_at DESC")->fetchAll();
$users = $db->query("SELECT id, username FROM users ORDER BY username")->fetchAll();

// For assignment tab
$activeTab   = $_GET['tab'] ?? 'files';
$activeFileId = intval($_GET['file_id'] ?? 0);
$activeFile  = null;
$assignedUsers = [];
$availableUsers = [];

if ($activeTab === 'assign' && $activeFileId) {
    $stmt = $db->prepare("SELECT * FROM files WHERE id=?");
    $stmt->execute([$activeFileId]);
    $activeFile = $stmt->fetch();

    $stmt = $db->prepare("SELECT u.* FROM users u JOIN user_files uf ON uf.user_id = u.id WHERE uf.file_id=? ORDER BY u.username");
    $stmt->execute([$activeFileId]);
    $assignedUsers = $stmt->fetchAll();
    $assignedIds = array_column($assignedUsers, 'id');

    $availableUsers = array_filter($users, fn($u) => !in_array($u['id'], $assignedIds));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Archivos — Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<script>window.adminBase = '<?= BASE_URL ?>/admin';</script>
<style>
.file-row-icon { font-size: 1.5rem; line-height: 1; }
.upload-zone {
    border: 2px dashed #c7d2fe;
    border-radius: 12px;
    padding: 2.5rem;
    text-align: center;
    background: #f5f3ff;
    cursor: pointer;
    transition: all .2s;
}
.upload-zone:hover, .upload-zone.drag-over {
    border-color: #6366f1;
    background: #ede9fe;
}
.upload-zone .uz-icon { font-size: 3rem; margin-bottom: .75rem; }
.upload-zone p { color: #64748b; font-size: .9rem; }
.upload-zone strong { color: #4f46e5; }
.user-chip {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 20px;
    padding: .3rem .85rem;
    font-size: .85rem;
    font-weight: 600;
    color: #15803d;
}
.user-chip-avatar {
    width: 22px; height: 22px;
    background: linear-gradient(135deg, #6366f1, #a855f7);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: white; font-size: .7rem; font-weight: 700;
}
</style>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-wrapper">
    <div class="topbar">
        <div class="topbar-title">📁 Gestor de Archivos</div>
        <div class="topbar-actions">
            <button class="maintenance-toggle <?= getSetting('maintenance_mode') === '1' ? 'active' : '' ?>" onclick="toggleMaintenance()">
                <span class="toggle-pill"></span><span>🔧 Mantenimiento</span>
            </button>
        </div>
    </div>

    <div class="admin-content">
        <?= showFlash() ?>

        <!-- TABS -->
        <div class="tabs" style="margin-bottom:1.5rem;">
            <button class="tab-btn <?= $activeTab === 'files' ? 'active' : '' ?>" onclick="window.location='<?= BASE_URL ?>/admin/files.php?tab=files'">
                📁 Archivos Subidos (<?= count($files) ?>)
            </button>
            <button class="tab-btn <?= $activeTab === 'upload' ? 'active' : '' ?>" onclick="window.location='<?= BASE_URL ?>/admin/files.php?tab=upload'">
                ⬆️ Subir Archivo
            </button>
            <?php if ($activeTab === 'assign' && $activeFile): ?>
            <button class="tab-btn active">
                👤 Asignar: <?= h($activeFile['original_name']) ?>
            </button>
            <?php endif; ?>
        </div>

        <!-- ===== FILES TAB ===== -->
        <?php if ($activeTab === 'files'): ?>

        <div class="card">
            <div class="card-header">
                <h2>📁 Todos los Archivos</h2>
                <a href="<?= BASE_URL ?>/admin/files.php?tab=upload" class="btn btn-primary btn-sm">⬆️ Subir nuevo</a>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Archivo</th>
                            <th>Tamaño</th>
                            <th>Tipo</th>
                            <th>Descripción</th>
                            <th>Asignado a</th>
                            <th>Subido</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($files)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:2.5rem;color:#94a3b8;">
                            <div style="font-size:2rem;margin-bottom:.5rem;">📭</div>
                            No hay archivos. <a href="<?= BASE_URL ?>/admin/files.php?tab=upload">Sube el primero</a>.
                        </td></tr>
                        <?php endif; ?>
                        <?php foreach ($files as $f): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:.75rem;">
                                    <span class="file-row-icon"><?= getFileIcon($f['mime_type'] ?? '') ?></span>
                                    <div>
                                        <div style="font-weight:700;font-size:.9rem;max-width:200px;word-break:break-all;"><?= h($f['original_name']) ?></div>
                                        <div style="font-size:.75rem;color:#94a3b8;">#<?= $f['id'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-sm text-muted"><?= formatBytes($f['file_size']) ?></td>
                            <td class="text-sm text-muted"><?= h($f['mime_type'] ?: '—') ?></td>
                            <td class="text-sm text-muted" style="max-width:180px;"><?= h($f['description'] ?: '—') ?></td>
                            <td>
                                <span style="font-weight:700;color:<?= $f['assigned_count'] > 0 ? '#6366f1' : '#94a3b8' ?>">
                                    <?= $f['assigned_count'] ?> usuario<?= $f['assigned_count'] !== '1' ? 's' : '' ?>
                                </span>
                            </td>
                            <td class="text-sm text-muted"><?= formatDate($f['uploaded_at']) ?></td>
                            <td>
                                <div style="display:flex;gap:.35rem;">
                                    <a href="<?= BASE_URL ?>/admin/files.php?tab=assign&file_id=<?= $f['id'] ?>" class="btn btn-primary btn-xs">👥 Asignar</a>
                                    <form method="POST" onsubmit="return confirm('¿Eliminar este archivo? Se revocará el acceso de todos los usuarios.')">
                                        <input type="hidden" name="action" value="delete_file">
                                        <input type="hidden" name="file_id" value="<?= $f['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-xs">🗑️</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ===== UPLOAD TAB ===== -->
        <?php elseif ($activeTab === 'upload'): ?>

        <div class="card" style="max-width:680px;">
            <div class="card-header">
                <h2>⬆️ Subir Nuevo Archivo</h2>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" id="upload-form">
                    <input type="hidden" name="action" value="upload">

                    <div class="form-group">
                        <label class="form-label">Archivo *</label>
                        <div class="upload-zone" id="drop-zone" onclick="document.getElementById('file-input').click()">
                            <div class="uz-icon">📁</div>
                            <p><strong>Haz clic para seleccionar</strong> o arrastra aquí</p>
                            <p style="margin-top:.3rem;font-size:.8rem;">Cualquier formato · Máximo <?= ini_get('upload_max_filesize') ?></p>
                            <div id="file-chosen" style="margin-top:1rem;display:none;font-weight:700;color:#4f46e5;"></div>
                        </div>
                        <input type="file" name="file" id="file-input" required style="display:none;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Descripción <span style="font-weight:400;color:#64748b;">(opcional)</span></label>
                        <textarea name="description" class="form-control" rows="3" placeholder="ej: Archivos finales de la comisión en alta resolución, incluye PSD y PNG..."></textarea>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:.75rem;margin-top:1rem;">
                        <a href="<?= BASE_URL ?>/admin/files.php" class="btn btn-outline">Cancelar</a>
                        <button type="submit" class="btn btn-primary btn-lg">⬆️ Subir Archivo</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ===== ASSIGN TAB ===== -->
        <?php elseif ($activeTab === 'assign' && $activeFile): ?>

        <div class="page-header">
            <div>
                <h1 style="display:flex;align-items:center;gap:.75rem;">
                    <span><?= getFileIcon($activeFile['mime_type'] ?? '') ?></span>
                    <?= h($activeFile['original_name']) ?>
                </h1>
                <p><?= formatBytes($activeFile['file_size']) ?> · <?= h($activeFile['mime_type'] ?: 'Archivo') ?> · Subido <?= formatDate($activeFile['uploaded_at']) ?></p>
            </div>
            <a href="<?= BASE_URL ?>/admin/files.php" class="btn btn-outline">← Volver</a>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;" class="responsive-grid">

            <!-- Assign to user -->
            <div class="card">
                <div class="card-header">
                    <h3>➕ Dar Acceso a Usuario</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($availableUsers)): ?>
                    <p style="color:#64748b;text-align:center;padding:1rem;">Todos los usuarios ya tienen acceso a este archivo.</p>
                    <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="assign">
                        <input type="hidden" name="file_id" value="<?= $activeFileId ?>">
                        <div class="form-group">
                            <label class="form-label">Selecciona un usuario</label>
                            <select name="user_id" class="form-control" required>
                                <option value="">— Seleccionar usuario —</option>
                                <?php foreach ($availableUsers as $u): ?>
                                <option value="<?= $u['id'] ?>"><?= h($u['username']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success">✅ Dar Acceso</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Assigned users -->
            <div class="card">
                <div class="card-header">
                    <h3>👥 Usuarios con Acceso (<?= count($assignedUsers) ?>)</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($assignedUsers)): ?>
                    <p style="color:#94a3b8;text-align:center;padding:1rem;">Ningún usuario tiene acceso todavía.</p>
                    <?php else: ?>
                    <div style="display:flex;flex-direction:column;gap:.75rem;">
                        <?php foreach ($assignedUsers as $u): ?>
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:.75rem 1rem;background:#f8fafc;border-radius:8px;border:1px solid #e2e8f0;">
                            <div style="display:flex;align-items:center;gap:.75rem;">
                                <div class="user-chip-avatar"><?= strtoupper(substr($u['username'], 0, 1)) ?></div>
                                <span style="font-weight:600;"><?= h($u['username']) ?></span>
                            </div>
                            <form method="POST" onsubmit="return confirm('¿Revocar acceso de <?= h($u['username']) ?>?')">
                                <input type="hidden" name="action" value="revoke">
                                <input type="hidden" name="file_id" value="<?= $activeFileId ?>">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-xs">✕ Revocar</button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>
</div>

<style>
.responsive-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; }
@media (max-width:900px) { .responsive-grid { grid-template-columns:1fr; } }
</style>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
// Drag & drop upload zone
const zone = document.getElementById('drop-zone');
const input = document.getElementById('file-input');
const chosen = document.getElementById('file-chosen');

if (zone && input) {
    input.addEventListener('change', () => {
        if (input.files[0]) {
            chosen.textContent = '✓ ' + input.files[0].name;
            chosen.style.display = 'block';
        }
    });
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => {
        e.preventDefault();
        zone.classList.remove('drag-over');
        if (e.dataTransfer.files[0]) {
            // Create DataTransfer to assign to file input
            const dt = new DataTransfer();
            dt.items.add(e.dataTransfer.files[0]);
            input.files = dt.files;
            chosen.textContent = '✓ ' + e.dataTransfer.files[0].name;
            chosen.style.display = 'block';
        }
    });
}
</script>
</body>
</html>
