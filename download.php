<?php
require_once 'includes/config.php';
check_auth();

if (!isset($_GET['id'])) {
    die('No document specified.');
}

$doc_id = $_GET['id'];

// Get document info
$stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute([$doc_id]);
$document = $stmt->fetch();

if (!$document) {
    die('Document not found.');
}

$file_path = UPLOAD_DIR . $document['file_path'];

if (!file_exists($file_path)) {
    die('File not found on server.');
}

// Log download
$stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, ip_address) VALUES (?, 'download', 'documents', ?, ?)");
$stmt->execute([$_SESSION['user_id'], $doc_id, $_SERVER['REMOTE_ADDR']]);

// Set headers for download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($document['document_name']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file_path));

// Clear output buffer
ob_clean();
flush();

// Read file and output
readfile($file_path);
exit();
?>
