<?php
// Admin bootstrap
define('ADMIN_CONTEXT', true);

// __DIR__ = .../admin/includes
// dirname(__DIR__) = .../admin
// dirname(dirname(__DIR__)) = project root (e.g. C:\xampp\htdocs)
define('PROJECT_ROOT', dirname(dirname(__DIR__)));

// Auto-detect BASE_URL using filesystem comparison
if (!defined('BASE_URL')) {
    $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot   = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/');
    $projRoot  = rtrim(str_replace('\\', '/', PROJECT_ROOT), '/');
    $webPath   = str_replace($docRoot, '', $projRoot);
    define('BASE_URL', $protocol . '://' . $host . $webPath);
}

require_once PROJECT_ROOT . '/includes/functions.php';
