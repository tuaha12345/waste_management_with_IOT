<?php
require_once 'config.php';
requireLogin();
$user_id = $_SESSION['user_id'];

// Points mapping
$points_map = ['metal' => 15, 'others' => 10, 'wet' => 5];

// Handle filtering
$filter_type = isset($_GET['type']) ? $_GET['type'] : '';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';
$items_per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $items_per_page;

// Build WHERE clause for filtering
$where_conditions = ["user_id = '$user_id'"];
if (!empty($filter_type)) {
    $where_conditions[] = "waste_type = '$filter_type'";
}
if (!empty($filter_date)) {
    $where_conditions[] = "DATE(time) = '$filter_date'";
}
$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM waste_data $where_clause";
$count_result = mysqli_query($conn, $count_sql);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $items_per_page);

// Get filtered waste data with pagination
$waste_sql = "SELECT * FROM waste_data $where_clause ORDER BY time DESC LIMIT $items_per_page OFFSET $offset";
$waste_result = mysqli_query($conn, $waste_sql);

// Get overall statistics
$stats_sql = "SELECT 
    COUNT(*) as total_submissions,
    waste_type,
    COUNT(*) as type_count,
    MIN(time) as first_submission,
    MAX(time) as last_submission
FROM waste_data 
WHERE user_id = '$user_id' 
GROUP BY waste_type";
$stats_result = mysqli_query($conn, $stats_sql);

$user_stats = [];
$total_submissions = 0;
$total_points = 0;
$first_submission = null;
$last_submission = null;

while ($row = mysqli_fetch_assoc($stats_result)) {
    $user_stats[$row['waste_type']] = $row['type_count'];
    $total_submissions += $row['type_count'];
    $total_points += ($points_map[$row['waste_type']] ?? 0) * $row['type_count'];
    
    if (!$first_submission || $row['first_submission'] < $first_submission) {
        $first_submission = $row['first_submission'];
    }
    if (!$last_submission || $row['last_submission'] > $last_submission) {
        $last_submission = $row['last_submission'];
    }
}

// Get monthly statistics
$monthly_sql = "SELECT 
    DATE_FORMAT(time, '%Y-%m') as month,
    waste_type,
    COUNT(*) as count
FROM waste_data 
WHERE user_id = '$user_id' 
GROUP BY DATE_FORMAT(time, '%Y-%m'), waste_type 
ORDER BY month DESC 
LIMIT 12";
$monthly_result = mysqli_query($conn, $monthly_sql);

$monthly_stats = [];
while ($row = mysqli_fetch_assoc($monthly_result)) {
    $monthly_stats[$row['month']][$row['waste_type']] = $row['count'];
}

// Get unique waste types for filter dropdown
$types_sql = "SELECT DISTINCT waste_type FROM waste_data WHERE user_id = '$user_id' ORDER BY waste_type";
$types_result = mysqli_query($conn, $types_sql);
$available_types = [];
while ($row = mysqli_fetch_assoc($types_result)) {
    $available_types[] = $row['waste_type'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Waste Data - Waste Management System</title>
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
            font-size: 32px;
            color: #333;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-subtitle {
            color: #666;
            font-size: 16px;
        }
        
        .overview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .overview-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .overview-card:hover {
            transform: translateY(-5px);
        }
        
        .overview-icon {
            font-size: 40px;
            margin-bottom: 15px;
        }
        
        .overview-number {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .overview-label {
            color: #666;
            font-size: 14px;
        }
        
        .points-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .submissions-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        
        .first-submission-card {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
        
        .last-submission-card {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }
        
        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .filters-title {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-label {
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-control {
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
            padding: 12px 25px;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: bold;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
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
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .data-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .data-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            font-size: 20px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .data-body {
            padding: 0;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
            position: sticky;
            top: 0;
        }
        
        .table tr:hover {
            background-color: #f8f9fa;
        }
        
        .waste-type {
            padding: 6px 12px;
            border-radius: 15px;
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
            background-color: #d4edda;
            color: #155724;
        }
        
        .points-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            padding: 30px 0;
        }
        
        .pagination a,
        .pagination span {
            padding: 10px 15px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
        }
        
        .pagination a:hover {
            background-color: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .pagination .current {
            background-color: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .no-data-icon {
            font-size: 60px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .waste-distribution {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .distribution-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .distribution-icon {
            font-size: 30px;
            margin-bottom: 10px;
        }
        
        .distribution-count {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .distribution-points {
            color: #667eea;
            font-weight: bold;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .overview-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            
            .filters-form {
                grid-template-columns: 1fr;
            }
            
            .page-title {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">
                    🗂️ My Waste Data
                </h1>
                <p class="page-subtitle">Track your waste submissions and environmental impact</p>
            </div>
            
            <!-- Overview Cards -->
            <div class="overview-grid">
                <div class="overview-card points-card">
                    <div class="overview-icon">⭐</div>
                    <div class="overview-number"><?php echo number_format($total_points); ?></div>
                    <div class="overview-label">Total Points Earned</div>
                </div>
                
                <div class="overview-card submissions-card">
                    <div class="overview-icon">📊</div>
                    <div class="overview-number"><?php echo number_format($total_submissions); ?></div>
                    <div class="overview-label">Total Submissions</div>
                </div>
                
                <div class="overview-card first-submission-card">
                    <div class="overview-icon">🎯</div>
                    <div class="overview-number"><?php echo $first_submission ? date('M j, Y', strtotime($first_submission)) : 'N/A'; ?></div>
                    <div class="overview-label">First Submission</div>
                </div>
                
                <div class="overview-card last-submission-card">
                    <div class="overview-icon">🕒</div>
                    <div class="overview-number"><?php echo $last_submission ? date('M j, Y', strtotime($last_submission)) : 'N/A'; ?></div>
                    <div class="overview-label">Latest Submission</div>
                </div>
            </div>
            
            <!-- Waste Type Distribution -->
            <?php if (!empty($user_stats)): ?>
            <div class="waste-distribution">
                <?php foreach ($user_stats as $type => $count): ?>
                    <?php
                        $icons = [
                            'metal' => '🔩',
                            'wet' => '💧',
                            'others' => '♻️'
                        ];
                        $points = ($points_map[$type] ?? 0) * $count;
                    ?>
                    <div class="distribution-card">
                        <div class="distribution-icon"><?php echo $icons[$type] ?? '📦'; ?></div>
                        <div class="distribution-count"><?php echo $count; ?></div>
                        <div class="distribution-points">
                            <?php echo ucfirst($type); ?> - <?php echo $points; ?> points
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- Filters Section -->
            <div class="filters-section">
                <h3 class="filters-title">
                    🔍 Filter & Search
                </h3>
                <form method="GET" class="filters-form">
                    <div class="form-group">
                        <label class="form-label">Waste Type</label>
                        <select name="type" class="form-control">
                            <option value="">All Types</option>
                            <?php foreach ($available_types as $type): ?>
                                <option value="<?php echo $type; ?>" <?php echo ($filter_type == $type) ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($type); ?> (<?php echo $points_map[$type] ?? 0; ?> points)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="<?php echo $filter_date; ?>">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            🔍 Apply Filters
                        </button>
                    </div>
                    
                    <div class="form-group">
                        <a href="my_waste.php" class="btn btn-secondary">
                            🔄 Clear Filters
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Data Table -->
            <div class="data-section">
                <div class="data-header">
                    📋 Waste Submissions <?php echo ($total_records > 0) ? "($total_records records)" : ""; ?>
                </div>
                <div class="data-body">
                    <?php if (mysqli_num_rows($waste_result) > 0): ?>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Waste Type</th>
                                        <th>Points Earned</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Days Ago</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $counter = $offset + 1;
                                    while ($row = mysqli_fetch_assoc($waste_result)): 
                                        $points_earned = $points_map[$row['waste_type']] ?? 0;
                                        $days_ago = floor((time() - strtotime($row['time'])) / (60 * 60 * 24));
                                    ?>
                                        <tr>
                                            <td><?php echo $counter++; ?></td>
                                            <td>
                                                <span class="waste-type waste-<?php echo $row['waste_type']; ?>">
                                                    <?php echo ucfirst($row['waste_type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="points-badge">
                                                    +<?php echo $points_earned; ?> points
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($row['time'])); ?></td>
                                            <td><?php echo date('h:i A', strtotime($row['time'])); ?></td>
                                            <td>
                                                <?php 
                                                    if ($days_ago == 0) {
                                                        echo "Today";
                                                    } elseif ($days_ago == 1) {
                                                        echo "Yesterday";
                                                    } else {
                                                        echo $days_ago . " days ago";
                                                    }
                                                ?>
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
                                    <a href="?page=<?php echo ($page-1); ?>&type=<?php echo $filter_type; ?>&date=<?php echo $filter_date; ?>">
                                        ← Previous
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <?php if ($i == $page): ?>
                                        <span class="current"><?php echo $i; ?></span>
                                    <?php else: ?>
                                        <a href="?page=<?php echo $i; ?>&type=<?php echo $filter_type; ?>&date=<?php echo $filter_date; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo ($page+1); ?>&type=<?php echo $filter_type; ?>&date=<?php echo $filter_date; ?>">
                                        Next →
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="no-data">
                            <div class="no-data-icon">📊</div>
                            <h3>No waste data found</h3>
                            <p>
                                <?php if (!empty($filter_type) || !empty($filter_date)): ?>
                                    No submissions match your current filters. Try adjusting your search criteria.
                                <?php else: ?>
                                    You haven't submitted any waste data yet. Start tracking your waste to see your environmental impact!
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($filter_type) || !empty($filter_date)): ?>
                                <a href="my_waste.php" class="btn btn-primary" style="margin-top: 20px;">
                                    View All Submissions
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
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