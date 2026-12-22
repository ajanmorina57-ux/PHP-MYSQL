<?php
function unread_threads(array $viewer): int
{
    $owner = $viewer['role'] === 'user' ? ' AND i.user_id = ?' : '';
    $params = [$viewer['role'] === 'admin' ? 'user' : 'admin'];
    if ($owner !== '') {
        $params[] = $viewer['id'];
    }
    return (int) sql(
        'SELECT COUNT(DISTINCT i.id) FROM inquiries i JOIN messages m ON m.inquiry_id = i.id
         WHERE m.is_read = 0 AND m.sender_role = ?' . $owner,
        $params
    )->fetchColumn();
}

function find_conversation(int $id, array $viewer, bool $lock = false): array
{
    $owner = $viewer['role'] === 'user' ? ' AND user_id = ?' : '';
    $params = $owner === '' ? [$id] : [$id, $viewer['id']];
    $record = sql(
        'SELECT id, user_id, vehicle_id, subject, status, created_at FROM inquiries WHERE id = ?'
        . $owner . ($lock ? ' FOR UPDATE' : ''),
        $params
    )->fetch();
    if (!$record) {
        if ($lock) {
            throw new DomainException('Conversation not found.');
        }
        abort_request(404, 'Conversation not found.');
    }
    return $record;
}

function conversation_messages(int $id, int $after = 0): array
{
    return sql(
        'SELECT m.id, m.sender_role, m.message, m.created_at, u.first_name, u.last_name
         FROM messages m LEFT JOIN users u ON u.id = m.sender_id
         WHERE m.inquiry_id = ? AND m.id > ? ORDER BY m.id',
        [$id, $after]
    )->fetchAll();
}

function sender_label(array $message): string
{
    $role = $message['sender_role'] === 'admin' ? 'Dealership' : 'Customer';
    $name = trim(($message['first_name'] ?? '') . ' ' . ($message['last_name'] ?? ''));
    return $name === '' ? $role : $name . ' · ' . $role;
}

function insert_message(int $conversationId, array $viewer, string $text): void
{
    sql(
        'INSERT INTO messages (inquiry_id, sender_id, sender_role, message) VALUES (?, ?, ?, ?)',
        [$conversationId, $viewer['id'], $viewer['role'], $text]
    );
}

function mark_conversation_read(int $id, array $viewer, int $through): void
{
    $incoming = $viewer['role'] === 'admin' ? 'user' : 'admin';
    sql(
        'UPDATE messages SET is_read = 1, read_at = NOW()
         WHERE inquiry_id = ? AND sender_role = ? AND is_read = 0 AND id <= ?',
        [$id, $incoming, $through]
    );
    if ($viewer['role'] === 'admin') {
        sql(
            "UPDATE inquiries SET status = 'Read'
             WHERE id = ? AND status = 'New' AND NOT EXISTS (
                 SELECT 1 FROM messages WHERE inquiry_id = ? AND sender_role = 'user' AND is_read = 0
             )",
            [$id, $id]
        );
    }
}

function inbox_conversations(array $viewer): array
{
    $owner = $viewer['role'] === 'user' ? ' WHERE i.user_id = ?' : '';
    $params = [$viewer['role'] === 'admin' ? 'user' : 'admin'];
    if ($owner !== '') {
        $params[] = $viewer['id'];
    }

    return sql(
        'SELECT i.id, i.subject, i.status, i.updated_at, u.first_name, u.last_name,
                v.brand, v.model, v.trim_level,
                (SELECT COUNT(*) FROM messages m WHERE m.inquiry_id = i.id AND m.sender_role = ? AND m.is_read = 0) AS unread
         FROM inquiries i JOIN users u ON u.id = i.user_id LEFT JOIN vehicle_catalog v ON v.id = i.vehicle_id'
        . $owner . ' ORDER BY i.updated_at DESC, i.id DESC',
        $params
    )->fetchAll();
}

function conversation_vehicle_label(array $vehicle): string
{
    if ($vehicle['brand'] === null) {
        return 'Vehicle no longer listed';
    }
    return trim($vehicle['brand'] . ' ' . $vehicle['model'] . ' ' . ($vehicle['trim_level'] ?? ''));
}
