<?php 
	/*
	We will include config.php for connection with database.
	Delete a user based on his id.
	*/
	include_once('auth.php');
	requireAdmin();

	if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
		http_response_code(403);
		showMessage('Invalid delete request.', 'dashboard.php', 'Back to users');
	}
	$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
	if (!$id) {
		http_response_code(400);
		showMessage('A valid user ID is required.', 'dashboard.php', 'Back to users');
	}
	if ((int) $id === (int) $_SESSION['id']) {
		http_response_code(409);
		showMessage('You cannot delete the account you are currently using.', 'dashboard.php', 'Back to users');
	}
	$checkBookings = $conn->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = :id');
	$checkBookings->bindParam(':id', $id);
	$checkBookings->execute();
	if ((int) $checkBookings->fetchColumn() > 0) {
		http_response_code(409);
		showMessage('This user has bookings and cannot be deleted.', 'dashboard.php', 'Back to users');
	}
	$sql = "DELETE FROM users WHERE id=:id";
	$prep = $conn->prepare($sql);
	$prep->bindParam(':id',$id);
	try {
		$prep->execute();
	} catch (PDOException $e) {
		if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
			http_response_code(409);
			showMessage('This user has bookings and cannot be deleted.', 'dashboard.php', 'Back to users');
		}
		throw $e;
	}
	if ($prep->rowCount() === 0) {
		http_response_code(404);
		showMessage('That user could not be found.', 'dashboard.php', 'Back to users');
	}

	header("Location: dashboard.php");
	exit;
 ?>
