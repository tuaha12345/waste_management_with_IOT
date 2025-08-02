
<?php
// Add cache prevention headers at the very top
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once 'config.php';
requireLogin();
requireAdmin();

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "";

// Handle user deletion
if (isset($_POST['delete_user']) && isset($_POST['user_id'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "❌ Invalid request. Please try again.";
        $message_type = "error";
    } else {
        $user_id = (int)$_POST['user_id'];
        
        // Don't allow deletion of current admin
        if ($user_id == $_SESSION['user_id']) {
            $message = "❌ You cannot delete your own account!";
            $message_type = "error";
        } else {
            // Get user info before deletion
            $check_sql = "SELECT username, user_type FROM users WHERE id = $user_id";
            $check_result = mysqli_query($conn, $check_sql);
            
            if ($check_result && mysqli_num_rows($check_result) > 0) {
                $user_data = mysqli_fetch_assoc($check_result);
                $username = $user_data['username'];
                $user_type = $user_data['user_type'];
                
                // Delete the user
                $delete_sql = "DELETE FROM users WHERE id = $user_id";
                if (mysqli_query($conn, $delete_sql)) {
                    $message = "✅ User '$username' ($user_type) has been deleted successfully!";
                    $message_type = "success";
                    // Generate new CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                } else {
                    $message = "❌ Failed to delete user: " . mysqli_error($conn);
                    $message_type = "error";
                }
            } else {
                $message = "❌ User not found!";
                $message_type = "error";
            }
        }
    }
}

// Handle status toggle
if (isset($_POST['toggle_status']) && isset($_POST['user_id'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "❌ Invalid request. Please try again.";
        $message_type = "error";
    } else {
        $user_id = (int)$_POST['user_id'];
        $new_status = mysqli_real_escape_string($conn, $_POST['new_status']);
        
        // Don't allow deactivating current admin
        if ($user_id == $_SESSION['user_id'] && $new_status == 'inactive') {
            $message = "❌ You cannot deactivate your own account!";
            $message_type = "error";
        } else {
            $update_sql = "UPDATE users SET status = '$new_status', updated_at = NOW() WHERE id = $user_id";
            if (mysqli_query($conn, $update_sql)) {
                $status_text = ($new_status == 'active') ? 'activated' : 'deactivated';
                $message = "✅ User has been $status_text successfully!";
                $message_type = "success";
                // Generate new CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } else {
                $message = "❌ Failed to update user status: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    }
}

// Get search and filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_type = isset($_GET['filter_type']) ? mysqli_real_escape_string($conn, $_GET['filter_type']) : '';
$filter_status = isset($_GET['filter_status']) ? mysqli_real_escape_string($conn, $_GET['filter_status']) : '';

// Build the WHERE clause
$where_conditions = array();
if (!empty($search)) {
    $where_conditions[] = "(username LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}
if (!empty($filter_type)) {
    $where_conditions[] = "user_type = '$filter_type'";
}
if (!empty($filter_status)) {
    $where_conditions[] = "status = '$filter_status'";
}

$where_clause = "";
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM users $where_clause";
$count_result = mysqli_query($conn, $count_sql);
$total_users = mysqli_fetch_assoc($count_result)['total'];

// Pagination
$per_page = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;
$total_pages = ceil($total_users / $per_page);

// Get users with pagination
$sql = "SELECT id, username, email, password, phone, address, user_type, status, created_at, updated_at 
        FROM users 
        $where_clause 
        ORDER BY created_at DESC 
        LIMIT $per_page OFFSET $offset";

$result = mysqli_query($conn, $sql);

// Get user statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN user_type = 'admin' THEN 1 ELSE 0 END) as admins,
    SUM(CASE WHEN user_type = 'user' THEN 1 ELSE 0 END) as regular_users,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_users
    FROM users";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .main-content {
            flex: 1;
            padding: 30px 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .breadcrumb {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .breadcrumb a {
            color: #007bff;
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .page-header {
            margin-bottom: 30px;
        }
        
        .page-title {
            font-size: 28px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .page-subtitle {
            color: #666;
            font-size: 16px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            font-size: 18px;
            font-weight: bold;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
            text-align: center;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid #007bff;
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .search-filter-bar {
            display: grid;
            grid-template-columns: 1fr auto auto auto;
            gap: 15px;
            margin-bottom: 20px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input,
        .form-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            margin: 2px;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(0,0,0,0.2);
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #212529;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .users-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .users-table th,
        .users-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .users-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
            position: sticky;
            top: 0;
        }
        
        .users-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .badge-admin {
            background: #dc3545;
            color: white;
        }
        
        .badge-user {
            background: #007bff;
            color: white;
        }
        
        .badge-active {
            background: #28a745;
            color: white;
        }
        
        .badge-inactive {
            background: #6c757d;
            color: white;
        }
        
        .actions {
            white-space: nowrap;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #333;
            border-radius: 4px;
        }
        
        .pagination a:hover {
            background: #007bff;
            color: white;
        }
        
        .pagination .current {
            background: #007bff;
            color: white;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 20px;
            border-radius: 10px;
            width: 90%;
            max-width: 400px;
            text-align: center;
        }
        
        .modal h3 {
            margin-bottom: 15px;
            color: #333;
        }
        
        .modal p {
            margin-bottom: 20px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .search-filter-bar {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="breadcrumb">
                <a href="admin_dashboard.php">🏠 Admin Dashboard</a> &gt; 
                <span>👥 Manage Users</span>
            </div>
            
            <div class="page-header">
                <h1 class="page-title">👥 User Management</h1>
                <p class="page-subtitle">View, manage and control user accounts</p>
            </div>

            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['active_users']; ?></div>
                    <div class="stat-label">Active Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['admins']; ?></div>
                    <div class="stat-label">Administrators</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['regular_users']; ?></div>
                    <div class="stat-label">Regular Users</div>
                </div>
            </div>

            <!-- Search and Filter -->
            <div class="card">
                <div class="card-header">
                    🔍 Search & Filter Users
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="search-filter-bar">
                            <div class="form-group">
                                <label>Search Users</label>
                                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                       placeholder="Search by username, email, or phone...">
                            </div>
                            <div class="form-group">
                                <label>User Type</label>
                                <select name="filter_type">
                                    <option value="">All Types</option>
                                    <option value="admin" <?php echo $filter_type == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    <option value="user" <?php echo $filter_type == 'user' ? 'selected' : ''; ?>>User</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Status</label>
                                <select name="filter_status">
                                    <option value="">All Status</option>
                                    <option value="active" <?php echo $filter_status == 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $filter_status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">🔍 Search</button>
                                <a href="manage_users.php" class="btn btn-secondary">🔄 Clear</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Users Table -->
            <div class="card">
                <div class="card-header">
                    📋 Users List (<?php echo $total_users; ?> total)
                </div>
                <div class="card-body">
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <div class="table-container">
                            <table class="users-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Address</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($user = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td><?php echo $user['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                    <small style="color: #007bff;">(Current User)</small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($user['address'], 0, 30)) . (strlen($user['address']) > 30 ? '...' : ''); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $user['user_type']; ?>">
                                                    <?php echo ucfirst($user['user_type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?php echo $user['status']; ?>">
                                                    <?php echo ucfirst($user['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                            <td class="actions">
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <!-- Status Toggle -->
                                                    <form method="POST" style="display: inline;" 
                                                          onsubmit="return confirm('Are you sure you want to <?php echo $user['status'] == 'active' ? 'deactivate' : 'activate'; ?> this user?')">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <input type="hidden" name="new_status" value="<?php echo $user['status'] == 'active' ? 'inactive' : 'active'; ?>">
                                                        <button type="submit" name="toggle_status" 
                                                                class="btn btn-sm <?php echo $user['status'] == 'active' ? 'btn-warning' : 'btn-success'; ?>">
                                                            <?php echo $user['status'] == 'active' ? '⏸️ Deactivate' : '▶️ Activate'; ?>
                                                        </button>
                                                    </form>
                                                    
                                                    <!-- Delete Button -->
                                                    <button type="button" class="btn btn-sm btn-danger" 
                                                            onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                                        🗑️ Delete
                                                    </button>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Current User</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php if ($page > 1): ?>
                                    <a href="?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_type) ? '&filter_type=' . $filter_type : ''; ?><?php echo !empty($filter_status) ? '&filter_status=' . $filter_status : ''; ?>">First</a>
                                    <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_type) ? '&filter_type=' . $filter_type : ''; ?><?php echo !empty($filter_status) ? '&filter_status=' . $filter_status : ''; ?>">Previous</a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="current"><?php echo $i; ?></span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_type) ? '&filter_type=' . $filter_type : ''; ?><?php echo !empty($filter_status) ? '&filter_status=' . $filter_status : ''; ?>"><?php echo $i; ?></a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_type) ? '&filter_type=' . $filter_type : ''; ?><?php echo !empty($filter_status) ? '&filter_status=' . $filter_status : ''; ?>">Next</a>
                                    <a href="?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($filter_type) ? '&filter_type=' . $filter_type : ''; ?><?php echo !empty($filter_status) ? '&filter_status=' . $filter_status : ''; ?>">Last</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px; color: #666;">
                            <h3>📭 No Users Found</h3>
                            <p>No users match your search criteria.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>⚠️ Confirm Deletion</h3>
            <p id="deleteMessage">Are you sure you want to delete this user?</p>
            <form id="deleteForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="user_id" id="deleteUserId">
                <button type="submit" name="delete_user" class="btn btn-danger">🗑️ Yes, Delete</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()">❌ Cancel</button>
            </form>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        function confirmDelete(userId, username) {
            document.getElementById('deleteUserId').value = userId;
            document.getElementById('deleteMessage').innerHTML = 
                'Are you sure you want to delete user <strong>"' + username + '"</strong>?<br><br>' +
                '<span style="color: #dc3545; font-size: 14px;">⚠️ This action cannot be undone!</span>';
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>