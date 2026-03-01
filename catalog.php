<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
checkMaintenance();

$db = getDB();
$products = $db->query("SELECT * FROM products WHERE active = 1 ORDER BY sort_order, name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h(getSetting('site_title')) ?> — Catálogo</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1>🛍️ Catálogo de Servicios</h1>
            <p>Descubre nuestros servicios de comisión y sus precios.</p>
        </div>
        <?php
        $activeComm = getUserActiveCommission($_SESSION['user_id']);
        if (!$activeComm): ?>
        <a href="<?= BASE_URL ?>/request-commission.php" class="btn btn-primary">✨ Solicitar Comisión</a>
        <?php endif; ?>
    </div>

    <?php if (empty($products)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">🛍️</div>
            <h3>Catálogo en preparación</h3>
            <p>Estamos preparando nuestros servicios. Vuelve pronto o contacta directamente.</p>
        </div>
    </div>
    <?php else: ?>
    <div class="catalog-grid">
        <?php foreach ($products as $p):
            $onSale = $p['current_price'] < $p['base_price'] && $p['base_price'] > 0;
        ?>
        <div class="catalog-card">
            <?php if ($p['image']): ?>
                <img src="<?= BASE_URL ?>/assets/uploads/<?= h($p['image']) ?>" alt="<?= h($p['name']) ?>">
            <?php else: ?>
                <div class="card-img">🎨</div>
            <?php endif; ?>

            <div class="card-content">
                <h3><?= h($p['name']) ?></h3>
                <?php if ($p['description']): ?>
                <p><?= nl2br(h($p['description'])) ?></p>
                <?php endif; ?>

                <div class="price-display">
                    <span class="price-current">€<?= number_format($p['current_price'], 2) ?></span>
                    <?php if ($onSale): ?>
                        <span class="price-base-strike">€<?= number_format($p['base_price'], 2) ?></span>
                        <span class="sale-tag">OFERTA</span>
                    <?php endif; ?>
                </div>

                <?php if (!$activeComm): ?>
                <a href="<?= BASE_URL ?>/request-commission.php" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:1rem;">
                    Solicitar este servicio →
                </a>
                <?php else: ?>
                <div style="margin-top:1rem;padding:.6rem 1rem;background:#f0fdf4;border-radius:8px;font-size:.83rem;color:#15803d;text-align:center;">
                    ✓ Ya tienes una comisión activa
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
