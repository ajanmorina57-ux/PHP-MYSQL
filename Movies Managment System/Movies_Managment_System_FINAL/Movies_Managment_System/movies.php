<?php 
/*Creating a session  based on a session identifier, passed via a GET or POST request.
  Creating a form which users will use to give some movie data, then we will post those datas into addMovie.php file
*/

  session_start();
  include_once('auth.php');
  requireAdmin();

 ?>
<?php
$pageTitle = 'Add movie';
$activePage = 'movies';
require __DIR__ . '/views/workspace.php';
?>
<a class="back-link" href="list_movies.php"><span aria-hidden="true">←</span> Movies</a>
<div class="workspace-title"><h1>Add movie</h1></div>
<div class="panel editor-panel"><form action="addMovie.php" method="post" enctype="multipart/form-data" class="form-stack">
    <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
    
    <div class="field"><label for="movie-name">Movie title</label><input type="text" id="movie-name" name="movie_name" maxlength="255" required></div>
    <div class="field"><label for="movie-desc">Description</label><textarea id="movie-desc" name="movie_desc" maxlength="255" rows="4" required></textarea></div>
    <div class="field-grid">
      <div class="field"><label for="movie-quality">Format</label><input type="text" id="movie-quality" name="movie_quality" maxlength="255" required placeholder="e.g. 2D"></div>
      <div class="field"><label for="movie-rating">Rating out of 10</label><input type="number" id="movie-rating" name="movie_rating" min="0" max="10" required></div>
    </div>
    <div class="field"><label for="movie-image">Poster</label><input type="file" id="movie-image" name="movie_image" accept="image/jpeg,image/png" aria-describedby="poster-help" required></div>
    <p class="field-note" id="poster-help">JPG or PNG, up to 5 MB.</p>
    <button class="button button-primary" type="submit" name="submit">Add movie <span aria-hidden="true">↗</span></button>
  </form></div>
<?php require __DIR__ . '/views/workspace-end.php'; ?>
