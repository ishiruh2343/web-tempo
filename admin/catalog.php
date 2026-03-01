<?php
require_once __DIR__ . '/includes/admin_bootstrap.php';
requireAdmin();

$db = getDB();

$action = $_POST['action'] ?? '';

// Handle image upload
function handleImageUpload($inputName) {
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) return null;
    $file = $_FILES[$inputName];
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed)) return null;
    if ($file['size'] > 5 * 1024 * 1024) return null;
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('prod_') . '.' . strtolower($ext);
    $uploadDir = dirname(__DIR__) . '/assets/uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return $filename;
    }
    return null;
}

if ($action === 'create') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $basePrice   = floatval($_POST['base_price'] ?? 0);
    $currPrice   = floatval($_POST['current_price'] ?? 0);
    $active      = isset($_POST['active']) ? 1 : 0;
    $image       = handleImageUpload('image');

    if ($name) {
        $db->prepare("INSERT INTO products (name, description, image, base_price, current_price, active) VALUES (?,?,?,?,?,?)")
           ->execute([$name, $description, $image, $basePrice, $currPrice, $active]);
        flash('success', "Producto '$name' creado.");
    }
    redirect(BASE_URL . '/admin/catalog.php');
}

if ($action === 'edit') {
    $pid         = intval($_POST['product_id']);
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $basePrice   = floatval($_POST['base_price'] ?? 0);
    $currPrice   = floatval($_POST['current_price'] ?? 0);
    $active      = isset($_POST['active']) ? 1 : 0;
    $image       = handleImageUpload('image');

    if ($image) {
        $db->prepare("UPDATE products SET name=?,description=?,image=?,base_price=?,current_price=?,active=? WHERE id=?")
           ->execute([$name, $description, $image, $basePrice, $currPrice, $active, $pid]);
    } else {
        $db->prepare("UPDATE products SET name=?,description=?,base_price=?,current_price=?,active=? WHERE id=?")
           ->execute([$name, $description, $basePrice, $currPrice, $active, $pid]);
    }
    flash('success', 'Producto actualizado.');
    redirect(BASE_URL . '/admin/catalog.php');
}

if ($action === 'delete') {
    $pid = intval($_POST['product_id']);
    $db->prepare("DELETE FROM products WHERE id=?")->execute([$pid]);
    flash('success', 'Producto eliminado.');
    redirect(BASE_URL . '/admin/catalog.php');
}

if ($action === 'toggle') {
    $pid    = intval($_POST['product_id']);
    $active = intval($_POST['active']);
    $db->prepare("UPDATE products SET active=? WHERE id=?")->execute([$active, $pid]);
    redirect(BASE_URL . '/admin/catalog.php');
}

$products = $db->query("SELECT * FROM products ORDER BY sort_order, created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Catálogo — Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<script>window.adminBase = '<?= BASE_URL ?>/admin';</script>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-wrapper">
    <div class="topbar">
        <div class="topbar-title">🛍️ Gestión de Catálogo</div>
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
                <h1>🛍️ Catálogo de Servicios</h1>
                <p>Gestiona los productos y servicios de comisión.</p>
            </div>
            <button class="btn btn-primary" onclick="openModal('modal-create-product')">➕ Nuevo Producto</button>
        </div>

        <?php if (empty($products)): ?>
        <div class="card">
            <div style="text-align:center;padding:3rem;color:#94a3b8;">
                <div style="font-size:3rem;margin-bottom:1rem;">🛍️</div>
                <h3 style="color:#64748b;margin-bottom:.5rem;">Sin productos todavía</h3>
                <p>Añade tus primeros servicios de comisión.</p>
            </div>
        </div>
        <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.25rem;">
            <?php foreach ($products as $p):
                $onSale = $p['current_price'] < $p['base_price'] && $p['base_price'] > 0;
            ?>
            <div style="background:white;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.07);">
                <!-- Image -->
                <?php if ($p['image']): ?>
                <img src="<?= BASE_URL ?>/assets/uploads/<?= h($p['image']) ?>" style="width:100%;height:160px;object-fit:cover;" alt="<?= h($p['name']) ?>">
                <?php else: ?>
                <div style="height:160px;background:linear-gradient(135deg,#e0e7ff,#f3e8ff);display:flex;align-items:center;justify-content:center;font-size:3rem;color:#6366f1;">🎨</div>
                <?php endif; ?>

                <div style="padding:1.25rem;">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem;margin-bottom:.5rem;">
                        <h3 style="font-weight:700;font-size:1rem;"><?= h($p['name']) ?></h3>
                        <?php if (!$p['active']): ?>
                        <span style="background:#f1f5f9;color:#64748b;padding:.2rem .6rem;border-radius:20px;font-size:.75rem;font-weight:600;flex-shrink:0;">Oculto</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($p['description']): ?>
                    <p style="font-size:.85rem;color:#64748b;margin-bottom:.75rem;line-height:1.5;"><?= h(substr($p['description'], 0, 100)) ?><?= strlen($p['description']) > 100 ? '...' : '' ?></p>
                    <?php endif; ?>

                    <!-- Price -->
                    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:1rem;">
                        <span style="font-size:1.35rem;font-weight:800;">€<?= number_format($p['current_price'], 2) ?></span>
                        <?php if ($onSale): ?>
                        <span style="font-size:.875rem;color:#94a3b8;text-decoration:line-through;">€<?= number_format($p['base_price'], 2) ?></span>
                        <span style="background:#ef4444;color:white;padding:.15rem .5rem;border-radius:20px;font-size:.72rem;font-weight:700;">OFERTA</span>
                        <?php endif; ?>
                    </div>

                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                        <button class="btn btn-outline btn-sm" onclick="editProduct(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)">✏️ Editar</button>

                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="active" value="<?= $p['active'] ? 0 : 1 ?>">
                            <button type="submit" class="btn btn-sm <?= $p['active'] ? 'btn-warning' : 'btn-success' ?>">
                                <?= $p['active'] ? '🙈 Ocultar' : '👁️ Mostrar' ?>
                            </button>
                        </form>

                        <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar este producto?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Create Product Modal -->
<div class="modal-overlay" id="modal-create-product">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>➕ Nuevo Producto</h3>
            <button class="modal-close" onclick="closeModal('modal-create-product')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nombre del Producto *</label>
                    <input type="text" name="name" class="form-control" required placeholder="ej: Ilustración de Personaje">
                </div>
                <div class="form-group">
                    <label class="form-label">Descripción</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Describe el servicio..."></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Precio Base (€)</label>
                        <input type="number" name="base_price" class="form-control" step="0.01" min="0" placeholder="0.00">
                        <small style="color:#64748b;font-size:.8rem;">Precio original (para mostrar tachado en oferta)</small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Precio Actual (€) *</label>
                        <input type="number" name="current_price" class="form-control" step="0.01" min="0" required placeholder="0.00">
                        <small style="color:#64748b;font-size:.8rem;">Si es menor que el base, se marcará como OFERTA</small>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Imagen</label>
                    <input type="file" name="image" class="form-control" accept="image/*" data-preview="preview-new">
                    <img id="preview-new" style="display:none;margin-top:.5rem;border-radius:8px;max-height:150px;width:auto;">
                </div>
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                        <input type="checkbox" name="active" checked> Visible en catálogo
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-create-product')">Cancelar</button>
                <button type="submit" class="btn btn-primary">✅ Crear Producto</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Product Modal -->
<div class="modal-overlay" id="modal-edit-product">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>✏️ Editar Producto</h3>
            <button class="modal-close" onclick="closeModal('modal-edit-product')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="product_id" id="edit-pid">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nombre *</label>
                    <input type="text" name="name" id="edit-pname" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Descripción</label>
                    <textarea name="description" id="edit-pdesc" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Precio Base (€)</label>
                        <input type="number" name="base_price" id="edit-pbase" class="form-control" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Precio Actual (€)</label>
                        <input type="number" name="current_price" id="edit-pcurr" class="form-control" step="0.01" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nueva imagen <span style="color:#64748b;font-weight:400;">(dejar vacío para mantener la actual)</span></label>
                    <input type="file" name="image" class="form-control" accept="image/*" data-preview="preview-edit">
                    <img id="preview-edit" style="display:none;margin-top:.5rem;border-radius:8px;max-height:150px;" src="">
                </div>
                <div class="form-group">
                    <label id="edit-pactive-wrap" style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                        <input type="checkbox" name="active" id="edit-pactive"> Visible en catálogo
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit-product')">Cancelar</button>
                <button type="submit" class="btn btn-primary">💾 Guardar</button>
            </div>
        </form>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
function editProduct(p) {
    document.getElementById('edit-pid').value = p.id;
    document.getElementById('edit-pname').value = p.name;
    document.getElementById('edit-pdesc').value = p.description || '';
    document.getElementById('edit-pbase').value = p.base_price;
    document.getElementById('edit-pcurr').value = p.current_price;
    document.getElementById('edit-pactive').checked = p.active == 1;
    if (p.image) {
        const prev = document.getElementById('preview-edit');
        prev.src = '<?= BASE_URL ?>/assets/uploads/' + p.image;
        prev.style.display = 'block';
    }
    openModal('modal-edit-product');
}
</script>
</body>
</html>
