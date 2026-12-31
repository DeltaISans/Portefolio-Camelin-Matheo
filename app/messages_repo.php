<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ensure_messages_table(): void
{
    get_pdo()->exec(
        'CREATE TABLE IF NOT EXISTS contact_messages (
            id SERIAL PRIMARY KEY,
            sender_name VARCHAR(120) NOT NULL,
            company VARCHAR(160) DEFAULT NULL,
            sender_email VARCHAR(180) NOT NULL,
            subject VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            ip_address VARCHAR(45) NOT NULL DEFAULT \'\',
            is_read BOOLEAN NOT NULL DEFAULT FALSE,
            created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
        )'
    );
}

function create_contact_message(array $data): int
{
    ensure_messages_table();
    $stmt = get_pdo()->prepare(
        'INSERT INTO contact_messages (
            sender_name, company, sender_email, subject, message, ip_address
        ) VALUES (
            :sender_name, :company, :sender_email, :subject, :message, :ip_address
        )
        RETURNING id'
    );

    $stmt->execute([
        ':sender_name' => $data['sender_name'],
        ':company' => $data['company'],
        ':sender_email' => $data['sender_email'],
        ':subject' => $data['subject'],
        ':message' => $data['message'],
        ':ip_address' => $data['ip_address'],
    ]);

    return (int) $stmt->fetchColumn();
}

function count_recent_messages_by_ip(string $ip, int $windowMinutes = 15): int
{
    ensure_messages_table();
    $stmt = get_pdo()->prepare(
        'SELECT COUNT(*)
         FROM contact_messages
         WHERE ip_address = :ip
           AND created_at >= NOW() - make_interval(mins => :mins)'
    );
    $stmt->execute([
        ':ip' => $ip,
        ':mins' => $windowMinutes,
    ]);
    return (int) $stmt->fetchColumn();
}

function get_all_messages(): array
{
    ensure_messages_table();
    $stmt = get_pdo()->prepare(
        'SELECT id, sender_name, company, sender_email, subject, message, is_read, created_at
         FROM contact_messages
         ORDER BY is_read ASC, created_at DESC, id DESC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_unread_messages_count(): int
{
    ensure_messages_table();
    $stmt = get_pdo()->prepare('SELECT COUNT(*) FROM contact_messages WHERE is_read = FALSE');
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

function set_message_read(int $id, bool $isRead): bool
{
    ensure_messages_table();
    $stmt = get_pdo()->prepare(
        'UPDATE contact_messages
         SET is_read = :is_read
         WHERE id = :id'
    );
    $stmt->execute([
        ':is_read' => $isRead ? 'true' : 'false',
        ':id' => $id,
    ]);
    return $stmt->rowCount() > 0;
}

function delete_contact_message(int $id): bool
{
    ensure_messages_table();
    $stmt = get_pdo()->prepare('DELETE FROM contact_messages WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount() > 0;
}
