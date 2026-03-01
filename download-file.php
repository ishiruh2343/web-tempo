<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$fileId = intval($_GET['id'] ?? 0);
if (!$fileId) {
    flash('error', 'Archivo no válido.');
    redirect(BASE_URL . '/downloads.php');
}

$db = getDB();
$userId = $_SESSION['user_id'];

// Verify the file is assigned to this user
$stmt = $db->prepare("
    SELECT f.* FROM files f
    JOIN user_files uf ON uf.file_id = f.id
    WHERE f.id = ? AND uf.user_id = ?
");
$stmt->execute([$fileId, $userId]);
$file = $stmt->fetch();

if (!$file) {
    flash('error', 'No tienes acceso a este archivo.');
    redirect(BASE_URL . '/downloads.php');
}

$uploadDir = PROJECT_ROOT . '/assets/uploads/files/';
$filePath  = $uploadDir . $file['stored_name'];

if (!file_exists($filePath)) {
    flash('error', 'El archivo no se encuentra en el servidor.');
    redirect(BASE_URL . '/downloads.php');
}

// Serve the file
header('Content-Type: ' . ($file['mime_type'] ?: 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . addslashes($file['original_name']) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache');
readfile($filePath);
exit;
