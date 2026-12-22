<?php 
	/* 
	We will include config.php for connection with database.
	Delete a movie based on his id.
	*/
	include_once('auth.php');
	requireAdmin();

	if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
		http_response_code(403);
		showMessage('Invalid delete request.', 'list_movies.php', 'Back to movies');
	}
	$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
	if (!$id) {
		http_response_code(400);
		showMessage('A valid movie ID is required.', 'list_movies.php', 'Back to movies');
	}
	$selectMovie = $conn->prepare('SELECT movie_image FROM movies WHERE id = :id');
	$selectMovie->bindParam(':id', $id);
	$selectMovie->execute();
	$movie = $selectMovie->fetch(PDO::FETCH_ASSOC);
	if (!$movie) {
		http_response_code(404);
		showMessage('That movie could not be found.', 'list_movies.php', 'Back to movies');
	}
	$checkBookings = $conn->prepare('SELECT COUNT(*) FROM bookings WHERE movie_id = :id');
	$checkBookings->bindParam(':id', $id);
	$checkBookings->execute();
	if ((int) $checkBookings->fetchColumn() > 0) {
		http_response_code(409);
		showMessage('This movie has bookings and cannot be deleted.', 'list_movies.php', 'Back to movies');
	}
	$sql = "DELETE FROM movies WHERE id=:id";
	$prep = $conn->prepare($sql);
	$prep->bindParam(':id',$id);
	try {
		$prep->execute();
	} catch (PDOException $e) {
		if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
			http_response_code(409);
			showMessage('This movie has bookings and cannot be deleted.', 'list_movies.php', 'Back to movies');
		}
		throw $e;
	}
	$movieImage = $movie['movie_image'];
	if (is_string($movieImage) && $movieImage !== '' && basename($movieImage) === $movieImage && $movieImage !== '.' && $movieImage !== '..') {
		$checkImage = $conn->prepare('SELECT COUNT(*) FROM movies WHERE movie_image = :image');
		$checkImage->bindParam(':image', $movieImage);
		$checkImage->execute();
		$imagePath = __DIR__ . '/movie_images/' . $movieImage;
		if ((int) $checkImage->fetchColumn() === 0 && is_file($imagePath)) {
			unlink($imagePath);
		}
	}

	header("Location: list_movies.php");
	exit;
 ?>
