<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/ContractController.php';

$fileId = Security::sanitizeInt($_GET['file_id'] ?? null);
if (!$fileId) {
    http_response_code(400);
    echo 'Parameter tidak valid';
    exit;
}

(new ContractController())->downloadFile($fileId);
