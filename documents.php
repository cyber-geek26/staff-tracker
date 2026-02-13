<?php
require_once 'includes/config.php';
check_auth();

$error = '';
$success = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        $staff_id = $_POST['staff_id'];
        $document_type = sanitize_input($_POST['document_type']);
        $description = sanitize_input($_POST['description']);
        
        $file = $_FILES['document'];
        $file_name = $file['name'];
        $file_tmp = $file['tmp_name'];
        $file_size = $file['size'];
        $file_error = $file['error'];
        
        if ($file_error === 0) {
            if ($file_size <= MAX_FILE_SIZE) {
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                
                if (in_array($file_ext, ALLOWED_EXTENSIONS)) {
                    // Create unique filename
                    $new_file_name = uniqid('doc_', true) . '.' . $file_ext;
                    $file_destination = UPLOAD_DIR . $new_file_name;
                    
                    // Create uploads directory if it doesn't exist
                    if (!file_exists(UPLOAD_DIR)) {
                        mkdir(UPLOAD_DIR, 0750, true);
                    }
                    
                    if (move_uploaded_file($file_tmp, $file_destination)) {
                        try {
                            $stmt = $pdo->prepare("INSERT INTO documents (staff_id, document_name, document_type, file_path, file_size, uploaded_by, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$staff_id, $file_name, $document_type, $new_file_name, $file_size, $_SESSION['user_id'], $description]);
                            
                            $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, ip_address) VALUES (?, 'insert', 'documents', ?, ?)");
                            $stmt->execute([$_SESSION['user_id'], $pdo->lastInsertId(), $_SERVER['REMOTE_ADDR']]);
                            
                            $success = 'Document uploaded successfully.';
                        } catch (PDOException $e) {
                            $error = 'Database error occurred.';
                            error_log($e->getMessage());
                        }
                    } else {
                        $error = 'Failed to upload file.';
                    }
                } else {
                    $error = 'File type not allowed. Allowed: ' . implode(', ', ALLOWED_EXTENSIONS);
                }
            } else {
                $error = 'File size exceeds maximum limit of ' . (MAX_FILE_SIZE / 1048576) . 'MB.';
            }
        } else {
            $error = 'Error uploading file.';
        }
    }
}

// Handle delete
if (isset($_GET['delete']) && $_SESSION['role'] === 'admin') {
    $stmt = $pdo->prepare("SELECT file_path FROM documents WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $doc = $stmt->fetch();
    
    if ($doc) {
        $file_path = UPLOAD_DIR . $doc['file_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        $stmt = $pdo->prepare("DELETE FROM documents WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, ip_address) VALUES (?, 'delete', 'documents', ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $_GET['delete'], $_SERVER['REMOTE_ADDR']]);
        
        $success = 'Document deleted.';
    }
}

// Get documents
$staff_filter = isset($_GET['staff_id']) ? $_GET['staff_id'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

$query = "SELECT d.*, CONCAT(s.first_name, ' ', s.last_name) as staff_name, s.employee_id, u.username as uploaded_by_name 
          FROM documents d 
          JOIN staff s ON d.staff_id = s.id 
          LEFT JOIN users u ON d.uploaded_by = u.id 
          WHERE 1=1";
$params = [];

if ($staff_filter) {
    $query .= " AND d.staff_id = ?";
    $params[] = $staff_filter;
}

if ($type_filter) {
    $query .= " AND d.document_type = ?";
    $params[] = $type_filter;
}

$query .= " ORDER BY d.upload_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$documents = $stmt->fetchAll();

// Get staff list
$stmt = $pdo->query("SELECT id, employee_id, first_name, last_name FROM staff WHERE status = 'active' ORDER BY first_name, last_name");
$staff_list = $stmt->fetchAll();

// Get document types
$stmt = $pdo->query("SELECT DISTINCT document_type FROM documents WHERE document_type IS NOT NULL AND document_type != '' ORDER BY document_type");
$doc_types = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents - Staff Tracker</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">Staff Tracker</div>
            <nav>
                <ul>
                    <li><a href="index.php">Dashboard</a></li>
                    <li><a href="staff.php">Staff</a></li>
                    <li><a href="ppe.php">PPE Register</a></li>
                    <li><a href="documents.php">Documents</a></li>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li><a href="users.php">Users</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <div class="user-info">
                <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?></div>
                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
            </div>
        </div>
    </header>

    <div class="container">
        <h1 style="color: white; margin: 2rem 0;">Document Management</h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Upload Document</h2>
                <div class="secure-indicator">🔒 Encrypted Storage</div>
            </div>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="staff_id">Staff Member *</label>
                        <select id="staff_id" name="staff_id" required>
                            <option value="">Select Staff</option>
                            <?php foreach ($staff_list as $staff): ?>
                                <option value="<?php echo $staff['id']; ?>" <?php echo (isset($_GET['staff_id']) && $_GET['staff_id'] == $staff['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($staff['employee_id'] . ' - ' . $staff['first_name'] . ' ' . $staff['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="document_type">Document Type *</label>
                        <select id="document_type" name="document_type" required>
                            <option value="">Select Type</option>
                            <option value="Contract">Contract</option>
                            <option value="ID Document">ID Document</option>
                            <option value="Qualification">Qualification</option>
                            <option value="Certification">Certification</option>
                            <option value="Medical">Medical</option>
                            <option value="Performance Review">Performance Review</option>
                            <option value="Warning Letter">Warning Letter</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Select File *</label>
                    <div class="file-upload" onclick="document.getElementById('document').click()">
                        <input type="file" id="document" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required onchange="updateFileName(this)">
                        <div id="file-upload-text">
                            <p style="font-size: 3rem; margin-bottom: 1rem;">📄</p>
                            <p style="font-weight: 600; margin-bottom: 0.5rem;">Click to select file</p>
                            <p style="color: var(--text-light); font-size: 0.9rem;">
                                Allowed: PDF, DOC, DOCX, JPG, PNG (Max: <?php echo MAX_FILE_SIZE / 1048576; ?>MB)
                            </p>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">📤 Upload Document</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Documents</h2>
            </div>
            
            <div class="search-bar">
                <form method="GET" action="" style="display: flex; gap: 1rem;">
                    <select name="staff_id" onchange="this.form.submit()">
                        <option value="">All Staff</option>
                        <?php foreach ($staff_list as $staff): ?>
                            <option value="<?php echo $staff['id']; ?>" <?php echo $staff_filter == $staff['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="type" onchange="this.form.submit()">
                        <option value="">All Types</option>
                        <?php foreach ($doc_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type['document_type']); ?>" <?php echo $type_filter === $type['document_type'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['document_type']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Document Name</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Upload Date</th>
                            <th>Uploaded By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($documents)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2rem;">No documents found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($doc['staff_name'] . ' (' . $doc['employee_id'] . ')'); ?></td>
                                    <td><?php echo htmlspecialchars($doc['document_name']); ?></td>
                                    <td><span class="badge badge-secondary"><?php echo htmlspecialchars($doc['document_type']); ?></span></td>
                                    <td><?php echo number_format($doc['file_size'] / 1024, 2); ?> KB</td>
                                    <td><?php echo date('M d, Y H:i', strtotime($doc['upload_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($doc['uploaded_by_name']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="download.php?id=<?php echo $doc['id']; ?>" class="btn btn-primary btn-sm">Download</a>
                                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                                <a href="?delete=<?php echo $doc['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this document?')">Delete</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        function updateFileName(input) {
            const fileText = document.getElementById('file-upload-text');
            if (input.files.length > 0) {
                const fileName = input.files[0].name;
                const fileSize = (input.files[0].size / 1024).toFixed(2);
                fileText.innerHTML = `
                    <p style="font-size: 3rem; margin-bottom: 1rem;">✓</p>
                    <p style="font-weight: 600; margin-bottom: 0.5rem;">${fileName}</p>
                    <p style="color: var(--success); font-size: 0.9rem;">Size: ${fileSize} KB</p>
                `;
            }
        }
    </script>
</body>
</html>
