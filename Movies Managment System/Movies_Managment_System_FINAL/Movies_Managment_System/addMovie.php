<?php	

//Including config.php file for connection with database 
	include_once('auth.php');
	requireAdmin();

//If the button Add Movie in movies.php is pressed, we will get datas that users added into the form, and insert them into database :
	if(isset($_POST['submit']))
	{
		if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
			http_response_code(403);
			showMessage('Invalid request token. Please reload the form and try again.', 'movies.php', 'Back to add movie');
		}

		$movie_name = trim(postText('movie_name'));
		$movie_desc = trim(postText('movie_desc'));
		$movie_quality = trim(postText('movie_quality'));
		$movie_rating = filter_input(INPUT_POST, 'movie_rating', FILTER_VALIDATE_INT);
		$image = $_FILES['movie_image'] ?? null;

		if ($movie_name === '' || strlen($movie_name) > 255 || $movie_desc === '' || $movie_quality === '' || strlen($movie_quality) > 255 || $movie_rating === false || $movie_rating === null || $movie_rating < 0 || $movie_rating > 10) {
			showMessage('Please enter a movie name, description, quality, and a rating from 0 to 10.', 'movies.php', 'Back to add movie');
		}

		if (strlen($movie_desc) > 255) {
			showMessage('The movie description must be 255 characters or fewer.', 'movies.php', 'Back to add movie');
		}

		if (!$image || $image['error'] !== UPLOAD_ERR_OK) {
			showMessage('Choose a movie image to upload.', 'movies.php', 'Back to add movie');
		}
		if ($image['size'] > 5 * 1024 * 1024) {
			showMessage('The image must be 5 MB or smaller.', 'movies.php', 'Back to add movie');
		}

		$imageInfo = new finfo(FILEINFO_MIME_TYPE);
		$imageType = $imageInfo->file($image['tmp_name']);
		$allowedImages = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

		if (!isset($allowedImages[$imageType])) {
			showMessage('Only JPG and PNG images are allowed.', 'movies.php', 'Back to add movie');
		}

		$movie_image = bin2hex(random_bytes(16)) . '.' . $allowedImages[$imageType];
		$imagePath = __DIR__ . '/movie_images/' . $movie_image;

		if (!is_writable(__DIR__ . '/movie_images')) {
			error_log('The movie_images directory is not writable by the PHP web server.');
			http_response_code(500);
			showMessage('The image folder is not writable by PHP.', 'movies.php', 'Back to add movie');
		}
		if (!move_uploaded_file($image['tmp_name'], $imagePath)) {
			error_log('Failed to move uploaded movie image into movie_images.');
			http_response_code(500);
			showMessage('The image could not be saved.', 'movies.php', 'Back to add movie');
		}

		try {
			$sql = "INSERT INTO movies(movie_name, movie_desc, movie_quality, movie_rating, movie_image) VALUES (:movie_name, :movie_desc, :movie_quality, :movie_rating, :movie_image)";
			$insertMovie = $conn->prepare($sql);
			$insertMovie->bindParam(':movie_name', $movie_name);
			$insertMovie->bindParam(':movie_desc', $movie_desc);
			$insertMovie->bindParam(':movie_quality', $movie_quality);
			$insertMovie->bindParam(':movie_rating', $movie_rating);
			$insertMovie->bindParam(':movie_image', $movie_image);
			$insertMovie->execute();
		} catch (PDOException $e) {
			unlink($imagePath);
			error_log($e->getMessage());
			showMessage('The movie could not be saved.', 'movies.php', 'Back to add movie');
		}

		header("Location: movies.php");
		exit;


	}




?>
