<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/ContractController.php';

// Endpoint untuk POST create contract
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

(new ContractController())->store();
