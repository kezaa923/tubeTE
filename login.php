<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/controllers/AuthController.php';

$auth = new AuthController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth->processLogin();
} else {
    $auth->showLogin();
}
