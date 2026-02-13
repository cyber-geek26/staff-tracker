<?php
require_once 'includes/config.php';
check_auth();

if (!isset($_GET['id'])) {
    header('Location: staff.php');
    exit();
}

$staff_id = $_GET['id'];
$encryption_key = 'YOUR_SECRET_ENCRYPTION_KEY_CHANGE_THIS';

// Get staff details
$stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
$stmt->execute([$staff_id]);
$staff = $stmt->fetch();

if (!$staff) {
    header('Location: staff.php');
    exit();
}

// Get PPE records
$stmt = $pdo->prepare("SELECT * FROM ppe_register WHERE staff_id = ? ORDER BY issue_date DESC");
$stmt->execute([$staff_id]);
$ppe_records = $stmt->fetchAll();

// Get documents
$stmt = $pdo->prepare("SELECT * FROM documents WHERE staff_id = ? ORDER BY upload_date DESC");
$stmt->execute([$staff_id]);
$documents = $stmt->fetchAll();

// Decrypt bank account if user has permission
$bank_account_display = '••••••••';
if ($_SESSION['role'] === 'admin' && $staff['bank_account_encrypted']) {
    try {
        $bank_account_display = decrypt_data($staff['bank_account_encrypted'], $encryption_key);
    } catch (Exception $e) {
        $bank_account_display = 'Decryption Error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?> - Staff Tracker</title>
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
        <div style="display: flex; align-items: center; gap: 1rem; margin: 2rem 0;">
            <a href="staff.php" class="btn btn-secondary">← Back to Staff</a>
            <h1 style="color: white; margin: 0;">Staff Profile</h1>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Personal Information</h2>
                <?php
                $status_class = 'badge-success';
                if ($staff['status'] === 'on_leave') $status_class = 'badge-warning';
                if ($staff['status'] === 'terminated') $status_class = 'badge-danger';
                ?>
                <span class="badge <?php echo $status_class; ?>" style="font-size: 1rem; padding: 0.5rem 1rem;">
                    <?php echo ucfirst(str_replace('_', ' ', $staff['status'])); ?>
                </span>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label>Employee ID</label>
                    <input type="text" value="<?php echo htmlspecialchars($staff['employee_id']); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" value="<?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="text" value="<?php echo htmlspecialchars($staff['email']); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" value="<?php echo htmlspecialchars($staff['phone']); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Occupation</label>
                    <input type="text" value="<?php echo htmlspecialchars($staff['occupation']); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Start Date</label>
                    <input type="text" value="<?php echo date('M d, Y', strtotime($staff['start_date'])); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Bank Name</label>
                    <input type="text" value="<?php echo htmlspecialchars($staff['bank_name']); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Bank Account Number 🔒</label>
                    <input type="text" value="<?php echo htmlspecialchars($bank_account_display); ?>" readonly>
                    <?php if ($_SESSION['role'] !== 'admin'): ?>
                        <small style="color: var(--text-light); margin-top: 0.5rem; display: block;">Encrypted - Admin access required</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">PPE Register (<?php echo count($ppe_records); ?> items)</h2>
                <a href="ppe.php?staff_id=<?php echo $staff_id; ?>" class="btn btn-primary btn-sm">View All</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Type</th>
                            <th>Issue Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ppe_records)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 2rem;">No PPE issued yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice($ppe_records, 0, 5) as $ppe): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ppe['item_name']); ?></td>
                                    <td><?php echo htmlspecialchars($ppe['item_type']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($ppe['issue_date'])); ?></td>
                                    <td><?php echo $ppe['return_date'] ? date('M d, Y', strtotime($ppe['return_date'])) : '-'; ?></td>
                                    <td>
                                        <?php if ($ppe['return_date']): ?>
                                            <span class="badge badge-success">Returned</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Active</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Documents (<?php echo count($documents); ?> files)</h2>
                <a href="documents.php?staff_id=<?php echo $staff_id; ?>" class="btn btn-primary btn-sm">View All</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Document Name</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Upload Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($documents)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 2rem;">No documents uploaded yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice($documents, 0, 5) as $doc): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($doc['document_name']); ?></td>
                                    <td><span class="badge badge-secondary"><?php echo htmlspecialchars($doc['document_type']); ?></span></td>
                                    <td><?php echo number_format($doc['file_size'] / 1024, 2); ?> KB</td>
                                    <td><?php echo date('M d, Y', strtotime($doc['upload_date'])); ?></td>
                                    <td>
                                        <a href="download.php?id=<?php echo $doc['id']; ?>" class="btn btn-primary btn-sm">Download</a>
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
</body>
</html>
