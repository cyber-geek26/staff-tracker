<?php
require_once 'includes/config.php';

if (isset($_SESSION['user_id'])) {
    // Log logout
    $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, ip_address) VALUES (?, 'logout', 'users', ?)");
    $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR']]);
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: login.php');
exit();
?>
