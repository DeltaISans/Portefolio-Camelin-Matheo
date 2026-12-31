<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/projects_repo.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    // Filtrage strict côté serveur : aucun projet désactivé ne sort via l'API publique.
    $projects = get_active_projects();
    echo json_encode(['projects' => $projects], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Service temporairement indisponible.'], JSON_UNESCAPED_UNICODE);
}
