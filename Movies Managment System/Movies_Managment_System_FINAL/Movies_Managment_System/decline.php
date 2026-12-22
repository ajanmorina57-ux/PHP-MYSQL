<?php 
	/* 
	 We will include config.php for connection with database.
	 We will get the booking id and update the database based on that booking id
	*/
	include_once('auth.php');
	requireAdmin();

	if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
		http_response_code(403);
		showMessage('Invalid decline request.', 'bookings.php', 'Back to bookings');
	}
	$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
	if (!$id) {
		http_response_code(400);
		showMessage('A valid booking ID is required.', 'bookings.php', 'Back to bookings');
	}
	$sql = "UPDATE `bookings` SET `is_approved` = 'declined' WHERE id=:id";
	$prep = $conn->prepare($sql);
	$prep->bindParam(':id',$id);
	$prep->execute();
	if ($prep->rowCount() === 0) {
		http_response_code(404);
		showMessage('That booking could not be found.', 'bookings.php', 'Back to bookings');
	}

	header("Location: bookings.php");
	exit;
 ?>
 
