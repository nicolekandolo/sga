<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$messages = [];
$next = sga_safe_string($_GET['next'] ?? 'config.php');
$next = $next === '' ? 'config.php' : $next;
$allowedNext = ['config.php', 'edit_planning.php', 'diagnostic.php'];
if (!in_array($next, $allowedNext, true)) {
    $next = 'config.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!sga_csrf_validate($csrf)) {
        $messages[] = ['type' => 'danger', 'text' => 'Session invalide (CSRF). Recharge la page.'];
    } else {
        $password = (string) ($_POST['password'] ?? '');
        if (hash_equals(sga_admin_password(), $password)) {
            $_SESSION['admin_logged_in'] = true;
            header('Location: ' . $next);
            exit;
        }
        $messages[] = ['type' => 'danger', 'text' => 'Mot de passe incorrect.'];
    }
}

sga_render_header('Connexion admin - SGA', '..');
?>

<h1 class="h3 mb-4">Connexion administration</h1>

<?php foreach ($messages as $m): ?>
    <div class="alert alert-<?= htmlspecialchars($m['type'], ENT_QUOTES, 'UTF-8'); ?>">
        <?= htmlspecialchars($m['text'], ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endforeach; ?>

<div class="card card-soft p-3" style="max-width: 520px;">
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(sga_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
        <div class="mb-3">
            <label class="form-label" for="password">Mot de passe admin</label>
            <input class="form-control" type="password" id="password" name="password" required autofocus>
            <div class="form-text">Par defaut: <code>admin</code> (a changer via <code>admin/config.local.php</code>).</div>
        </div>
        <button class="btn btn-primary" type="submit">Se connecter</button>
        <a class="btn btn-link" href="<?= htmlspecialchars('../index.php', ENT_QUOTES, 'UTF-8'); ?>">Retour</a>
    </form>
</div>

<?php
sga_render_footer();

