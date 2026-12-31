<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/about_repo.php';
require_once __DIR__ . '/app/resume_repo.php';

header('Cache-Control: no-store');

$about = default_about_data();
$resume = default_resume_data();

try {
    $about = get_about_profile();
} catch (Throwable $e) {
    // Fallback propre sur le contenu par défaut si la base n'est pas encore prête
}

try {
    $resume = get_resume_profile();
} catch (Throwable $e) {
    // Fallback propre sur le contenu par défaut
}

$pageTitle = trim((string) ($about['page_title'] ?? 'À propos'));
$values = parse_simple_lines((string) ($about['values_text'] ?? ''));
$interests = parse_simple_lines((string) ($about['interests'] ?? ''));
$skills = array_filter(array_map('trim', explode(',', (string) ($resume['skills'] ?? ''))));
$certifications = parse_simple_lines((string) ($resume['certifications'] ?? ''));
$photoUrl = valid_profile_photo_url($about['photo_path'] ?? null);
$publicEmail = trim((string) ($resume['public_email'] ?? ''));
$publicPhone = trim((string) ($resume['public_phone'] ?? ''));
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?php echo e($pageTitle); ?> — Mathéo Camelin</title>
  <meta name="description" content="À propos de Mathéo Camelin : BTS SIO SLAM, accepté en Bac+4 CDA chez Expernet, stage Erasmus+ aux Pays-Bas et stage chez Mauvilac.">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="fr_FR">
  <meta property="og:title" content="<?php echo e($pageTitle); ?> — Mathéo Camelin">
  <meta property="og:description" content="Présentation, parcours, valeurs et compétences techniques de Mathéo Camelin, en recherche d'alternance CDA.">
  <meta property="og:image" content="assets/img/og-share.png">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo e($pageTitle); ?> — Mathéo Camelin">
  <meta name="twitter:description" content="Présentation, parcours, valeurs et compétences techniques de Mathéo Camelin, en recherche d'alternance CDA.">
  <meta name="twitter:image" content="assets/img/og-share.png">

  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/portfolio.css" rel="stylesheet">
</head>

<body class="about-page">

  <aside id="sidebar" class="sidebar">
    <div class="sidebar-logo">
      <a href="index.php">
        <span class="sitename">Mathéo Camelin</span>
        <span class="site-tagline">Développeur · Alternance CDA</span>
      </a>
    </div>
    <nav class="sidebar-nav" aria-label="Navigation principale">
      <ul>
        <li><a href="index.php">Accueil</a></li>
        <li><a href="resume.php">Résumé / CV</a></li>
        <li><a href="about.php" class="active">À propos</a></li>
        <li><a href="projet.php">Projets</a></li>
        <li><a href="GP.html">Gestion patrimoine</a></li>
        <li>
          <a href="#" class="has-submenu">Veille <i class="bi bi-chevron-down submenu-chevron"></i></a>
          <ul class="submenu">
            <li><a href="veille-t.html">Veille technologique</a></li>
            <li><a href="veille-J.html">Veille juridique</a></li>
          </ul>
        </li>
        <li><a href="Stage.html">Stages</a></li>
        <li><a href="contact.php">Contact</a></li>
      </ul>
    </nav>
    <div class="sidebar-footer">
      <a href="/admin/login.php" class="sidebar-admin-link"><i class="bi bi-lock"></i> Admin</a>
      <button class="sidebar-toggle" type="button" aria-label="Réduire ou fermer le menu">
        <i class="bi bi-layout-sidebar-inset"></i>
      </button>
    </div>
  </aside>

  <button id="open-sidebar" type="button" aria-label="Ouvrir le menu" aria-expanded="false">
    <i class="bi bi-list"></i>
  </button>

  <main class="main">
    <div class="page-container">
      <div class="page-header" style="display: flex; flex-wrap: wrap; align-items: center; gap: 1.75rem;">
        <?php if ($photoUrl !== null): ?>
          <img
            src="<?php echo e($photoUrl); ?>"
            alt="Photo de profil de Mathéo Camelin"
            style="width: 112px; height: 112px; object-fit: cover; border-radius: 50%; border: 3px solid var(--accent); flex-shrink: 0;"
          >
        <?php endif; ?>
        <div style="flex: 1; min-width: 240px;">
          <span class="eyebrow"><i class="bi bi-person-badge"></i> Profil</span>
          <h1><?php echo e($pageTitle); ?></h1>
          <?php if (trim((string) ($about['intro'] ?? '')) !== ''): ?>
            <p><?php echo e($about['intro']); ?></p>
          <?php endif; ?>
        </div>
      </div>

      <div class="grid-2" style="margin-bottom: 1.75rem;">
        <div class="pf-card pf-card-accent">
          <h2>Informations clés</h2>
          <ul class="pf-list">
            <li><strong>Nom :</strong> Mathéo Antoine Camelin</li>
            <li><strong>Zone de recherche :</strong> <?php echo e($resume['location_zone'] ?? ''); ?></li>
            <li><strong>Mobilité :</strong> <?php echo e($resume['mobility'] ?? ''); ?></li>
            <li><strong>Anglais :</strong> <?php echo e($resume['english_level'] ?? ''); ?></li>
            <li>
              <strong>E-mail :</strong>
              <?php if ($publicEmail !== ''): ?>
                <?php echo e($publicEmail); ?>
              <?php else: ?>
                <span class="placeholder-box">[À COMPLÉTER PAR MOI]</span>
              <?php endif; ?>
            </li>
            <li>
              <strong>Téléphone :</strong>
              <?php if ($publicPhone !== ''): ?>
                <?php echo e($publicPhone); ?>
              <?php else: ?>
                <span class="placeholder-box">[À COMPLÉTER PAR MOI]</span>
              <?php endif; ?>
            </li>
          </ul>
        </div>

        <div class="pf-card pf-card-accent">
          <h2>Présentation</h2>
          <p><?php echo nl2br(e($about['bio'] ?? '')); ?></p>
        </div>
      </div>

      <div class="pf-card" style="margin-bottom: 1.75rem;">
        <h2>Mon parcours</h2>
        <p><?php echo nl2br(e($about['journey'] ?? '')); ?></p>
      </div>

      <div class="grid-2" style="margin-bottom: 1.75rem;">
        <?php if (!empty($values)): ?>
          <div class="pf-card">
            <h2>Valeurs & façon de travailler</h2>
            <ul class="pf-list">
              <?php foreach ($values as $item): ?>
                <li><?php echo e($item); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if (!empty($interests)): ?>
          <div class="pf-card">
            <h2>Centres d'intérêt professionnels</h2>
            <ul class="pf-list">
              <?php foreach ($interests as $item): ?>
                <li><?php echo e($item); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      </div>

      <div class="grid-2">
        <?php if (!empty($skills)): ?>
          <div class="pf-card">
            <h2>Compétences techniques</h2>
            <div class="tags-wrap">
              <?php foreach ($skills as $skill): ?>
                <span class="tag-pf"><?php echo e($skill); ?></span>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($certifications)): ?>
          <div class="pf-card">
            <h2>Certifications</h2>
            <ul class="pf-list">
              <?php foreach ($certifications as $cert): ?>
                <li><?php echo e($cert); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    <p>&copy; 2026 <strong>Mathéo Camelin</strong> — Portfolio</p>
  </footer>

  <script src="assets/js/sidebar.js"></script>
</body>

</html>
