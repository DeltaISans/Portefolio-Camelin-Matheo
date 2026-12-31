<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/about_repo.php';
require_once __DIR__ . '/../app/upload.php';

require_admin();

header('Cache-Control: no-store');

$errors = [];
$dbError = null;
$about = default_about_data();

try {
    $about = get_about_profile();
} catch (Throwable $e) {
    $dbError = 'Impossible de joindre la base de données PostgreSQL.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbError === null) {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        $errors[] = 'Jeton de sécurité invalide ou expiré. Merci de réessayer.';
    }

    $pageTitle = trim((string) ($_POST['page_title'] ?? ''));
    $intro = trim((string) ($_POST['intro'] ?? ''));
    $bio = trim((string) ($_POST['bio'] ?? ''));
    $journey = trim((string) ($_POST['journey'] ?? ''));
    $valuesText = trim((string) ($_POST['values_text'] ?? ''));
    $interests = trim((string) ($_POST['interests'] ?? ''));
    $removePhoto = isset($_POST['remove_photo']);

    if ($pageTitle === '') {
        $errors[] = 'Le titre de la page est obligatoire.';
    }

    $currentPhotoPath = $about['photo_path'] ?? null;
    $newPhotoPath = null;

    if (empty($errors) && isset($_FILES['profile_photo'])) {
        $uploadResult = handle_profile_photo_upload($_FILES['profile_photo']);
        if (!$uploadResult['ok']) {
            $errors[] = $uploadResult['error'];
        } elseif ($uploadResult['path'] !== null) {
            $newPhotoPath = $uploadResult['path'];
        }
    }

    $payload = [
        'page_title' => $pageTitle,
        'intro' => $intro,
        'bio' => $bio,
        'journey' => $journey,
        'values_text' => $valuesText,
        'interests' => $interests,
        'photo_path' => $currentPhotoPath,
    ];

    if (empty($errors)) {
        if ($newPhotoPath !== null) {
            if (!empty($currentPhotoPath)) {
                delete_profile_photo_file((string) $currentPhotoPath);
            }
            $payload['photo_path'] = $newPhotoPath;
        } elseif ($removePhoto && !empty($currentPhotoPath)) {
            delete_profile_photo_file((string) $currentPhotoPath);
            $payload['photo_path'] = null;
        }

        try {
            update_about_profile($payload);
            set_flash('success', 'Page À propos mise à jour avec succès.');
            redirect('/admin/about.php');
        } catch (Throwable $e) {
            if ($newPhotoPath !== null) {
                delete_profile_photo_file($newPhotoPath);
            }
            $errors[] = 'Erreur lors de l’enregistrement en base de données.';
        }
    } else {
        $about = array_merge($about, $payload);
    }
}

$flash = get_flash();
$csrf = csrf_token();
$currentPhotoUrl = valid_profile_photo_url($about['photo_path'] ?? null);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Administration — À propos</title>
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
        <h1>À propos</h1>
      </div>
      <div style="display: flex; flex-wrap: wrap; gap: 0.65rem;">
        <a href="/admin/index.php" class="btn-ghost-pf btn-sm-pf">
          <i class="bi bi-folder2-open"></i> Projets
        </a>
        <a href="/admin/resume.php" class="btn-ghost-pf btn-sm-pf">
          <i class="bi bi-file-earmark-person"></i> Résumé / CV
        </a>
        <a href="/admin/messages.php" class="btn-ghost-pf btn-sm-pf">
          <i class="bi bi-envelope"></i> Messages
        </a>
        <a href="/about.php" class="btn-ghost-pf btn-sm-pf" target="_blank" rel="noopener">
          <i class="bi bi-box-arrow-up-right"></i> Voir la page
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

    <?php if (!empty($errors)): ?>
      <div class="alert-pf alert-danger" role="alert">
        <ul style="margin: 0; padding-left: 1.2rem;">
          <?php foreach ($errors as $err): ?>
            <li><?php echo e($err); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="alert-pf alert-info">
      <i class="bi bi-info-circle"></i>
      La zone géographique, le permis / véhicule, le niveau d'anglais, les compétences et les certifications sont réutilisés automatiquement depuis la section <a href="/admin/resume.php" style="color: #bfdbfe; text-decoration: underline;">Résumé / CV</a> pour éviter tout doublon.
    </div>

    <form method="POST" action="/admin/about.php" enctype="multipart/form-data" class="pf-card">
      <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">

      <div class="form-group">
        <label for="page_title">Titre de la page *</label>
        <input class="form-control-pf" type="text" id="page_title" name="page_title" value="<?php echo e($about['page_title'] ?? ''); ?>" required maxlength="180">
      </div>

      <div class="form-group">
        <label for="intro">Accroche sous le titre</label>
        <textarea class="form-control-pf" id="intro" name="intro" style="min-height: 76px;"><?php echo e($about['intro'] ?? ''); ?></textarea>
      </div>

      <div class="form-group">
        <label for="bio">Présentation longue</label>
        <textarea class="form-control-pf" id="bio" name="bio" style="min-height: 120px;"><?php echo e($about['bio'] ?? ''); ?></textarea>
      </div>

      <div class="form-group">
        <label for="journey">Parcours</label>
        <textarea class="form-control-pf" id="journey" name="journey" style="min-height: 145px;"><?php echo e($about['journey'] ?? ''); ?></textarea>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label for="values_text">Valeurs / façon de travailler (une par ligne)</label>
          <textarea class="form-control-pf" id="values_text" name="values_text" style="min-height: 125px;"><?php echo e($about['values_text'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
          <label for="interests">Centres d'intérêt professionnels (un par ligne)</label>
          <textarea class="form-control-pf" id="interests" name="interests" style="min-height: 125px;"><?php echo e($about['interests'] ?? ''); ?></textarea>
        </div>
      </div>

      <div class="form-group" style="padding: 1.15rem; border: 1px solid var(--border); border-radius: var(--radius-sm); background: rgba(255,255,255,0.02);">
        <label for="profile_photo">Photo de profil (JPG, PNG ou WebP — max 4 Mo)</label>
        <input class="form-control-pf" type="file" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp">
        <?php if ($currentPhotoUrl !== null): ?>
          <div style="margin-top: 0.9rem; display: flex; flex-wrap: wrap; align-items: center; gap: 1rem;">
            <img src="/<?php echo e(ltrim($currentPhotoUrl, '/')); ?>" alt="Photo de profil actuelle" style="width: 84px; height: 84px; object-fit: cover; border-radius: 50%; border: 2px solid var(--accent);">
            <label class="form-check-pf" style="font-size: 0.85rem; color: var(--text-muted);">
              <input type="checkbox" name="remove_photo" value="1">
              Supprimer la photo actuelle
            </label>
          </div>
        <?php endif; ?>
      </div>

      <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.5rem;">
        <button type="submit" class="btn-primary-pf">
          <i class="bi bi-check-lg"></i> Enregistrer la page À propos
        </button>
        <a href="/admin/index.php" class="btn-ghost-pf">Retour aux projets</a>
      </div>
    </form>
  </div>
</body>
</html>
