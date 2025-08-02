<?php
require_once 'config.php';
requireLogin();
requireAdmin();

// Handle lid control
if (isset($_POST['lid_action'])) {
    $lid_status = $_POST['lid_action'];
    
    $check_sql = "SELECT * FROM lid_control WHERE id = 1";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        $update_sql = "UPDATE lid_control SET status = '$lid_status', updated_at = NOW() WHERE id = 1";
        mysqli_query($conn, $update_sql);
    } else {
        $insert_sql = "INSERT INTO lid_control (id, status, updated_at) VALUES (1, '$lid_status', NOW())";
        mysqli_query($conn, $insert_sql);
    }
    
    header("Location: admin_dashboard.php");
    exit;
}

// Get current lid status
$lid_sql = "SELECT status FROM lid_control WHERE id = 1 ORDER BY updated_at DESC LIMIT 1";
$lid_result = mysqli_query($conn, $lid_sql);
$current_lid_status = "close";
if ($lid_result && mysqli_num_rows($lid_result) > 0) {
    $lid_row = mysqli_fetch_assoc($lid_result);
    $current_lid_status = $lid_row['status'];
}

// Get statistics
$total_users_sql = "SELECT COUNT(*) as total FROM users WHERE user_type = 'user'";
$total_users_result = mysqli_query($conn, $total_users_sql);
$total_users = mysqli_fetch_assoc($total_users_result)['total'];

$total_waste_sql = "SELECT COUNT(*) as total FROM waste_data";
$total_waste_result = mysqli_query($conn, $total_waste_sql);
$total_waste = mysqli_fetch_assoc($total_waste_result)['total'];

$today_waste_sql = "SELECT COUNT(*) as total FROM waste_data WHERE DATE(time) = CURDATE()";
$today_waste_result = mysqli_query($conn, $today_waste_sql);
$today_waste = mysqli_fetch_assoc($today_waste_result)['total'];

// Get waste type statistics
$waste_types_sql = "SELECT waste_type, COUNT(*) as count FROM waste_data GROUP BY waste_type";
$waste_types_result = mysqli_query($conn, $waste_types_sql);
$waste_stats = [];
while ($row = mysqli_fetch_assoc($waste_types_result)) {
    $waste_stats[$row['waste_type']] = $row['count'];
}

// Get recent waste data
$recent_waste_sql = "SELECT wd.* FROM waste_data wd 
                     LEFT JOIN users u ON wd.user_id = u.id 
                     ORDER BY wd.time DESC LIMIT 10";
$recent_waste_result = mysqli_query($conn, $recent_waste_sql);

// Get recent users
$recent_users_sql = "SELECT * FROM users WHERE user_type = 'user' ORDER BY created_at DESC LIMIT 5";
$recent_users_result = mysqli_query($conn, $recent_users_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Waste Management System</title>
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
            max-width: 1200px;
            margin: 0 auto;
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 40px;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        .control-panel {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .control-header {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .lid-status {
            display: inline-block;
            padding: 12px 20px;
            border-radius: 25px;
            font-weight: bold;
            margin-bottom: 20px;
        }
        
        .status-open {
            background-color: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }
        
        .status-closed {
            background-color: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }
        
        .lid-button {
            padding: 12px 30px;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: bold;
        }
        
        .btn-open {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }
        
        .btn-open:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        
        .btn-close {
            background: linear-gradient(135deg, #dc3545, #e74c3c);
            color: white;
        }
        
        .btn-close:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            font-size: 18px;
            font-weight: bold;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
        }
        
        .table tr:hover {
            background-color: #f8f9fa;
        }
        
        .waste-type {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }
        
        .waste-metal {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .waste-wet {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .waste-others {
            background-color: #e2e3f1;
            color: #383d41;
        }
        
        .user-list {
            list-style: none;
        }
        
        .user-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .user-item:last-child {
            border-bottom: none;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        
        .user-info h4 {
            margin: 0 0 5px 0;
            color: #333;
            font-size: 14px;
        }
        
        .user-info p {
            margin: 0;
            color: #666;
            font-size: 12px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .action-btn {
            padding: 15px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #ffc107, #ffb74d);
            color: white;
        }
        
        .btn-info {
            background: linear-gradient(135deg, #17a2b8, #20c997);
            color: white;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="page-header">
                <h1 class="page-title">Admin Dashboard</h1>
                <p class="page-subtitle">Monitor and manage your waste management system</p>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🗑️</div>
                    <div class="stat-number"><?php echo $total_waste; ?></div>
                    <div class="stat-label">Total Waste Records</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-number"><?php echo $today_waste; ?></div>
                    <div class="stat-label">Today's Waste</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">⚙️</div>
                    <div class="stat-number"><?php echo ucfirst($current_lid_status); ?></div>
                    <div class="stat-label">Lid Status</div>
                </div>
            </div>
            
            <!-- Lid Control Panel -->
            <div class="control-panel">
                <div class="control-header">
                    🔧 IoT Lid Control System
                </div>
                
                <div class="lid-status <?php echo ($current_lid_status == 'open') ? 'status-open' : 'status-closed'; ?>">
                    Status: Lid is <?php echo strtoupper($current_lid_status); ?>
                </div>
                
                <form method="POST" style="display: inline-block;">
                    <?php if ($current_lid_status == 'close'): ?>
                        <button type="submit" name="lid_action" value="open" class="lid-button btn-open">
                            🔓 Open Lid
                        </button>
                    <?php else: ?>
                        <button type="submit" name="lid_action" value="close" class="lid-button btn-close">
                            🔒 Close Lid
                        </button>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Recent Waste Data -->
                <div class="card">
                    <div class="card-header">
                        📋 Recent Waste Data
                    </div>
                    <div class="card-body">
                        <div style="overflow-x: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if (mysqli_num_rows($recent_waste_result) > 0) {
                                        while ($row = mysqli_fetch_assoc($recent_waste_result)) {
                                            echo "<tr>";
                                            echo "<td>" . $row['user_name'] . "</td>";
                                            echo "<td><span class='waste-type waste-" . $row['waste_type'] . "'>" . $row['waste_type'] . "</span></td>";
                                            echo "<td>" . date('M j, Y', strtotime($row['time'])) . "</td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='3' style='text-align: center; color: #666;'>No data available</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Users -->
                <div class="card">
                    <div class="card-header">
                        👤 Recent Users
                    </div>
                    <div class="card-body">
                        <ul class="user-list">
                            <?php
                            if (mysqli_num_rows($recent_users_result) > 0) {
                                while ($user = mysqli_fetch_assoc($recent_users_result)) {
                                    $initials = strtoupper(substr($user['username'], 0, 1));
                                    echo "<li class='user-item'>";
                                    echo "<div class='user-avatar'>" . $initials . "</div>";
                                    echo "<div class='user-info'>";
                                    echo "<h4>" . $user['username'] . "</h4>";
                                    echo "<p>" . date('M j, Y', strtotime($user['created_at'])) . "</p>";
                                    echo "</div>";
                                    echo "</li>";
                                }
                            } else {
                                echo "<li style='text-align: center; color: #666; padding: 20px;'>No users found</li>";
                            }
                            ?>
                        </ul>
                    </div>
                </div>
            </div>
            

        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>

<?php
mysqli_close($conn);
?>