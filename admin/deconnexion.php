<?php
require_once __DIR__ . '/../config/bootstrap.php';
journaliser('admin_deconnexion', $_SESSION['admin_id'] ?? null);
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . '/admin/auth.php');
exit;
