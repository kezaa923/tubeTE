<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/PaymentController.php';

header('Content-Type: application/json');

(new PaymentController())->process();
