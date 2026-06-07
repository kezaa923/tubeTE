<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../controllers/ContractController.php';

// Routing: panggil controller, controller siapkan data, lalu include view
(new ContractController())->index();
