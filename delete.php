<?php
// Check if the id parameter is set
if (isset($_GET['id'])) {
    // Get the id
    $id = $_GET['id'];

    // Create connection
    $conn = mysqli_connect("localhost", "root", "", "waste_management_with_iot");

    // Check connection
    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }

    // Delete the row
    $sql = "DELETE FROM waste_data WHERE id=$id";
    if (mysqli_query($conn, $sql)) {
        header("Location: index.php");
        exit;
    } else {
        echo "Error deleting row: " . mysqli_error($conn);
    }

    // Close the connection
    mysqli_close($conn);
}
