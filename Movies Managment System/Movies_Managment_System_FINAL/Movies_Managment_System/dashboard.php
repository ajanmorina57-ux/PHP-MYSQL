<?php 
/*Creating a session  based on a session identifier, passed via a GET or POST request.
  We will include config.php for connection with database.
  We will fetch all datas from users in database and show them.
  If a user is admin, he can update or delete a user data.
  */
	  session_start();

    include_once('auth.php');
    requireLogin();
   
	$users_data = [];
	if (($_SESSION['is_admin'] ?? '') === 'true') {
		$sql = "SELECT * FROM users";
		$selectUsers = $conn->prepare($sql);
		$selectUsers->execute();
		$users_data = $selectUsers->fetchAll();
	}
	

 ?>
<?php
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/views/workspace.php';
?>
<?php if ($_SESSION['is_admin'] === 'true') { ?>
  <div class="workspace-title"><div><p class="eyebrow">Dashboard</p><h1>Users</h1></div><span class="table-count"><?php echo count($users_data); ?> accounts</span></div>
  <?php if (empty($users_data)) { ?>
    <div class="empty-state"><h2>No users yet</h2><p>Registered accounts will appear here.</p></div>
  <?php } else { ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="User accounts">
    <table class="data-table" role="table">
      <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">ID</th><th role="columnheader" scope="col">Name</th><th role="columnheader" scope="col">Username</th><th role="columnheader" scope="col">Email</th><th role="columnheader" scope="col">Actions</th></tr></thead>
      <tbody role="rowgroup">
        <?php foreach ($users_data as $user_data) { ?>
          <tr role="row">
            <td role="cell" class="muted" data-label="ID">#<?php echo h($user_data['id']); ?></td>
            <th role="rowheader" scope="row"><?php echo h($user_data['emri']); ?></th>
            <td role="cell" data-label="Username"><?php echo h($user_data['username']); ?></td>
            <td role="cell" class="wrap-cell" data-label="Email"><?php echo h($user_data['email']); ?></td>
            <td role="cell"><div class="table-actions">
              <a class="button button-small button-outline" href="editUsers.php?id=<?php echo h($user_data['id']); ?>">Edit</a>
              <form action="deleteUsers.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
                <input type="hidden" name="id" value="<?php echo h($user_data['id']); ?>">
                <button class="button button-small button-danger" type="submit">Delete</button>
              </form>
            </div></td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
  <?php } ?>
<?php } else { ?>
  <div class="workspace-title"><h1>My account</h1></div>
  <section class="panel account-panel">
    <h2><?php echo h($_SESSION['username']); ?></h2>
    <p><?php echo h($_SESSION['email']); ?></p>
    <div class="table-actions">
      <a class="button button-primary" href="bookings.php">View my bookings <span aria-hidden="true">↗</span></a>
      <a class="button button-outline" href="home.php#movies">Browse films</a>
    </div>
  </section>
<?php } ?>
<?php require __DIR__ . '/views/workspace-end.php'; ?>
