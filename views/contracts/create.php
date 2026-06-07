<?php
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../controllers/ContractController.php';

// Routing: panggil controller untuk tampilkan form create
(new ContractController())->create();
