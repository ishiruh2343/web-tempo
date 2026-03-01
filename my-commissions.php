<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
checkMaintenance();

$user = getCurrentUser();
$db = getDB();

// ── Handle "Ya hice el pago" ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'notify_payment') {
    $cid = intval($_POST['commission_id']);
    $stmt = $db->prepare("SELECT * FROM commissions WHERE id=? AND user_id=? AND status='completed' AND payment_status='awaiting'");
    $stmt->execute([$cid, $user['id']]);
    if ($stmt->fetch()) {
        $db->prepare("UPDATE commissions SET payment_status='processing', updated_at=CURRENT_TIMESTAMP WHERE id=?")
           ->execute([$cid]);
        flash('success', '¡Notificación enviada! Estamos procesando tu pago.');
    }
    redirect(BASE_URL . '/my-commissions.php');
}

// ── Handle user message ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_message') {
    $cid = intval($_POST['commission_id']);
    $msg = trim($_POST['message'] ?? '');
    $stmt = $db->prepare("SELECT id FROM commissions WHERE id=? AND user_id=?");
    $stmt->execute([$cid, $user['id']]);
    if ($stmt->fetch() && $msg !== '') {
        $db->prepare("INSERT INTO user_messages (commission_id, user_id, message) VALUES (?,?,?)")
           ->execute([$cid, $user['id'], $msg]);
        flash('success', 'Mensaje enviado correctamente.');
    }
    redirect(BASE_URL . '/my-commissions.php#comm-' . $cid);
}

// ── Fetch commissions ─────────────────────────────────────────────────────
$stmt = $db->prepare("
    SELECT c.*, p.name as product_name
    FROM commissions c
    LEFT JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$user['id']]);
$commissions = $stmt->fetchAll();

$allPhases   = [];
$allMessages = [];
if ($commissions) {
    $ids = array_column($commissions, 'id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));

    $ps = $db->prepare("SELECT * FROM commission_phases WHERE commission_id IN ($ph) ORDER BY created_at ASC");
    $ps->execute($ids);
    foreach ($ps->fetchAll() as $p) $allPhases[$p['commission_id']][] = $p;

    $ms = $db->prepare("SELECT * FROM user_messages WHERE commission_id IN ($ph) ORDER BY created_at ASC");
    $ms->execute($ids);
    foreach ($ms->fetchAll() as $m) $allMessages[$m['commission_id']][] = $m;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h(getSetting('site_title')) ?> — Mis Comisiones</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
.comm-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    margin-bottom: 1.5rem;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,.07);
    transition: box-shadow .2s;
    scroll-margin-top: 80px;
}
.comm-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.1); }
.comm-card-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: .75rem;
    background: #f8fafc;
}
.comm-card-body { padding: 1.5rem; }
.desc-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 1rem 1.25rem;
    font-size: .9rem;
    line-height: 1.7;
    color: #374151;
}

/* ── inner tabs ── */
.inner-tabs {
    display: flex;
    border-bottom: 2px solid #e2e8f0;
    margin-bottom: 1.25rem;
    gap: 0;
}
.inner-tab {
    padding: .55rem 1.1rem;
    border: none;
    background: transparent;
    font-weight: 600;
    font-size: .85rem;
    color: #64748b;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    transition: all .15s;
    display: flex;
    align-items: center;
    gap: .35rem;
}
.inner-tab:hover { color: #6366f1; }
.inner-tab.active { color: #6366f1; border-bottom-color: #6366f1; }
.inner-tab-panel { display: none; }
.inner-tab-panel.active { display: block; }

/* ── phases ── */
.phases-tl { position:relative; padding-left:1.5rem; }
.phases-tl::before { content:''; position:absolute; left:6px; top:4px; bottom:4px; width:2px; background:#e2e8f0; }
.phase-entry { position:relative; margin-bottom:1rem; }
.phase-dot { position:absolute; left:-1.5rem; top:.35rem; width:12px; height:12px; background:#6366f1; border-radius:50%; border:2px solid white; box-shadow:0 0 0 2px #6366f1; }
.phase-box { background:#f5f3ff; border:1px solid #ddd6fe; border-radius:8px; padding:.875rem 1.1rem; }
.phase-box h4 { font-weight:700; font-size:.875rem; margin-bottom:.25rem; color:#4f46e5; }
.phase-box p  { font-size:.83rem; color:#64748b; line-height:1.6; }
.phase-box .pdate { font-size:.75rem; color:#a5b4fc; margin-top:.4rem; }

/* ── user messages ── */
.msg-bubble {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 12px 12px 12px 4px;
    padding: .875rem 1.1rem;
    margin-bottom: .75rem;
}
.msg-bubble .msg-text { font-size: .9rem; color: #1e40af; line-height: 1.6; }
.msg-bubble .msg-meta { font-size: .75rem; color: #93c5fd; margin-top: .35rem; }

/* ── message form ── */
.msg-form { display:flex; gap:.6rem; align-items:flex-end; margin-top:1rem; }
.msg-form textarea {
    flex: 1;
    resize: none;
    min-height: 74px;
    padding: .65rem .875rem;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    font-family: inherit;
    font-size: .875rem;
    transition: border-color .2s;
    color: #1e293b;
}
.msg-form textarea:focus { outline:none; border-color:#6366f1; }
.msg-form button {
    padding: .65rem 1.1rem;
    background: #6366f1;
    color: white;
    border: none;
    border-radius: 10px;
    font-weight: 700;
    font-size: .85rem;
    cursor: pointer;
    transition: background .2s;
    white-space: nowrap;
    align-self: flex-end;
}
.msg-form button:hover { background:#4f46e5; }

/* ── pay button ── */
.pay-banner {
    background: linear-gradient(135deg, #f0fdf4, #dcfce7);
    border: 1.5px solid #86efac;
    border-radius: 12px;
    padding: 1.1rem 1.25rem;
    margin-bottom: 1.25rem;
}
.pay-banner-title { font-weight:800; color:#15803d; margin-bottom:.25rem; font-size:1rem; }
.pay-banner-desc  { font-size:.875rem; color:#166534; margin-bottom:.875rem; }
.pay-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .6rem;
    width: 100%;
    padding: .8rem 1.5rem;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: white;
    border: none;
    border-radius: 10px;
    font-weight: 800;
    font-size: 1rem;
    cursor: pointer;
    transition: all .2s;
}
.pay-btn:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(34,197,94,.35); }
.pay-btn:active { transform:translateY(0); }

.badge-cnt {
    background: #ef4444;
    color: white;
    border-radius: 20px;
    padding: .1rem .45rem;
    font-size: .7rem;
    font-weight: 800;
}
</style>
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="main-content">
    <div class="page-header">
        <div>
            <h1>📋 Mis Comisiones</h1>
            <p>Historial, estado y comunicación de todos tus pedidos.</p>
        </div>
        <?php if (!getUserActiveCommission($user['id'])): ?>
        <a href="<?= BASE_URL ?>/request-commission.php" class="btn btn-primary">✨ Nueva Comisión</a>
        <?php endif; ?>
    </div>

    <?= showFlash() ?>

    <?php if (empty($commissions)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="empty-icon">🎨</div>
            <h3>Sin comisiones todavía</h3>
            <p>¡Solicita tu primera comisión y empieza a dar vida a tus ideas!</p>
            <a href="<?= BASE_URL ?>/request-commission.php" class="btn btn-primary">Solicitar Comisión</a>
        </div>
    </div>
    <?php else: ?>

    <?php foreach ($commissions as $c):
        $si = getStatusInfo($c['status']);
        $pi = getPaymentStatusInfo($c['payment_status']);
        $phases    = $allPhases[$c['id']]   ?? [];
        $messages  = $allMessages[$c['id']] ?? [];
        $showPayBtn = ($c['status'] === 'completed' && $c['payment_status'] === 'awaiting');
    ?>
    <div class="comm-card" id="comm-<?= $c['id'] ?>">

        <!-- ── Header ── -->
        <div class="comm-card-header">
            <div>
                <div style="font-weight:800;font-size:1.05rem;margin-bottom:.2rem;">
                    Comisión #<?= $c['id'] ?>
                    <?php if ($c['product_name']): ?>
                    — <span style="color:#6366f1;"><?= h($c['product_name']) ?></span>
                    <?php endif; ?>
                </div>
                <div style="font-size:.8rem;color:#64748b;">Solicitada el <?= formatDate($c['created_at']) ?></div>
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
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

        <!-- ── Body ── -->
        <div class="comm-card-body">

            <!-- ── Pay notification banner ── -->
            <?php if ($showPayBtn): ?>
            <div class="pay-banner">
                <div class="pay-banner-title">💳 ¡Tu comisión está lista!</div>
                <div class="pay-banner-desc">Cuando hayas realizado el pago, pulsa el botón para notificarnos y lo procesaremos cuanto antes.</div>
                <form method="POST" onsubmit="return confirm('¿Confirmas que ya realizaste el pago?')">
                    <input type="hidden" name="action" value="notify_payment">
                    <input type="hidden" name="commission_id" value="<?= $c['id'] ?>">
                    <button type="submit" class="pay-btn">✅ Ya hice el pago</button>
                </form>
            </div>
            <?php endif; ?>

            <!-- ── Admin notes ── -->
            <?php if ($c['admin_notes']): ?>
            <div style="background:#eff0fe;border:1px solid #c7d2fe;border-radius:8px;padding:.875rem 1.1rem;margin-bottom:1.25rem;">
                <div style="font-weight:700;font-size:.76rem;text-transform:uppercase;letter-spacing:.06em;color:#6366f1;margin-bottom:.4rem;">💬 Nota del equipo</div>
                <div style="font-size:.9rem;color:#4338ca;line-height:1.65;"><?= nl2br(h($c['admin_notes'])) ?></div>
            </div>
            <?php endif; ?>

            <!-- ── Inner tabs ── -->
            <div class="inner-tabs">
                <button class="inner-tab active" data-panel="desc-<?= $c['id'] ?>">📝 Descripción</button>
                <button class="inner-tab" data-panel="phases-<?= $c['id'] ?>">
                    🔄 Actualizaciones<?php if (count($phases)): ?> <span class="badge-cnt"><?= count($phases) ?></span><?php endif; ?>
                </button>
                <button class="inner-tab" data-panel="msgs-<?= $c['id'] ?>">
                    ✉️ Mis Mensajes<?php if (count($messages)): ?> <span class="badge-cnt"><?= count($messages) ?></span><?php endif; ?>
                </button>
            </div>

            <!-- ── Panel: Description ── -->
            <div class="inner-tab-panel active" id="desc-<?= $c['id'] ?>">
                <div class="desc-box"><?= nl2br(h($c['description'])) ?></div>
            </div>

            <!-- ── Panel: Phases ── -->
            <div class="inner-tab-panel" id="phases-<?= $c['id'] ?>">
                <?php if (empty($phases)): ?>
                <div style="text-align:center;padding:2rem;color:#94a3b8;">
                    <div style="font-size:2rem;margin-bottom:.5rem;">📭</div>
                    <p style="font-size:.875rem;">El equipo aún no ha añadido actualizaciones.</p>
                </div>
                <?php else: ?>
                <div class="phases-tl">
                    <?php foreach ($phases as $ph): ?>
                    <div class="phase-entry">
                        <div class="phase-dot"></div>
                        <div class="phase-box">
                            <h4><?= h($ph['title']) ?></h4>
                            <?php if ($ph['description']): ?><p><?= nl2br(h($ph['description'])) ?></p><?php endif; ?>
                            <div class="pdate">📅 <?= formatDate($ph['created_at']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- ── Panel: User Messages ── -->
            <div class="inner-tab-panel" id="msgs-<?= $c['id'] ?>">
                <?php if (empty($messages)): ?>
                <div style="text-align:center;padding:1.5rem 1rem .75rem;color:#94a3b8;font-size:.875rem;">
                    Aún no has enviado mensajes. Úsalos para solicitar cambios o aclaraciones.
                </div>
                <?php else: ?>
                <div style="margin-bottom:.5rem;">
                    <?php foreach ($messages as $msg): ?>
                    <div class="msg-bubble">
                        <div class="msg-text"><?= nl2br(h($msg['message'])) ?></div>
                        <div class="msg-meta">📅 <?= formatDate($msg['created_at']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form method="POST" class="msg-form">
                    <input type="hidden" name="action" value="send_message">
                    <input type="hidden" name="commission_id" value="<?= $c['id'] ?>">
                    <textarea name="message" placeholder="Solicita un cambio, aclara algo o envía información adicional..." required></textarea>
                    <button type="submit">✉️ Enviar</button>
                </form>
                <p style="font-size:.77rem;color:#94a3b8;margin-top:.4rem;">El equipo verá tu mensaje en el detalle del pedido.</p>
            </div>

        </div><!-- /body -->
    </div>
    <?php endforeach; ?>

    <?php endif; ?>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
document.querySelectorAll('.inner-tab').forEach(btn => {
    btn.addEventListener('click', function () {
        const panelId = this.dataset.panel;
        const card = this.closest('.comm-card');
        card.querySelectorAll('.inner-tab').forEach(b => b.classList.remove('active'));
        card.querySelectorAll('.inner-tab-panel').forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        document.getElementById(panelId).classList.add('active');
    });
});
</script>
</body>
</html>
