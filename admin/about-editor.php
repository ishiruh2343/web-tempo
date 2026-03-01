<?php
require_once __DIR__ . '/includes/admin_bootstrap.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    setSetting('about_title',   trim($_POST['about_title']   ?? ''));
    setSetting('about_content', trim($_POST['about_content'] ?? ''));
    setSetting('about_extra',   trim($_POST['about_extra']   ?? ''));
    flash('success', 'Página "Sobre Nosotros" actualizada correctamente.');
    redirect(BASE_URL . '/admin/about-editor.php');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sobre Nosotros — Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
<script>window.adminBase = '<?= BASE_URL ?>/admin';</script>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-wrapper">
    <div class="topbar">
        <div class="topbar-title">ℹ️ Editor — Sobre Nosotros</div>
        <div class="topbar-actions">
            <a href="<?= BASE_URL ?>/about.php" target="_blank" class="btn btn-outline btn-sm">↗ Ver página</a>
            <button class="maintenance-toggle <?= getSetting('maintenance_mode') === '1' ? 'active' : '' ?>" onclick="toggleMaintenance()">
                <span class="toggle-pill"></span><span>🔧 Mantenimiento</span>
            </button>
        </div>
    </div>

    <div class="admin-content">
        <?= showFlash() ?>

        <div class="page-header">
            <div>
                <h1>ℹ️ Página "Sobre Nosotros"</h1>
                <p>Edita el contenido que verán los usuarios en la sección de presentación.</p>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 420px;gap:1.5rem;align-items:start;" class="responsive-grid">

            <!-- Editor -->
            <div class="card">
                <div class="card-header">
                    <h3>✏️ Editar Contenido</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Título Principal</label>
                            <input type="text" name="about_title" class="form-control"
                                   value="<?= h(getSetting('about_title', 'Sobre Nosotros')) ?>"
                                   placeholder="Sobre Nosotros">
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                Contenido Principal
                                <span style="font-weight:400;color:#64748b;">(aparece en la sección blanca)</span>
                            </label>
                            <textarea name="about_content" class="form-control" rows="10"
                                      placeholder="Describe quién eres, tu historia, tu equipo, tu proceso creativo..."><?= h(getSetting('about_content')) ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                Sección Adicional
                                <span style="font-weight:400;color:#64748b;">(aparece en el bloque morado — opcional)</span>
                            </label>
                            <textarea name="about_extra" class="form-control" rows="6"
                                      placeholder="Puedes usar este espacio para FAQs, condiciones de servicio, métodos de pago, tiempo de entrega..."><?= h(getSetting('about_extra')) ?></textarea>
                        </div>

                        <div style="display:flex;justify-content:flex-end;gap:.75rem;">
                            <a href="<?= BASE_URL ?>/about.php" target="_blank" class="btn btn-outline">↗ Previsualizar</a>
                            <button type="submit" class="btn btn-primary btn-lg">💾 Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Preview info -->
            <div>
                <div class="card" style="margin-bottom:1rem;">
                    <div class="card-header">
                        <h3>👁️ Estructura de la Página</h3>
                    </div>
                    <div class="card-body">
                        <div style="display:flex;flex-direction:column;gap:.75rem;">
                            <div style="background:linear-gradient(135deg,#1e1b4b,#4c1d95);border-radius:8px;padding:1rem;color:white;font-size:.85rem;">
                                <div style="font-weight:700;margin-bottom:.25rem;">🎨 Hero Banner</div>
                                <div style="opacity:.75;">Título + primeras palabras del contenido</div>
                            </div>
                            <div style="background:white;border:1px solid #e2e8f0;border-radius:8px;padding:1rem;font-size:.85rem;">
                                <div style="font-weight:700;margin-bottom:.25rem;">📝 Contenido Principal</div>
                                <div style="color:#64748b;">Bloque blanco con todo el texto</div>
                            </div>
                            <div style="background:linear-gradient(135deg,#f5f3ff,#ede9fe);border:1px solid #ddd6fe;border-radius:8px;padding:1rem;font-size:.85rem;">
                                <div style="font-weight:700;margin-bottom:.25rem;">💜 Sección Adicional</div>
                                <div style="color:#64748b;">Bloque morado (si tiene contenido)</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card" style="border-color:#bfdbfe;background:#eff6ff;">
                    <div class="card-body">
                        <div style="font-size:.85rem;color:#1d4ed8;line-height:1.7;">
                            <div style="font-weight:700;margin-bottom:.5rem;">💡 Consejos de Redacción</div>
                            <ul style="padding-left:1.25rem;display:flex;flex-direction:column;gap:.3rem;">
                                <li>Cuéntale a los clientes quién eres y qué tipo de arte haces</li>
                                <li>Menciona tu experiencia y estilo único</li>
                                <li>Explica tu proceso de trabajo paso a paso</li>
                                <li>Incluye FAQs o condiciones en la sección adicional</li>
                                <li>Los saltos de línea se respetan en la página final</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.responsive-grid { display:grid; grid-template-columns:1fr 380px; gap:1.5rem; align-items:start; }
@media (max-width:1100px) { .responsive-grid { grid-template-columns:1fr; } }
</style>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
