<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/resume_repo.php';
require_once __DIR__ . '/../app/upload.php';

require_admin();

header('Cache-Control: no-store');

$errors = [];
$dbError = null;
$profile = default_resume_data();

try {
    $profile = get_resume_profile();
} catch (Throwable $e) {
    $dbError = 'Impossible de joindre la base de données PostgreSQL.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dbError === null) {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        $errors[] = 'Jeton de sécurité invalide ou expiré. Merci de réessayer.';
    }

    $targetTitle = trim((string) ($_POST['target_title'] ?? ''));
    $summary = trim((string) ($_POST['summary'] ?? ''));
    $locationZone = trim((string) ($_POST['location_zone'] ?? ''));
    $mobility = trim((string) ($_POST['mobility'] ?? ''));
    $englishLevel = trim((string) ($_POST['english_level'] ?? ''));
    $publicEmail = trim((string) ($_POST['public_email'] ?? ''));
    $publicPhone = trim((string) ($_POST['public_phone'] ?? ''));
    $skills = trim((string) ($_POST['skills'] ?? ''));
    $education = trim((string) ($_POST['education'] ?? ''));
    $experiences = trim((string) ($_POST['experiences'] ?? ''));
    $certifications = trim((string) ($_POST['certifications'] ?? ''));
    $removeCv = isset($_POST['remove_cv']);

    if ($targetTitle === '') {
        $errors[] = 'Le titre du poste recherché est obligatoire.';
    }
    if ($publicEmail !== '' && filter_var($publicEmail, FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'L’adresse e-mail publique n’est pas valide.';
    }

    $currentCvPath = $profile['cv_pdf_path'] ?? null;
    $newCvPath = null;

    if (empty($errors) && isset($_FILES['cv_pdf'])) {
        $uploadResult = handle_cv_pdf_upload($_FILES['cv_pdf']);
        if (!$uploadResult['ok']) {
            $errors[] = $uploadResult['error'];
        } elseif ($uploadResult['path'] !== null) {
            $newCvPath = $uploadResult['path'];
        }
    }

    $payload = [
        'target_title' => $targetTitle,
        'summary' => $summary,
        'location_zone' => $locationZone,
        'mobility' => $mobility,
        'english_level' => $englishLevel,
        'public_email' => $publicEmail !== '' ? $publicEmail : null,
        'public_phone' => $publicPhone !== '' ? $publicPhone : null,
        'skills' => $skills,
        'education' => $education,
        'experiences' => $experiences,
        'certifications' => $certifications,
        'cv_pdf_path' => $currentCvPath,
    ];

    if (empty($errors)) {
        if ($newCvPath !== null) {
            if (!empty($currentCvPath)) {
                delete_cv_pdf_file((string) $currentCvPath);
            }
            $payload['cv_pdf_path'] = $newCvPath;
        } elseif ($removeCv && !empty($currentCvPath)) {
            delete_cv_pdf_file((string) $currentCvPath);
            $payload['cv_pdf_path'] = null;
        }

        try {
            update_resume_profile($payload);
            set_flash('success', 'Résumé / CV mis à jour avec succès.');
            redirect('/admin/resume.php');
        } catch (Throwable $e) {
            if ($newCvPath !== null) {
                delete_cv_pdf_file($newCvPath);
            }
            $errors[] = 'Erreur lors de l’enregistrement en base de données.';
        }
    } else {
        $profile = array_merge($profile, $payload);
    }
}

$flash = get_flash();
$csrf = csrf_token();
$currentCvUrl = valid_cv_pdf_url($profile['cv_pdf_path'] ?? null);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Administration — Résumé / CV</title>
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
        <h1>Résumé / CV</h1>
      </div>
      <div style="display: flex; flex-wrap: wrap; gap: 0.65rem;">
        <a href="/admin/index.php" class="btn-ghost-pf btn-sm-pf">
          <i class="bi bi-folder2-open"></i> Projets
        </a>
        <a href="/admin/about.php" class="btn-ghost-pf btn-sm-pf">
          <i class="bi bi-person-badge"></i> À propos
        </a>
        <a href="/admin/messages.php" class="btn-ghost-pf btn-sm-pf">
          <i class="bi bi-envelope"></i> Messages
        </a>
        <a href="/resume.php" class="btn-ghost-pf btn-sm-pf" target="_blank" rel="noopener">
          <i class="bi bi-box-arrow-up-right"></i> Voir la page Résumé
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

    <form method="POST" action="/admin/resume.php" enctype="multipart/form-data" class="pf-card">
      <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">

      <div class="form-group">
        <label for="target_title">Titre du poste recherché *</label>
        <input class="form-control-pf" type="text" id="target_title" name="target_title" value="<?php echo e($profile['target_title'] ?? ''); ?>" required maxlength="255">
      </div>

      <div class="form-group">
        <label for="summary">Présentation courte</label>
        <textarea class="form-control-pf" id="summary" name="summary" style="min-height: 96px;"><?php echo e($profile['summary'] ?? ''); ?></textarea>
      </div>

      <div class="grid-3">
        <div class="form-group">
          <label for="location_zone">Zone géographique</label>
          <input class="form-control-pf" type="text" id="location_zone" name="location_zone" value="<?php echo e($profile['location_zone'] ?? ''); ?>" maxlength="180">
        </div>

        <div class="form-group">
          <label for="mobility">Permis / véhicule</label>
          <input class="form-control-pf" type="text" id="mobility" name="mobility" value="<?php echo e($profile['mobility'] ?? ''); ?>" maxlength="180">
        </div>

        <div class="form-group">
          <label for="english_level">Niveau d'anglais</label>
          <input class="form-control-pf" type="text" id="english_level" name="english_level" value="<?php echo e($profile['english_level'] ?? ''); ?>" maxlength="120">
        </div>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label for="public_email">E-mail public (laisser vide pour afficher [À COMPLÉTER PAR MOI])</label>
          <input class="form-control-pf" type="email" id="public_email" name="public_email" value="<?php echo e($profile['public_email'] ?? ''); ?>" maxlength="180">
        </div>

        <div class="form-group">
          <label for="public_phone">Téléphone public (laisser vide pour afficher [À COMPLÉTER PAR MOI])</label>
          <input class="form-control-pf" type="text" id="public_phone" name="public_phone" value="<?php echo e($profile['public_phone'] ?? ''); ?>" maxlength="60">
        </div>
      </div>

      <div class="form-group">
        <label for="skills">Compétences (séparées par des virgules)</label>
        <textarea class="form-control-pf" id="skills" name="skills" style="min-height: 76px;"><?php echo e($profile['skills'] ?? ''); ?></textarea>
      </div>

      <div class="form-group">
        <label for="education">Formations (une ligne par entrée : <code>Titre | Date | Sous-titre | Description</code>)</label>
        <textarea class="form-control-pf" id="education" name="education" style="min-height: 145px; font-family: var(--font-mono); font-size: 0.84rem;"><?php echo e($profile['education'] ?? ''); ?></textarea>
      </div>

      <div class="form-group">
        <label for="experiences">Expériences et stages (une ligne par entrée : <code>Titre | Date | Entreprise / lieu | Description</code>)</label>
        <textarea class="form-control-pf" id="experiences" name="experiences" style="min-height: 145px; font-family: var(--font-mono); font-size: 0.84rem;"><?php echo e($profile['experiences'] ?? ''); ?></textarea>
      </div>

      <div class="form-group">
        <label for="certifications">Certifications (une par ligne)</label>
        <textarea class="form-control-pf" id="certifications" name="certifications" style="min-height: 110px;"><?php echo e($profile['certifications'] ?? ''); ?></textarea>
      </div>

      <div class="form-group" style="padding: 1.15rem; border: 1px solid var(--border); border-radius: var(--radius-sm); background: rgba(255,255,255,0.02);">
        <label for="cv_pdf">CV au format PDF (max 8 Mo — remplace le fichier précédent)</label>
        <input class="form-control-pf" type="file" id="cv_pdf" name="cv_pdf" accept="application/pdf,.pdf">
        <?php if ($currentCvUrl !== null): ?>
          <div style="margin-top: 0.85rem; display: flex; flex-wrap: wrap; align-items: center; gap: 1rem;">
            <a href="/<?php echo e(ltrim($currentCvUrl, '/')); ?>" target="_blank" rel="noopener" class="btn-secondary-pf btn-sm-pf">
              <i class="bi bi-file-earmark-pdf"></i> Ouvrir le CV actuel
            </a>
            <label class="form-check-pf" style="font-size: 0.85rem; color: var(--text-muted);">
              <input type="checkbox" name="remove_cv" value="1">
              Supprimer le CV PDF actuel
            </label>
          </div>
        <?php else: ?>
          <p style="margin-top: 0.6rem; margin-bottom: 0; font-size: 0.83rem; color: var(--text-dim);">
            Aucun CV PDF téléversé pour le moment. Le bouton « Voir mon CV » de la page d'accueil est masqué tant qu'aucun fichier n'est ajouté.
          </p>
        <?php endif; ?>
      </div>

      <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.5rem;">
        <button type="submit" class="btn-primary-pf">
          <i class="bi bi-check-lg"></i> Enregistrer le Résumé / CV
        </button>
        <a href="/admin/index.php" class="btn-ghost-pf">Retour aux projets</a>
      </div>
    </form>
  </div>
</body>
</html>
