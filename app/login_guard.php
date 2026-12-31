<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ensure_login_attempts_table(): void
{
    $pdo = get_pdo();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS login_attempts (
            id SERIAL PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL DEFAULT \'\',
            username VARCHAR(120) NOT NULL DEFAULT \'\',
            succeeded BOOLEAN NOT NULL DEFAULT FALSE,
            created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
        )'
    );
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_login_attempts_ip_created ON login_attempts (ip_address, created_at DESC)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_login_attempts_user_created ON login_attempts (username, created_at DESC)');
}

function record_login_attempt(string $ip, string $username, bool $succeeded): void
{
    ensure_login_attempts_table();
    $pdo = get_pdo();

    // Journalisation sans jamais stocker le mot de passe essayé
    $stmt = $pdo->prepare(
        'INSERT INTO login_attempts (ip_address, username, succeeded)
         VALUES (:ip_address, :username, :succeeded)'
    );
    $stmt->execute([
        ':ip_address' => substr($ip, 0, 45),
        ':username' => substr(mb_strtolower(trim($username)), 0, 120),
        ':succeeded' => $succeeded ? 'true' : 'false',
    ]);

    // Nettoyage léger des entrées de plus de 24 heures
    $pdo->exec("DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL '24 hours'");
}

function compute_lock_seconds(int $failedCount): int
{
    if ($failedCount < 5) {
        return 0;
    }
    if ($failedCount === 5) {
        return 5 * 60; // 5 minutes
    }
    if ($failedCount <= 7) {
        return 15 * 60; // 15 minutes
    }
    return 60 * 60; // 60 minutes (expiration automatique)
}

function get_login_lock_status(string $ip, string $username): array
{
    ensure_login_attempts_table();
    $pdo = get_pdo();

    $normIp = substr($ip, 0, 45);
    $normUser = substr(mb_strtolower(trim($username)), 0, 120);

    $stmt = $pdo->prepare(
        'SELECT
            COUNT(*) AS failed_count,
            EXTRACT(EPOCH FROM (NOW() - MAX(created_at))) AS seconds_since_last
         FROM login_attempts
         WHERE succeeded = FALSE
           AND created_at >= NOW() - INTERVAL \'60 minutes\'
           AND (
             (ip_address = :ip AND ip_address <> \'\')
             OR (username = :username AND username <> \'\')
           )
           AND created_at > COALESCE(
             (
               SELECT MAX(created_at)
               FROM login_attempts
               WHERE succeeded = TRUE
                 AND ip_address = :ip_s
                 AND username = :user_s
             ),
             to_timestamp(0)
           )'
    );

    $stmt->execute([
        ':ip' => $normIp,
        ':username' => $normUser,
        ':ip_s' => $normIp,
        ':user_s' => $normUser,
    ]);

    $row = $stmt->fetch();
    $failedCount = (int) ($row['failed_count'] ?? 0);
    $secondsSinceLast = (int) floor((float) ($row['seconds_since_last'] ?? 0));
    $lockSeconds = compute_lock_seconds($failedCount);

    if ($lockSeconds > 0 && $secondsSinceLast < $lockSeconds) {
        return [
            'locked' => true,
            'retry_after' => $lockSeconds - $secondsSinceLast,
            'failed_count' => $failedCount,
        ];
    }

    return [
        'locked' => false,
        'retry_after' => 0,
        'failed_count' => $failedCount,
    ];
}
