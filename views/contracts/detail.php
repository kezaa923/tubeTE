<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../controllers/ContractController.php';

$id = Security::sanitizeInt($_GET['id'] ?? null);
if (!$id) {
    header('Location: /views/contracts/list.php');
    exit;
}

// Routing: panggil controller untuk siapkan data
(new ContractController())->show($id);
