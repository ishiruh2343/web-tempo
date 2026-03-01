<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
checkMaintenance();

$user = getCurrentUser();
$db = getDB();

$dashTitle = getSetting('dashboard_title', 'Bienvenido a CommissionHub');
$dashDesc  = getSetting('dashboard_description', 'Gestiona tus comisiones de arte.');

$activeCommission = getUserActiveCommission($user['id']);

// Recent commissions
$stmt = $db->prepare("
    SELECT c.*, p.name as product_name
    FROM commissions c
    LEFT JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC LIMIT 3
");
$stmt->execute([$user['id']]);
$recentCommissions = $stmt->fetchAll();

// Stats
$totalStmt = $db->prepare("SELECT COUNT(*) as c FROM commissions WHERE user_id = ?");
$totalStmt->execute([$user['id']]);
$totalCommissions = $totalStmt->fetch()['c'];

$completedStmt = $db->prepare("SELECT COUNT(*) as c FROM commissions WHERE user_id = ? AND status = 'completed'");
$completedStmt->execute([$user['id']]);
$completedCommissions = $completedStmt->fetch()['c'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h(getSetting('site_title')) ?> — Dashboard</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
.stats-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
.stat-mini { background: white; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.25rem; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,.07); }
.stat-mini .s-value { font-size: 2rem; font-weight: 800; }
.stat-mini .s-label { font-size: .8rem; color: #64748b; margin-top: .25rem; }
</style>
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="main-content">
    <?= showFlash() ?>

    <!-- Hero Banner -->
    <div class="hero-banner">
        <h1>👋 Hola, <?= h($user['username']) ?>!</h1>
        <h2 style="font-size:1.5rem;font-weight:700;margin-bottom:.75rem;opacity:.95;"><?= h($dashTitle) ?></h2>
        <p><?= h($dashDesc) ?></p>

        <?php if (!$activeCommission): ?>
        <a href="<?= BASE_URL ?>/request-commission.php" class="btn btn-lg" style="background:white;color:#4f46e5;font-weight:700;">
            ✨ Solicitar Comisión
        </a>
        <?php else: ?>
        <div style="background:rgba(255,255,255,.15);border-radius:12px;padding:1rem 1.5rem;display:inline-flex;align-items:center;gap:.75rem;backdrop-filter:blur(10px);">
            <?php $si = getStatusInfo($activeCommission['status']); ?>
            <span style="width:12px;height:12px;background:<?= $si['color'] ?>;border-radius:50%;flex-shrink:0;"></span>
            <span style="font-weight:600;">Comisión #<?= $activeCommission['id'] ?> — <?= $si['label'] ?></span>
            <a href="<?= BASE_URL ?>/my-commissions.php" style="color:rgba(255,255,255,.8);font-size:.85rem;">Ver →</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-mini">
            <div class="s-value" style="color:#6366f1;"><?= $totalCommissions ?></div>
            <div class="s-label">Total Comisiones</div>
        </div>
        <div class="stat-mini">
            <div class="s-value" style="color:#a855f7;"><?= $completedCommissions ?></div>
            <div class="s-label">Completadas</div>
        </div>
        <div class="stat-mini">
            <div class="s-value" style="color:#22c55e;"><?= $activeCommission ? '1' : '0' ?></div>
            <div class="s-label">En Curso</div>
        </div>
    </div>

    <!-- Recent Commissions -->
    <div class="card">
        <div class="card-header">
            <h2>📋 Comisiones Recientes</h2>
            <a href="<?= BASE_URL ?>/my-commissions.php" class="btn btn-outline btn-sm">Ver todas →</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($recentCommissions)): ?>
            <div class="empty-state">
                <div class="empty-icon">🎨</div>
                <h3>Sin comisiones todavía</h3>
                <p>¡Solicita tu primera comisión y empieza a dar vida a tus ideas!</p>
                <a href="<?= BASE_URL ?>/request-commission.php" class="btn btn-primary">Solicitar Comisión</a>
            </div>
            <?php else: ?>
            <?php foreach ($recentCommissions as $c):
                $si = getStatusInfo($c['status']);
                $pi = getPaymentStatusInfo($c['payment_status']);
            ?>
            <div style="padding:1.25rem 1.75rem;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
                <div>
                    <div style="font-weight:700;margin-bottom:.3rem;">
                        #<?= $c['id'] ?> — <?= h($c['product_name'] ?? 'Comisión personalizada') ?>
                    </div>
                    <div style="font-size:.8rem;color:#64748b;"><?= formatDate($c['created_at']) ?></div>
                </div>
                <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
                    <span class="status-badge" style="color:<?= $si['text'] ?>;background:<?= $si['bg'] ?>">
                        <span class="status-dot" style="background:<?= $si['color'] ?>"></span>
                        <?= $si['label'] ?>
                    </span>
                    <span class="status-badge" style="color:<?= $pi['text'] ?>;background:<?= $pi['bg'] ?>">
                        <span class="status-dot" style="background:<?= $pi['color'] ?>"></span>
                        <?= $pi['label'] ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick links -->
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1rem;margin-top:1.5rem;">
        <a href="<?= BASE_URL ?>/catalog.php" style="background:white;border:1px solid #e2e8f0;border-radius:12px;padding:1.5rem;text-decoration:none;color:#1e293b;display:flex;align-items:center;gap:1rem;transition:all .2s;box-shadow:0 1px 3px rgba(0,0,0,.07);" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,.1)'" onmouseout="this.style.transform='';this.style.boxShadow='0 1px 3px rgba(0,0,0,.07)'">
            <span style="font-size:2rem;">🛍️</span>
            <div>
                <div style="font-weight:700;">Catálogo</div>
                <div style="font-size:.8rem;color:#64748b;">Ver servicios y precios</div>
            </div>
        </a>
        <a href="<?= BASE_URL ?>/my-commissions.php" style="background:white;border:1px solid #e2e8f0;border-radius:12px;padding:1.5rem;text-decoration:none;color:#1e293b;display:flex;align-items:center;gap:1rem;transition:all .2s;box-shadow:0 1px 3px rgba(0,0,0,.07);" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 4px 12px rgba(0,0,0,.1)'" onmouseout="this.style.transform='';this.style.boxShadow='0 1px 3px rgba(0,0,0,.07)'">
            <span style="font-size:2rem;">📋</span>
            <div>
                <div style="font-weight:700;">Mis Comisiones</div>
                <div style="font-size:.8rem;color:#64748b;">Historial completo</div>
            </div>
        </a>
        <?php if (!$activeCommission): ?>
        <a href="<?= BASE_URL ?>/request-commission.php" style="background:linear-gradient(135deg,#6366f1,#a855f7);border-radius:12px;padding:1.5rem;text-decoration:none;color:white;display:flex;align-items:center;gap:1rem;transition:all .2s;box-shadow:0 1px 3px rgba(0,0,0,.07);" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 20px rgba(99,102,241,.35)'" onmouseout="this.style.transform='';this.style.boxShadow='0 1px 3px rgba(0,0,0,.07)'">
            <span style="font-size:2rem;">✨</span>
            <div>
                <div style="font-weight:700;">Nueva Comisión</div>
                <div style="font-size:.8rem;opacity:.85;">Solicitar ahora</div>
            </div>
        </a>
        <?php endif; ?>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
