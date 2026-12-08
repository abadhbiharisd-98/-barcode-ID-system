<?php
/**
 * Root landing redirect using direct file routing
 * Prevents Apache directory trailing-slash redirect issues behind Render reverse proxy.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['login_id']) && !empty($_SESSION['login_id'])) {
    header('Location: tracking/tracking/index.php?page=home');
    exit;
}

header('Location: tracking/tracking/login.php');
exit;
