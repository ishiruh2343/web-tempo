<?php
require_once __DIR__ . '/includes/admin_bootstrap.php';
startSession();
unset($_SESSION['admin_id'], $_SESSION['admin_username']);
session_destroy();
redirect(BASE_URL . '/admin/index.php');
