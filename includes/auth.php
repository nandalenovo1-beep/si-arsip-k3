
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin()
{
     if (!isset($_SESSION['user'])) {
        header("Location: /si-arsip-k3/login.php");
        exit;
    }
}

function requireRole($role)
{
    requireLogin();

    if ($_SESSION['user']['role'] !== $role) {
        http_response_code(403);
        exit("Anda tidak memiliki akses ke halaman ini.");
    }
}
