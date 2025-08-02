<?php
/*************************************************************************************************
 *  Waste Management System - Database Configuration
 *  Created: 2024
 ***********************************************************************************************/

session_start();

$hostname = "localhost";
$username = "root";
$password = "";
$database = "waste_management_with_iot";

// Create connection
$conn = mysqli_connect($hostname, $username, $password, $database);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Function to redirect to login if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Function to redirect to login if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: user_dashboard.php");
        exit();
    }
}

// Function to sanitize input
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}
?>