<?php
// Root redirect
require_once __DIR__ . '/bootstrap.php';

if (SessionManager::isLoggedIn()) {
    header('Location: /views/dashboard/index.php');
} else {
    header('Location: /login.php');
}
exit;
