<?php
require_once 'includes/config.php';
check_auth();

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM staff WHERE status = 'active'");
$total_staff = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM ppe_register WHERE return_date IS NULL");
$active_ppe = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM documents");
$total_documents = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM staff WHERE status = 'on_leave'");
$on_leave = $stmt->fetch()['total'];

// Get recent staff additions
$stmt = $pdo->query("SELECT * FROM staff ORDER BY created_at DESC LIMIT 5");
$recent_staff = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Staff Tracker</title>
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
        <div class="secure-indicator">
            Secure Session Active
        </div>
        
        <h1 style="color: white; margin: 2rem 0;">Dashboard</h1>
        
        <div class="stats-grid">
            <div class="stat-card" style="background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);">
                <div class="stat-value"><?php echo $total_staff; ?></div>
                <div class="stat-label">Active Staff Members</div>
            </div>
            
            <div class="stat-card" style="background: linear-gradient(135deg, #27ae60 0%, #229954 100%);">
                <div class="stat-value"><?php echo $active_ppe; ?></div>
                <div class="stat-label">PPE Items Issued</div>
            </div>
            
            <div class="stat-card" style="background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);">
                <div class="stat-value"><?php echo $total_documents; ?></div>
                <div class="stat-label">Documents Stored</div>
            </div>
            
            <div class="stat-card" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);">
                <div class="stat-value"><?php echo $on_leave; ?></div>
                <div class="stat-label">Staff On Leave</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Recent Staff Additions</h2>
                <a href="staff.php" class="btn btn-primary">View All Staff</a>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <th>Occupation</th>
                            <th>Start Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_staff)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2rem;">
                                    No staff members yet. <a href="staff.php">Add your first employee</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_staff as $staff): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($staff['employee_id']); ?></td>
                                    <td><?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($staff['occupation']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($staff['start_date'])); ?></td>
                                    <td>
                                        <?php
                                        $badge_class = 'badge-success';
                                        if ($staff['status'] === 'on_leave') $badge_class = 'badge-warning';
                                        if ($staff['status'] === 'terminated') $badge_class = 'badge-danger';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo ucfirst($staff['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="staff_view.php?id=<?php echo $staff['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                        </div>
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
                <h2 class="card-title">Quick Actions</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <a href="staff.php?action=add" class="btn btn-success" style="justify-content: center;">
                    ➕ Add New Staff
                </a>
                <a href="ppe.php?action=issue" class="btn btn-primary" style="justify-content: center;">
                    🦺 Issue PPE
                </a>
                <a href="documents.php?action=upload" class="btn btn-secondary" style="justify-content: center;">
                    📄 Upload Document
                </a>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
