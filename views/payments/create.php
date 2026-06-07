<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../controllers/PaymentController.php';

$contractId = Security::sanitizeInt($_GET['contract_id'] ?? null);
if (!$contractId) {
    header('Location: /views/contracts/list.php');
    exit;
}

// Routing: panggil controller untuk siapkan data
(new PaymentController())->showForm($contractId);
