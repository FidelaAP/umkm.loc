<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
    http_response_code(405);
    exit('Permintaan tidak valid.');
}

unset($_SESSION['user_id'], $_SESSION['user_name']);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
header('Location: index.php');
exit;
