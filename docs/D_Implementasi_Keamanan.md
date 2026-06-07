# D. IMPLEMENTASI KEAMANAN (OWASP Top 10 + SSDLC)

---

## 1. Payment Manipulation & Parameter Tampering

### Celah yang Ditutup
Penyerang mengubah nilai `amount` di form HTML atau via Burp Suite menjadi nilai kecil (misal Rp 1) sebelum dikirim ke server.

### Implementasi Mitigasi

```php
// controllers/PaymentController.php — processPayment()

// ❌ RENTAN (jangan lakukan ini):
$amount = $_POST['amount'];  // Nilai bisa dimanipulasi!
$db->insert('payments', ['amount' => $amount]);

// ✅ AMAN — Nilai diambil dari DATABASE, bukan dari POST:
$contract = $this->getContractForPayment($contractId);
$maxPayment = round($contract['value'] * 0.5, 2);  // Dari DB

$requestAmount = Security::sanitizeDecimal($_POST['amount']);
if ($requestAmount === null || $requestAmount <= 0 || $requestAmount > $maxPayment) {
    // Tolak dan log sebagai PAYMENT_AMOUNT_TAMPER
    AuditLog::write($userId, 'PAYMENT_AMOUNT_TAMPER', 'payment', $contractId, 'failure');
    return jsonError('Nominal tidak valid');
}
```

---

## 2. Business Logic Flaws

### 2a. Pembayaran Sebelum Kontrak Aktif

```php
// Cek status kontrak dari DB — bukan dari POST
if ($contract['status'] !== 'active' || empty($contract['signed_at'])) {
    return jsonError('Kontrak belum aktif/ditandatangani');
}
```

### 2b. Pembayaran Ganda (Anti-Duplicate via Idempotency Key)

```php
// Form membuat idempotency_key unik setiap kali dibuka
$idempotencyKey = bin2hex(random_bytes(16));  // Di view

// Controller cek sebelum INSERT
$stmtCheck = $db->prepare("SELECT id FROM payments WHERE idempotency_key = ?");
$stmtCheck->execute([$idempotencyKey]);
if ($stmtCheck->fetch()) {
    return jsonError('Pembayaran sudah pernah diproses (duplicate request)');
}

// Database: UNIQUE KEY pada idempotency_key
// Sebagai second line of defense
```

---

## 3. Insecure Direct Object Reference (IDOR) Prevention

### Celah
User mengubah parameter `?id=1` di URL menjadi `?id=2` untuk mengakses kontrak milik orang lain.

### Implementasi Object Level Authorization

```php
// ContractController::getContractWithOwnershipCheck()
private function getContractWithOwnershipCheck(int $contractId): array|false
{
    $contract = $this->db->prepare("SELECT * FROM contracts WHERE id = ?");
    $contract->execute([$contractId]);
    $contract = $contract->fetch();

    if (!$contract) return false;

    // Validasi kepemilikan berdasarkan ROLE dari session (bukan dari input)
    $role = $_SESSION['role'];  // Dari session — tidak bisa dimanipulasi
    
    if ($role === 'admin') return $contract;  // Admin: akses semua
    
    if ($role === 'supplier' && $_SESSION['supplier_id'] === (int)$contract['supplier_id'])
        return $contract;
    
    if ($role === 'distributor' && $_SESSION['distributor_id'] === (int)$contract['distributor_id'])
        return $contract;
    
    // Jika tidak ada yang cocok: IDOR attempt → log & return false
    AuditLog::write($_SESSION['user_id'], 'VIEW_CONTRACT', 'contract', $contractId, 'failure',
        ['reason' => 'IDOR_ATTEMPT']);
    return false;
}
```

---

## 4. RBAC (Role-Based Access Control)

```php
// config/SessionManager.php
public static function requireRole(string ...$roles): void
{
    self::requireAuth();  // Pastikan sudah login
    
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        include BASE_PATH . '/views/errors/403.php';
        exit;
    }
}

// Penggunaan di setiap endpoint:
SessionManager::requireRole('admin');                    // Hanya admin
SessionManager::requireRole('distributor', 'admin');     // Admin atau distributor
SessionManager::requireRole('admin', 'supplier');        // Admin atau supplier
```

---

## 5. SSRF Prevention

```php
// config/Security.php — validateUrl()
public static function validateUrl(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    
    $parsed = parse_url($url);
    
    // Hanya HTTPS
    if (strtolower($parsed['scheme']) !== 'https') return false;
    
    $host = strtolower($parsed['host']);
    
    // Blocklist: localhost & private network ranges
    $blocklist = [
        'localhost', '127.0.0.1', '::1', '0.0.0.0',
        '169.254.',  // APIPA / AWS metadata
        '10.',       // RFC1918
        '172.16.', '172.17.', ... '172.31.',
        '192.168.',
    ];
    foreach ($blocklist as $b) {
        if (str_starts_with($host, $b)) return false;
    }
    
    // Allowlist: hanya domain yang diizinkan
    $allowlist = ['contractmgmt.id', 'api.contractmgmt.id'];
    foreach ($allowlist as $a) {
        if ($host === $a || str_ends_with($host, '.' . $a)) return true;
    }
    
    return false;
}
```

---

## 6. XSS Prevention

### Output Encoding

```php
// Semua output ke HTML menggunakan Security::e()
echo Security::e($user_input);

// Implementasi:
public static function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// Contoh penggunaan di view:
<td><?= Security::e($contract['title']) ?></td>
<span><?= Security::e($user['full_name']) ?></span>
```

### Content Security Policy Header

```php
// config/Security.php — setSecurityHeaders()
header("Content-Security-Policy: 
    default-src 'self'; 
    script-src 'self' https://cdn.jsdelivr.net;
    style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline';
    img-src 'self' data:;
    frame-ancestors 'none'");
```

### JavaScript: Tidak ada innerHTML dari input user

```javascript
// ❌ RENTAN:
element.innerHTML = userInput;

// ✅ AMAN:
function escHtml(str) {
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(String(str)));
    return div.innerHTML;
}
element.textContent = userInput;  // Atau gunakan textContent
```

---

## 7. Authentication & Session Management

### Password Hashing (bcrypt)

```php
// Saat registrasi/create user:
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

// Saat verifikasi login:
if (!password_verify($inputPassword, $storedHash)) {
    // Login gagal
}
// ✅ password_verify() timing-safe secara otomatis
```

### Session Security

```php
// config/SessionManager.php
session_set_cookie_params([
    'lifetime' => 0,          // Session cookie (hilang saat browser tutup)
    'path'     => '/',
    'secure'   => true,       // Hanya HTTPS (aktifkan di produksi)
    'httponly' => true,       // Tidak dapat diakses JavaScript
    'samesite' => 'Strict',   // Anti CSRF
]);

// Session Regeneration (anti session fixation)
session_regenerate_id(true);

// Session Fingerprinting (anti hijacking)
$fingerprint = hash('sha256', $userAgent . $acceptLanguage);
if ($_SESSION['_fingerprint'] !== $fingerprint) {
    SessionManager::destroy();  // Hancurkan session mencurigakan
}

// Timeout inaktivitas
if (time() - $_SESSION['_last_activity'] > SESSION_LIFETIME) {
    SessionManager::destroy();
    header('Location: /login.php?err=timeout');
}
```

---

## 8. SQL Injection Prevention

```php
// ❌ RENTAN:
$query = "SELECT * FROM users WHERE username = '$username'";

// ✅ AMAN — Prepared Statement:
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);

// Konfigurasi PDO (Database.php):
PDO::ATTR_EMULATE_PREPARES => false,  // Force native prepared statements
// Dengan ini, parameter TIDAK PERNAH di-interpolasi ke query string
```

---

## 9. File Upload Security

```php
// controllers/ContractController.php — uploadFile()

// 1. Validasi ekstensi
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
if (!in_array($ext, ['pdf','jpg','jpeg','png'], true)) {
    return error('Ekstensi tidak diizinkan');
}

// 2. Validasi MIME type via finfo (server-side, tidak percaya browser)
$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeReal = finfo_file($finfo, $tmpPath);  // Dari konten file, bukan header
finfo_close($finfo);

if (!in_array($mimeReal, ['application/pdf','image/jpeg','image/png'], true)) {
    return error('MIME type tidak valid');
}

// 3. Rename file acak (mencegah path traversal & file enumeration)
$storedName = bin2hex(random_bytes(16)) . '.' . $ext;
// Contoh: "a3f2c1d9e4b5a6f7..." — tidak bisa ditebak

// 4. Simpan di direktori privat (di luar webroot atau dilindungi .htaccess)
$targetPath = UPLOAD_PATH . '/' . $contractId . '/' . $storedName;
// UPLOAD_PATH = BASE_PATH . '/private/uploads'

// 5. Validasi ukuran
if ($file['size'] > MAX_UPLOAD_SIZE) {  // 5MB
    return error('File terlalu besar');
}

// 6. Cek integritas (checksum)
$checksum = hash_file('sha256', $targetPath);
// Disimpan di DB untuk verifikasi saat download

// .htaccess di private/uploads/:
// Order Deny,Allow
// Deny from all
```

---

## 10. HTTPS & Data in Transit

### Konfigurasi .htaccess

```apache
# Force HTTPS (aktifkan di produksi dengan SSL)
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

### Enkripsi Data Sensitif

```php
// config/Security.php — AES-256-CBC
public static function encrypt(string $plaintext): string
{
    $iv  = random_bytes(16);
    $enc = openssl_encrypt($plaintext, 'AES-256-CBC', ENCRYPT_KEY, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $enc);
}

// Gunakan untuk: rekening bank, NPWP, data PII
$encryptedBank = Security::encrypt($bankAccount);
// Simpan $encryptedBank ke DB
```

---

## 11. CSRF Protection

```php
// Generate token
public static function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Di setiap form:
echo Security::csrfField();
// <input type="hidden" name="csrf_token" value="...">

// Verifikasi (timing-safe comparison):
public static function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('CSRF token invalid');
    }
}
```

---

## Ringkasan OWASP Top 10 Coverage

| OWASP | Kategori | Implementasi | Status |
|-------|----------|-------------|--------|
| A01 | Broken Access Control | RBAC + IDOR validation + file access control | ✅ |
| A02 | Cryptographic Failures | bcrypt password, AES-256 enkripsi data sensitif, HTTPS | ✅ |
| A03 | Injection | Prepared Statement 100%, input sanitization | ✅ |
| A04 | Insecure Design | Business logic validation, idempotency key | ✅ |
| A05 | Security Misconfiguration | CSP, Security Headers, .htaccess, session config | ✅ |
| A06 | Vulnerable Components | Bootstrap & libs dari CDN dengan SRI integrity hash | ✅ |
| A07 | Auth Failures | bcrypt, session timeout, rate limiting, fingerprinting | ✅ |
| A08 | Software Integrity Failures | SRI untuk CDN, checksum SHA-256 untuk file upload | ✅ |
| A09 | Logging Failures | audit_logs komprehensif untuk semua aksi penting | ✅ |
| A10 | SSRF | URL validation + allowlist + blocklist private IP | ✅ |
