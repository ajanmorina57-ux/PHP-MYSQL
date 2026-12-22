<?php 
	/*Creating a session  based on a session identifier, passed via a GET or POST request.
  We will include config.php for connection with database.
  We will get the datas from login.php file and check if any of those datas is incorrect or doesn't exist
   when Sign in button is clicked in login.php file
  */
	session_start();

	include_once('auth.php');
	include_once('config.php');

	if(isset($_POST['submit']))
	{
		if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
			http_response_code(403);
			showMessage('Invalid request token. Please reload the form and try again.', 'login.php', 'Back to sign in');
		}
		//We will collect username from form data after submitting an HTML form with method="post".
		$username = postText('username');

		//We will collect password from form data after submitting an HTML form with method="post".
		$password = postText('password');

		//Check if any of username and password variables is empty
		if (empty($username) || empty($password)) {

			//If true, echo this message
			showMessage('Please fill in all fields', 'login.php', 'Back to sign in');

		}
		else{

			//If false, we will create a query to select id,emri,username,email,password,is_admin from users table based on each username
			$sql = "SELECT id, emri, username, email, password, is_admin FROM users WHERE username=:username";

			//We use prepared statement as a feature used to execute the same sql statement repeatedly with high efficiency
			$selectUser = $conn->prepare($sql);

			//bindParam binds a parameter to the specified variable name, so we bind :username to $username variable

			$selectUser->bindParam(":username", $username);

			/* At a later time, the application binds the values to the parameters, and the database executes the statement.
			 The application may execute the statement as many times as it wants with different values */

			$selectUser->execute();

			/*The fetch() method allows you to fetch a row from a result set associated with a PDOStatement object. Internally,
			 the fetch() method fetches a single row from a result set and moves the internal pointer to the next row in the result set.*/

			$data = $selectUser->fetch();

			//We will check if $data value(which in this case would be username) does not exist:
			if ($data == false) {
				

				//If the condition is true, then we will echo this message
				showMessage('The user does not exist', 'login.php', 'Back to sign in');
			}else{

					//If condition is not true, we will check if password in database matches the password that we wrote 
				if (password_verify($password, $data['password'])) {
					session_regenerate_id(true);
					//If this condition is true, we will store $data values to $_SESSION variables
					$_SESSION['id'] = $data['id'];
					$_SESSION['username'] = $data['username'];
					$_SESSION['email'] = $data['email'];
					$_SESSION['emri'] = $data['emri'];
					$_SESSION['is_admin'] = $data['is_admin'];

					//Return a guest to the movie they selected before signing in.
					if (isset($_SESSION['return_movie_id']) && filter_var($_SESSION['return_movie_id'], FILTER_VALIDATE_INT)) {
						$redirect = 'details.php?id=' . (int) $_SESSION['return_movie_id'];
						unset($_SESSION['return_movie_id']);
					} else {
						$redirect = 'dashboard.php';
					}
					header('Location: ' . $redirect);
					exit;
				}
				else{
					//If the second condition is not true, then we will echo this message:
					showMessage('The password is not valid', 'login.php', 'Back to sign in');
				}

			}

		}


	}


 ?>
