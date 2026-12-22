<?php 
 /*Creating a session  based on a session identifier, passed via a GET or POST request.
  We will include config.php for connection with database.
  We will fetch all datas from movies in database and show them.
  */

	  session_start();

    include_once('auth.php');
    requireAdmin();
   
    $sql = "SELECT * FROM movies";
    $selectUsers = $conn->prepare($sql);
    $selectUsers->execute();

    $users_data = $selectUsers->fetchAll();
    
	

 ?>
<?php
$pageTitle = 'Movies';
$activePage = 'movies';
require __DIR__ . '/views/workspace.php';
?>
<div class="workspace-title">
  <div><p class="eyebrow">Catalogue management</p><h1>Movies</h1></div>
  <a class="button button-primary" href="movies.php">Add movie <span aria-hidden="true">+</span></a>
</div>
<?php if (empty($users_data)) { ?>
  <div class="empty-state"><h2>No movies yet</h2><p>Add a film to begin building the programme.</p></div>
<?php } else { ?>
  <div class="table-scroll" tabindex="0" role="region" aria-label="Movie catalogue">
    <table class="data-table" role="table">
      <thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Film</th><th role="columnheader" scope="col">Format</th><th role="columnheader" scope="col">Rating</th><th role="columnheader" scope="col">Description</th><th role="columnheader" scope="col">Actions</th></tr></thead>
      <tbody role="rowgroup">
        <?php foreach ($users_data as $user_data) { ?>
          <tr role="row">
            <th role="rowheader" scope="row"><div class="table-film"><img src="movie_images/<?php echo h($user_data['movie_image']); ?>" alt="" loading="lazy"><div><?php echo h($user_data['movie_name']); ?><small>#<?php echo h($user_data['id']); ?></small></div></div></th>
            <td role="cell" data-label="Format"><span class="format-tag"><?php echo h($user_data['movie_quality']); ?></span></td>
            <td role="cell" data-label="Rating"><span><?php echo h($user_data['movie_rating']); ?> <span class="muted">/ 10</span></span></td>
            <td role="cell" class="description-cell" data-label="Description"><?php echo h($user_data['movie_desc']); ?></td>
            <td role="cell"><div class="table-actions">
              <a class="button button-small button-outline" href="edit.php?id=<?php echo h($user_data['id']); ?>">Edit</a>
              <form action="delete.php" method="post">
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
<?php require __DIR__ . '/views/workspace-end.php'; ?>
