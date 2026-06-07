<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/ContractController.php';

header('Content-Type: application/json');

$contractId = Security::sanitizeInt($_POST['contract_id'] ?? null);
if (!$contractId) {
    http_response_code(400);
    echo json_encode(['error' => 'Contract ID tidak valid']);
    exit;
}

(new ContractController())->uploadFile($contractId);
