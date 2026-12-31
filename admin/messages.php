<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/messages_repo.php';

require_admin();

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        set_flash('danger', 'Requête invalide (jeton de sécurité expiré).');
        redirect('/admin/messages.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    try {
        if ($id !== false && $id !== null && $id > 0) {
            if ($action === 'mark_read') {
                set_message_read($id, true);
                set_flash('success', 'Message marqué comme lu.');
            } elseif ($action === 'mark_unread') {
                set_message_read($id, false);
                set_flash('success', 'Message marqué comme non lu.');
            } elseif ($action === 'delete') {
                if (delete_contact_message($id)) {
                    set_flash('success', 'Message supprimé.');
                } else {
                    set_flash('danger', 'Message introuvable.');
                }
            }
        }
    } catch (Throwable $e) {
        set_flash('danger', 'Une erreur est survenue lors du traitement.');
    }

    redirect('/admin/messages.php');
}

$flash = get_flash();
$dbError = null;
$messages = [];
$unreadCount = 0;

try {
    $messages = get_all_messages();
    foreach ($messages as $m) {
        if (empty($m['is_read'])) {
            $unreadCount++;
        }
    }
} catch (Throwable $e) {
    $dbError = 'Impossible de joindre la base de données PostgreSQL.';
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Administration — Messages</title>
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
        <h1>
          Messages
          <?php if ($unreadCount > 0): ?>
            <span class="tag-pf" style="font-size: 0.78rem; margin-left: 0.5rem; vertical-align: middle;">
              <?php echo (int) $unreadCount; ?> non lu<?php echo $unreadCount > 1 ? 's' : ''; ?>
            </span>
          <?php endif; ?>
        </h1>
      </div>
      <div style="display: flex; flex-wrap: wrap; gap: 0.65rem;">
        <a href="/admin/index.php" class="btn-ghost-pf btn-sm-pf">
          <i class="bi bi-folder2-open"></i> Projets
        </a>
        <a href="/admin/resume.php" class="btn-ghost-pf btn-sm-pf">
          <i class="bi bi-file-earmark-person"></i> Résumé / CV
        </a>
        <a href="/admin/about.php" class="btn-ghost-pf btn-sm-pf">
          <i class="bi bi-person-badge"></i> À propos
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

    <?php if (empty($messages)): ?>
      <div class="pf-card" style="text-align: center; color: var(--text-dim);">
        Aucun message reçu pour le moment.
      </div>
    <?php else: ?>
      <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <?php foreach ($messages as $msg): ?>
          <?php
            $isRead = !empty($msg['is_read']);
            $dateFormatted = '';
            if (!empty($msg['created_at'])) {
                try {
                    $dt = new DateTimeImmutable((string) $msg['created_at']);
                    $dateFormatted = $dt->format('d/m/Y à H:i');
                } catch (Throwable $e) {
                    $dateFormatted = (string) $msg['created_at'];
                }
            }
          ?>
          <article class="pf-card<?php echo !$isRead ? ' pf-card-accent' : ''; ?>">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 0.75rem; margin-bottom: 0.85rem;">
              <div>
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                  <h2 style="margin: 0; font-size: 1.08rem; color: var(--text);"><?php echo e($msg['subject']); ?></h2>
                  <?php if (!$isRead): ?>
                    <span class="tag-pf" style="font-size: 0.68rem;">Non lu</span>
                  <?php else: ?>
                    <span class="tag-pf tag-neutral" style="font-size: 0.68rem;">Lu</span>
                  <?php endif; ?>
                </div>
                <div style="font-size: 0.86rem; color: var(--text-muted);">
                  <strong style="color: var(--text);"><?php echo e($msg['sender_name']); ?></strong>
                  <?php if (!empty($msg['company'])): ?>
                    — <?php echo e($msg['company']); ?>
                  <?php endif; ?>
                  · <a href="mailto:<?php echo e($msg['sender_email']); ?>"><?php echo e($msg['sender_email']); ?></a>
                </div>
              </div>
              <span class="timeline-date"><?php echo e($dateFormatted); ?></span>
            </div>

            <div style="padding: 1rem; background: rgba(255,255,255,0.03); border: 1px solid var(--border); border-radius: var(--radius-sm); color: var(--text-muted); font-size: 0.93rem; white-space: pre-wrap; margin-bottom: 1rem;"><?php echo e($msg['message']); ?></div>

            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
              <form method="POST" action="/admin/messages.php" style="margin: 0;">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
                <input type="hidden" name="action" value="<?php echo $isRead ? 'mark_unread' : 'mark_read'; ?>">
                <input type="hidden" name="id" value="<?php echo (int) $msg['id']; ?>">
                <button type="submit" class="btn-secondary-pf btn-sm-pf">
                  <i class="bi bi-<?php echo $isRead ? 'envelope' : 'check2-circle'; ?>"></i>
                  <?php echo $isRead ? 'Marquer non lu' : 'Marquer comme lu'; ?>
                </button>
              </form>

              <form method="POST" action="/admin/messages.php" style="margin: 0;" onsubmit="return confirm('Supprimer définitivement ce message ?');">
                <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?php echo (int) $msg['id']; ?>">
                <button type="submit" class="btn-danger-pf btn-sm-pf">
                  <i class="bi bi-trash"></i> Supprimer
                </button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
