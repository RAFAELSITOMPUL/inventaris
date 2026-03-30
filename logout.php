<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    logActivity($pdo, 'LOGOUT', 'users', $_SESSION['user_id']);
    session_unset();
    session_destroy();
}

header('Location: ' . BASE_URL . 'login.php');
exit;
