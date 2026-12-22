<?php 
/*
We will get the changed data from editUsers.php file and update them into database
*/

	include_once('auth.php');
	requireAdmin();

	if (isset($_POST['submit'])) {
		if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
			http_response_code(403);
			showMessage('Invalid request token. Please reload the form and try again.', 'dashboard.php', 'Back to users');
		}
		$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
		$emri = trim(postText('emri'));
		$username = trim(postText('username'));
		$email = filter_var(trim(postText('email')), FILTER_VALIDATE_EMAIL);
		if (!$id || $emri === '' || $username === '' || !$email) {
			http_response_code(400);
			showMessage('Enter a valid name, username, email, and user ID.', 'dashboard.php', 'Back to users');
		}
		if (strlen($emri) > 255 || strlen($username) > 255 || strlen($email) > 255) {
			http_response_code(400);
			showMessage('User fields must be 255 characters or fewer.', 'dashboard.php', 'Back to users');
		}
		$checkUser = $conn->prepare('SELECT id FROM users WHERE (username = :username OR email = :email) AND id <> :id');
		$checkUser->bindParam(':username', $username);
		$checkUser->bindParam(':email', $email);
		$checkUser->bindParam(':id', $id);
		$checkUser->execute();
		if ($checkUser->fetch()) {
			showMessage('That username or email is already used by another account.', 'dashboard.php', 'Back to users');
		}

		$sql = "UPDATE users SET emri=:emri, username=:username, email=:email WHERE id=:id";

		$prep = $conn->prepare($sql);
		$prep->bindParam(':emri',$emri);
		$prep->bindParam(':username',$username);
		$prep->bindParam(':email',$email);
		$prep->bindParam(':id', $id);
		try {
			$prep->execute();
		} catch (PDOException $e) {
			if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
				http_response_code(409);
				showMessage('That username or email is already used by another account.', 'dashboard.php', 'Back to users');
			}
			throw $e;
		}
		if ($prep->rowCount() === 0) {
			http_response_code(404);
			showMessage('That user could not be found.', 'dashboard.php', 'Back to users');
		}
		header("Location: dashboard.php");
		exit;
	}
 ?>
