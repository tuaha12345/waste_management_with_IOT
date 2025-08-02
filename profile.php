<?php
require_once 'config.php';
requireLogin();
$user_id = $_SESSION['user_id'];

// Initialize messages
$success_msg = '';
$error_msg = '';

// Handle profile update
if (isset($_POST['update_profile'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    
    // Validation
    if (empty($username) || empty($email)) {
        $error_msg = "Username and email are required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Please enter a valid email address.";
    } else {
        // Check if username or email already exists (excluding current user)
        $check_sql = "SELECT id FROM users WHERE (username = '$username' OR email = '$email') AND id != '$user_id'";
        $check_result = mysqli_query($conn, $check_sql);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error_msg = "Username or email already exists. Please choose different ones.";
        } else {
            // Update profile
            $update_sql = "UPDATE users SET 
                          username = '$username', 
                          email = '$email', 
                          phone = '$phone', 
                          address = '$address', 
                          updated_at = NOW() 
                          WHERE id = '$user_id'";
            
            if (mysqli_query($conn, $update_sql)) {
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                $success_msg = "Profile updated successfully!";
            } else {
                $error_msg = "Error updating profile. Please try again.";
            }
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_msg = "All password fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $error_msg = "New passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $error_msg = "New password must be at least 6 characters long.";
    } else {
        // Verify current password
        $verify_sql = "SELECT password FROM users WHERE id = '$user_id'";
        $verify_result = mysqli_query($conn, $verify_sql);
        $user_data = mysqli_fetch_assoc($verify_result);
        
        if (password_verify($current_password, $user_data['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_password_sql = "UPDATE users SET password = '$hashed_password', updated_at = NOW() WHERE id = '$user_id'";
            
            if (mysqli_query($conn, $update_password_sql)) {
                $success_msg = "Password changed successfully!";
            } else {
                $error_msg = "Error changing password. Please try again.";
            }
        } else {
            $error_msg = "Current password is incorrect.";
        }
    }
}

// Get user information
$user_sql = "SELECT * FROM users WHERE id = '$user_id'";
$user_result = mysqli_query($conn, $user_sql);
$user = mysqli_fetch_assoc($user_result);

// Get user statistics for profile summary
$total_waste_sql = "SELECT COUNT(*) as total FROM waste_data WHERE user_id = '$user_id'";
$total_waste_result = mysqli_query($conn, $total_waste_sql);
$total_submissions = mysqli_fetch_assoc($total_waste_result)['total'];

$total_weight_sql = "SELECT SUM(weight) as total_weight FROM waste_data WHERE user_id = '$user_id'";
$total_weight_result = mysqli_query($conn, $total_weight_sql);
$total_weight = mysqli_fetch_assoc($total_weight_result)['total_weight'] ?: 0;

// Calculate points
$points_sql = "SELECT waste_type, COUNT(*) as count FROM waste_data WHERE user_id = '$user_id' GROUP BY waste_type";
$points_result = mysqli_query($conn, $points_sql);
$total_points = 0;
$points_map = ['wet' => 5, 'metal' => 15, 'others' => 10];
while ($row = mysqli_fetch_assoc($points_result)) {
    $points = $points_map[$row['waste_type']] ?? 0;
    $total_points += ($points * $row['count']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Waste Management System</title>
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
        
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.3);
        }
        
        .profile-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: bold;
        }
        
        .profile-details h2 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .profile-details p {
            opacity: 0.9;
            margin-bottom: 3px;
        }
        
        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-item {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 12px;
            opacity: 0.8;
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
        
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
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
            padding: 25px;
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
        
        .form-control[readonly] {
            background-color: #f8f9fa;
            color: #6c757d;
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
        
        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }
        
        .account-info {
            display: grid;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .info-label {
            font-weight: bold;
            color: #333;
        }
        
        .info-value {
            color: #666;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .user-type-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }
        
        .type-user {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .type-admin {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .password-requirements {
            background-color: #e7f3ff;
            border: 1px solid #b8daff;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .password-requirements h4 {
            color: #004085;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .password-requirements ul {
            margin: 0;
            padding-left: 20px;
            color: #004085;
            font-size: 13px;
        }
        
        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-info {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-info">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    </div>
                    <div class="profile-details">
                        <h2><?php echo htmlspecialchars($user['username']); ?></h2>
                        <p>📧 <?php echo htmlspecialchars($user['email']); ?></p>
                        <p>📱 <?php echo htmlspecialchars($user['phone'] ?: 'Not provided'); ?></p>
                        <p>📍 <?php echo htmlspecialchars($user['address'] ?: 'Not provided'); ?></p>
                    </div>
                </div>
                
                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $total_submissions; ?></div>
                        <div class="stat-label">Total Submissions</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo number_format($total_weight, 1); ?> kg</div>
                        <div class="stat-label">Total Weight</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $total_points; ?></div>
                        <div class="stat-label">Points Earned</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo date('M Y', strtotime($user['created_at'])); ?></div>
                        <div class="stat-label">Member Since</div>
                    </div>
                </div>
            </div>
            
            <!-- Alert Messages -->
            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success">
                    ✅ <?php echo $success_msg; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-error">
                    ❌ <?php echo $error_msg; ?>
                </div>
            <?php endif; ?>
            
            <!-- Profile Grid -->
            <div class="profile-grid">
                <!-- Account Information -->
                <div class="card">
                    <div class="card-header">
                        👤 Account Information
                    </div>
                    <div class="card-body">
                        <div class="account-info">
                            <div class="info-item">
                                <span class="info-label">User ID</span>
                                <span class="info-value">#<?php echo $user['id']; ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Account Type</span>
                                <span class="user-type-badge type-<?php echo $user['user_type']; ?>">
                                    <?php echo ucfirst($user['user_type']); ?>
                                </span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Account Status</span>
                                <span class="status-badge status-<?php echo $user['status']; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Created</span>
                                <span class="info-value"><?php echo date('F j, Y \a\t g:i A', strtotime($user['created_at'])); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Last Updated</span>
                                <span class="info-value"><?php echo date('F j, Y \a\t g:i A', strtotime($user['updated_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Profile -->
                <div class="card">
                    <div class="card-header">
                        ✏️ Edit Profile
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label class="form-label" for="username">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="email">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="phone">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>" 
                                       placeholder="Enter your phone number">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="address">Address</label>
                                <textarea class="form-control" id="address" name="address" rows="3" 
                                          placeholder="Enter your full address"><?php echo htmlspecialchars($user['address']); ?></textarea>
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                💾 Update Profile
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Change Password -->
                <div class="card">
                    <div class="card-header">
                        🔒 Change Password
                    </div>
                    <div class="card-body">
                        <div class="password-requirements">
                            <h4>Password Requirements:</h4>
                            <ul>
                                <li>Minimum 6 characters long</li>
                                <li>Use a combination of letters and numbers</li>
                                <li>Avoid common passwords</li>
                            </ul>
                        </div>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label class="form-label" for="current_password">Current Password *</label>
                                <input type="password" class="form-control" id="current_password" 
                                       name="current_password" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="new_password">New Password *</label>
                                <input type="password" class="form-control" id="new_password" 
                                       name="new_password" minlength="6" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="confirm_password">Confirm New Password *</label>
                                <input type="password" class="form-control" id="confirm_password" 
                                       name="confirm_password" minlength="6" required>
                            </div>
                            
                            <button type="submit" name="change_password" class="btn btn-danger">
                                🔐 Change Password
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Account Settings -->
                <div class="card">
                    <div class="card-header">
                        ⚙️ Account Settings
                    </div>
                    <div class="card-body">
                        <div class="account-info">
                            <div class="info-item">
                                <span class="info-label">Data Export</span>
                                <button class="btn btn-primary" onclick="alert('Feature coming soon!')">
                                    📊 Export Data
                                </button>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Privacy Settings</span>
                                <button class="btn btn-primary" onclick="alert('Feature coming soon!')">
                                    🔒 Manage Privacy
                                </button>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Notifications</span>
                                <button class="btn btn-primary" onclick="alert('Feature coming soon!')">
                                    🔔 Settings
                                </button>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Account Deletion</span>
                                <button class="btn btn-danger" onclick="confirmAccountDeletion()">
                                    🗑️ Delete Account
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
    
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Account deletion confirmation
        function confirmAccountDeletion() {
            if (confirm('Are you sure you want to delete your account? This action cannot be undone and all your data will be permanently removed.')) {
                if (confirm('This is your final warning. Are you absolutely sure you want to delete your account?')) {
                    alert('Account deletion feature will be implemented soon. Please contact support if you need to delete your account.');
                }
            }
        }
        
        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const requiredFields = this.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.style.borderColor = '#dc3545';
                    } else {
                        field.style.borderColor = '#e0e0e0';
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                }
            });
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>