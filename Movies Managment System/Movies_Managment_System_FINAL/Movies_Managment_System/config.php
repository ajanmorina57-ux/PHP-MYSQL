<?php
require_once __DIR__ . '/auth.php';
//Initialization of some variables for maintaining database data
$user="root";
$pass="";
$server="localhost";
$dbname="mms";

try {
	//Creating a PDO to connect with database
	$conn = new PDO("mysql:host=$server;dbname=$dbname;charset=utf8mb4", $user, $pass, [
		PDO::MYSQL_ATTR_FOUND_ROWS => true,
	]);
	$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
	error_log($e->getMessage());
	http_response_code(500);
	showMessage('Database connection failed.', 'home.php', 'Back to cinema');
}

?>
