<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/login_guard.php';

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
    $clientIp = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        $error = 'Session expirée ou requête invalide. Merci de réessayer.';
    } elseif ($usernameValue === '' || $password === '') {
        $error = 'Identifiants incorrects.';
    } else {
        $guardUnavailable = false;
        try {
            $lock = get_login_lock_status($clientIp, $usernameValue);
        } catch (Throwable $e) {
            $lock = ['locked' => false, 'retry_after' => 0];
            $guardUnavailable = true;
        }

        if (!empty($lock['locked'])) {
            $minutes = max(1, (int) ceil(((int) $lock['retry_after']) / 60));
            $error = sprintf(
                'Trop de tentatives échouées. Connexion temporairement bloquée, merci de réessayer dans %d minute%s.',
                $minutes,
                $minutes > 1 ? 's' : ''
            );
        } elseif (attempt_admin_login($usernameValue, $password)) {
            if (!$guardUnavailable) {
                try {
                    record_login_attempt($clientIp, $usernameValue, true);
                } catch (Throwable $e) {
                    // Ne bloque pas une connexion valide si la journalisation échoue
                }
            }
            redirect('/admin/index.php');
        } else {
            if (!$guardUnavailable) {
                try {
                    record_login_attempt($clientIp, $usernameValue, false);
                } catch (Throwable $e) {
                    // Ignore silently to avoid leaking internal errors
                }
            }
            // Message volontairement générique (ne révèle pas si l'identifiant ou le mot de passe est faux)
            $error = 'Identifiants incorrects.';
        }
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
          Connectez-vous pour gérer vos projets, votre CV et vos messages.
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
        <a href="/index.php" style="font-size: 0.86rem; color: var(--text-dim);">
          <i class="bi bi-arrow-left"></i> Retour au portfolio
        </a>
      </div>
    </div>
  </div>
</body>
</html>
