<?php
header('Content-Type: application/json');

$hostname = "localhost";
$username = "root";
$password = "";
$database = "waste_management_with_iot";

$conn = mysqli_connect($hostname, $username, $password, $database);

if (!$conn) {
    die(json_encode(array("error" => "Connection failed")));
}

// Handle POST request - Update bin status
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    if (isset($_POST["bin_type"]) && isset($_POST["status"])) {
        
        $bin_type = $_POST["bin_type"];  // wet, metal, or others
        $status = $_POST["status"];      // full or available
        
        // Convert status to number: full = 1, available = 0
        $value = ($status == "full") ? 1 : 0;
        
        // Update the specific bin column
        $sql = "UPDATE bin_status SET `$bin_type` = $value WHERE id = 1";
        
        if (mysqli_query($conn, $sql)) {
            echo json_encode(array(
                "success" => true,
                "bin_type" => $bin_type,
                "status" => $status,
                "value" => $value
            ));
        } else {
            echo json_encode(array("error" => "Update failed"));
        }
    } else {
        echo json_encode(array("error" => "Missing parameters"));
    }
}

// Handle GET request - Return current status
else if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    
    $sql = "SELECT wet, metal, others FROM bin_status WHERE id = 1";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        
        // Convert numbers back to status strings
        $wet_status = ($row['wet'] == 1) ? "full" : "available";
        $metal_status = ($row['metal'] == 1) ? "full" : "available";
        $others_status = ($row['others'] == 1) ? "full" : "available";
        
        // Check if any bin is full
        $any_bin_full = ($row['wet'] == 1 || $row['metal'] == 1 || $row['others'] == 1);
        
        echo json_encode(array(
            "wet_status" => $wet_status,
            "metal_status" => $metal_status,
            "others_status" => $others_status,
            "any_bin_full" => $any_bin_full,
            "wet" => (int)$row['wet'],
            "metal" => (int)$row['metal'],
            "others" => (int)$row['others']
        ));
    } else {
        echo json_encode(array("error" => "No data found"));
    }
}

mysqli_close($conn);
?>