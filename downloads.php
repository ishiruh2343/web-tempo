<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
checkMaintenance();

$user = getCurrentUser();
$db = getDB();

// Get files assigned to this user
$stmt = $db->prepare("
    SELECT f.*, uf.assigned_at
    FROM user_files uf
    JOIN files f ON uf.file_id = f.id
    WHERE uf.user_id = ?
    ORDER BY uf.assigned_at DESC
");
$stmt->execute([$user['id']]);
$files = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h(getSetting('site_title')) ?> — Descargas</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
.files-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.25rem;
    margin-top: 1.5rem;
}

.file-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    box-shadow: var(--shadow);
    transition: transform .2s, box-shadow .2s;
}
.file-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-lg);
}

.file-icon-wrap {
    width: 56px;
    height: 56px;
    background: linear-gradient(135deg, #e0e7ff, #f3e8ff);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.75rem;
    flex-shrink: 0;
}

.file-info { flex: 1; }
.file-name { font-weight: 700; font-size: 1rem; color: var(--text); word-break: break-all; margin-bottom: .3rem; }
.file-meta { font-size: .8rem; color: var(--text-muted); display: flex; gap: .75rem; flex-wrap: wrap; }
.file-desc { font-size: .875rem; color: var(--text-muted); margin-top: .4rem; line-height: 1.5; }

.btn-download {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: .5rem;
    padding: .65rem 1.25rem;
    background: linear-gradient(135deg, var(--primary), #7c3aed);
    color: white;
    border-radius: var(--radius-sm);
    font-weight: 700;
    font-size: .9rem;
    text-decoration: none;
    transition: all .2s;
    margin-top: auto;
}
.btn-download:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 16px rgba(99,102,241,.35);
    color: white;
}

.assigned-badge {
    font-size: .75rem;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    gap: .3rem;
}
</style>
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1>📥 Mis Descargas</h1>
            <p>Archivos disponibles para ti de tus comisiones completadas.</p>
        </div>
    </div>

    <?= showFlash() ?>

    <?php if (empty($files)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <h3>Sin archivos disponibles</h3>
            <p>Cuando tu comisión esté completada, el equipo pondrá aquí tus archivos para descargar.</p>
            <a href="<?= BASE_URL ?>/my-commissions.php" class="btn btn-primary">Ver mis comisiones</a>
        </div>
    </div>
    <?php else: ?>

    <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:1rem 1.25rem;margin-bottom:1.5rem;font-size:.9rem;color:#1d4ed8;display:flex;align-items:center;gap:.75rem;">
        <span style="font-size:1.1rem;">💡</span>
        <span>Tienes <strong><?= count($files) ?></strong> archivo<?= count($files) !== 1 ? 's' : '' ?> disponible<?= count($files) !== 1 ? 's' : '' ?> para descargar.</span>
    </div>

    <div class="files-grid">
        <?php foreach ($files as $f): ?>
        <div class="file-card">
            <div style="display:flex;gap:1rem;align-items:flex-start;">
                <div class="file-icon-wrap"><?= getFileIcon($f['mime_type'] ?? '') ?></div>
                <div class="file-info">
                    <div class="file-name"><?= h($f['original_name']) ?></div>
                    <div class="file-meta">
                        <span>📦 <?= formatBytes($f['file_size']) ?></span>
                        <span>📅 <?= formatDate($f['assigned_at']) ?></span>
                    </div>
                    <?php if ($f['description']): ?>
                    <div class="file-desc"><?= nl2br(h($f['description'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/download-file.php?id=<?= $f['id'] ?>" class="btn-download">
                ⬇️ Descargar archivo
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
