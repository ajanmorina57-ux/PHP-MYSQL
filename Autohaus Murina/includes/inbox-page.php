<?php
read_only();
$conversations = inbox_conversations($viewer);
$mainClass = 'inbox-main';
$pageDescription = empty($adminPage) ? 'Your conversations with Autohaus Murina.' : 'Review vehicle inquiries and reply to customers.';
require __DIR__ . '/header.php';
?>
<?php if (!$conversations): ?>
    <div class="empty-state">
        <h2>No conversations yet</h2>
        <?php if (empty($adminPage)): ?>
            <a class="button button-primary" href="<?= e(app_url('public/index.php#inventory')) ?>">Browse vehicles to start an inquiry</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Conversations">
        <table class="inbox-table">
            <thead><tr>
                <th scope="col">Subject</th>
                <?php if (!empty($adminPage)): ?><th scope="col">Customer</th><?php endif; ?>
                <th scope="col">Vehicle</th><th scope="col">Status</th>
                <th scope="col">Unread messages</th><th scope="col">Last activity</th>
            </tr></thead>
            <tbody>
            <?php foreach ($conversations as $inquiry): ?>
                <tr class="<?= $inquiry['unread'] ? 'has-unread' : '' ?>">
                    <th scope="row"><a href="<?= e(app_url($conversationPath . '?id=' . $inquiry['id'])) ?>"><?= e($inquiry['subject']) ?></a></th>
                    <?php if (!empty($adminPage)): ?><td><?= e($inquiry['first_name'] . ' ' . $inquiry['last_name']) ?></td><?php endif; ?>
                    <td><?= e(conversation_vehicle_label($inquiry)) ?></td>
                    <td><span class="status status--<?= e(strtolower($inquiry['status'])) ?>"><?= e($inquiry['status']) ?></span></td>
                    <td><?php if ($inquiry['unread']): ?><span class="unread-count"><?= e($inquiry['unread']) ?></span><?php else: ?>0<?php endif; ?></td>
                    <td><time datetime="<?= e(str_replace(' ', 'T', $inquiry['updated_at'])) ?>"><?= e($inquiry['updated_at']) ?></time></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
