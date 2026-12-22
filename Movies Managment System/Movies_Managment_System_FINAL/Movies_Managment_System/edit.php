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
     showMessage('A valid movie ID is required.', 'list_movies.php', 'Back to movies');
   }

   $sql = "SELECT * FROM movies WHERE id=:id";
   $selectUser = $conn->prepare($sql);
   $selectUser->bindParam(':id', $id);
   $selectUser->execute();

   $user_data = $selectUser->fetch();
	if (!$user_data) {
		http_response_code(404);
		showMessage('That movie could not be found.', 'list_movies.php', 'Back to movies');
	}
	

 ?>
<?php
$pageTitle = 'Edit movie';
$activePage = 'movies';
require __DIR__ . '/views/workspace.php';
?>
<a class="back-link" href="list_movies.php"><span aria-hidden="true">←</span> Movies</a>
<div class="workspace-title"><div><p class="eyebrow">Film #<?php echo h($user_data['id']); ?></p><h1>Edit movie</h1></div></div>
<div class="edit-layout">
  <div class="panel editor-panel"><form action="update.php" method="post" enctype="multipart/form-data" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
    <input type="hidden" name="id" value="<?php echo h($user_data['id']); ?>">
    <div class="field"><label for="movie-name">Movie title</label><input type="text" id="movie-name" name="movie_name" maxlength="255" required value="<?php echo h($user_data['movie_name']); ?>"></div>
    <div class="field"><label for="movie-desc">Description</label><textarea id="movie-desc" name="movie_desc" maxlength="255" rows="4" required><?php echo h($user_data['movie_desc']); ?></textarea></div>
    <div class="field-grid">
      <div class="field"><label for="movie-quality">Format</label><input type="text" id="movie-quality" name="movie_quality" maxlength="255" required placeholder="e.g. 2D" value="<?php echo h($user_data['movie_quality']); ?>"></div>
      <div class="field"><label for="movie-rating">Rating out of 10</label><input type="number" id="movie-rating" name="movie_rating" min="0" max="10" required value="<?php echo h($user_data['movie_rating']); ?>"></div>
    </div>
    <div class="field"><label for="movie-image">Replace poster (optional)</label><input type="file" id="movie-image" name="movie_image" accept="image/jpeg,image/png" aria-describedby="poster-help"></div>
    <p class="field-note" id="poster-help">JPG or PNG, up to 5 MB. Leave empty to keep the current poster.</p>
    <button class="button button-primary" type="submit" name="submit1">Save changes <span aria-hidden="true">↗</span></button>
  </form></div>
  <figure class="current-poster"><img src="movie_images/<?php echo h($user_data['movie_image']); ?>" alt=""><figcaption>Current poster</figcaption></figure>
</div>
<?php require __DIR__ . '/views/workspace-end.php'; ?>
