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

$skills = array_filter(array_map('trim', explode(',', (string) ($profile['skills'] ?? ''))));
$educationItems = parse_timeline_lines((string) ($profile['education'] ?? ''));
$experienceItems = parse_timeline_lines((string) ($profile['experiences'] ?? ''));
$certifications = parse_simple_lines((string) ($profile['certifications'] ?? ''));
$publicEmail = trim((string) ($profile['public_email'] ?? ''));
$publicPhone = trim((string) ($profile['public_phone'] ?? ''));
$cvPdfUrl = valid_cv_pdf_url($profile['cv_pdf_path'] ?? null);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Résumé / CV — Mathéo Camelin</title>
  <meta name="description" content="CV et parcours de Mathéo Camelin : BTS SIO SLAM, accepté en Bac+4 CDA chez Expernet, stages Mauvilac et Erasmus+ aux Pays-Bas, certifications Cisco.">
  <meta property="og:type" content="profile">
  <meta property="og:locale" content="fr_FR">
  <meta property="og:title" content="Résumé / CV — Mathéo Camelin">
  <meta property="og:description" content="Parcours, formations, expériences en entreprise (Mauvilac, Erasmus+ aux Pays-Bas) et certifications Cisco de Mathéo Camelin.">
  <meta property="og:image" content="assets/img/og-share.png">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Résumé / CV — Mathéo Camelin">
  <meta name="twitter:description" content="Parcours, formations, expériences en entreprise (Mauvilac, Erasmus+ aux Pays-Bas) et certifications Cisco de Mathéo Camelin.">
  <meta name="twitter:image" content="assets/img/og-share.png">

  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/portfolio.css" rel="stylesheet">
</head>

<body class="resume-page">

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
        <li><a href="resume.php" class="active">Résumé / CV</a></li>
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
    <div class="page-container">
      <div class="page-header">
        <span class="eyebrow"><i class="bi bi-file-earmark-person"></i> Curriculum Vitae</span>
        <h1>Résumé</h1>
        <p><?php echo e($profile['target_title'] ?? ''); ?></p>
        <?php if ($cvPdfUrl !== null): ?>
          <div style="margin-top: 1.15rem;">
            <a href="<?php echo e($cvPdfUrl); ?>" target="_blank" rel="noopener" class="btn-primary-pf btn-sm-pf">
              <i class="bi bi-file-earmark-pdf-fill"></i> Télécharger mon CV (PDF)
            </a>
          </div>
        <?php endif; ?>
      </div>

      <div class="grid-2" style="align-items: start;">
        <div style="display: flex; flex-direction: column; gap: 1.75rem;">
          <section class="pf-card pf-card-accent">
            <h2>Profil</h2>
            <p><?php echo nl2br(e($profile['summary'] ?? '')); ?></p>
          </section>

          <section class="pf-card">
            <h2>Mobilité & Contact</h2>
            <ul class="pf-list">
              <li><strong>Zone de recherche :</strong> <?php echo e($profile['location_zone'] ?? ''); ?></li>
              <li><strong>Permis / véhicule :</strong> <?php echo e($profile['mobility'] ?? ''); ?></li>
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
            <div style="margin-top: 1.2rem;">
              <a href="contact.php" class="btn-secondary-pf btn-sm-pf">
                <i class="bi bi-envelope"></i> Accéder au formulaire de contact
              </a>
            </div>
          </section>

          <?php if (!empty($skills)): ?>
            <section class="pf-card">
              <h2>Compétences</h2>
              <div class="tags-wrap">
                <?php foreach ($skills as $skill): ?>
                  <span class="tag-pf"><?php echo e($skill); ?></span>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endif; ?>

          <section class="pf-card">
            <h2>Langues</h2>
            <ul class="pf-list">
              <li><strong>Français :</strong> Natif</li>
              <?php if (trim((string) ($profile['english_level'] ?? '')) !== ''): ?>
                <li><strong>Anglais :</strong> <?php echo e($profile['english_level']); ?></li>
              <?php endif; ?>
              <li><strong>Espagnol :</strong> Basique</li>
            </ul>
          </section>
        </div>

        <div style="display: flex; flex-direction: column; gap: 1.75rem;">
          <?php if (!empty($educationItems)): ?>
            <section class="pf-card">
              <h2>Formation</h2>
              <div class="timeline">
                <?php foreach ($educationItems as $item): ?>
                  <div class="timeline-item">
                    <div class="timeline-top">
                      <span class="timeline-title"><?php echo e($item['title']); ?></span>
                      <?php if ($item['date'] !== ''): ?>
                        <span class="timeline-date"><?php echo e($item['date']); ?></span>
                      <?php endif; ?>
                    </div>
                    <?php if ($item['subtitle'] !== ''): ?>
                      <div class="timeline-subtitle"><?php echo e($item['subtitle']); ?></div>
                    <?php endif; ?>
                    <?php if ($item['description'] !== ''): ?>
                      <p><?php echo e($item['description']); ?></p>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endif; ?>

          <?php if (!empty($experienceItems)): ?>
            <section class="pf-card">
              <h2>Expériences & Stages</h2>
              <div class="timeline">
                <?php foreach ($experienceItems as $item): ?>
                  <div class="timeline-item">
                    <div class="timeline-top">
                      <span class="timeline-title"><?php echo e($item['title']); ?></span>
                      <?php if ($item['date'] !== ''): ?>
                        <span class="timeline-date"><?php echo e($item['date']); ?></span>
                      <?php endif; ?>
                    </div>
                    <?php if ($item['subtitle'] !== ''): ?>
                      <div class="timeline-subtitle"><?php echo e($item['subtitle']); ?></div>
                    <?php endif; ?>
                    <?php if ($item['description'] !== ''): ?>
                      <p><?php echo e($item['description']); ?></p>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endif; ?>

          <?php if (!empty($certifications)): ?>
            <section class="pf-card">
              <h2>Certifications</h2>
              <ul class="pf-list">
                <?php foreach ($certifications as $cert): ?>
                  <li><?php echo e($cert); ?></li>
                <?php endforeach; ?>
              </ul>
            </section>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>

  <footer class="site-footer">
    <p>&copy; 2026 <strong>Mathéo Camelin</strong> — Portfolio</p>
  </footer>

  <script src="assets/js/sidebar.js"></script>
</body>

</html>
