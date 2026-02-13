<?php
require_once 'includes/config.php';
check_auth();

$error = '';
$success = '';
$encryption_key = 'YOUR_SECRET_ENCRYPTION_KEY_CHANGE_THIS'; // Store this securely, ideally in environment variable

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid security token.';
    } else {
        $employee_id = sanitize_input($_POST['employee_id']);
        $first_name = sanitize_input($_POST['first_name']);
        $last_name = sanitize_input($_POST['last_name']);
        $email = sanitize_input($_POST['email']);
        $phone = sanitize_input($_POST['phone']);
        $occupation = sanitize_input($_POST['occupation']);
        $start_date = $_POST['start_date'];
        $bank_name = sanitize_input($_POST['bank_name']);
        $bank_account = $_POST['bank_account'];
        $status = $_POST['status'];
        
        // Encrypt bank account number
        $bank_account_encrypted = encrypt_data($bank_account, $encryption_key);
        
        try {
            if (isset($_POST['staff_id']) && !empty($_POST['staff_id'])) {
                // Update existing staff
                $stmt = $pdo->prepare("UPDATE staff SET employee_id = ?, first_name = ?, last_name = ?, email = ?, phone = ?, occupation = ?, start_date = ?, bank_name = ?, bank_account_encrypted = ?, status = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$employee_id, $first_name, $last_name, $email, $phone, $occupation, $start_date, $bank_name, $bank_account_encrypted, $status, $_POST['staff_id']]);
                
                // Log action
                $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, ip_address) VALUES (?, 'update', 'staff', ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $_POST['staff_id'], $_SERVER['REMOTE_ADDR']]);
                
                $success = 'Staff member updated successfully.';
            } else {
                // Insert new staff
                $stmt = $pdo->prepare("INSERT INTO staff (employee_id, first_name, last_name, email, phone, occupation, start_date, bank_name, bank_account_encrypted, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$employee_id, $first_name, $last_name, $email, $phone, $occupation, $start_date, $bank_name, $bank_account_encrypted, $status, $_SESSION['user_id']]);
                
                $new_id = $pdo->lastInsertId();
                
                // Log action
                $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, ip_address) VALUES (?, 'insert', 'staff', ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $new_id, $_SERVER['REMOTE_ADDR']]);
                
                $success = 'Staff member added successfully.';
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = 'Employee ID already exists.';
            } else {
                $error = 'Database error occurred.';
                error_log($e->getMessage());
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete']) && $_SESSION['role'] === 'admin') {
    $stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    
    $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, ip_address) VALUES (?, 'delete', 'staff', ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $_GET['delete'], $_SERVER['REMOTE_ADDR']]);
    
    $success = 'Staff member deleted.';
}

// Get all staff
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

$query = "SELECT * FROM staff WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (first_name LIKE ? OR last_name LIKE ? OR employee_id LIKE ? OR occupation LIKE ?)";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param, $search_param];
}

if ($status_filter !== 'all') {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$staff_list = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management - Staff Tracker</title>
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
        <h1 style="color: white; margin: 2rem 0;">Staff Management</h1>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Add New Staff Member</h2>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="employee_id">Employee ID *</label>
                        <input type="text" id="employee_id" name="employee_id" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone">
                    </div>
                    
                    <div class="form-group">
                        <label for="occupation">Occupation *</label>
                        <input type="text" id="occupation" name="occupation" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="start_date">Start Date *</label>
                        <input type="date" id="start_date" name="start_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="bank_name">Bank Name</label>
                        <input type="text" id="bank_name" name="bank_name">
                    </div>
                    
                    <div class="form-group">
                        <label for="bank_account">Bank Account Number (Encrypted) 🔒</label>
                        <input type="text" id="bank_account" name="bank_account">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="active">Active</option>
                            <option value="on_leave">On Leave</option>
                            <option value="terminated">Terminated</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">➕ Add Staff Member</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Staff List</h2>
            </div>
            
            <div class="search-bar">
                <form method="GET" action="" style="display: flex; gap: 1rem; flex: 1;">
                    <input type="text" name="search" placeholder="Search by name, ID, or occupation..." value="<?php echo htmlspecialchars($search); ?>">
                    <select name="status">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="on_leave" <?php echo $status_filter === 'on_leave' ? 'selected' : ''; ?>>On Leave</option>
                        <option value="terminated" <?php echo $status_filter === 'terminated' ? 'selected' : ''; ?>>Terminated</option>
                    </select>
                    <button type="submit" class="btn btn-primary">🔍 Search</button>
                </form>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Occupation</th>
                            <th>Start Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($staff_list)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2rem;">No staff members found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($staff_list as $staff): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($staff['employee_id']); ?></td>
                                    <td><?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($staff['email']); ?></td>
                                    <td><?php echo htmlspecialchars($staff['occupation']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($staff['start_date'])); ?></td>
                                    <td>
                                        <?php
                                        $badge_class = 'badge-success';
                                        if ($staff['status'] === 'on_leave') $badge_class = 'badge-warning';
                                        if ($staff['status'] === 'terminated') $badge_class = 'badge-danger';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $staff['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="staff_view.php?id=<?php echo $staff['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                            <a href="documents.php?staff_id=<?php echo $staff['id']; ?>" class="btn btn-secondary btn-sm">📄 Docs</a>
                                            <?php if ($_SESSION['role'] === 'admin'): ?>
                                                <a href="?delete=<?php echo $staff['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this staff member?')">Delete</a>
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
</body>
</html>
