<?php
require_once dirname(dirname(__DIR__)) . '/includes/functions.php';

// Bootstrap admin session manually (ajax context)
if (!defined('PROJECT_ROOT')) define('PROJECT_ROOT', dirname(dirname(__DIR__)));
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$docRoot  = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/');
$projRoot = rtrim(str_replace('\\', '/', PROJECT_ROOT), '/');
$webPath  = str_replace($docRoot, '', $projRoot);
if (!defined('BASE_URL')) define('BASE_URL', $protocol . '://' . $host . $webPath);

requireAdmin();

header('Content-Type: application/json');

if (($_POST['action'] ?? '') === 'toggle') {
    $current = getSetting('maintenance_mode');
    $new = $current === '1' ? '0' : '1';
    setSetting('maintenance_mode', $new);
    echo json_encode(['success' => true, 'mode' => $new]);
} else {
    echo json_encode(['success' => false]);
}
