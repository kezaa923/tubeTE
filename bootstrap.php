<?php
/**
 * Bootstrap - Loader utama
 * Di-include oleh semua halaman PHP
 */

// Error reporting (matikan di production)
if (getenv('APP_ENV') === 'production') {
    error_reporting(0);
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Load konfigurasi
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/AuditLog.php';
require_once __DIR__ . '/config/Security.php';
require_once __DIR__ . '/config/SessionManager.php';

// Mulai sesi
SessionManager::start();

// Security Headers
Security::setSecurityHeaders();
