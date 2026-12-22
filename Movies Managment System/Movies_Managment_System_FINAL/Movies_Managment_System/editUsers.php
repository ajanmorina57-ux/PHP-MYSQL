<?php 
 /*Creating a session  based on a session identifier, passed via a GET or POST request.
  We will include config.php for connection with database.
  We will fetch the data from database and show them, and create a form which will allow us to change the datas.
  */

	 session_start();

   include_once('auth.php');
   requireAdmin();

   $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
   if (!$id) {
     http_response_code(400);
     showMessage('A valid user ID is required.', 'dashboard.php', 'Back to users');
   }

   $sql = "SELECT * FROM users WHERE id=:id";
   $selectUser = $conn->prepare($sql);
   $selectUser->bindParam(':id', $id);
   $selectUser->execute();

   $user_data = $selectUser->fetch();
	if (!$user_data) {
		http_response_code(404);
		showMessage('That user could not be found.', 'dashboard.php', 'Back to users');
	}
	

 ?>
<?php
$pageTitle = 'Edit user';
$activePage = 'dashboard';
require __DIR__ . '/views/workspace.php';
?>
<a class="back-link" href="dashboard.php"><span aria-hidden="true">←</span> Users</a>
<div class="workspace-title"><div><p class="eyebrow">Account #<?php echo h($user_data['id']); ?></p><h1>Edit user</h1></div></div>
<div class="panel editor-panel"><form action="updateUsers.php" method="post" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
    <input type="hidden" name="id" value="<?php echo h($user_data['id']); ?>">
    <div class="field"><label for="emri">Name</label><input type="text" id="emri" name="emri" maxlength="255" required value="<?php echo h($user_data['emri']); ?>"></div>
    <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" maxlength="255" required value="<?php echo h($user_data['username']); ?>"></div>
    <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" maxlength="255" required value="<?php echo h($user_data['email']); ?>"></div>
    <button class="button button-primary" type="submit" name="submit">Save changes <span aria-hidden="true">↗</span></button>
  </form></div>
<?php require __DIR__ . '/views/workspace-end.php'; ?>
