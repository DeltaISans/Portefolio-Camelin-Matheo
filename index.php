<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/resume_repo.php';

header('Cache-Control: no-store');

$profile = default_resume_data();
try {
    $profile = get_resume_profile();
} catch (Throwable $e) {
    // Fallback propre sur le contenu par défaut si la base n'est pas encore prête
}

$cvPdfUrl = valid_cv_pdf_url($profile['cv_pdf_path'] ?? null);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Mathéo Camelin — Recherche alternance CDA (Bac+4, Expernet)</title>
  <meta name="description" content="Portfolio de Mathéo Camelin : recherche d'entreprise pour une alternance Concepteur Développeur d'Applications (Bac+4, Expernet), zone Sainte-Anne à Saint-Paul, permis B et véhiculé.">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="fr_FR">
  <meta property="og:title" content="Mathéo Camelin — Recherche alternance CDA (Bac+4, Expernet)">
  <meta property="og:description" content="Diplômé BTS SIO SLAM, accepté en Bac+4 CDA chez Expernet. Projets PHP / Symfony / CakePHP, PostgreSQL et Docker.">
  <meta property="og:image" content="assets/img/og-share.png">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Mathéo Camelin — Recherche alternance CDA (Bac+4, Expernet)">
  <meta name="twitter:description" content="Diplômé BTS SIO SLAM, accepté en Bac+4 CDA chez Expernet. Projets PHP / Symfony / CakePHP, PostgreSQL et Docker.">
  <meta name="twitter:image" content="assets/img/og-share.png">

  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">

  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/portfolio.css" rel="stylesheet">
</head>

<body class="index-page">

  <aside id="sidebar" class="sidebar">
    <div class="sidebar-logo">
      <a href="index.php">
        <span class="sitename">Mathéo Camelin</span>
        <span class="site-tagline">Développeur · Alternance CDA</span>
      </a>
    </div>
    <nav class="sidebar-nav" aria-label="Navigation principale">
      <ul>
        <li><a href="index.php" class="active">Accueil</a></li>
        <li><a href="resume.php">Résumé / CV</a></li>
        <li><a href="about.html">À propos</a></li>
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
    <section id="hero" class="hero-alternance">
      <div class="hero-card">
        <div class="hero-badge">
          <span class="pulse-dot" aria-hidden="true"></span>
          <span>Disponible en alternance</span>
        </div>

        <h1>Mathéo <span>Camelin</span></h1>

        <p class="hero-headline">
          <?php echo e($profile['target_title'] ?? ''); ?>
        </p>

        <p class="hero-subtitle">
          <?php echo e($profile['summary'] ?? ''); ?>
        </p>

        <div class="hero-meta-grid">
          <?php if (trim((string) ($profile['location_zone'] ?? '')) !== ''): ?>
            <span class="hero-meta-pill">
              <i class="bi bi-geo-alt-fill"></i> Zone : <?php echo e($profile['location_zone']); ?>
            </span>
          <?php endif; ?>

          <?php if (trim((string) ($profile['mobility'] ?? '')) !== ''): ?>
            <span class="hero-meta-pill">
              <i class="bi bi-car-front-fill"></i> <?php echo e($profile['mobility']); ?>
            </span>
          <?php endif; ?>

          <?php if (trim((string) ($profile['english_level'] ?? '')) !== ''): ?>
            <span class="hero-meta-pill">
              <i class="bi bi-translate"></i> <?php echo e($profile['english_level']); ?>
            </span>
          <?php endif; ?>
        </div>

        <div class="hero-actions">
          <a href="contact.php" class="btn-primary-pf">
            <i class="bi bi-envelope-fill"></i> Me contacter
          </a>

          <?php if ($cvPdfUrl !== null): ?>
            <a href="<?php echo e($cvPdfUrl); ?>" target="_blank" rel="noopener" class="btn-secondary-pf">
              <i class="bi bi-file-earmark-pdf-fill"></i> Voir mon CV
            </a>
          <?php endif; ?>

          <a href="projet.php" class="btn-ghost-pf">
            <i class="bi bi-folder2-open"></i> Voir mes projets
          </a>
        </div>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <p>&copy; 2026 <strong>Mathéo Camelin</strong> — Portfolio</p>
  </footer>

  <script src="assets/js/sidebar.js"></script>
</body>

</html>
