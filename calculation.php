<?php
/*************************************************************************************************
 *  Created By: Tauseef Ahmad
 *  Created On: 3 April, 2023
 *  
 *  YouTube Video: https://youtu.be/VEN5kgjEuh8
 *  My Channel: https://www.youtube.com/channel/UCOXYfOHgu-C-UfGyDcu5sYw/
 ***********************************************************************************************/


 $hostname = "localhost";
 $username = "root";
 $password = "";
 $database = "waste_management_with_iot";

$conn = mysqli_connect($hostname, $username, $password, $database);

if (!$conn) { 
	die("Connection failed: " . mysqli_connect_error()); 
} 

echo "Database connection is OK<br>"; 


// user name will be selected from database using user id
$sql = "SELECT user_id FROM lid_control WHERE id = 1";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) > 0) {
    $user_row = mysqli_fetch_assoc($result);
    $user_id = $user_row['user_id'];

	$user_sql = "SELECT username FROM users WHERE id = '$user_id'";
	$user_result = mysqli_query($conn, $user_sql);
	if (mysqli_num_rows($user_result) > 0) {
		$user_row = mysqli_fetch_assoc($user_result);
		$user_name = $user_row['username'];
	}
}


if(isset($_POST["user_name"]) && isset($_POST["waste_type"])) {


		$user = $user_name;
	$userId=$user_id;
	$waste_type = $_POST["waste_type"];

	$sql="INSERT INTO waste_data (user_id,user_name, waste_type) VALUES ('".$userId."','".$user."', '".$waste_type."')";
   


	if (mysqli_query($conn, $sql)) { 
		echo "\nNew record created successfully"; 
	} else { 
		echo "Error: " . $sql . "<br>" . mysqli_error($conn); 
	}
}

?>