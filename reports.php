<?php
// Add cache prevention headers at the very top
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once 'config.php';
requireLogin();
requireAdmin();

// Point system configuration
$points_system = array(
    'metal' => 15,
    'others' => 10,
    'wet' => 5
);

// Get date range filters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$user_filter = isset($_GET['user_filter']) ? (int)$_GET['user_filter'] : 0;
$waste_type_filter = isset($_GET['waste_type_filter']) ? mysqli_real_escape_string($conn, $_GET['waste_type_filter']) : '';

// Build WHERE clause for filters
$where_conditions = array();
$where_conditions[] = "DATE(time) BETWEEN '$start_date' AND '$end_date'";

if ($user_filter > 0) {
    $where_conditions[] = "user_id = $user_filter";
}

if (!empty($waste_type_filter)) {
    $where_conditions[] = "waste_type = '$waste_type_filter'";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get summary statistics with points calculation
$summary_sql = "SELECT 
    COUNT(*) as total_entries,
    COUNT(DISTINCT user_id) as unique_users,
    SUM(CASE WHEN waste_type = 'wet' THEN 1 ELSE 0 END) as wet_count,
    SUM(CASE WHEN waste_type = 'metal' THEN 1 ELSE 0 END) as metal_count,
    SUM(CASE WHEN waste_type = 'others' THEN 1 ELSE 0 END) as others_count,
    SUM(CASE WHEN waste_type = 'wet' THEN {$points_system['wet']} ELSE 0 END) as wet_points,
    SUM(CASE WHEN waste_type = 'metal' THEN {$points_system['metal']} ELSE 0 END) as metal_points,
    SUM(CASE WHEN waste_type = 'others' THEN {$points_system['others']} ELSE 0 END) as others_points,
    SUM(CASE 
        WHEN waste_type = 'wet' THEN {$points_system['wet']}
        WHEN waste_type = 'metal' THEN {$points_system['metal']}
        WHEN waste_type = 'others' THEN {$points_system['others']}
        ELSE 0 
    END) as total_points
    FROM waste_data $where_clause";

$summary_result = mysqli_query($conn, $summary_sql);
$summary = mysqli_fetch_assoc($summary_result);

// Calculate average points per entry
$avg_points = ($summary['total_entries'] > 0) ? ($summary['total_points'] / $summary['total_entries']) : 0;

// Get daily statistics for chart with points
$daily_sql = "SELECT 
    DATE(time) as date,
    COUNT(*) as entries,
    SUM(CASE WHEN waste_type = 'wet' THEN {$points_system['wet']} ELSE 0 END) as wet_points,
    SUM(CASE WHEN waste_type = 'metal' THEN {$points_system['metal']} ELSE 0 END) as metal_points,
    SUM(CASE WHEN waste_type = 'others' THEN {$points_system['others']} ELSE 0 END) as others_points,
    SUM(CASE 
        WHEN waste_type = 'wet' THEN {$points_system['wet']}
        WHEN waste_type = 'metal' THEN {$points_system['metal']}
        WHEN waste_type = 'others' THEN {$points_system['others']}
        ELSE 0 
    END) as total_points
    FROM waste_data $where_clause
    GROUP BY DATE(time)
    ORDER BY DATE(time) ASC";

$daily_result = mysqli_query($conn, $daily_sql);

// Get user statistics with points
$user_stats_sql = "SELECT 
    wd.user_id,
    u.username,
    COUNT(*) as entries,
    SUM(CASE WHEN wd.waste_type = 'wet' THEN {$points_system['wet']} ELSE 0 END) as wet_points,
    SUM(CASE WHEN wd.waste_type = 'metal' THEN {$points_system['metal']} ELSE 0 END) as metal_points,
    SUM(CASE WHEN wd.waste_type = 'others' THEN {$points_system['others']} ELSE 0 END) as others_points,
    SUM(CASE 
        WHEN wd.waste_type = 'wet' THEN {$points_system['wet']}
        WHEN wd.waste_type = 'metal' THEN {$points_system['metal']}
        WHEN wd.waste_type = 'others' THEN {$points_system['others']}
        ELSE 0 
    END) as total_points,
    SUM(CASE WHEN wd.waste_type = 'wet' THEN 1 ELSE 0 END) as wet_count,
    SUM(CASE WHEN wd.waste_type = 'metal' THEN 1 ELSE 0 END) as metal_count,
    SUM(CASE WHEN wd.waste_type = 'others' THEN 1 ELSE 0 END) as others_count
    FROM waste_data wd
    LEFT JOIN users u ON wd.user_id = u.id
    $where_clause
    GROUP BY wd.user_id, u.username
    ORDER BY total_points DESC
    LIMIT 10";

$user_stats_result = mysqli_query($conn, $user_stats_sql);

// Get recent entries
$recent_sql = "SELECT 
    wd.id,
    wd.user_id,
    u.username,
    wd.waste_type,
    wd.time,
    CASE 
        WHEN wd.waste_type = 'wet' THEN {$points_system['wet']}
        WHEN wd.waste_type = 'metal' THEN {$points_system['metal']}
        WHEN wd.waste_type = 'others' THEN {$points_system['others']}
        ELSE 0 
    END as points_earned
    FROM waste_data wd
    LEFT JOIN users u ON wd.user_id = u.id
    $where_clause
    ORDER BY wd.time DESC
    LIMIT 20";

$recent_result = mysqli_query($conn, $recent_sql);

// Get all users for filter dropdown
$users_sql = "SELECT DISTINCT u.id, u.username 
               FROM users u 
               INNER JOIN waste_data wd ON u.id = wd.user_id 
               ORDER BY u.username";
$users_result = mysqli_query($conn, $users_sql);

// Prepare chart data
$chart_data = array();
$chart_labels = array();
while ($daily_result && $row = mysqli_fetch_assoc($daily_result)) {
    $chart_labels[] = date('M j', strtotime($row['date']));
    $chart_data['wet'][] = intval($row['wet_points']);
    $chart_data['metal'][] = intval($row['metal_points']);
    $chart_data['others'][] = intval($row['others_points']);
    $chart_data['total'][] = intval($row['total_points']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waste Data Reports - Admin Panel</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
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
        
        .stat-card.wet {
            border-left-color: #17a2b8;
        }
        
        .stat-card.metal {
            border-left-color: #6c757d;
        }
        
        .stat-card.others {
            border-left-color: #ffc107;
        }
        
        .stat-card.total {
            border-left-color: #28a745;
        }
        
        .stat-number {
            font-size: 2.2em;
            font-weight: bold;
            color: #333;
            margin-bottom: 8px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .filters-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .chart-container {
            position: relative;
            height: 400px;
            margin-bottom: 20px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .data-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
            position: sticky;
            top: 0;
        }
        
        .data-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .badge-wet {
            background: #17a2b8;
            color: white;
        }
        
        .badge-metal {
            background: #6c757d;
            color: white;
        }
        
        .badge-others {
            background: #ffc107;
            color: #212529;
        }
        
        .points-display {
            font-weight: bold;
            color: #28a745;
        }
        
        .points-info {
            background: #e9f7ef;
            border: 1px solid #c3e6cb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .points-breakdown {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .points-item {
            text-align: center;
            padding: 10px;
            background: white;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .export-section {
            text-align: right;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .filters-bar {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .chart-container {
                height: 300px;
            }
            
            .points-breakdown {
                flex-direction: column;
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
                <span>📊 Waste Data Reports</span>
            </div>
            
            <div class="page-header">
                <h1 class="page-title">📊 Waste Collection Points Analytics</h1>
                <p class="page-subtitle">Comprehensive waste collection and points tracking reports</p>
            </div>

            <!-- Points System Info -->
            <div class="points-info">
                <h4 style="margin-bottom: 15px; color: #155724;">🏆 Points Reward System</h4>
                <div class="points-breakdown">
                    <div class="points-item">
                        <div style="font-size: 1.5em; color: #6c757d;">🔩</div>
                        <div><strong>Metal Waste</strong></div>
                        <div class="points-display"><?php echo $points_system['metal']; ?> Points</div>
                    </div>
                    <div class="points-item">
                        <div style="font-size: 1.5em; color: #ffc107;">🗑️</div>
                        <div><strong>Other Waste</strong></div>
                        <div class="points-display"><?php echo $points_system['others']; ?> Points</div>
                    </div>
                    <div class="points-item">
                        <div style="font-size: 1.5em; color: #17a2b8;">💧</div>
                        <div><strong>Wet Waste</strong></div>
                        <div class="points-display"><?php echo $points_system['wet']; ?> Points</div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card">
                <div class="card-header">
                    🔍 Report Filters
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="filters-bar">
                            <div class="form-group">
                                <label>Start Date</label>
                                <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                            </div>
                            <div class="form-group">
                                <label>End Date</label>
                                <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                            </div>
                            <div class="form-group">
                                <label>User Filter</label>
                                <select name="user_filter">
                                    <option value="0">All Users</option>
                                    <?php 
                                    if ($users_result) {
                                        mysqli_data_seek($users_result, 0);
                                        while ($user = mysqli_fetch_assoc($users_result)): 
                                    ?>
                                        <option value="<?php echo $user['id']; ?>" <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['username']); ?>
                                        </option>
                                    <?php endwhile; } ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Waste Type</label>
                                <select name="waste_type_filter">
                                    <option value="">All Types</option>
                                    <option value="wet" <?php echo $waste_type_filter == 'wet' ? 'selected' : ''; ?>>Wet Waste</option>
                                    <option value="metal" <?php echo $waste_type_filter == 'metal' ? 'selected' : ''; ?>>Metal Waste</option>
                                    <option value="others" <?php echo $waste_type_filter == 'others' ? 'selected' : ''; ?>>Other Waste</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">📊 Generate Report</button>
                                <a href="reports.php" class="btn btn-secondary">🔄 Reset</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Statistics -->
            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="stat-number"><?php echo number_format($summary['total_entries']); ?></div>
                    <div class="stat-label">Total Entries</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($summary['unique_users']); ?></div>
                    <div class="stat-label">Active Users</div>
                </div>
                <div class="stat-card total">
                    <div class="stat-number"><?php echo number_format($summary['total_points']); ?></div>
                    <div class="stat-label">Total Points Earned</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($avg_points, 1); ?></div>
                    <div class="stat-label">Average Points/Entry</div>
                </div>
            </div>

            <!-- Points Breakdown by Waste Type -->
            <div class="stats-grid">
                <div class="stat-card metal">
                    <div class="stat-number"><?php echo number_format($summary['metal_points']); ?></div>
                    <div class="stat-label">Metal Points (<?php echo $summary['metal_count']; ?> entries)</div>
                </div>
                <div class="stat-card others">
                    <div class="stat-number"><?php echo number_format($summary['others_points']); ?></div>
                    <div class="stat-label">Others Points (<?php echo $summary['others_count']; ?> entries)</div>
                </div>
                <div class="stat-card wet">
                    <div class="stat-number"><?php echo number_format($summary['wet_points']); ?></div>
                    <div class="stat-label">Wet Points (<?php echo $summary['wet_count']; ?> entries)</div>
                </div>
            </div>

            <!-- Charts -->
            <?php if (!empty($chart_labels)): ?>
            <div class="card">
                <div class="card-header">
                    📈 Daily Points Collection Trends
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="pointsChart"></canvas>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Top Users by Points -->
            <div class="card">
                <div class="card-header">
                    🏆 Top Contributors by Points
                </div>
                <div class="card-body">
                    <?php if ($user_stats_result && mysqli_num_rows($user_stats_result) > 0): ?>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>User</th>
                                        <th>Total Entries</th>
                                        <th>Total Points</th>
                                        <th>Metal (<?php echo $points_system['metal']; ?>pts)</th>
                                        <th>Others (<?php echo $points_system['others']; ?>pts)</th>
                                        <th>Wet (<?php echo $points_system['wet']; ?>pts)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $rank = 1;
                                    while ($user_stat = mysqli_fetch_assoc($user_stats_result)): 
                                    ?>
                                        <tr>
                                            <td><strong>#<?php echo $rank++; ?></strong></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user_stat['username']); ?></strong>
                                                <br><small>ID: <?php echo $user_stat['user_id']; ?></small>
                                            </td>
                                            <td><?php echo number_format($user_stat['entries']); ?></td>
                                            <td class="points-display"><?php echo number_format($user_stat['total_points']); ?> pts</td>
                                            <td><?php echo number_format($user_stat['metal_points']); ?> pts (<?php echo $user_stat['metal_count']; ?>x)</td>
                                            <td><?php echo number_format($user_stat['others_points']); ?> pts (<?php echo $user_stat['others_count']; ?>x)</td>
                                            <td><?php echo number_format($user_stat['wet_points']); ?> pts (<?php echo $user_stat['wet_count']; ?>x)</td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <h3>📭 No Data Available</h3>
                            <p>No waste collection data found for the selected criteria.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Entries -->
            <div class="card">
                <div class="card-header">
                    🕐 Recent Waste Entries
                </div>
                <div class="card-body">
                    <?php if ($recent_result && mysqli_num_rows($recent_result) > 0): ?>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User</th>
                                        <th>Waste Type</th>
                                        <th>Points Earned</th>
                                        <th>Date & Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($recent = mysqli_fetch_assoc($recent_result)): ?>
                                        <tr>
                                            <td><?php echo $recent['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($recent['username']); ?></strong>
                                                <br><small>ID: <?php echo $recent['user_id']; ?></small>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?php echo $recent['waste_type']; ?>">
                                                    <?php echo ucfirst($recent['waste_type']); ?>
                                                </span>
                                            </td>
                                            <td class="points-display">+<?php echo $recent['points_earned']; ?> pts</td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($recent['time'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <h3>📭 No Recent Entries</h3>
                            <p>No recent waste collection entries found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Export Section -->
            <div class="card">
                <div class="card-header">
                    📤 Export Options
                </div>
                <div class="card-body">
                    <div class="export-section">
                        <p style="margin-bottom: 15px; color: #666;">
                            Export data for the period: <strong><?php echo date('M j, Y', strtotime($start_date)); ?></strong> to <strong><?php echo date('M j, Y', strtotime($end_date)); ?></strong>
                        </p>
                        <button onclick="window.print()" class="btn btn-primary">🖨️ Print Report</button>
                        <button onclick="exportToCSV()" class="btn btn-success">📊 Export to CSV</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Chart.js implementation for points
        <?php if (!empty($chart_labels)): ?>
        const ctx = document.getElementById('pointsChart').getContext('2d');
        const pointsChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [
                    {
                        label: 'Metal Points (15 pts each)',
                        data: <?php echo json_encode($chart_data['metal']); ?>,
                        borderColor: '#6c757d',
                        backgroundColor: 'rgba(108, 117, 125, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Others Points (10 pts each)',
                        data: <?php echo json_encode($chart_data['others']); ?>,
                        borderColor: '#ffc107',
                        backgroundColor: 'rgba(255, 193, 7, 0.1)',
                        tension: 0.4
                    },
                    {
                        label: 'Wet Points (5 pts each)',
                        data: <?php echo json_encode($chart_data['wet']); ?>,
                        borderColor: '#17a2b8',
                        backgroundColor: 'rgba(23, 162, 184, 0.1)',
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Points Earned'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Date'
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Daily Points Collection by Waste Type'
                    }
                }
            }
        });
        <?php endif; ?>

        // Export to CSV function
        function exportToCSV() {
            // This would typically make an AJAX call to a PHP script that generates CSV
            alert('CSV export functionality would be implemented here. This would generate a downloadable CSV file with the current report data including points calculations.');
        }
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>