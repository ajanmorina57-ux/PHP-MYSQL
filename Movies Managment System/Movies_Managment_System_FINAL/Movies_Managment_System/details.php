<?php 
  /*Creating a session  based on a session identifier, passed via a GET or POST request.
  We will include config.php for connection with database.
  We will get the data of films from database based on each films ids.
  Creating a form which will post some of those datas into book.php file
  */
	session_start();
  
   include_once('auth.php');
   include_once('config.php');
   refreshSignedInUser($conn);
   $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
   if (!$id) {
     http_response_code(400);
     showMessage('A valid movie ID is required.', 'home.php#movies', 'Back to screenings');
   }
   if (empty($_SESSION['id'])) {
     $_SESSION['return_movie_id'] = $id;
   }
   $sql = "SELECT * FROM movies WHERE id=:id";
   $selectMovie = $conn->prepare($sql);
   $selectMovie->bindParam(":id",$id);
   $selectMovie->execute();
   $movie_data = $selectMovie->fetch();
   if (!$movie_data) {
     http_response_code(404);
     showMessage('That movie could not be found.', 'home.php#movies', 'Back to screenings');
   }
?>
<?php
$pageTitle = $movie_data['movie_name'];
require __DIR__ . '/views/head.php';
require __DIR__ . '/views/header.php';
?>
<main class="frame detail-page" id="main-content">
  <a class="back-link" href="home.php#movies"><span aria-hidden="true">←</span> Now showing</a>
  <div class="detail-grid">
    <div class="detail-poster">
      <img src="movie_images/<?php echo h($movie_data['movie_image']); ?>" alt="<?php echo h($movie_data['movie_name']); ?> poster">
    </div>
    <div class="detail-content">
      <div class="film-meta">
        <span class="format-tag"><?php echo h($movie_data['movie_quality']); ?></span>
        <span class="rating"><?php echo h($movie_data['movie_rating']); ?> <small>/ 10</small></span>
      </div>
      <h1><?php echo h($movie_data['movie_name']); ?></h1>
      <p class="lede"><?php echo h($movie_data['movie_desc']); ?></p>
      <section class="booking-panel panel" aria-labelledby="booking-heading">
        <h2 id="booking-heading">Reserve tickets</h2>
        <?php if (empty($_SESSION['id'])) { ?>
          <p>Sign in to choose a screening and request tickets.</p>
          <a class="button button-primary" href="login.php">Sign in to book <span aria-hidden="true">↗</span></a>
        <?php } else { ?>
          <form action="book.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
            <input type="hidden" name="movie_id" value="<?php echo h($movie_data['id']); ?>">
            <div class="field-grid booking-fields">
              <div class="field">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" min="<?php echo date('Y-m-d'); ?>" required>
              </div>
              <div class="field">
                <label for="booking-time">Showtime</label>
                <select id="booking-time" name="time">
                  <option value="12:00">12:00</option>
                  <option value="15:00">15:00</option>
                  <option value="17:00">17:00</option>
                  <option value="19:00">19:00</option>
                </select>
              </div>
              <div class="field">
                <label for="nr-tickets">Tickets</label>
                <input type="number" id="nr-tickets" name="nr_tickets" value="1" min="1" max="2147483647" required>
              </div>
            </div>
            <p class="field-note">Your booking is pending until an administrator approves it.</p>
            <button class="button button-primary" type="submit" name="submit">Request tickets <span aria-hidden="true">↗</span></button>
          </form>
        <?php } ?>
      </section>
    </div>
  </div>
</main>
<?php require __DIR__ . '/views/footer.php'; ?>
