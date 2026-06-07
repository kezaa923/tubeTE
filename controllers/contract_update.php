<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/ContractController.php';

// Endpoint untuk POST update contract
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$id = Security::sanitizeInt($_GET['id'] ?? null);
if (!$id) {
    http_response_code(400);
    exit;
}

(new ContractController())->update($id);
