<?php
// Make sure session is started and user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if any bin is full (only for admin users)
$bin_status_indicator = '';
if (isAdmin()) {
    $bin_check_sql = "SELECT wet, metal, others FROM bin_status WHERE id = 1";
    $bin_check_result = mysqli_query($conn, $bin_check_sql);
    
    if ($bin_check_result && mysqli_num_rows($bin_check_result) > 0) {
        $bin_data = mysqli_fetch_assoc($bin_check_result);
        
        // Check if any bin type is full (value = 1)
        if ($bin_data['wet'] == 1 || $bin_data['metal'] == 1 || $bin_data['others'] == 1) {
            $bin_status_indicator = '<span class="bin-status-full">Full</span>';
        } else {
            $bin_status_indicator = '<span class="bin-status-empty">Empty</span>';
        }
    } else {
        // If no data found, assume empty
        $bin_status_indicator = '<span class="bin-status-empty">Empty</span>';
    }
}
?>

<nav class="navbar">
    <div class="nav-container">
        <div class="nav-brand">
            <h2>🗑️ WMS</h2>
        </div>
        
        <div class="nav-menu" id="navMenu">
            <?php if (isAdmin()): ?>
                <a href="admin_dashboard.php" class="nav-link">Dashboard</a>
                <a href="manage_users.php" class="nav-link">Manage Users</a>
                <a href="reports.php" class="nav-link">Reports</a>
                <a href="bin_update.php" class="nav-link">
                    Bin Update <?php echo $bin_status_indicator; ?>
                </a>
            <?php else: ?>
                <a href="user_dashboard.php" class="nav-link">Dashboard</a>
                <a href="my_waste.php" class="nav-link">My Waste</a>
                <a href="profile.php" class="nav-link">Profile</a>
            <?php endif; ?>
        </div>
        
        <div class="nav-user">
            <div class="user-info">
                <span class="user-name">Welcome, <?php echo $_SESSION['username']; ?></span>
                <span class="user-type"><?php echo ucfirst($_SESSION['user_type']); ?></span>
            </div>
            <div class="user-dropdown">
                <button class="dropdown-btn" onclick="toggleDropdown()">
                    <span class="user-avatar">👤</span>
                    <span class="dropdown-arrow">▼</span>
                </button>
                <div class="dropdown-content" id="dropdownContent">
                    <a href="profile.php">Profile</a>
                    <a href="logout.php">Logout</a>
                </div>
            </div>
        </div>
        
        <div class="nav-toggle" onclick="toggleNav()">
            <span></span>
            <span></span>
            <span></span>
        </div>
    </div>
</nav>

<style>
.navbar {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 1rem 0;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.nav-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.nav-brand h2 {
    color: white;
    margin: 0;
    font-size: 24px;
}

.nav-menu {
    display: flex;
    gap: 30px;
}

.nav-link {
    color: white;
    text-decoration: none;
    font-weight: 500;
    padding: 8px 16px;
    border-radius: 5px;
    transition: all 0.3s ease;
    position: relative;
}

.nav-link:hover {
    background: rgba(255,255,255,0.2);
    transform: translateY(-2px);
}

/* Bin Status Indicators */
.bin-status-full,
.bin-status-empty {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
    margin-left: 8px;
    animation: pulse 2s infinite;
}

.bin-status-full {
    background-color: #ff4757;
    color: white;
    box-shadow: 0 0 10px rgba(255, 71, 87, 0.5);
}

.bin-status-empty {
    background-color: rgba(255, 255, 255, 0.2);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

/* Pulsing animation for full bins */
@keyframes pulse {
    0% {
        box-shadow: 0 0 5px rgba(255, 71, 87, 0.5);
    }
    50% {
        box-shadow: 0 0 20px rgba(255, 71, 87, 0.8);
    }
    100% {
        box-shadow: 0 0 5px rgba(255, 71, 87, 0.5);
    }
}

/* Stop pulsing on hover */
.nav-link:hover .bin-status-full {
    animation: none;
}

.nav-user {
    display: flex;
    align-items: center;
    gap: 15px;
    position: relative;
}

.user-info {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    color: white;
}

.user-name {
    font-weight: bold;
    font-size: 14px;
}

.user-type {
    font-size: 12px;
    opacity: 0.8;
}

.user-dropdown {
    position: relative;
}

.dropdown-btn {
    background: rgba(255,255,255,0.2);
    border: none;
    color: white;
    padding: 8px 12px;
    border-radius: 5px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.dropdown-btn:hover {
    background: rgba(255,255,255,0.3);
}

.user-avatar {
    font-size: 18px;
}

.dropdown-arrow {
    font-size: 10px;
    transition: transform 0.3s ease;
}

.dropdown-content {
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    min-width: 150px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    border-radius: 5px;
    overflow: hidden;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s ease;
    margin-top: 5px;
}

.dropdown-content.show {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-content a {
    display: block;
    padding: 12px 20px;
    color: #333;
    text-decoration: none;
    transition: background 0.3s ease;
}

.dropdown-content a:hover {
    background: #f8f9fa;
}

.nav-toggle {
    display: none;
    flex-direction: column;
    cursor: pointer;
    gap: 4px;
}

.nav-toggle span {
    width: 25px;
    height: 3px;
    background: white;
    border-radius: 2px;
    transition: all 0.3s ease;
}

@media (max-width: 768px) {
    .nav-menu {
        position: fixed;
        top: 70px;
        left: -100%;
        width: 100%;
        height: calc(100vh - 70px);
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        flex-direction: column;
        padding: 20px;
        transition: left 0.3s ease;
        z-index: 999;
    }
    
    .nav-menu.active {
        left: 0;
    }
    
    .nav-toggle {
        display: flex;
    }
    
    .user-info {
        display: none;
    }
    
    .nav-toggle.active span:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
    }
    
    .nav-toggle.active span:nth-child(2) {
        opacity: 0;
    }
    
    .nav-toggle.active span:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -6px);
    }
    
    /* Mobile responsive bin status */
    .bin-status-full,
    .bin-status-empty {
        display: block;
        margin-left: 0;
        margin-top: 5px;
        text-align: center;
    }
}
</style>

<script>
function toggleDropdown() {
    const dropdown = document.getElementById('dropdownContent');
    const arrow = document.querySelector('.dropdown-arrow');
    dropdown.classList.toggle('show');
    arrow.style.transform = dropdown.classList.contains('show') ? 'rotate(180deg)' : 'rotate(0deg)';
}

function toggleNav() {
    const navMenu = document.getElementById('navMenu');
    const navToggle = document.querySelector('.nav-toggle');
    navMenu.classList.toggle('active');
    navToggle.classList.toggle('active');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.querySelector('.user-dropdown');
    const dropdownContent = document.getElementById('dropdownContent');
    const arrow = document.querySelector('.dropdown-arrow');
    
    if (!dropdown.contains(event.target)) {
        dropdownContent.classList.remove('show');
        arrow.style.transform = 'rotate(0deg)';
    }
});

// Auto-refresh bin status every 30 seconds (only for admin)
<?php if (isAdmin()): ?>
setInterval(function() {
    fetch('get_bin_status.php')
        .then(response => response.json())
        .then(data => {
            const binLink = document.querySelector('a[href="bin_update.php"]');
            if (binLink) {
                let statusHtml = '';
                if (data.wet == 1 || data.metal == 1 || data.others == 1) {
                    statusHtml = '<span class="bin-status-full">Full</span>';
                } else {
                    statusHtml = '<span class="bin-status-empty">Empty</span>';
                }
                binLink.innerHTML = 'Bin Update ' + statusHtml;
            }
        })
        .catch(error => console.log('Error fetching bin status:', error));
}, 30000); // 30 seconds
<?php endif; ?>
</script>