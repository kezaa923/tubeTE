<?php
/**
 * Konfigurasi Utama Aplikasi
 * Manajemen Kontrak Supplier & Distributor
 */

// Deteksi environment
define('APP_ENV', getenv('APP_ENV') ?: 'development');

// URL & Path
define('APP_URL',  'http://tubeste.test');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/private/uploads');
define('LOG_PATH',    BASE_PATH . '/logs');

// Session
define('SESSION_NAME',     'CMGMT_SESS');
define('SESSION_LIFETIME', 1800);        // 30 menit inactivity
define('SESSION_SECURE',   false);       // Set true jika HTTPS
define('SESSION_HTTPONLY',  true);
define('SESSION_SAMESITE',  'Strict');

// Security
define('CSRF_TOKEN_LENGTH', 32);
define('MAX_UPLOAD_SIZE',   5242880);    // 5 MB
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'image/jpeg',
    'image/png',
]);
define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png']);

// Bcrypt cost
define('BCRYPT_COST', 12);

// Rate Limiting
define('LOGIN_MAX_ATTEMPTS',  5);
define('LOGIN_LOCKOUT_MINUTES', 15);
define('API_RATE_LIMIT',      60);       // requests per minute

// Enkripsi (gunakan openssl_random_pseudo_bytes untuk produksi)
define('ENCRYPT_KEY',  getenv('ENCRYPT_KEY')  ?: 'CHANGE_THIS_32BYTE_KEY_IN_PROD!!');
define('ENCRYPT_ALGO', 'AES-256-CBC');
