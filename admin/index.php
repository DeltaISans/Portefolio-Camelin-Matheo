<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/projects_repo.php';

require_admin();

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        set_flash('danger', 'Requête invalide (jeton de sécurité expiré).');
        redirect('/admin/index.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    try {
        if ($action === 'toggle' && $id !== false && $id !== null && $id > 0) {
            $newState = toggle_project_active($id);
            if ($newState === null) {
                set_flash('danger', 'Projet introuvable.');
            } else {
                set_flash('success', $newState ? 'Projet activé : il est maintenant visible publiquement.' : 'Projet désactivé : il n’apparaît plus sur la page publique.');
            }
        } elseif ($action === 'toggle_featured' && $id !== false && $id !== null && $id > 0) {
            $newFeatured = toggle_project_featured($id);
            if ($newFeatured === null) {
                set_flash('danger', 'Projet introuvable.');
            } else {
                set_flash('success', $newFeatured ? 'Projet mis en vedette.' : 'Projet retiré des vedettes.');
            }
        } elseif ($action === 'delete' && $id !== false && $id !== null && $id > 0) {
            if (delete_project($id)) {
                set_flash('success', 'Projet supprimé.');
            } else {
                set_flash('danger', 'Projet introuvable.');
            }
        }
    } catch (Throwable $e) {
        set_flash('danger', 'Une erreur est survenue lors du traitement.');
    }

    redirect('/admin/index.php');
}

$flash = get_flash();
$dbError = null;
$projects = [];

try {
    $projects = get_all_projects();
} catch (Throwable $e) {
    $dbError = 'Impossible de joindre la base de données PostgreSQL. Vérifiez les conteneurs Docker et le fichier .env.';
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Administration des projets - Mathéo Camelin</title>
  <link href="../assets/img/favicon.png" rel="icon">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/css/portfolio.css" rel="stylesheet">
</head>
<body>
  <div class="admin-shell">
    <header class="admin-topbar">
      <div>
        <span class="tag-pf" style="margin-bottom: 0.45rem;">
          <i class="bi bi-shield-check"></i>&nbsp;Connecté : <?php echo e($_SESSION['admin_username'] ?? 'admin'); ?>
        </span>
        <h1>Gestion des projets</h1>
      </div>
      <div style="display: flex; flex-wrap: wrap; gap: 0.65rem;">
        <a href="/admin/resume.php" class="btn-secondary-pf btn-sm-pf">
          <i class="bi bi-file-earmark-person"></i> Résumé / CV
        </a>
        <a href="/admin/about.php" class="btn-secondary-pf btn-sm-pf">
          <i class="bi bi-person-badge"></i> À propos
        </a>
        <a href="/admin/messages.php" class="btn-secondary-pf btn-sm-pf">
          <i class="bi bi-envelope"></i> Messages
        </a>
        <a href="/projet.php" class="btn-ghost-pf btn-sm-pf" target="_blank" rel="noopener">
          <i class="bi bi-box-arrow-up-right"></i> Voir la page publique
        </a>
        <a href="/admin/project-form.php" class="btn-primary-pf btn-sm-pf">
          <i class="bi bi-plus-lg"></i> Nouveau projet
        </a>
        <form method="POST" action="/admin/logout.php" style="margin: 0;">
          <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
          <button type="submit" class="btn-danger-pf btn-sm-pf">
            <i class="bi bi-box-arrow-right"></i> Déconnexion
          </button>
        </form>
      </div>
    </header>

    <?php if ($flash !== null): ?>
      <div class="alert-pf alert-<?php echo e($flash['type']); ?>" role="status">
        <?php echo e($flash['message']); ?>
      </div>
    <?php endif; ?>

    <?php if ($dbError !== null): ?>
      <div class="alert-pf alert-danger" role="alert">
        <i class="bi bi-database-exclamation"></i> <?php echo e($dbError); ?>
      </div>
    <?php endif; ?>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Capture</th>
            <th>Projet</th>
            <th>Stack</th>
            <th>Statut</th>
            <th>Ordre</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($projects)): ?>
            <tr>
              <td colspan="6" style="text-align: center; color: var(--text-dim); padding: 2rem;">
                Aucun projet enregistré pour le moment.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($projects as $project): ?>
              <?php
                $isActive = !empty($project['is_active']);
                $isFeatured = !empty($project['is_featured']);
                $thumb = sanitize_url($project['screenshot_path'] ?? null, true);
              ?>
              <tr>
                <td>
                  <?php if ($thumb !== null): ?>
                    <img class="admin-thumb-mini" src="/<?php echo e(ltrim($thumb, '/')); ?>" alt="<?php echo e($project['title']); ?>">
                  <?php else: ?>
                    <div class="admin-thumb-mini" style="display: flex; align-items: center; justify-content: center; color: var(--text-dim); font-size: 0.72rem;">
                      Aucune
                    </div>
                  <?php endif; ?>
                </td>
                <td>
                  <div style="font-weight: 600; color: var(--text);"><?php echo e($project['title']); ?></div>
                  <?php if ($isFeatured): ?>
                    <span class="tag-pf" style="font-size: 0.68rem; margin-top: 0.25rem;">En vedette</span>
                  <?php endif; ?>
                </td>
                <td style="color: var(--text-muted); font-size: 0.84rem;">
                  <?php echo e($project['stack']); ?>
                </td>
                <td>
                  <?php if ($isActive): ?>
                    <span class="tag-pf tag-success"><i class="bi bi-eye"></i>&nbsp;Actif</span>
                  <?php else: ?>
                    <span class="tag-pf tag-danger"><i class="bi bi-eye-slash"></i>&nbsp;Désactivé</span>
                  <?php endif; ?>
                </td>
                <td style="font-family: var(--font-mono); color: var(--text-muted);">
                  <?php echo (int) $project['sort_order']; ?>
                </td>
                <td>
                  <div class="admin-actions-cell">
                    <form method="POST" action="/admin/index.php" style="margin: 0;">
                      <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
                      <input type="hidden" name="action" value="toggle">
                      <input type="hidden" name="id" value="<?php echo (int) $project['id']; ?>">
                      <button type="submit" class="btn-secondary-pf btn-sm-pf">
                        <?php echo $isActive ? 'Désactiver' : 'Activer'; ?>
                      </button>
                    </form>
                    <form method="POST" action="/admin/index.php" style="margin: 0;">
                      <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
                      <input type="hidden" name="action" value="toggle_featured">
                      <input type="hidden" name="id" value="<?php echo (int) $project['id']; ?>">
                      <button type="submit" class="btn-ghost-pf btn-sm-pf">
                        <?php echo $isFeatured ? 'Retirer des vedettes' : 'Mettre en vedette'; ?>
                      </button>
                    </form>
                    <a href="/admin/project-form.php?id=<?php echo (int) $project['id']; ?>" class="btn-ghost-pf btn-sm-pf">
                      <i class="bi bi-pencil"></i> Modifier
                    </a>
                    <form method="POST" action="/admin/index.php" style="margin: 0;" onsubmit="return confirm('Supprimer définitivement ce projet ?');">
                      <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo (int) $project['id']; ?>">
                      <button type="submit" class="btn-danger-pf btn-sm-pf">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
