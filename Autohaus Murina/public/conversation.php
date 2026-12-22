<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/messaging.php';

$viewer = require_user();
if ($viewer['role'] !== 'user') {
    abort_request(403, 'This inbox belongs to customer accounts.');
}
$inboxPath = 'public/inbox.php';
$conversationPath = 'public/conversation.php';
require __DIR__ . '/../includes/conversation-page.php';
