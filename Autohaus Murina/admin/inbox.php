<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/messaging.php';

$viewer = require_admin();
$adminPage = true;
$inboxPath = 'admin/inbox.php';
$conversationPath = 'admin/conversation.php';
$title = 'Dealership inbox';
require __DIR__ . '/../includes/inbox-page.php';
