<?php
require_once __DIR__ . '/db.php';

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']);
}

function isAdminLoggedIn() {
    startSession();
    return isset($_SESSION['admin_id']);
}

function requireLogin() {
    startSession();
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    // Auto-logout if user is banned
    $db = getDB();
    $stmt = $db->prepare("SELECT banned, ban_message FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch();
    if ($u && $u['banned']) {
        $banMsg = $u['ban_message'] ?: getSetting('ban_default_message');
        unset($_SESSION['user_id'], $_SESSION['username']);
        session_destroy();
        session_start();
        $_SESSION['ban_error'] = $banMsg;
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

function requireAdmin() {
    startSession();
    if (!isAdminLoggedIn()) {
        header('Location: ' . BASE_URL . '/admin/index.php');
        exit;
    }
}

function getCurrentUser() {
    startSession();
    if (!isset($_SESSION['user_id'])) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function getCurrentAdmin() {
    startSession();
    if (!isset($_SESSION['admin_id'])) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch();
}

function checkMaintenance() {
    if (getSetting('maintenance_mode') === '1') {
        $path = $_SERVER['PHP_SELF'];
        if (strpos($path, '/admin/') !== false) return;
        if (strpos($path, 'maintenance.php') !== false) return;
        header('Location: ' . BASE_URL . '/maintenance.php');
        exit;
    }
}

function getUserActiveCommission($userId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT c.* FROM commissions c
        WHERE c.user_id = ? AND NOT (c.status = 'completed' AND c.payment_status = 'completed')
        ORDER BY c.created_at DESC LIMIT 1
    ");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function getStatusInfo($status) {
    $statuses = [
        'requested'   => ['label' => 'Comisión Solicitada',          'color' => '#3b82f6', 'bg' => '#eff6ff', 'text' => '#1d4ed8'],
        'in_progress' => ['label' => 'Comisión en Curso',            'color' => '#22c55e', 'bg' => '#f0fdf4', 'text' => '#15803d'],
        'in_review'   => ['label' => 'Comisión en Revisión',         'color' => '#eab308', 'bg' => '#fefce8', 'text' => '#a16207'],
        'cancelled'   => ['label' => 'Comisión Cancelada',           'color' => '#ef4444', 'bg' => '#fef2f2', 'text' => '#b91c1c'],
        'completed'   => ['label' => 'Comisión Completada',          'color' => '#a855f7', 'bg' => '#faf5ff', 'text' => '#7e22ce'],
        'paused'      => ['label' => 'Comisión Pausada',             'color' => '#f97316', 'bg' => '#fff7ed', 'text' => '#c2410c'],
    ];
    return $statuses[$status] ?? ['label' => ucfirst($status), 'color' => '#6b7280', 'bg' => '#f9fafb', 'text' => '#374151'];
}

function getPaymentStatusInfo($status) {
    $statuses = [
        'awaiting'   => ['label' => 'A la Espera de Pago',           'color' => '#3b82f6', 'bg' => '#eff6ff', 'text' => '#1d4ed8'],
        'processing' => ['label' => 'Procesando Pago',               'color' => '#eab308', 'bg' => '#fefce8', 'text' => '#a16207'],
        'completed'  => ['label' => 'Pago Completado',               'color' => '#22c55e', 'bg' => '#f0fdf4', 'text' => '#15803d'],
        'rejected'   => ['label' => 'Pago Rechazado / Reembolsado',  'color' => '#ef4444', 'bg' => '#fef2f2', 'text' => '#b91c1c'],
    ];
    return $statuses[$status] ?? ['label' => ucfirst($status), 'color' => '#6b7280', 'bg' => '#f9fafb', 'text' => '#374151'];
}

function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    if (!$date) return '—';
    return date('d/m/Y H:i', strtotime($date));
}

function formatBytes($bytes) {
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576)    return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)       return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

function getFileIcon($mime) {
    if (str_starts_with($mime, 'image/')) return '🖼️';
    if ($mime === 'application/pdf')       return '📄';
    if (str_contains($mime, 'zip') || str_contains($mime, 'rar') || str_contains($mime, '7z')) return '📦';
    if (str_contains($mime, 'word') || str_contains($mime, 'document')) return '📝';
    if (str_contains($mime, 'photoshop') || str_contains($mime, 'psd')) return '🎨';
    if (str_starts_with($mime, 'video/')) return '🎬';
    if (str_starts_with($mime, 'audio/')) return '🎵';
    return '📁';
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function flash($type, $msg) {
    startSession();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash() {
    startSession();
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function showFlash() {
    // Check for ban error
    startSession();
    if (isset($_SESSION['ban_error'])) {
        $msg = $_SESSION['ban_error'];
        unset($_SESSION['ban_error']);
        return '<div class="flash flash-error"><span class="flash-icon">🚫</span>' . h($msg) . '</div>';
    }
    $f = getFlash();
    if (!$f) return '';
    $icons = ['success' => '✓', 'error' => '✕', 'info' => 'ℹ', 'warning' => '⚠'];
    $icon = $icons[$f['type']] ?? 'ℹ';
    return '<div class="flash flash-' . $f['type'] . '"><span class="flash-icon">' . $icon . '</span>' . h($f['msg']) . '</div>';
}

if (!defined('BASE_URL')) {
    if (!defined('PROJECT_ROOT')) define('PROJECT_ROOT', dirname(__DIR__));
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot  = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/');
    $projRoot = rtrim(str_replace('\\', '/', PROJECT_ROOT), '/');
    $webPath  = str_replace($docRoot, '', $projRoot);
    define('BASE_URL', $protocol . '://' . $host . $webPath);
}
