<?php
function change_user_access(int $actorId, int $targetId, string $action): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Serialize account status changes, then check permissions against the locked rows.
        $activeAdmins = sql(
            "SELECT id FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY id FOR UPDATE"
        )->fetchAll(PDO::FETCH_COLUMN);
        $activeAdmins = array_map('intval', $activeAdmins);
        if (!in_array($actorId, $activeAdmins, true)) {
            throw new DomainException('Your administrator account no longer has access.');
        }
        $target = sql('SELECT id FROM users WHERE id = ? FOR UPDATE', [$targetId])->fetch();
        if (!$target) {
            throw new DomainException('This account no longer exists.');
        }
        if ($action !== 'activate') {
            if (count($activeAdmins) === 1 && $activeAdmins[0] === $targetId) {
                throw new DomainException('The last active administrator must remain active.');
            }
            if ($actorId === $targetId) {
                throw new DomainException('You cannot delete or deactivate your own account.');
            }
        }
        if ($action === 'delete') {
            sql('DELETE FROM users WHERE id = ?', [$targetId]);
        } else {
            sql('UPDATE users SET is_active = ? WHERE id = ?', [$action === 'activate' ? 1 : 0, $targetId]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
