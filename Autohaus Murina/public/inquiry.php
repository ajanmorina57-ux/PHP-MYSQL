<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/messaging.php';

$customer = require_user();
if ($customer['role'] !== 'user') {
    abort_request(403, 'Only customer accounts can start a vehicle inquiry.');
}

$id = record_id();
$vehicle = sql('SELECT id, brand, model, trim_level, is_demo FROM vehicle_catalog WHERE id = ?', [$id])->fetch();
if (!$vehicle) {
    abort_request(404, 'Vehicle not found.');
}
$vehicleName = conversation_vehicle_label($vehicle);
$values = ['subject' => 'Inquiry about ' . mb_substr($vehicleName, 0, 136), 'message' => ''];
$errors = [];
if (is_post()) {
    $values = post_values(array_keys($values));
    if (!valid_text($values['subject'], 150)) {
        $errors[] = 'Enter a subject up to 150 characters.';
    }
    if (!valid_text($values['message'], 2000)) {
        $errors[] = 'Enter a message up to 2,000 characters.';
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            sql(
                "INSERT INTO inquiries (user_id, vehicle_id, subject, status) VALUES (?, ?, ?, 'New')",
                [$customer['id'], $id, $values['subject']]
            );
            $conversation = (int) $pdo->lastInsertId();
            insert_message($conversation, $customer, $values['message']);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($error instanceof PDOException && database_error_is($error, 1452)) {
                abort_request(409, 'This vehicle or customer account is no longer available.');
            }
            throw $error;
        }
        flash('Your inquiry was sent.');
        redirect('public/conversation.php?id=' . $conversation);
    }
    http_response_code(422);
} else {
    read_only();
}

$title = 'Ask about ' . $vehicleName;
$mainClass = 'auth-main';
require __DIR__ . '/../includes/header.php';
form_errors($errors);
?>
<?php if ($vehicle['is_demo']): ?><p>Demonstration vehicle</p><?php endif; ?>
<form method="post" class="fields">
    <?php csrf_field(); ?>
    <?php input_field('Subject', 'subject', $values['subject'], ['maxlength' => 150, 'required' => true]); ?>
    <label>Message <textarea name="message" rows="5" maxlength="2000" required><?= e($values['message']) ?></textarea></label>
    <div class="actions">
        <button type="submit">Send inquiry</button>
        <a href="<?= e(app_url('public/vehicle.php?id=' . $id)) ?>">Cancel</a>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
