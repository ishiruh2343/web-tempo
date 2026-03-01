<?php
require_once __DIR__ . '/includes/functions.php';

startSession();

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(BASE_URL . '/dashboard.php');
}

// Handle login
$error = '';
// Show ban error from auto-logout
if (isset($_SESSION['ban_error'])) {
    $error = $_SESSION['ban_error'];
    unset($_SESSION['ban_error']);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['banned']) {
                $error = $user['ban_message'] ?: getSetting('ban_default_message');
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];

                // Check maintenance
                if (getSetting('maintenance_mode') === '1') {
                    redirect(BASE_URL . '/maintenance.php');
                }
                redirect(BASE_URL . '/dashboard.php');
            }
        } else {
            $error = 'Nombre de usuario o contraseña incorrectos.';
        }
    } else {
        $error = 'Por favor, completa todos los campos.';
    }
}

// Check maintenance
if (getSetting('maintenance_mode') === '1') {
    redirect(BASE_URL . '/maintenance.php');
}

$siteTitle = getSetting('site_title', 'CommissionHub');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($siteTitle) ?> — Iniciar Sesión</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
.login-form .form-control {
    padding: .75rem 1rem;
    font-size: .975rem;
    background: #f8fafc;
}

.login-form .form-label { font-size: .9rem; margin-bottom: .5rem; }

.input-icon-wrap { position: relative; }
.input-icon-wrap .icon {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: .95rem;
}
.input-icon-wrap .form-control { padding-left: 2.75rem; }

.error-box {
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 8px;
    padding: .875rem 1rem;
    color: #b91c1c;
    font-size: .9rem;
    margin-bottom: 1.25rem;
    display: flex;
    align-items: flex-start;
    gap: .5rem;
}
</style>
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-header">
            <div class="brand-icon-lg">🎨</div>
            <h1><?= h($siteTitle) ?></h1>
            <p>Panel de Gestión de Comisiones</p>
        </div>
        <div class="login-body">
            <?php if ($error): ?>
            <div class="error-box">
                <span>⚠</span>
                <span><?= h($error) ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label class="form-label">Usuario</label>
                    <div class="input-icon-wrap">
                        <span class="icon">👤</span>
                        <input type="text" name="username" class="form-control"
                               placeholder="Tu nombre de usuario"
                               value="<?= h($_POST['username'] ?? '') ?>" required autocomplete="username">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Contraseña</label>
                    <div class="input-icon-wrap">
                        <span class="icon">🔒</span>
                        <input type="password" name="password" class="form-control"
                               placeholder="Tu contraseña" required autocomplete="current-password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center;margin-top:.5rem;">
                    ✨ Iniciar Sesión
                </button>
            </form>

            <p style="text-align:center;margin-top:1.5rem;font-size:.8rem;color:#94a3b8;">
                ¿No tienes cuenta? Contacta al administrador.
            </p>
        </div>
    </div>
</div>
</body>
</html>
