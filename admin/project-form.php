<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/projects_repo.php';
require_once __DIR__ . '/../app/upload.php';

require_admin();

header('Cache-Control: no-store');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = ($id !== false && $id !== null && $id > 0);
$project = [
    'title' => '',
    'description' => '',
    'problem' => '',
    'solution' => '',
    'stack' => '',
    'screenshot_path' => null,
    'demo_url' => '',
    'demo_notice' => '',
    'github_url' => '',
    'doc_url' => '',
    'is_featured' => false,
    'is_active' => true,
    'sort_order' => 10,
];

if ($isEdit) {
    $existing = get_project_by_id($id);
    if ($existing === null) {
        set_flash('danger', 'Projet introuvable.');
        redirect('/admin/index.php');
    }
    $project = $existing;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        $errors[] = 'Jeton de sécurité invalide. Merci de réessayer.';
    }

    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $problem = trim((string) ($_POST['problem'] ?? ''));
    $solution = trim((string) ($_POST['solution'] ?? ''));
    $stack = trim((string) ($_POST['stack'] ?? ''));
    $demoNotice = trim((string) ($_POST['demo_notice'] ?? ''));
    $sortOrder = filter_input(INPUT_POST, 'sort_order', FILTER_VALIDATE_INT);
    $isFeatured = isset($_POST['is_featured']);
    $isActive = isset($_POST['is_active']);
    $removeScreenshot = isset($_POST['remove_screenshot']);

    $rawDemo = trim((string) ($_POST['demo_url'] ?? ''));
    $rawGithub = trim((string) ($_POST['github_url'] ?? ''));
    $rawDoc = trim((string) ($_POST['doc_url'] ?? ''));

    $demoUrl = $rawDemo !== '' ? sanitize_url($rawDemo, false) : null;
    $githubUrl = $rawGithub !== '' ? sanitize_url($rawGithub, false) : null;
    $docUrl = $rawDoc !== '' ? sanitize_url($rawDoc, true) : null;

    if ($title === '') {
        $errors[] = 'Le titre du projet est obligatoire.';
    }
    if ($rawDemo !== '' && $demoUrl === null) {
        $errors[] = 'Le lien de démonstration doit commencer par http:// ou https://.';
    }
    if ($rawGithub !== '' && $githubUrl === null) {
        $errors[] = 'Le lien GitHub doit commencer par http:// ou https://.';
    }
    if ($rawDoc !== '' && $docUrl === null) {
        $errors[] = 'Le lien de documentation est invalide.';
    }

    $screenshotPath = $project['screenshot_path'] ?? null;
    $newUploadedPath = null;

    if (empty($errors) && isset($_FILES['screenshot'])) {
        $uploadResult = handle_screenshot_upload($_FILES['screenshot']);
        if (!$uploadResult['ok']) {
            $errors[] = $uploadResult['error'];
        } elseif ($uploadResult['path'] !== null) {
            $newUploadedPath = $uploadResult['path'];
        }
    }

    $payload = [
        'title' => $title,
        'description' => $description,
        'problem' => $problem,
        'solution' => $solution,
        'stack' => $stack,
        'screenshot_path' => $screenshotPath,
        'demo_url' => $demoUrl,
        'demo_notice' => $demoNotice !== '' ? $demoNotice : null,
        'github_url' => $githubUrl,
        'doc_url' => $docUrl,
        'is_featured' => $isFeatured,
        'is_active' => $isActive,
        'sort_order' => ($sortOrder !== false && $sortOrder !== null) ? $sortOrder : 10,
    ];

    if (empty($errors)) {
        if ($newUploadedPath !== null) {
            if (!empty($screenshotPath)) {
                delete_screenshot_file((string) $screenshotPath);
            }
            $payload['screenshot_path'] = $newUploadedPath;
        } elseif ($removeScreenshot && !empty($screenshotPath)) {
            delete_screenshot_file((string) $screenshotPath);
            $payload['screenshot_path'] = null;
        }

        try {
            if ($isEdit) {
                update_project($id, $payload);
                set_flash('success', 'Projet mis à jour avec succès.');
            } else {
                create_project($payload);
                set_flash('success', 'Nouveau projet créé avec succès.');
            }
            redirect('/admin/index.php');
        } catch (Throwable $e) {
            if ($newUploadedPath !== null) {
                delete_screenshot_file($newUploadedPath);
            }
            $errors[] = 'Erreur lors de l’enregistrement en base de données.';
        }
    } else {
        $project = array_merge($project, $payload);
    }
}

$csrf = csrf_token();
$currentThumb = sanitize_url($project['screenshot_path'] ?? null, true);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?php echo $isEdit ? 'Modifier un projet' : 'Ajouter un projet'; ?> - Administration</title>
  <link href="../assets/img/favicon.png" rel="icon">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/css/portfolio.css" rel="stylesheet">
</head>
<body>
  <div class="admin-shell">
    <header class="admin-topbar">
      <div>
        <h1><?php echo $isEdit ? 'Modifier le projet' : 'Ajouter un projet'; ?></h1>
      </div>
      <a href="/admin/index.php" class="btn-ghost-pf btn-sm-pf">
        <i class="bi bi-arrow-left"></i> Retour à la liste
      </a>
    </header>

    <?php if (!empty($errors)): ?>
      <div class="alert-pf alert-danger" role="alert">
        <ul style="margin: 0; padding-left: 1.2rem;">
          <?php foreach ($errors as $err): ?>
            <li><?php echo e($err); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="/admin/project-form.php<?php echo $isEdit ? '?id=' . (int) $id : ''; ?>" enctype="multipart/form-data" class="pf-card">
      <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">

      <div class="grid-2">
        <div class="form-group">
          <label for="title">Titre du projet *</label>
          <input class="form-control-pf" type="text" id="title" name="title" value="<?php echo e($project['title']); ?>" required maxlength="180">
        </div>

        <div class="form-group">
          <label for="stack">Stack technique (séparée par des virgules)</label>
          <input class="form-control-pf" type="text" id="stack" name="stack" value="<?php echo e($project['stack']); ?>" placeholder="Ex : CakePHP, PostgreSQL, Docker" maxlength="255">
        </div>
      </div>

      <div class="form-group">
        <label for="description">Description courte</label>
        <textarea class="form-control-pf" id="description" name="description" style="min-height: 84px;"><?php echo e($project['description']); ?></textarea>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label for="problem">Problème</label>
          <textarea class="form-control-pf" id="problem" name="problem"><?php echo e($project['problem']); ?></textarea>
        </div>

        <div class="form-group">
          <label for="solution">Ce que j'ai construit</label>
          <textarea class="form-control-pf" id="solution" name="solution"><?php echo e($project['solution']); ?></textarea>
        </div>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label for="demo_url">Lien démo (https://...)</label>
          <input class="form-control-pf" type="url" id="demo_url" name="demo_url" value="<?php echo e($project['demo_url'] ?? ''); ?>" placeholder="https://...">
        </div>

        <div class="form-group">
          <label for="github_url">Lien GitHub (https://...)</label>
          <input class="form-control-pf" type="url" id="github_url" name="github_url" value="<?php echo e($project['github_url'] ?? ''); ?>" placeholder="https://github.com/...">
        </div>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label for="demo_notice">Note démo (optionnel)</label>
          <input class="form-control-pf" type="text" id="demo_notice" name="demo_notice" value="<?php echo e($project['demo_notice'] ?? ''); ?>" placeholder="Ex : Projet de démonstration, pas un commerce réel." maxlength="255">
        </div>

        <div class="form-group">
          <label for="doc_url">Lien documentation / PDF (optionnel)</label>
          <input class="form-control-pf" type="text" id="doc_url" name="doc_url" value="<?php echo e($project['doc_url'] ?? ''); ?>" placeholder="Ex : assets/documents/blog.pdf">
        </div>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label for="screenshot">Capture d'écran (JPG, PNG ou WebP — max 4 Mo)</label>
          <input class="form-control-pf" type="file" id="screenshot" name="screenshot" accept="image/jpeg,image/png,image/webp">
          <?php if ($currentThumb !== null): ?>
            <div style="margin-top: 0.75rem; display: flex; align-items: center; gap: 1rem;">
              <img class="admin-thumb-mini" src="/<?php echo e(ltrim($currentThumb, '/')); ?>" alt="Capture actuelle">
              <label class="form-check-pf" style="font-size: 0.84rem; color: var(--text-muted);">
                <input type="checkbox" name="remove_screenshot" value="1">
                Retirer la capture actuelle
              </label>
            </div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="sort_order">Ordre d'affichage (plus petit = plus haut)</label>
          <input class="form-control-pf" type="number" id="sort_order" name="sort_order" value="<?php echo (int) ($project['sort_order'] ?? 10); ?>">
        </div>
      </div>

      <div style="display: flex; flex-wrap: wrap; gap: 2rem; margin: 1.25rem 0 1.75rem;">
        <label class="form-check-pf">
          <input type="checkbox" name="is_active" value="1" <?php echo !empty($project['is_active']) ? 'checked' : ''; ?>>
          <span>Projet actif (visible sur la page publique)</span>
        </label>

        <label class="form-check-pf">
          <input type="checkbox" name="is_featured" value="1" <?php echo !empty($project['is_featured']) ? 'checked' : ''; ?>>
          <span>Mettre en vedette</span>
        </label>
      </div>

      <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
        <button type="submit" class="btn-primary-pf">
          <i class="bi bi-check-lg"></i> <?php echo $isEdit ? 'Enregistrer les modifications' : 'Créer le projet'; ?>
        </button>
        <a href="/admin/index.php" class="btn-ghost-pf">Annuler</a>
      </div>
    </form>
  </div>
</body>
</html>
