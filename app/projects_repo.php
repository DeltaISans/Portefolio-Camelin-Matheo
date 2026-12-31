<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/upload.php';

function get_active_projects(): array
{
    $stmt = get_pdo()->prepare(
        'SELECT id, slug, title, description, problem, solution, stack,
                screenshot_path, demo_url, demo_notice, github_url, doc_url,
                is_featured, sort_order
         FROM projects
         WHERE is_active = TRUE
         ORDER BY is_featured DESC, sort_order ASC, id ASC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_all_projects(): array
{
    $stmt = get_pdo()->prepare(
        'SELECT id, slug, title, description, problem, solution, stack,
                screenshot_path, demo_url, demo_notice, github_url, doc_url,
                is_featured, is_active, sort_order, created_at, updated_at
         FROM projects
         ORDER BY is_featured DESC, sort_order ASC, id ASC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_project_by_id(int $id): ?array
{
    $stmt = get_pdo()->prepare(
        'SELECT id, slug, title, description, problem, solution, stack,
                screenshot_path, demo_url, demo_notice, github_url, doc_url,
                is_featured, is_active, sort_order, created_at, updated_at
         FROM projects
         WHERE id = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row !== false ? $row : null;
}

function unique_slug(string $title, ?int $excludeId = null): string
{
    $base = make_slug($title);
    $slug = $base;
    $suffix = 1;
    $pdo = get_pdo();

    while (true) {
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM projects WHERE slug = :slug AND id <> :id');
            $stmt->execute([':slug' => $slug, ':id' => $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM projects WHERE slug = :slug');
            $stmt->execute([':slug' => $slug]);
        }

        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }

        $suffix++;
        $slug = $base . '-' . $suffix;
    }
}

function create_project(array $data): int
{
    $slug = unique_slug($data['title']);
    $stmt = get_pdo()->prepare(
        'INSERT INTO projects (
            slug, title, description, problem, solution, stack,
            screenshot_path, demo_url, demo_notice, github_url, doc_url,
            is_featured, is_active, sort_order
        ) VALUES (
            :slug, :title, :description, :problem, :solution, :stack,
            :screenshot_path, :demo_url, :demo_notice, :github_url, :doc_url,
            :is_featured, :is_active, :sort_order
        )
        RETURNING id'
    );

    $stmt->execute([
        ':slug' => $slug,
        ':title' => $data['title'],
        ':description' => $data['description'],
        ':problem' => $data['problem'],
        ':solution' => $data['solution'],
        ':stack' => $data['stack'],
        ':screenshot_path' => $data['screenshot_path'],
        ':demo_url' => $data['demo_url'],
        ':demo_notice' => $data['demo_notice'],
        ':github_url' => $data['github_url'],
        ':doc_url' => $data['doc_url'],
        ':is_featured' => $data['is_featured'] ? 'true' : 'false',
        ':is_active' => $data['is_active'] ? 'true' : 'false',
        ':sort_order' => $data['sort_order'],
    ]);

    return (int) $stmt->fetchColumn();
}

function update_project(int $id, array $data): void
{
    $slug = unique_slug($data['title'], $id);
    $stmt = get_pdo()->prepare(
        'UPDATE projects
         SET slug = :slug,
             title = :title,
             description = :description,
             problem = :problem,
             solution = :solution,
             stack = :stack,
             screenshot_path = :screenshot_path,
             demo_url = :demo_url,
             demo_notice = :demo_notice,
             github_url = :github_url,
             doc_url = :doc_url,
             is_featured = :is_featured,
             is_active = :is_active,
             sort_order = :sort_order,
             updated_at = NOW()
         WHERE id = :id'
    );

    $stmt->execute([
        ':id' => $id,
        ':slug' => $slug,
        ':title' => $data['title'],
        ':description' => $data['description'],
        ':problem' => $data['problem'],
        ':solution' => $data['solution'],
        ':stack' => $data['stack'],
        ':screenshot_path' => $data['screenshot_path'],
        ':demo_url' => $data['demo_url'],
        ':demo_notice' => $data['demo_notice'],
        ':github_url' => $data['github_url'],
        ':doc_url' => $data['doc_url'],
        ':is_featured' => $data['is_featured'] ? 'true' : 'false',
        ':is_active' => $data['is_active'] ? 'true' : 'false',
        ':sort_order' => $data['sort_order'],
    ]);
}

function toggle_project_active(int $id): ?bool
{
    $stmt = get_pdo()->prepare(
        'UPDATE projects
         SET is_active = NOT is_active, updated_at = NOW()
         WHERE id = :id
         RETURNING is_active'
    );
    $stmt->execute([':id' => $id]);
    $result = $stmt->fetchColumn();
    if ($result === false) {
        return null;
    }
    return (bool) $result;
}

function toggle_project_featured(int $id): ?bool
{
    $stmt = get_pdo()->prepare(
        'UPDATE projects
         SET is_featured = NOT is_featured, updated_at = NOW()
         WHERE id = :id
         RETURNING is_featured'
    );
    $stmt->execute([':id' => $id]);
    $result = $stmt->fetchColumn();
    if ($result === false) {
        return null;
    }
    return (bool) $result;
}

function delete_project(int $id): bool
{
    $project = get_project_by_id($id);
    if ($project === null) {
        return false;
    }

    $stmt = get_pdo()->prepare('DELETE FROM projects WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if (!empty($project['screenshot_path'])) {
        delete_screenshot_file((string) $project['screenshot_path']);
    }

    return $stmt->rowCount() > 0;
}
