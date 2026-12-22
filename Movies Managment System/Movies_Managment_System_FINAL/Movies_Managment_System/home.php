<?php 
 /*
  We will include config.php for connection with database.
  We will fetch all datas from movies in database and show them.
  */
	 session_start();
	 include_once('auth.php');
   include_once('config.php');
   refreshSignedInUser($conn);

   $sql = "SELECT * FROM movies";
   $selectMovies = $conn->prepare($sql);
   $selectMovies->execute();
   $movies_data = $selectMovies->fetchAll();



 ?>
<?php
$pageTitle = 'Now showing';
require __DIR__ . '/views/head.php';
require __DIR__ . '/views/header.php';
?>
<main class="frame" id="main-content">
  <section class="hero" aria-labelledby="welcome-title">
    <div class="hero-copy">
      <p class="eyebrow"><span class="signal" aria-hidden="true"></span> The cinema programme</p>
      <h1 id="welcome-title">Cinema<br>after <em>dark.</em></h1>
      <p>Find your next film, pick a showtime and reserve your seat.</p>
      <a class="button button-primary" href="#movies">Explore the programme <span aria-hidden="true">↓</span></a>
    </div>
    <div class="hero-art">
      <img src="assets/screenroom.webp" alt="" fetchpriority="high" width="1440" height="960">
    </div>
  </section>

  <section class="catalogue" id="movies" aria-labelledby="catalogue-title">
    <div class="section-heading">
      <h2 id="catalogue-title">Now showing</h2>
      <span class="eyebrow section-count"><?php echo count($movies_data); ?> <?php echo count($movies_data) === 1 ? 'film' : 'films'; ?></span>
    </div>
    <?php if (empty($movies_data)) { ?>
      <div class="empty-state"><h3>No films are listed yet</h3><p>Check back soon for the next screening.</p></div>
    <?php } else { ?>
      <div class="movie-grid">
        <?php foreach ($movies_data as $movie_data) { ?>
          <article class="movie-card">
            <a class="poster-link" href="details.php?id=<?php echo h($movie_data['id']); ?>" aria-label="View <?php echo h($movie_data['movie_name']); ?>">
              <img src="movie_images/<?php echo h($movie_data['movie_image']); ?>" alt="" loading="lazy">
              <span class="format-tag"><?php echo h($movie_data['movie_quality']); ?></span>
            </a>
            <div class="movie-card-body">
              <div class="movie-title-line">
                <h3><?php echo h($movie_data['movie_name']); ?></h3>
                <span class="rating" aria-label="Rating <?php echo h($movie_data['movie_rating']); ?> out of 10"><?php echo h($movie_data['movie_rating']); ?><small>/10</small></span>
              </div>
              <p><?php echo h($movie_data['movie_desc']); ?></p>
              <div class="movie-actions">
                <a class="text-action" href="details.php?id=<?php echo h($movie_data['id']); ?>">View film <span aria-hidden="true">↗</span></a>
                <?php if (($_SESSION['is_admin'] ?? '') === 'true') { ?>
                  <a class="text-action" href="edit.php?id=<?php echo h($movie_data['id']); ?>">Edit</a>
                <?php } ?>
              </div>
            </div>
          </article>
        <?php } ?>
      </div>
    <?php } ?>
  </section>
</main>
<?php require __DIR__ . '/views/footer.php'; ?>
