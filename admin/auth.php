<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

function sga_admin_password(): string
{
    // Permet de surcharger sans committer de secret
    $local = __DIR__ . '/config.local.php';
    if (file_exists($local)) {
        /** @noinspection PhpIncludeInspection */
        require_once $local;
    }

    if (defined('SGA_ADMIN_PASSWORD') && is_string(constant('SGA_ADMIN_PASSWORD')) && constant('SGA_ADMIN_PASSWORD') !== '') {
        return (string) constant('SGA_ADMIN_PASSWORD');
    }

    // Valeur par defaut (a changer en prod)
    return 'admin';
}

function sga_admin_require_login(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $loggedIn = $_SESSION['admin_logged_in'] ?? false;
    if ($loggedIn !== true) {
        $next = basename((string) ($_SERVER['PHP_SELF'] ?? 'config.php'));
        header('Location: login.php?next=' . urlencode($next));
        exit;
    }
}

