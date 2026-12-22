<?php
/* Save changes from the movie edit form. */
include_once('auth.php');
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit1'])) {
	if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
		http_response_code(403);
		showMessage('Invalid request token. Please reload the form and try again.', 'list_movies.php', 'Back to movies');
	}

	$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
	$movie_name = trim(postText('movie_name'));
	$movie_desc = trim(postText('movie_desc'));
	$movie_quality = trim(postText('movie_quality'));
	$movie_rating = filter_input(INPUT_POST, 'movie_rating', FILTER_VALIDATE_INT);
	$image = $_FILES['movie_image'] ?? null;
	$newImagePath = null;

	if (!$id || $movie_name === '' || strlen($movie_name) > 255 || $movie_desc === '' || strlen($movie_desc) > 255 || $movie_quality === '' || strlen($movie_quality) > 255 || $movie_rating === false || $movie_rating === null || $movie_rating < 0 || $movie_rating > 10) {
		http_response_code(400);
		showMessage('Check the movie details and enter a rating from 0 to 10.', 'list_movies.php', 'Back to movies');
	}
	$selectMovie = $conn->prepare('SELECT movie_image FROM movies WHERE id = :id');
	$selectMovie->bindParam(':id', $id);
	$selectMovie->execute();
	$existingMovie = $selectMovie->fetch(PDO::FETCH_ASSOC);
	if (!$existingMovie) {
		http_response_code(404);
		showMessage('That movie could not be found.', 'list_movies.php', 'Back to movies');
	}
	$oldMovieImage = $existingMovie['movie_image'];

	if ($image && $image['error'] !== UPLOAD_ERR_NO_FILE) {
		if ($image['error'] !== UPLOAD_ERR_OK) {
			showMessage('The image could not be uploaded.', 'list_movies.php', 'Back to movies');
		}
		if ($image['size'] > 5 * 1024 * 1024) {
			showMessage('The image must be 5 MB or smaller.', 'list_movies.php', 'Back to movies');
		}
		$imageInfo = new finfo(FILEINFO_MIME_TYPE);
		$imageType = $imageInfo->file($image['tmp_name']);
		$allowedImages = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
		if (!isset($allowedImages[$imageType])) {
			showMessage('Only JPG and PNG images are allowed.', 'list_movies.php', 'Back to movies');
		}
		$movie_image = bin2hex(random_bytes(16)) . '.' . $allowedImages[$imageType];
		$newImagePath = __DIR__ . '/movie_images/' . $movie_image;
		if (!is_writable(__DIR__ . '/movie_images')) {
			error_log('The movie_images directory is not writable by the PHP web server.');
			http_response_code(500);
			showMessage('The image folder is not writable by PHP.', 'list_movies.php', 'Back to movies');
		}
		if (!move_uploaded_file($image['tmp_name'], $newImagePath)) {
			error_log('Failed to move uploaded movie image into movie_images.');
			http_response_code(500);
			showMessage('The image could not be saved.', 'list_movies.php', 'Back to movies');
		}
	}

	$sql = "UPDATE movies SET movie_name=:movie_name, movie_desc=:movie_desc, movie_quality=:movie_quality, movie_rating=:movie_rating";
	if ($newImagePath !== null) {
		$sql .= ", movie_image=:movie_image";
	}
	$sql .= " WHERE id=:id";

	$prep = $conn->prepare($sql);
	$prep->bindParam(':id', $id);
	$prep->bindParam(':movie_name', $movie_name);
	$prep->bindParam(':movie_desc', $movie_desc);
	$prep->bindParam(':movie_quality', $movie_quality);
	$prep->bindParam(':movie_rating', $movie_rating);
	if ($newImagePath !== null) {
		$prep->bindParam(':movie_image', $movie_image);
	}
	try {
		$prep->execute();
	} catch (PDOException $e) {
		if ($newImagePath !== null && is_file($newImagePath)) {
			unlink($newImagePath);
		}
		error_log($e->getMessage());
		http_response_code(500);
		showMessage('The movie could not be updated.', 'list_movies.php', 'Back to movies');
	}

	if ($newImagePath !== null && $oldMovieImage !== $movie_image && basename($oldMovieImage) === $oldMovieImage && $oldMovieImage !== '.' && $oldMovieImage !== '..') {
		$checkImage = $conn->prepare('SELECT COUNT(*) FROM movies WHERE movie_image = :image AND id <> :id');
		$checkImage->bindParam(':image', $oldMovieImage);
		$checkImage->bindParam(':id', $id);
		$checkImage->execute();
		$oldImagePath = __DIR__ . '/movie_images/' . $oldMovieImage;
		if ((int) $checkImage->fetchColumn() === 0 && is_file($oldImagePath)) {
			unlink($oldImagePath);
		}
	}

	header('Location: dashboard.php');
	exit;
}

http_response_code(400);
showMessage('The movie update form was not submitted.', 'list_movies.php', 'Back to movies');
?>
