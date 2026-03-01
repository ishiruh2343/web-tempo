<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
checkMaintenance();

$user = getCurrentUser();
$db = getDB();

// Check if user already has active commission
$activeCommission = getUserActiveCommission($user['id']);
if ($activeCommission) {
    flash('warning', 'Ya tienes una comisión activa. Debes esperar a que sea completada y pagada para solicitar una nueva.');
    redirect(BASE_URL . '/my-commissions.php');
}

// Get products
$products = $db->query("SELECT * FROM products WHERE active = 1 ORDER BY sort_order, name")->fetchAll();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId   = intval($_POST['product_id'] ?? 0) ?: null;
    $description = trim($_POST['description'] ?? '');

    if (!$description) {
        $error = 'Por favor, describe tu comisión.';
    } else {
        $stmt = $db->prepare("
            INSERT INTO commissions (user_id, product_id, description, status, payment_status)
            VALUES (?, ?, ?, 'requested', 'awaiting')
        ");
        $stmt->execute([$user['id'], $productId ?: null, $description]);
        flash('success', '¡Comisión solicitada exitosamente! El equipo revisará tu pedido pronto.');
        redirect(BASE_URL . '/my-commissions.php');
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h(getSetting('site_title')) ?> — Solicitar Comisión</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
.product-selector { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
.product-option { cursor: pointer; }
.product-option input { display: none; }
.product-option-card {
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.25rem;
    transition: all .2s;
    background: white;
    height: 100%;
}
.product-option input:checked + .product-option-card {
    border-color: #6366f1;
    background: #eff0fe;
}
.product-option-card:hover { border-color: #a5b4fc; }
.product-option-card .prod-name { font-weight: 700; margin-bottom: .4rem; font-size: .95rem; }
.product-option-card .prod-price { font-size: 1.25rem; font-weight: 800; color: #6366f1; }
.product-option-card .prod-price-strike { font-size: .85rem; color: #94a3b8; text-decoration: line-through; }
.product-option-card .sale-tag { background: #ef4444; color: white; padding: .15rem .5rem; border-radius: 20px; font-size: .72rem; font-weight: 700; margin-left: .4rem; }
.none-option .product-option-card { text-align: center; }
.none-option .product-option-card .prod-name { color: #64748b; }
</style>
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1>✨ Solicitar Comisión</h1>
            <p>Cuéntanos tu proyecto y lo haremos realidad.</p>
        </div>
        <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline">← Volver</a>
    </div>

    <?= showFlash() ?>

    <?php if ($error): ?>
    <div class="flash flash-error"><span class="flash-icon">✕</span><?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <!-- Product Selection -->
        <?php if (!empty($products)): ?>
        <div class="card" style="margin-bottom:1.5rem;">
            <div class="card-header">
                <h2>🛍️ Selecciona un Servicio <span style="font-size:.8rem;font-weight:400;color:#64748b;">(opcional)</span></h2>
            </div>
            <div class="card-body">
                <div class="product-selector">
                    <label class="product-option none-option">
                        <input type="radio" name="product_id" value="" checked>
                        <div class="product-option-card">
                            <div class="prod-name">Sin selección específica</div>
                            <div style="font-size:.8rem;color:#94a3b8;margin-top:.3rem;">Comisión personalizada</div>
                        </div>
                    </label>
                    <?php foreach ($products as $p): ?>
                    <label class="product-option">
                        <input type="radio" name="product_id" value="<?= $p['id'] ?>">
                        <div class="product-option-card">
                            <div class="prod-name"><?= h($p['name']) ?></div>
                            <?php if ($p['current_price'] < $p['base_price'] && $p['base_price'] > 0): ?>
                                <div style="margin-top:.5rem;">
                                    <span class="prod-price">€<?= number_format($p['current_price'], 2) ?></span>
                                    <span class="prod-price-strike">€<?= number_format($p['base_price'], 2) ?></span>
                                    <span class="sale-tag">OFERTA</span>
                                </div>
                            <?php else: ?>
                                <div class="prod-price" style="margin-top:.5rem;">€<?= number_format($p['current_price'], 2) ?></div>
                            <?php endif; ?>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Description -->
        <div class="card">
            <div class="card-header">
                <h2>📝 Descripción de tu Comisión</h2>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Describe tu proyecto detalladamente</label>
                    <textarea name="description" class="form-control" rows="8"
                              placeholder="Describe tu idea con el mayor detalle posible: estilo, personajes, colores, referencias, uso final, etc."
                              required><?= h($_POST['description'] ?? '') ?></textarea>
                </div>

                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:1rem 1.25rem;margin-bottom:1.5rem;font-size:.875rem;color:#1d4ed8;">
                    💡 <strong>Consejo:</strong> Cuanto más detallado sea tu pedido, mejor resultado obtendrás. Incluye referencias de imagen si es posible mencionarlas.
                </div>

                <div style="display:flex;justify-content:flex-end;gap:.75rem;">
                    <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-outline">Cancelar</a>
                    <button type="submit" class="btn btn-primary btn-lg">
                        ✨ Enviar Solicitud
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
