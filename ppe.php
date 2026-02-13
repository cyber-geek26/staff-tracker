<?php
require_once 'includes/config.php';
check_auth();

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        if ($_POST['action'] === 'issue') {
            $staff_id = $_POST['staff_id'];
            $item_name = sanitize_input($_POST['item_name']);
            $item_type = sanitize_input($_POST['item_type']);
            $size = sanitize_input($_POST['size']);
            $issue_date = $_POST['issue_date'];
            $condition_issued = $_POST['condition_issued'];
            $quantity = $_POST['quantity'];
            $notes = sanitize_input($_POST['notes']);
            
            try {
                $stmt = $pdo->prepare("INSERT INTO ppe_register (staff_id, item_name, item_type, size, issue_date, condition_issued, quantity, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$staff_id, $item_name, $item_type, $size, $issue_date, $condition_issued, $quantity, $notes]);
                
                $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, ip_address) VALUES (?, 'insert', 'ppe_register', ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $pdo->lastInsertId(), $_SERVER['REMOTE_ADDR']]);
                
                $success = 'PPE item issued successfully.';
            } catch (PDOException $e) {
                $error = 'Error issuing PPE item.';
                error_log($e->getMessage());
            }
        } elseif ($_POST['action'] === 'return') {
            $ppe_id = $_POST['ppe_id'];
            $return_date = $_POST['return_date'];
            $condition_returned = $_POST['condition_returned'];
            
            try {
                $stmt = $pdo->prepare("UPDATE ppe_register SET return_date = ?, condition_returned = ? WHERE id = ?");
                $stmt->execute([$return_date, $condition_returned, $ppe_id]);
                
                $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, ip_address) VALUES (?, 'update', 'ppe_register', ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $ppe_id, $_SERVER['REMOTE_ADDR']]);
                
                $success = 'PPE item returned successfully.';
            } catch (PDOException $e) {
                $error = 'Error returning PPE item.';
                error_log($e->getMessage());
            }
        }
    }
}

// Get PPE records
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'active';
$staff_filter = isset($_GET['staff_id']) ? $_GET['staff_id'] : '';

$query = "SELECT p.*, CONCAT(s.first_name, ' ', s.last_name) as staff_name, s.employee_id 
          FROM ppe_register p 
          JOIN staff s ON p.staff_id = s.id 
          WHERE 1=1";
$params = [];

if ($filter === 'active') {
    $query .= " AND p.return_date IS NULL";
} elseif ($filter === 'returned') {
    $query .= " AND p.return_date IS NOT NULL";
}

if ($staff_filter) {
    $query .= " AND p.staff_id = ?";
    $params[] = $staff_filter;
}

$query .= " ORDER BY p.issue_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$ppe_records = $stmt->fetchAll();

// Get staff list for dropdown
$stmt = $pdo->query("SELECT id, employee_id, first_name, last_name FROM staff WHERE status = 'active' ORDER BY first_name, last_name");
$staff_list = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPE Register - Staff Tracker</title>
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
        <h1 style="color: white; margin: 2rem 0;">PPE Register</h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Issue PPE</h2>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="action" value="issue">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="staff_id">Staff Member *</label>
                        <select id="staff_id" name="staff_id" required>
                            <option value="">Select Staff</option>
                            <?php foreach ($staff_list as $staff): ?>
                                <option value="<?php echo $staff['id']; ?>">
                                    <?php echo htmlspecialchars($staff['employee_id'] . ' - ' . $staff['first_name'] . ' ' . $staff['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="item_name">Item Name *</label>
                        <input type="text" id="item_name" name="item_name" placeholder="e.g., Safety Helmet" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="item_type">Item Type *</label>
                        <select id="item_type" name="item_type" required>
                            <option value="">Select Type</option>
                            <option value="Head Protection">Head Protection</option>
                            <option value="Eye Protection">Eye Protection</option>
                            <option value="Hearing Protection">Hearing Protection</option>
                            <option value="Respiratory Protection">Respiratory Protection</option>
                            <option value="Hand Protection">Hand Protection</option>
                            <option value="Foot Protection">Foot Protection</option>
                            <option value="Body Protection">Body Protection</option>
                            <option value="Fall Protection">Fall Protection</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="size">Size</label>
                        <input type="text" id="size" name="size" placeholder="e.g., Large, 10">
                    </div>
                    
                    <div class="form-group">
                        <label for="issue_date">Issue Date *</label>
                        <input type="date" id="issue_date" name="issue_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="condition_issued">Condition *</label>
                        <select id="condition_issued" name="condition_issued" required>
                            <option value="new">New</option>
                            <option value="good">Good</option>
                            <option value="fair">Fair</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantity">Quantity *</label>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="2"></textarea>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">🦺 Issue PPE</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">PPE Records</h2>
            </div>
            
            <div class="search-bar">
                <form method="GET" action="" style="display: flex; gap: 1rem;">
                    <select name="filter" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Items</option>
                        <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Active (Not Returned)</option>
                        <option value="returned" <?php echo $filter === 'returned' ? 'selected' : ''; ?>>Returned</option>
                    </select>
                    
                    <select name="staff_id" onchange="this.form.submit()">
                        <option value="">All Staff</option>
                        <?php foreach ($staff_list as $staff): ?>
                            <option value="<?php echo $staff['id']; ?>" <?php echo $staff_filter == $staff['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?>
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
                            <th>Item Name</th>
                            <th>Type</th>
                            <th>Size</th>
                            <th>Issue Date</th>
                            <th>Return Date</th>
                            <th>Condition</th>
                            <th>Qty</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ppe_records)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 2rem;">No PPE records found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ppe_records as $ppe): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ppe['staff_name'] . ' (' . $ppe['employee_id'] . ')'); ?></td>
                                    <td><?php echo htmlspecialchars($ppe['item_name']); ?></td>
                                    <td><?php echo htmlspecialchars($ppe['item_type']); ?></td>
                                    <td><?php echo htmlspecialchars($ppe['size']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($ppe['issue_date'])); ?></td>
                                    <td>
                                        <?php echo $ppe['return_date'] ? date('M d, Y', strtotime($ppe['return_date'])) : '<span class="badge badge-warning">Not Returned</span>'; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-success"><?php echo ucfirst($ppe['condition_issued']); ?></span>
                                        <?php if ($ppe['condition_returned']): ?>
                                            → <span class="badge badge-secondary"><?php echo ucfirst($ppe['condition_returned']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $ppe['quantity']; ?></td>
                                    <td>
                                        <?php if (!$ppe['return_date']): ?>
                                            <button class="btn btn-primary btn-sm" onclick="showReturnModal(<?php echo $ppe['id']; ?>, '<?php echo htmlspecialchars($ppe['item_name']); ?>')">Return</button>
                                        <?php else: ?>
                                            <span class="badge badge-success">Completed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Return PPE Modal -->
    <div id="returnModal" class="modal">
        <div class="modal-content">
            <h2>Return PPE Item</h2>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="action" value="return">
                <input type="hidden" name="ppe_id" id="return_ppe_id">
                
                <p id="return_item_name" style="margin-bottom: 1.5rem; font-weight: 600;"></p>
                
                <div class="form-group">
                    <label for="return_date">Return Date *</label>
                    <input type="date" id="return_date" name="return_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="condition_returned">Condition on Return *</label>
                    <select id="condition_returned" name="condition_returned" required>
                        <option value="good">Good</option>
                        <option value="fair">Fair</option>
                        <option value="poor">Poor</option>
                        <option value="damaged">Damaged</option>
                    </select>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-success">✓ Confirm Return</button>
                    <button type="button" class="btn btn-secondary" onclick="closeReturnModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        function showReturnModal(ppeId, itemName) {
            document.getElementById('return_ppe_id').value = ppeId;
            document.getElementById('return_item_name').textContent = 'Returning: ' + itemName;
            document.getElementById('returnModal').classList.add('active');
        }
        
        function closeReturnModal() {
            document.getElementById('returnModal').classList.remove('active');
        }
        
        // Close modal when clicking outside
        document.getElementById('returnModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReturnModal();
            }
        });
    </script>
</body>
</html>
