<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/projects_repo.php';

header('Cache-Control: no-store');

$featuredProjects = [];
$otherProjects = [];
$dbError = null;

try {
    // Filtrage strict côté serveur : seuls les projets is_active = TRUE sont récupérés.
    // Un projet désactivé n'est jamais transmis au navigateur ni au code source HTML.
    $activeProjects = get_active_projects();
    foreach ($activeProjects as $project) {
        if (!empty($project['is_featured'])) {
            $featuredProjects[] = $project;
        } else {
            $otherProjects[] = $project;
        }
    }
} catch (Throwable $e) {
    $dbError = 'Les projets ne sont pas disponibles pour le moment.';
}

function render_project_card(array $project, bool $isFeatured): void
{
    $title = (string) ($project['title'] ?? '');
    $description = (string) ($project['description'] ?? '');
    $problem = (string) ($project['problem'] ?? '');
    $solution = (string) ($project['solution'] ?? '');
    $stackRaw = (string) ($project['stack'] ?? '');
    $stackItems = array_filter(array_map('trim', explode(',', $stackRaw)));
    $screenshot = sanitize_url($project['screenshot_path'] ?? null, true);
    $demoUrl = sanitize_url($project['demo_url'] ?? null, false);
    $demoNotice = trim((string) ($project['demo_notice'] ?? ''));
    $githubUrl = sanitize_url($project['github_url'] ?? null, false);
    $docUrl = sanitize_url($project['doc_url'] ?? null, true);
    ?>
    <article class="project-card<?php echo $isFeatured ? ' is-featured' : ''; ?>">
      <div class="project-thumb">
        <?php if ($isFeatured): ?>
          <span class="project-badge-overlay"><i class="bi bi-star-fill"></i> En vedette</span>
        <?php endif; ?>

        <?php if ($screenshot !== null): ?>
          <img src="<?php echo e($screenshot); ?>" alt="Capture du projet <?php echo e($title); ?>" loading="lazy">
        <?php else: ?>
          <div class="project-thumb-placeholder">
            <i class="bi bi-window-stack"></i>
            <span>Capture à ajouter depuis l'admin</span>
          </div>
        <?php endif; ?>
      </div>

      <div class="project-body">
        <h3 class="project-title"><?php echo e($title); ?></h3>

        <?php if ($demoNotice !== ''): ?>
          <div class="project-demo-notice">
            <i class="bi bi-info-circle"></i>
            <span><?php echo e($demoNotice); ?></span>
          </div>
        <?php endif; ?>

        <?php if ($problem !== ''): ?>
          <div class="project-block">
            <strong>Problème</strong>
            <p><?php echo e($problem); ?></p>
          </div>
        <?php elseif ($description !== ''): ?>
          <div class="project-block">
            <p><?php echo e($description); ?></p>
          </div>
        <?php endif; ?>

        <?php if ($solution !== ''): ?>
          <div class="project-block">
            <strong>Ce que j'ai construit</strong>
            <p><?php echo e($solution); ?></p>
          </div>
        <?php endif; ?>

        <?php if (!empty($stackItems)): ?>
          <div class="tags-wrap project-stack">
            <?php foreach ($stackItems as $tech): ?>
              <span class="tag-pf"><?php echo e($tech); ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div class="project-actions">
          <?php if ($demoUrl !== null): ?>
            <a href="<?php echo e($demoUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn-primary-pf btn-sm-pf">
              <i class="bi bi-box-arrow-up-right"></i> Démo
            </a>
          <?php endif; ?>

          <?php if ($githubUrl !== null): ?>
            <a href="<?php echo e($githubUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn-ghost-pf btn-sm-pf">
              <i class="bi bi-github"></i> GitHub
            </a>
          <?php endif; ?>

          <?php if ($docUrl !== null): ?>
            <a href="<?php echo e($docUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn-secondary-pf btn-sm-pf">
              <i class="bi bi-file-earmark-pdf"></i> Documentation
            </a>
          <?php endif; ?>

          <?php if ($demoUrl === null && $githubUrl === null && $docUrl === null): ?>
            <span class="tag-pf tag-neutral">Liens à venir</span>
          <?php endif; ?>
        </div>
      </div>
    </article>
    <?php
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Projets — Mathéo Camelin</title>
  <meta name="description" content="Projets réalisés par Mathéo Camelin : Snack Traiteur (CakePHP + PostgreSQL), WAOUF-CO (Symfony + MariaDB) et projets de formation, hébergés sur serveur personnel Debian avec Docker et Tailscale.">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="fr_FR">
  <meta property="og:title" content="Projets — Mathéo Camelin">
  <meta property="og:description" content="Réalisations web et système (CakePHP, Symfony, PostgreSQL, MariaDB, Docker) hébergées sur serveur personnel Debian.">
  <meta property="og:image" content="assets/img/og-share.png">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Projets — Mathéo Camelin">
  <meta name="twitter:description" content="Réalisations web et système (CakePHP, Symfony, PostgreSQL, MariaDB, Docker) hébergées sur serveur personnel Debian.">
  <meta name="twitter:image" content="assets/img/og-share.png">

  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/portfolio.css" rel="stylesheet">
</head>

<body class="projet-page">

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
        <li><a href="about.html">À propos</a></li>
        <li><a href="projet.php" class="active">Projets</a></li>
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
        <span class="eyebrow"><i class="bi bi-code-slash"></i> Réalisations</span>
        <h1>Mes Projets</h1>
        <p>Applications web développées en PHP (CakePHP, Symfony), projets SQL et travaux système réalisés en formation et en autonomie.</p>
      </div>

      <?php if ($dbError !== null): ?>
        <div class="alert-pf alert-danger" role="alert">
          <i class="bi bi-exclamation-triangle"></i> <?php echo e($dbError); ?>
        </div>
      <?php else: ?>
        <?php if (!empty($featuredProjects)): ?>
          <div class="section-heading" style="margin-top: 0;">
            <h2>Projets en vedette</h2>
          </div>
          <div class="projects-featured-grid">
            <?php foreach ($featuredProjects as $project): ?>
              <?php render_project_card($project, true); ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($otherProjects)): ?>
          <div class="section-heading">
            <h2>Autres réalisations</h2>
          </div>
          <div class="projects-featured-grid">
            <?php foreach ($otherProjects as $project): ?>
              <?php render_project_card($project, false); ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (empty($featuredProjects) && empty($otherProjects)): ?>
          <div class="pf-card" style="text-align: center;">
            <p style="margin: 0;">Aucun projet publié pour le moment.</p>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <section class="server-card" style="margin-top: 3rem;">
        <h2><i class="bi bi-hdd-rack"></i> Serveur maison</h2>
        <p style="color: var(--text-muted); margin-bottom: 1rem;">
          Mes projets web et ce portfolio sont hébergés sur mon serveur personnel tournant sous <strong>Debian</strong>. Chaque application est isolée dans des conteneurs <strong>Docker</strong> et exposée de manière sécurisée via <strong>Tailscale</strong>, sans exposition d'adresses privées ni de secrets dans le code source.
        </p>
        <div class="tags-wrap">
          <span class="tag-pf"><i class="bi bi-ubuntu"></i>&nbsp;Debian</span>
          <span class="tag-pf"><i class="bi bi-box-seam"></i>&nbsp;Docker</span>
          <span class="tag-pf"><i class="bi bi-shield-lock"></i>&nbsp;Tailscale</span>
          <span class="tag-pf tag-neutral">Hébergement personnel</span>
        </div>
      </section>
    </div>
  </main>

  <footer class="site-footer">
    <p>&copy; 2026 <strong>Mathéo Camelin</strong> — Portfolio</p>
  </footer>

  <script src="assets/js/sidebar.js"></script>
</body>

</html>
