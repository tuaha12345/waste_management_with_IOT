<?php
/*************************************************************************************************
 *  Lid Control API for ESP32
 *  This file handles lid control requests from ESP32
 ***********************************************************************************************/

header('Content-Type: application/json');

$hostname = "localhost";
$username = "root";
$password = "";
$database = "waste_management_with_iot";

// Create connection
$conn = mysqli_connect($hostname, $username, $password, $database);

// Check connection
if (!$conn) {
    http_response_code(500);
    echo json_encode(array("error" => "Database connection failed"));
    exit;
}

// Get current lid status
$sql = "SELECT status FROM lid_control WHERE id = 1 ORDER BY updated_at DESC LIMIT 1";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $status = $row['status'];
} else {
    // Default status if no record exists
    $status = "close";
    
    // Insert default record
    $insert_sql = "INSERT INTO lid_control (id, status, updated_at) VALUES (1, 'close', NOW()) 
                   ON DUPLICATE KEY UPDATE status = 'close', updated_at = NOW()";
    mysqli_query($conn, $insert_sql);
}

// Return JSON response
echo json_encode(array(
    "status" => $status,
    "pin_state" => ($status == "open") ? "HIGH" : "LOW",
    "timestamp" => date('Y-m-d H:i:s')
));

// Close connection
mysqli_close($conn);
?>