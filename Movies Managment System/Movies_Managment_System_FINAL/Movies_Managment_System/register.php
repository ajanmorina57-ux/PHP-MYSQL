<?php
 /*
  We will include config.php for connection with database.
  We will get datas from index.php file, and inster them into database when Sign up button is clicked in index.php file.
  If any of session is empty we will get a message
  */

	session_start();
	include_once('auth.php');
	include_once('config.php');

	if(isset($_POST['submit']))
	{
		if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
			http_response_code(403);
			showMessage('Invalid request token. Please reload the form and try again.', 'index.php', 'Back to registration');
		}

		$emri = trim(postText('emri'));
		$username = trim(postText('username'));
		$email = filter_var(trim(postText('email')), FILTER_VALIDATE_EMAIL);

		$tempPass = postText('password');
		$tempConfirm = postText('confirm_password');

		if ($emri === '' || strlen($emri) > 255 || $username === '' || strlen($username) > 255 || !$email || strlen($email) > 255 || $tempPass === '' || $tempConfirm === '')
		{
			showMessage('You have not filled in all the fields.', 'index.php', 'Back to registration');
		}
		elseif ($tempPass !== $tempConfirm)
		{
			showMessage('The passwords do not match.', 'index.php', 'Back to registration');
		}
		else
		{
			$password = password_hash($tempPass, PASSWORD_DEFAULT);
			$checkUser = $conn->prepare('SELECT id FROM users WHERE username = :username OR email = :email');
			$checkUser->bindParam(':username', $username);
			$checkUser->bindParam(':email', $email);
			$checkUser->execute();
			if ($checkUser->fetch()) {
				showMessage('That username or email is already registered.', 'index.php', 'Back to registration');
			}
			$sql = "INSERT INTO users(emri, username, email, password, is_admin) VALUES (:emri, :username, :email, :password, 'false')";

			$insertSql = $conn->prepare($sql);
			

			$insertSql->bindParam(':emri', $emri);
			$insertSql->bindParam(':username', $username);
			$insertSql->bindParam(':email', $email);
			$insertSql->bindParam(':password', $password);

			try {
				$insertSql->execute();
			} catch (PDOException $e) {
				if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
					http_response_code(409);
					showMessage('That username or email is already registered.', 'index.php', 'Back to registration');
				}
				throw $e;
			}

			header("Location: login.php");
			exit;


		}



	}


?>
