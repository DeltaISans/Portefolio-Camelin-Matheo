<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/bootstrap.php';

start_secure_session();

if (is_admin_logged_in()) {
    redirect('/admin/index.php');
}

$error = null;
$usernameValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $usernameValue = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        $error = 'Session expirée ou requête invalide. Merci de réessayer.';
    } elseif ($usernameValue === '' || $password === '') {
        $error = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } elseif (attempt_admin_login($usernameValue, $password)) {
        redirect('/admin/index.php');
    } else {
        // Message générique pour éviter toute fuite d'information
        $error = 'Identifiants incorrects.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Connexion Administration - Mathéo Camelin</title>
  <link href="../assets/img/favicon.png" rel="icon">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/css/portfolio.css" rel="stylesheet">
</head>
<body>
  <div class="admin-login-wrap">
    <div class="admin-login-card">
      <div style="margin-bottom: 1.75rem;">
        <span class="tag-pf" style="margin-bottom: 0.75rem;">
          <i class="bi bi-shield-lock"></i>&nbsp;Espace réservé
        </span>
        <h1 style="font-size: 1.6rem; font-weight: 700; margin-bottom: 0.35rem;">Administration</h1>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin: 0;">
          Connectez-vous pour gérer vos projets et leur visibilité publique.
        </p>
      </div>

      <?php if ($error !== null): ?>
        <div class="alert-pf alert-danger" role="alert">
          <i class="bi bi-exclamation-triangle"></i> <?php echo e($error); ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="/admin/login.php" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

        <div class="form-group">
          <label for="username">Identifiant</label>
          <input class="form-control-pf" type="text" id="username" name="username" value="<?php echo e($usernameValue); ?>" required autofocus>
        </div>

        <div class="form-group">
          <label for="password">Mot de passe</label>
          <input class="form-control-pf" type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="btn-primary-pf" style="width: 100%; margin-top: 0.5rem;">
          <i class="bi bi-box-arrow-in-right"></i> Se connecter
        </button>
      </form>

      <div style="margin-top: 1.5rem; text-align: center;">
        <a href="/index.html" style="font-size: 0.86rem; color: var(--text-dim);">
          <i class="bi bi-arrow-left"></i> Retour au portfolio
        </a>
      </div>
    </div>
  </div>
</body>
</html>
