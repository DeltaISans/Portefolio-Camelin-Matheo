<?php

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/messages_repo.php';

start_secure_session();
header('Cache-Control: no-store');

$errors = [];
$form = [
    'name' => '',
    'company' => '',
    'email' => '',
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $honeypot = trim((string) ($_POST['website'] ?? ''));

    $form['name'] = trim((string) ($_POST['name'] ?? ''));
    $form['company'] = trim((string) ($_POST['company'] ?? ''));
    $form['email'] = trim((string) ($_POST['email'] ?? ''));
    $form['subject'] = trim((string) ($_POST['subject'] ?? ''));
    $form['message'] = trim((string) ($_POST['message'] ?? ''));

    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        $errors[] = 'Votre session a expiré. Merci de recharger la page et de réessayer.';
    } elseif ($honeypot !== '') {
        // Champ piège anti-spam rempli : réponse de confirmation sans enregistrement
        set_flash('success', 'Merci, votre message a bien été envoyé.');
        redirect('/contact.php');
    } else {
        if ($form['name'] === '' || mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 120) {
            $errors[] = 'Veuillez saisir votre nom (entre 2 et 120 caractères).';
        }
        if ($form['company'] !== '' && mb_strlen($form['company']) > 160) {
            $errors[] = 'Le nom de l’entreprise ne doit pas dépasser 160 caractères.';
        }
        if ($form['email'] === '' || mb_strlen($form['email']) > 180 || filter_var($form['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Veuillez saisir une adresse e-mail valide.';
        }
        if ($form['subject'] === '' || mb_strlen($form['subject']) < 3 || mb_strlen($form['subject']) > 200) {
            $errors[] = 'Veuillez préciser un sujet (entre 3 et 200 caractères).';
        }
        if ($form['message'] === '' || mb_strlen($form['message']) < 10 || mb_strlen($form['message']) > 5000) {
            $errors[] = 'Veuillez rédiger un message (entre 10 et 5 000 caractères).';
        }

        if (empty($errors)) {
            $clientIp = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
            try {
                // Limite de fréquence anti-spam : 5 messages max par IP sur 15 minutes
                if ($clientIp !== '' && count_recent_messages_by_ip($clientIp, 15) >= 5) {
                    $errors[] = 'Trop de messages envoyés récemment. Merci de patienter quelques minutes avant de réessayer.';
                } else {
                    create_contact_message([
                        'sender_name' => $form['name'],
                        'company' => $form['company'] !== '' ? $form['company'] : null,
                        'sender_email' => $form['email'],
                        'subject' => $form['subject'],
                        'message' => $form['message'],
                        'ip_address' => $clientIp,
                    ]);
                    set_flash('success', 'Merci, votre message a bien été enregistré. Je vous répondrai dès que possible.');
                    redirect('/contact.php');
                }
            } catch (Throwable $e) {
                $errors[] = 'L’envoi est momentanément indisponible. Merci de réessayer un peu plus tard.';
            }
        }
    }
}

$flash = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact — Mathéo Camelin</title>
  <meta name="description" content="Contacter Mathéo Camelin pour une alternance Concepteur Développeur d'Applications (Bac+4, Expernet).">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="fr_FR">
  <meta property="og:title" content="Contact — Mathéo Camelin">
  <meta property="og:description" content="Formulaire de contact pour échanger sur une opportunité d'alternance CDA (Bac+4, Expernet) à La Réunion.">
  <meta property="og:image" content="assets/img/og-share.png">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Contact — Mathéo Camelin">
  <meta name="twitter:description" content="Formulaire de contact pour échanger sur une opportunité d'alternance CDA (Bac+4, Expernet) à La Réunion.">
  <meta name="twitter:image" content="assets/img/og-share.png">

  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/portfolio.css" rel="stylesheet">
</head>

<body class="contact-page">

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
        <li><a href="contact.php" class="active">Contact</a></li>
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
        <span class="eyebrow"><i class="bi bi-envelope"></i> Contact</span>
        <h1>Me contacter</h1>
        <p>Disponible pour échanger sur une opportunité d'alternance Concepteur Développeur d'Applications (Bac+4, Expernet), sur la zone Sainte-Anne à Saint-Paul.</p>
      </div>

      <div class="grid-2" style="align-items: start;">
        <div class="pf-card pf-card-accent">
          <h2>Informations de contact</h2>

          <div class="contact-info-item">
            <div class="contact-info-label">E-mail</div>
            <div class="contact-info-value">
              <span class="placeholder-box">[À COMPLÉTER PAR MOI]</span>
            </div>
          </div>

          <div class="contact-info-item">
            <div class="contact-info-label">Téléphone</div>
            <div class="contact-info-value">
              <span class="placeholder-box">[À COMPLÉTER PAR MOI]</span>
            </div>
          </div>

          <div class="contact-info-item">
            <div class="contact-info-label">Zone de mobilité</div>
            <div class="contact-info-value">Sainte-Anne à Saint-Paul, La Réunion (permis B et véhiculé)</div>
          </div>

          <div class="contact-info-item">
            <div class="contact-info-label">Disponibilité</div>
            <div class="contact-info-value">Recherche d'entreprise pour une alternance CDA (Bac+4, Expernet)</div>
          </div>

          <div class="contact-info-item">
            <div class="contact-info-label">Réseaux</div>
            <div style="display: flex; flex-wrap: wrap; gap: 0.65rem; margin-top: 0.4rem;">
              <a href="https://github.com/DeltaISans" class="btn-ghost-pf btn-sm-pf" target="_blank" rel="noopener noreferrer">
                <i class="bi bi-github"></i> GitHub
              </a>
              <span class="placeholder-box">[À COMPLÉTER PAR MOI] LinkedIn</span>
            </div>
          </div>
        </div>

        <div class="pf-card">
          <h2>Envoyer un message</h2>

          <?php if ($flash !== null): ?>
            <div class="alert-pf alert-<?php echo e($flash['type']); ?>" role="status">
              <i class="bi bi-check-circle"></i> <?php echo e($flash['message']); ?>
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

          <form id="contactForm" method="POST" action="/contact.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">

            <!-- Champ honeypot anti-spam (ne pas remplir) -->
            <div style="position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden;" aria-hidden="true">
              <label for="website">Site web</label>
              <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-group">
              <label for="name">Nom *</label>
              <input class="form-control-pf" type="text" id="name" name="name" value="<?php echo e($form['name']); ?>" maxlength="120" required>
            </div>

            <div class="form-group">
              <label for="company">Entreprise</label>
              <input class="form-control-pf" type="text" id="company" name="company" value="<?php echo e($form['company']); ?>" maxlength="160">
            </div>

            <div class="form-group">
              <label for="email">Votre e-mail *</label>
              <input class="form-control-pf" type="email" id="email" name="email" value="<?php echo e($form['email']); ?>" maxlength="180" required>
            </div>

            <div class="form-group">
              <label for="subject">Sujet *</label>
              <input class="form-control-pf" type="text" id="subject" name="subject" value="<?php echo e($form['subject']); ?>" placeholder="Ex : Proposition d'entretien alternance CDA" maxlength="200" required>
            </div>

            <div class="form-group">
              <label for="message">Message *</label>
              <textarea class="form-control-pf" id="message" name="message" maxlength="5000" required><?php echo e($form['message']); ?></textarea>
            </div>

            <button type="submit" class="btn-primary-pf" style="width: 100%;">
              <i class="bi bi-send-fill"></i> Envoyer le message
            </button>
          </form>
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
