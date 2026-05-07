<?php

declare(strict_types=1);

function sga_render_header(string $title, string $baseUrl = ''): void
{
    $baseUrl = rtrim($baseUrl, '/');
    $baseUrl = $baseUrl === '' ? '' : $baseUrl . '/';
    ?>
    <!doctype html>
    <html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="<?= htmlspecialchars($baseUrl . 'assets/styles.css', ENT_QUOTES, 'UTF-8'); ?>" rel="stylesheet">
    </head>
    <body class="bg-body-tertiary">
        <nav class="navbar navbar-expand-lg bg-white border-bottom mb-4">
            <div class="container">
                <a class="navbar-brand fw-bold" href="<?= htmlspecialchars($baseUrl . 'index.php', ENT_QUOTES, 'UTF-8'); ?>">SGA - Gestion Auditoires</a>
                <div class="navbar-nav">
                    <a class="nav-link" href="<?= htmlspecialchars($baseUrl . 'index.php', ENT_QUOTES, 'UTF-8'); ?>">Planning</a>
                    <a class="nav-link" href="<?= htmlspecialchars($baseUrl . 'admin/config.php', ENT_QUOTES, 'UTF-8'); ?>">Configuration</a>
                    <a class="nav-link" href="<?= htmlspecialchars($baseUrl . 'admin/supprimercours.php', ENT_QUOTES, 'UTF-8'); ?>">Gestion Cours</a>
                    <a class="nav-link" href="<?= htmlspecialchars($baseUrl . 'admin/edit_planning.php', ENT_QUOTES, 'UTF-8'); ?>">Edition manuelle</a>
                    <a class="nav-link" href="<?= htmlspecialchars($baseUrl . 'admin/diagnostic.php', ENT_QUOTES, 'UTF-8'); ?>">Diagnostic</a>
                </div>
                <?php
                if (session_status() !== PHP_SESSION_ACTIVE) {
                    @session_start();
                }
                $loggedIn = $_SESSION['admin_logged_in'] ?? false;
                ?>
                <?php if ($loggedIn === true): ?>
                    <div class="ms-auto">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($baseUrl . 'admin/logout.php', ENT_QUOTES, 'UTF-8'); ?>">Admin: deconnexion</a>
                    </div>
                <?php endif; ?>
            </div>
        </nav>
        <main class="container pb-5">
    <?php
}

function sga_render_footer(): void
{
    ?>
        </main>
    </body>
    </html>
    <?php
}
