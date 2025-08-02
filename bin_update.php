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

$update_message = "";
$message_type = "";

// Handle preset actions
if (isset($_GET['preset'])) {
    $preset = $_GET['preset'];
    
    switch($preset) {
        case 'all_empty':
            $sql = "UPDATE bin_status SET wet = 0, metal = 0, others = 0 WHERE id = 1";
            $msg = "All bins set to EMPTY";
            break;
        case 'all_full':
            $sql = "UPDATE bin_status SET wet = 1, metal = 1, others = 1 WHERE id = 1";
            $msg = "All bins set to FULL";
            break;
        case 'mixed':
            $sql = "UPDATE bin_status SET wet = 1, metal = 0, others = 1 WHERE id = 1";
            $msg = "Mixed status applied";
            break;
        case 'wet_full':
            $sql = "UPDATE bin_status SET wet = 1, metal = 0, others = 0 WHERE id = 1";
            $msg = "Only WET bin set to FULL";
            break;
        case 'metal_full':
            $sql = "UPDATE bin_status SET wet = 0, metal = 1, others = 0 WHERE id = 1";
            $msg = "Only METAL bin set to FULL";
            break;
        case 'others_full':
            $sql = "UPDATE bin_status SET wet = 0, metal = 0, others = 1 WHERE id = 1";
            $msg = "Only OTHERS bin set to FULL";
            break;
    }
    
    if (isset($sql) && mysqli_query($conn, $sql)) {
        header("Location: bin_update.php?msg=" . urlencode($msg));
        exit;
    }
}

// Show message from redirect
if (isset($_GET['msg'])) {
    $update_message = "✅ " . sanitize($_GET['msg']);
    $message_type = "success";
}

// Handle manual form submission with CSRF protection
if (isset($_POST['update_bins'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $update_message = "❌ Invalid request. Please try again.";
        $message_type = "error";
    } else {
        $wet = (int)$_POST['wet'];
        $metal = (int)$_POST['metal'];
        $others = (int)$_POST['others'];
        
        $wet = max(0, min(100, $wet));
        $metal = max(0, min(100, $metal));
        $others = max(0, min(100, $others));
        
        $sql = "UPDATE bin_status SET wet = $wet, metal = $metal, others = $others WHERE id = 1";
        
        if (mysqli_query($conn, $sql)) {
            $update_message = "✅ Status updated: Wet=$wet, Metal=$metal, Others=$others";
            $message_type = "success";
            // Generate new CSRF token
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } else {
            $update_message = "❌ Update failed: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
    
    // Clear POST data to prevent resubmission
    unset($_POST);
}

// Ensure table exists
$check_table = "CREATE TABLE IF NOT EXISTS bin_status (
    id INT PRIMARY KEY DEFAULT 1,
    wet INT DEFAULT 0,
    metal INT DEFAULT 0,
    others INT DEFAULT 0
)";
mysqli_query($conn, $check_table);

// Check if record exists before inserting (only insert if no record exists)
$check_exists = "SELECT COUNT(*) as count FROM bin_status WHERE id = 1";
$result = mysqli_query($conn, $check_exists);
$row = mysqli_fetch_array($result);

if ($row['count'] == 0) {
    $check_record = "INSERT INTO bin_status (id, wet, metal, others) VALUES (1, 0, 0, 0)";
    mysqli_query($conn, $check_record);
}

// Get current values - SIMPLE QUERY
$query = "SELECT wet, metal, others FROM bin_status WHERE id = 1 LIMIT 1";
$result = mysqli_query($conn, $query);

$current_wet = 0;
$current_metal = 0;
$current_others = 0;

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_array($result);
    $current_wet = intval($row['wet']);
    $current_metal = intval($row['metal']);
    $current_others = intval($row['others']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bin Status Management - Admin Panel</title>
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
            max-width: 1000px;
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
        
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .bin-status {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            border: 2px solid #ddd;
            transition: transform 0.3s ease;
        }
        
        .bin-status:hover {
            transform: translateY(-5px);
        }
        
        .bin-status.full {
            background: #ffe6e6;
            border-color: #dc3545;
        }
        
        .bin-status.empty {
            background: #e6ffe6;
            border-color: #28a745;
        }
        
        .bin-icon {
            font-size: 3em;
            margin-bottom: 15px;
        }
        
        .bin-name {
            font-weight: bold;
            font-size: 1.2em;
            margin-bottom: 10px;
            color: #333;
        }
        
        .bin-value {
            font-size: 1.3em;
            font-weight: bold;
            padding: 8px 20px;
            border-radius: 20px;
            display: inline-block;
        }
        
        .value-full {
            background: #dc3545;
            color: white;
        }
        
        .value-empty {
            background: #28a745;
            color: white;
        }
        
        .form-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        
        .form-table td {
            padding: 15px;
            border: 1px solid #ddd;
            vertical-align: middle;
        }
        
        .form-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
            padding: 15px;
            border: 1px solid #ddd;
        }
        
        .form-table input[type="number"] {
            width: 120px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 1em;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #ffc107, #e0a800);
            color: #212529;
        }
        
        .btn-info {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #545b62);
            color: white;
        }
        
        .preset-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .info-box {
            background: #e9ecef;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            text-align: center;
        }
        
        .debug-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            font-family: monospace;
        }
        
        @media (max-width: 768px) {
            .status-grid {
                grid-template-columns: 1fr;
            }
            
            .preset-buttons {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 20px 10px;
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
                <span>🔧 Bin Status Management</span>
            </div>
            
            <div class="page-header">
                <h1 class="page-title">🗑️ Bin Status Management</h1>
                <p class="page-subtitle">Monitor, update and test waste bin status for IoT system</p>
            </div>

            <?php if ($update_message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $update_message; ?>
                </div>
            <?php endif; ?>

            <!-- Debug Info -->
            <div class="debug-info">
                <strong>Current DB Values:</strong> 
                Wet: <?php echo $current_wet; ?> | 
                Metal: <?php echo $current_metal; ?> | 
                Others: <?php echo $current_others; ?> | 
                Time: <?php echo date('H:i:s'); ?>
            </div>

            <!-- Current Status Overview -->
            <div class="card">
                <div class="card-header">
                    📊 Current Bin Status Overview
                </div>
                <div class="card-body">
                    <div class="status-grid">
                        <div class="bin-status <?php echo $current_wet > 0 ? 'full' : 'empty'; ?>">
                            <div class="bin-icon">💧</div>
                            <div class="bin-name">WET WASTE</div>
                            <div class="bin-value <?php echo $current_wet > 0 ? 'value-full' : 'value-empty'; ?>">
                                <?php echo $current_wet > 0 ? "FULL ($current_wet)" : "EMPTY ($current_wet)"; ?>
                            </div>
                        </div>
                        
                        <div class="bin-status <?php echo $current_metal > 0 ? 'full' : 'empty'; ?>">
                            <div class="bin-icon">🔩</div>
                            <div class="bin-name">METAL WASTE</div>
                            <div class="bin-value <?php echo $current_metal > 0 ? 'value-full' : 'value-empty'; ?>">
                                <?php echo $current_metal > 0 ? "FULL ($current_metal)" : "EMPTY ($current_metal)"; ?>
                            </div>
                        </div>
                        
                        <div class="bin-status <?php echo $current_others > 0 ? 'full' : 'empty'; ?>">
                            <div class="bin-icon">🗑️</div>
                            <div class="bin-name">OTHER WASTE</div>
                            <div class="bin-value <?php echo $current_others > 0 ? 'value-full' : 'value-empty'; ?>">
                                <?php echo $current_others > 0 ? "FULL ($current_others)" : "EMPTY ($current_others)"; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Preset Actions -->
            <div class="card">
                <div class="card-header">
                    ⚡ Quick Preset Actions
                </div>
                <div class="card-body">
                    <div class="preset-buttons">
                        <a href="?preset=all_empty" class="btn btn-success">
                            🟢 Set All Empty
                        </a>
                        <a href="?preset=all_full" class="btn btn-danger">
                            🔴 Set All Full
                        </a>
                        <a href="?preset=mixed" class="btn btn-warning">
                            🟡 Mixed Status
                        </a>
                        <a href="?preset=wet_full" class="btn btn-info">
                            💧 Wet Full Only
                        </a>
                        <a href="?preset=metal_full" class="btn btn-info">
                            🔩 Metal Full Only
                        </a>
                        <a href="?preset=others_full" class="btn btn-info">
                            🗑️ Others Full Only
                        </a>
                    </div>
                </div>
            </div>

            <!-- Manual Update Form -->
            <div class="card">
                <div class="card-header">
                    ✏️ Manual Status Update
                </div>
                <div class="card-body">
                    <p style="color: #666; margin-bottom: 20px;">
                        <strong>Instructions:</strong> Use 0 for empty/available bins, 1-100 for full bins
                    </p>
                    
                    <form method="POST" action="">
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        
                        <table class="form-table">
                            <thead>
                                <tr>
                                    <th>Bin Type</th>
                                    <th>Current Status</th>
                                    <th>New Value</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>💧 Wet Waste Bin</strong></td>
                                    <td>
                                        <span class="bin-value <?php echo $current_wet > 0 ? 'value-full' : 'value-empty'; ?>">
                                            <?php echo $current_wet; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <input type="number" name="wet" value="<?php echo $current_wet; ?>" min="0" max="100">
                                    </td>
                                    <td><?php echo $current_wet > 0 ? "🔴 Full" : "🟢 Empty"; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>🔩 Metal Waste Bin</strong></td>
                                    <td>
                                        <span class="bin-value <?php echo $current_metal > 0 ? 'value-full' : 'value-empty'; ?>">
                                            <?php echo $current_metal; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <input type="number" name="metal" value="<?php echo $current_metal; ?>" min="0" max="100">
                                    </td>
                                    <td><?php echo $current_metal > 0 ? "🔴 Full" : "🟢 Empty"; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>🗑️ Other Waste Bin</strong></td>
                                    <td>
                                        <span class="bin-value <?php echo $current_others > 0 ? 'value-full' : 'value-empty'; ?>">
                                            <?php echo $current_others; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <input type="number" name="others" value="<?php echo $current_others; ?>" min="0" max="100">
                                    </td>
                                    <td><?php echo $current_others > 0 ? "🔴 Full" : "🟢 Empty"; ?></td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <div style="text-align: center;">
                            <button type="submit" name="update_bins" class="btn btn-primary">
                                💾 Update Bin Status
                            </button>
                            <a href="bin_update.php" class="btn btn-secondary">
                                🔄 Refresh Status
                            </a>
                            <a href="admin_dashboard.php" class="btn btn-info">
                                ← Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- System Information -->
            <div class="info-box">
                <p><strong>🕒 Last Updated:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                <p><strong>👤 Admin:</strong> <?php echo $_SESSION['username']; ?></p>
                <p><strong>💡 Note:</strong> ESP32 will detect changes within 5 seconds</p>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>

<?php mysqli_close($conn); ?>