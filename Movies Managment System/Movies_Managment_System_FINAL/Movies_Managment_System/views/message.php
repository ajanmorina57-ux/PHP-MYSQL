<?php
// Render handler feedback inside the same layout as the rest of the site.
function showMessage($message, $returnPage = 'home.php', $returnLabel = 'Back to cinema')
{
    $pageTitle = 'Request could not be completed';
    require __DIR__ . '/head.php';
    require __DIR__ . '/header.php';
    ?>
    <main class="frame message-page" id="main-content">
      <section class="panel message-card" aria-labelledby="message-title">
        <h1 id="message-title">Request could not be completed</h1>
        <p class="alert" role="alert"><?php echo h($message); ?></p>
        <a class="button button-outline" href="<?php echo h($returnPage); ?>"><span aria-hidden="true">←</span> <?php echo h($returnLabel); ?></a>
      </section>
    </main>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}
