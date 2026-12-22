<?php
require_once __DIR__ . '/vehicle-presentation.php';
$id = record_id();
$inquiry = find_conversation($id, $viewer);
$page = $conversationPath . '?id=' . $id;
$error = null;
$text = '';

if (is_post()) {
    $values = post_values(['action', 'message', 'after']);
    $action = $values['action'];
    if (!in_array($action, ['send', 'close', 'reopen', 'poll', 'mark_read'], true)) {
        abort_request(422, 'Invalid conversation action.');
    }

    if ($action === 'send' && !valid_text($values['message'], 2000)) {
        $text = $values['message'];
        $error = 'Enter a message up to 2,000 characters.';
        http_response_code(422);
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $inquiry = find_conversation($id, $viewer, true);
            $status = $inquiry['status'];
            if ($action === 'send') {
                if ($status === 'Closed') {
                    throw new DomainException('Reopen the conversation before sending a message.');
                }
                insert_message($id, $viewer, $values['message']);
                $status = $viewer['role'] === 'admin' ? 'Replied' : 'New';
                sql('UPDATE inquiries SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $id]);
            } elseif ($action === 'close') {
                sql("UPDATE inquiries SET status = 'Closed' WHERE id = ?", [$id]);
            } elseif ($action === 'reopen' && $status === 'Closed') {
                $pending = sql(
                    "SELECT id FROM messages WHERE inquiry_id = ? AND sender_role = 'user' AND is_read = 0 LIMIT 1", [$id]
                )->fetch();
                $reply = sql("SELECT id FROM messages WHERE inquiry_id = ? AND sender_role = 'admin' LIMIT 1", [$id])->fetch();
                $status = $pending ? 'New' : ($reply ? 'Replied' : 'Read');
                sql('UPDATE inquiries SET status = ? WHERE id = ?', [$status, $id]);
            } elseif ($action === 'poll' || $action === 'mark_read') {
                $after = positive_id($values['after']) ?: 0;
                $new = $action === 'poll' ? conversation_messages($id, $after) : [];
                $through = $new ? (int) end($new)['id'] : $after;
                mark_conversation_read($id, $viewer, $through);
                $status = find_conversation($id, $viewer)['status'];
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (!$exception instanceof DomainException) {
                throw $exception;
            }
            $error = $exception->getMessage();
            $text = $values['message'];
            http_response_code($error === 'Conversation not found.' ? 404 : 409);
        }

        if ($action === 'poll') {
            if ($error !== null) {
                json_response(['message' => $error], 404);
            }
            $messages = array_map(fn ($message) => [
                'id' => (int) $message['id'],
                'sender' => sender_label($message),
                'time' => $message['created_at'],
                'text' => $message['message'],
                'outgoing' => $message['sender_role'] === $viewer['role'],
            ], $new);
            json_response(['messages' => $messages, 'status' => $status, 'unread' => unread_threads($viewer)]);
        }

        if ($error === null) {
            redirect($page);
        }
    }
} else {
    read_only();
}

$messages = conversation_messages($id);
$lastId = $messages ? (int) end($messages)['id'] : 0;
$vehicle = $inquiry['vehicle_id'] === null ? null : sql(
    'SELECT id, brand, model, trim_level, production_year, price, status, is_demo FROM vehicle_catalog WHERE id = ?',
    [$inquiry['vehicle_id']]
)->fetch();
$title = $inquiry['subject'];
$conversationScript = true;
$mainClass = 'conversation-main';
require __DIR__ . '/header.php';
?>
<p class="back-link"><a href="<?= e(app_url($inboxPath)) ?>">← Back to inbox</a></p>
<div class="conversation-context">
<?php if ($vehicle): ?>
    <div>
        <a href="<?= e(app_url('public/vehicle.php?id=' . $vehicle['id'])) ?>"><?= e(conversation_vehicle_label($vehicle)) ?></a>
        <p><?= e($vehicle['production_year']) ?> · <?= e(format_price($vehicle['price'])) ?> · <?= e($vehicle['status']) ?>
           <?php if ($vehicle['is_demo']): ?> · Demonstration vehicle<?php endif; ?></p>
    </div>
<?php else: ?>
    <p>The vehicle is no longer listed.</p>
<?php endif; ?>
<p>Conversation status <strong id="conversation-status"><?= e($inquiry['status']) ?></strong></p>
</div>
<?php if ($error !== null): ?><?php form_errors([$error]); ?><?php endif; ?>
<section aria-label="Message history" class="message-history">
    <?php if (!$messages): ?><p id="no-messages">There are no messages in this conversation yet.</p><?php endif; ?>
    <ol id="conversation-messages" data-last-id="<?= e($lastId) ?>" aria-live="polite">
    <?php foreach ($messages as $message): ?>
        <li class="<?= $message['sender_role'] === $viewer['role'] ? 'outgoing' : 'incoming' ?>">
            <span class="message-sender"><?= e(sender_label($message)) ?></span>
            <time datetime="<?= e(str_replace(' ', 'T', $message['created_at'])) ?>"><?= e($message['created_at']) ?></time>
            <p><?= e($message['message']) ?></p>
        </li>
    <?php endforeach; ?>
    </ol>
</section>
<p id="conversation-update" role="status" hidden></p>
<form method="post" id="conversation-reply" class="fields" <?= $inquiry['status'] === 'Closed' ? 'hidden' : '' ?>>
    <?php csrf_field(); ?>
    <input type="hidden" name="action" value="send">
    <label>Reply <textarea name="message" rows="4" maxlength="2000" required><?= e($text) ?></textarea></label>
    <div><button type="submit">Send reply</button></div>
</form>
<p id="conversation-closed" <?= $inquiry['status'] !== 'Closed' ? 'hidden' : '' ?>>Reopen the conversation to send another message.</p>
<div class="actions conversation-actions">
    <form method="post" id="conversation-toggle">
        <?php csrf_field(); ?>
        <button type="submit" name="action" value="<?= $inquiry['status'] === 'Closed' ? 'reopen' : 'close' ?>">
            <?= $inquiry['status'] === 'Closed' ? 'Reopen conversation' : 'Close conversation' ?>
        </button>
    </form>
    <form method="post" id="conversation-mark-read">
        <?php csrf_field(); ?>
        <input type="hidden" name="after" value="<?= e($lastId) ?>">
        <button type="submit" name="action" value="mark_read">Mark messages as read</button>
    </form>
</div>
<?php require __DIR__ . '/footer.php'; ?>
