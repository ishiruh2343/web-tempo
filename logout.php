<?php
require_once __DIR__ . '/includes/functions.php';
startSession();
unset($_SESSION['user_id'], $_SESSION['username']);
session_destroy();
redirect(BASE_URL . '/index.php');
