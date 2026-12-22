<?php 
/*Creating a session  based on a session identifier, passed via a GET or POST request.
  We will include config.php for connection with database.
  */

	 session_start();
   
   include_once('auth.php');
   requireLogin();


   $user_id = $_SESSION['id'];
   
/*
If the user is admin we will fetch some datas from database and show them,
 and if user is not admin we will fetch some data based on his id and show those datas. 
 If the user is admin we will create a option to approve or decline a booking.
 If we want to approve a booking we will create a link which will link us with approve.php file,
  and if we want to decline we will create a link which will link us with decline.php file.
*/
   if ($_SESSION['is_admin'] == 'true') {

     $sql = "SELECT movies.movie_name, users.email,bookings.id, bookings.nr_tickets, bookings.date, bookings.is_approved, bookings.time FROM movies
     INNER JOIN bookings ON movies.id = bookings.movie_id
     INNER JOIN users ON users.id = bookings.user_id";
            

    $selectBookings = $conn->prepare($sql);
    $selectBookings->execute();

    $bookings_data = $selectBookings->fetchAll();
   }else {
    
      $sql = "SELECT movies.movie_name, users.email, bookings.nr_tickets, bookings.date,bookings.is_approved, bookings.time
            FROM movies INNER JOIN bookings ON movies.id = bookings.movie_id 
            INNER JOIN users ON users.id = bookings.user_id WHERE bookings.user_id = :user_id";

    $selectBookings = $conn->prepare($sql);
    $selectBookings->bindParam(':user_id',$user_id);
    $selectBookings->execute();

    $bookings_data = $selectBookings->fetchAll();

   }
 ?>
<?php
$pageTitle = 'Bookings';
$activePage = 'bookings';
require __DIR__ . '/views/workspace.php';
?>
<?php $isAdmin = $_SESSION['is_admin'] === 'true'; ?>
<div class="workspace-title"><h1><?php echo $isAdmin ? 'Bookings' : 'My bookings'; ?></h1><span class="table-count"><?php echo count($bookings_data); ?> total</span></div>
<?php if (empty($bookings_data)) { ?>
  <?php if ($isAdmin) { ?>
    <div class="empty-state"><h2>No bookings yet</h2><p>Ticket requests appear here when customers reserve seats.</p></div>
  <?php } else { ?>
    <div class="empty-state"><h2>No bookings yet</h2><p>Find a film and request your first tickets.</p><a class="button button-primary" href="home.php#movies">Browse films <span aria-hidden="true">↗</span></a></div>
  <?php } ?>
<?php } else { ?>
  <div class="table-scroll" tabindex="0" role="region" aria-label="Bookings">
    <table class="data-table" role="table">
      <thead role="rowgroup"><tr role="row">
        <th role="columnheader" scope="col">Movie</th>
        <?php if ($isAdmin) { ?><th role="columnheader" scope="col">Customer</th><?php } ?>
        <th role="columnheader" scope="col">Screening</th><th role="columnheader" scope="col">Tickets</th><th role="columnheader" scope="col">Status</th>
        <?php if ($isAdmin) { ?><th role="columnheader" scope="col">Actions</th><?php } ?>
      </tr></thead>
      <tbody role="rowgroup">
        <?php foreach ($bookings_data as $booking_data) {
          $status = $booking_data['is_approved'];
          $statusLabel = $status === 'true' ? 'Approved' : ($status === 'declined' ? 'Declined' : 'Pending');
        ?>
          <tr role="row">
            <th role="rowheader" scope="row"><?php echo h($booking_data['movie_name']); ?></th>
            <?php if ($isAdmin) { ?><td role="cell" class="wrap-cell" data-label="Customer"><?php echo h($booking_data['email']); ?></td><?php } ?>
            <td role="cell" data-label="Screening"><span><?php echo h($booking_data['date']); ?><br><span class="muted"><?php echo h($booking_data['time']); ?></span></span></td>
            <td role="cell" data-label="Tickets"><?php echo h($booking_data['nr_tickets']); ?></td>
            <td role="cell" data-label="Status"><span class="status-badge status-<?php echo h(strtolower($statusLabel)); ?>"><?php echo h($statusLabel); ?></span></td>
            <?php if ($isAdmin) { ?>
              <td role="cell"><div class="table-actions">
                <form action="approve.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
                <input type="hidden" name="id" value="<?php echo h($booking_data['id']); ?>">
                <button class="button button-small button-approve" type="submit">Approve</button>
              </form>
                <form action="decline.php" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
                <input type="hidden" name="id" value="<?php echo h($booking_data['id']); ?>">
                <button class="button button-small button-danger" type="submit">Decline</button>
              </form>
              </div></td>
            <?php } ?>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
<?php } ?>
<?php require __DIR__ . '/views/workspace-end.php'; ?>
