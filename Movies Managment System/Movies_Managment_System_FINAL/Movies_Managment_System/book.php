<?php 
	/*Creating a session  based on a session identifier, passed via a GET or POST request.
  We will include config.php for connection with database.
  */

	session_start();

	include_once('auth.php');
	requireLogin();

	if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['submit'])) {
		http_response_code(405);
		showMessage('Please submit the booking form.', 'home.php#movies', 'Back to screenings');
	}
	if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
		http_response_code(403);
		showMessage('Invalid request token. Please reload the form and try again.', 'home.php#movies', 'Back to screenings');
	}

	$user_id = $_SESSION['id'];
	$movie_id = filter_input(INPUT_POST, 'movie_id', FILTER_VALIDATE_INT);
	$nr_tickets = filter_input(INPUT_POST, 'nr_tickets', FILTER_VALIDATE_INT, [
		'options' => ['min_range' => 1, 'max_range' => 2147483647],
	]);
	$date = trim(postText('date'));
	$time = trim(postText('time'));
	if (strpos($date, "\0") !== false || strpos($time, "\0") !== false) {
		http_response_code(400);
		showMessage('Enter a valid screening date and time.', 'home.php#movies', 'Back to screenings');
	}
	$allowedTimes = ['12:00', '15:00', '17:00', '19:00'];
	$screening = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time);

	if ($movie_id === false || $movie_id === null || $movie_id < 1 || $nr_tickets === false || $nr_tickets === null || $nr_tickets < 1 || !$screening || $screening->format('Y-m-d H:i') !== $date . ' ' . $time || $screening <= new DateTimeImmutable() || !in_array($time, $allowedTimes, true)) {
		http_response_code(400);
		showMessage('Check the movie, ticket count, date, and show time, then try again.', 'home.php#movies', 'Back to screenings');
	}

	$checkMovie = $conn->prepare("SELECT id FROM movies WHERE id = :id");
	$checkMovie->bindParam(':id', $movie_id);
	$checkMovie->execute();
	if (!$checkMovie->fetch()) {
		http_response_code(404);
		showMessage('That movie could not be found.', 'home.php#movies', 'Back to screenings');
	}

	$sql = "INSERT INTO bookings(user_id, movie_id, nr_tickets, date, is_approved, time) VALUES (:user_id, :movie_id, :nr_tickets, :date, 'false', :time)";
	$insertBooking = $conn->prepare($sql);
	$insertBooking->bindParam(":user_id", $user_id);
	$insertBooking->bindParam(":movie_id", $movie_id);
	$insertBooking->bindParam(":nr_tickets", $nr_tickets);
	$insertBooking->bindParam(":date", $date);
	$insertBooking->bindParam(":time", $time);

	try {
		$insertBooking->execute();
	} catch (PDOException $e) {
		if ((int) ($e->errorInfo[1] ?? 0) === 1452) {
			http_response_code(409);
			showMessage('The account or movie is no longer available. Reload the page and try again.', 'home.php#movies', 'Back to screenings');
		}
		throw $e;
	}

	header("Location: home.php");
	exit;

	
	











 ?>
