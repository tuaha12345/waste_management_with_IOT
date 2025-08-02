<?php
require_once 'config.php';
requireLogin();
$user_id = $_SESSION['user_id'];

// Handle lid control
if (isset($_POST['lid_action'])) {
    $lid_status = $_POST['lid_action'];
    
    // Update or insert lid status in database
    $check_sql = "SELECT * FROM lid_control WHERE id = 1";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_result) > 0) {
        // Update existing record
        $update_sql = "UPDATE lid_control SET status = '$lid_status', user_id='$user_id', updated_at = NOW() WHERE id = 1";
        mysqli_query($conn, $update_sql);
    } else {
        // Insert new record
        $insert_sql = "INSERT INTO lid_control (id, status, updated_at) VALUES (1, '$lid_status', NOW())";
        mysqli_query($conn, $insert_sql);
    }
    
    // Redirect to prevent form resubmission
    header("Location: user_dashboard.php");
    exit;
}

// Get current lid status
$lid_sql = "SELECT status FROM lid_control WHERE id = 1 ORDER BY updated_at DESC LIMIT 1";
$lid_result = mysqli_query($conn, $lid_sql);
$current_lid_status = "close"; // default
if ($lid_result && mysqli_num_rows($lid_result) > 0) {
    $lid_row = mysqli_fetch_assoc($lid_result);
    $current_lid_status = $lid_row['status'];
}






// Get user's waste statistics
$user_waste_sql = "SELECT COUNT(*) as total FROM waste_data WHERE user_id = '$user_id'";
$user_waste_result = mysqli_query($conn, $user_waste_sql);
$user_total_waste = mysqli_fetch_assoc($user_waste_result)['total'];

$user_today_sql = "SELECT COUNT(*) as total FROM waste_data WHERE user_id = '$user_id' AND DATE(time) = CURDATE()";
$user_today_result = mysqli_query($conn, $user_today_sql);
$user_today_waste = mysqli_fetch_assoc($user_today_result)['total'];

$user_month_sql = "SELECT COUNT(*) as total FROM waste_data WHERE user_id = '$user_id' AND MONTH(time) = MONTH(CURDATE()) AND YEAR(time) = YEAR(CURDATE())";
$user_month_result = mysqli_query($conn, $user_month_sql);
$user_month_waste = mysqli_fetch_assoc($user_month_result)['total'];

// Get user's waste type distribution
$waste_types_sql = "SELECT waste_type, COUNT(*) as count FROM waste_data WHERE user_id = '$user_id' GROUP BY waste_type";
$waste_types_result = mysqli_query($conn, $waste_types_sql);
$user_waste_stats = [];
while ($row = mysqli_fetch_assoc($waste_types_result)) {
    $user_waste_stats[$row['waste_type']] = $row['count'];
}

// Get recent waste data
$recent_sql = "SELECT * FROM waste_data WHERE user_id = '$user_id' ORDER BY time DESC LIMIT 10";
$recent_result = mysqli_query($conn, $recent_sql);

// Get current lid status
$lid_sql = "SELECT status FROM lid_control WHERE id = 1 ORDER BY updated_at DESC LIMIT 1";
$lid_result = mysqli_query($conn, $lid_sql);
$current_lid_status = "close";
if ($lid_result && mysqli_num_rows($lid_result) > 0) {
    $lid_row = mysqli_fetch_assoc($lid_result);
    $current_lid_status = $lid_row['status'];
}

// Get total weight submitted by user
$total_weight_sql = "SELECT SUM(weight) as total_weight FROM waste_data WHERE user_id = '$user_id'";
$total_weight_result = mysqli_query($conn, $total_weight_sql);
$total_weight = mysqli_fetch_assoc($total_weight_result)['total_weight'] ?: 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Waste Management System</title>
    <style>


                .control-panel {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }
        
        .lid-control {
            display: inline-block;
        }
        
        .lid-status {
            font-size: 18px;
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 5px;
            font-weight: bold;
        }
        
        .status-open {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-closed {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .lid-button {
            padding: 12px 30px;
            font-size: 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: bold;
        }
        
        .btn-open {
            background-color: #28a745;
            color: white;
        }
        
        .btn-open:hover {
            background-color: #218838;
        }
        
        .btn-close {
            background-color: #dc3545;
            color: white;
        }
        
        .btn-close:hover {
            background-color: #c82333;
        }

        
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
        
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.3);
        }
        
        .welcome-title {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .welcome-subtitle {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            padding: 12px 30px;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .status-open {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-closed {
            background-color: #f8d7da;
            color: #721c24;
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
        
        .waste-dry {
            background-color: #d4edda;
            color: #155724;
        }
        
        .waste-others {
            background-color: #e2e3f1;
            color: #383d41;
        }
        
        .waste-distribution {
            display: grid;
            gap: 15px;
        }
        
        .waste-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .waste-item:last-child {
            border-bottom: none;
        }
        
        .waste-name {
            font-weight: bold;
            text-transform: capitalize;
        }
        
        .waste-count {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .tips-section {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 30px;
        }
        
        .tips-title {
            font-size: 20px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tips-list {
            list-style: none;
            padding: 0;
        }
        
        .tips-list li {
            padding: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tips-list li:before {
            content: "✓";
            background: rgba(255,255,255,0.3);
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <!-- Welcome Section -->
            <div class="welcome-card">
                <h2 class="welcome-title">Welcome back, <?php echo $_SESSION['full_name']; ?>! 👋</h2>
                <p class="welcome-subtitle">Track your waste contributions and help make our environment cleaner</p>
            </div>
            
            <!-- Alert Messages -->
            <?php if (isset($success_msg)): ?>
                <div class="alert alert-success">
                    ✅ <?php echo $success_msg; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_msg)): ?>
                <div class="alert alert-error">
                    ❌ <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">🗑️</div>
                    <div class="stat-number"><?php echo $user_total_waste; ?></div>
                    <div class="stat-label">Total Submissions</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-number"><?php echo $user_today_waste; ?></div>
                    <div class="stat-label">Today's Submissions</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-number"><?php echo $user_month_waste; ?></div>
                    <div class="stat-label">This Month</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">⚖️</div>
                    <div class="stat-number"><?php echo number_format($total_weight, 1); ?> kg</div>
                    <div class="stat-label">Total Weight</div>
                </div>
            </div>
            
            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                

        <!------------------------- Lid Control Panel --------------------->
        <div class="control-panel">
            <h2>Lid Control</h2>
            <div class="lid-status <?php echo ($current_lid_status == 'open') ? 'status-open' : 'status-closed'; ?>">
                Current Status: Lid is <?php echo strtoupper($current_lid_status); ?>
            </div>
            
            <form method="POST" class="lid-control" id="lidForm">
                <?php if ($current_lid_status == 'close'): ?>
                    <button type="submit" name="lid_action" value="open" class="lid-button btn-open">
                        🔓 Open Lid
                    </button>
                <?php else: ?>
                    <button type="submit" name="lid_action" value="close" class="lid-button btn-close">
                        🔒 Close Lid
                    </button>

                    <script>
                        // Auto-close after 10 seconds if lid is open
                        setTimeout(function() {
                            // Create a hidden input to trigger "close"
                            const input = document.createElement("input");
                            input.type = "hidden";
                            input.name = "lid_action";
                            input.value = "close";
                            document.getElementById("lidForm").appendChild(input);
                            document.getElementById("lidForm").submit();
                        }, 10000); // 10,000 milliseconds = 10 seconds
                    </script>
                <?php endif; ?>
            </form>

        </div>


                
                <!-- Waste Type Distribution -->
                <div class="card">
                    <div class="card-header">
                        📈 Your Waste Distribution
                    </div>
<div class="card-body">
    <?php if (!empty($user_waste_stats)): ?>
        <?php
            // Define points per waste type
            $points_map = ['wet' => 5, 'metal' => 15, 'others' => 10];
            $total_points = 0;
        ?>
        <div class="waste-distribution">
            <?php foreach ($user_waste_stats as $type => $count): ?>
                <?php 
                    $icons = ['metal' => '🔩<sup>15</sup>', 'wet' => '💧<sup>5</sup>',  'others' => '♻️<sup>10</sup>'];
                    $waste_name = ($icons[$type] ?? '📦') . ' ' . ucfirst($type); 
                    $points = $points_map[$type] ?? 0;
                    $total_points += ($points * $count);
                ?>
                <div class="waste-item">
                    <span class="waste-name"><?php echo $waste_name; ?></span>
                    <span class="waste-count"><?php echo $count; ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 20px; font-weight: bold; font-size: 18px; color: #444;">
            ⭐ Total Points Earned: <span style="color: #4caf50;"><?php echo $total_points; ?></span>
        </div>
    <?php else: ?>
        <p style="text-align: center; color: #666; padding: 40px 0;">
            📊 No waste data submitted yet.<br>
            <small>Start by submitting your first waste entry!</small>
        </p>
    <?php endif; ?>
</div>

                </div>
            </div>
            
            <!-- Recent Submissions -->
            <div class="card">
                <div class="card-header">
                    🕒 Recent Submissions
                </div>
                <div class="card-body">
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Weight</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (mysqli_num_rows($recent_result) > 0) {
                                    while ($row = mysqli_fetch_assoc($recent_result)) {
                                        echo "<tr>";
                                        echo "<td><span class='waste-type waste-" . $row['waste_type'] . "'>" . $row['waste_type'] . "</span></td>";
                                        echo "<td>" . ($row['weight'] ? $row['weight'] . " kg" : "N/A") . "</td>";
                                        echo "<td>" . date('M j, Y', strtotime($row['time'])) . "</td>";
                                        echo "<td>" . date('h:i A', strtotime($row['time'])) . "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' style='text-align: center; color: #666; padding: 40px 0;'>No submissions yet. Start tracking your waste!</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Tips Section -->
            <div class="tips-section">
                <h3 class="tips-title">
                    💡 Waste Management Tips
                </h3>
                <ul class="tips-list">
                    <li>Separate waste at source for better recycling</li>
                    <li>Clean containers before disposing to avoid contamination</li>
                    <li>Compost organic waste to reduce landfill burden</li>
                    <li>Reuse items whenever possible before disposing</li>
                    <li>Check with local authorities for proper disposal methods</li>
                </ul>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
    
    <script>
        // Auto-refresh lid status every 30 seconds
        setInterval(function() {
            fetch('get_lid_status.php')
                .then(response => response.json())
                .then(data => {
                    const statusElement = document.querySelector('.status-indicator');
                    if (data.status === 'open') {
                        statusElement.className = 'status-indicator status-open';
                        statusElement.innerHTML = '🔓 Open';
                    } else {
                        statusElement.className = 'status-indicator status-closed';
                        statusElement.innerHTML = '🔒 Closed';
                    }
                })
                .catch(error => console.log('Error fetching lid status:', error));
        }, 30000);
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>