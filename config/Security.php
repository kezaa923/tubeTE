<?php
/**
 * Security Helper
 * Berisi: CSRF, sanitasi, enkripsi, output encoding, rate limiting
 */
class Security
{
    // -------------------------------------------------------
    // CSRF Token
    // -------------------------------------------------------
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        $token = self::csrfToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verifyCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            AuditLog::write(null, 'CSRF_VIOLATION', 'security', null, 'failure', ['uri' => $_SERVER['REQUEST_URI']]);
            http_response_code(403);
            die(json_encode(['error' => 'Invalid CSRF token']));
        }
    }

    // -------------------------------------------------------
    // Output Encoding (XSS Prevention)
    // -------------------------------------------------------
     public static function e(?string $str): string  // Ubah: string -> ?string (nullable)
    {
        if ($str === null) {
            return '';  // atau return '-'
        }
        return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    // -------------------------------------------------------
    // Input Sanitization
    // -------------------------------------------------------
    public static function sanitizeString(string $input, int $maxLen = 255): string
    {
        $input = trim($input);
        $input = stripslashes($input);
        $input = strip_tags($input);
        return mb_substr($input, 0, $maxLen);
    }

    public static function sanitizeInt(mixed $input): ?int
    {
        $filtered = filter_var($input, FILTER_VALIDATE_INT);
        return ($filtered !== false) ? (int)$filtered : null;
    }

    public static function sanitizeDecimal(mixed $input): ?float
    {
        $filtered = filter_var($input, FILTER_VALIDATE_FLOAT);
        return ($filtered !== false) ? (float)$filtered : null;
    }

    public static function sanitizeEmail(string $email): ?string
    {
        $email = filter_var(trim($email), FILTER_VALIDATE_EMAIL);
        return $email !== false ? $email : null;
    }

    // -------------------------------------------------------
    // URL Validation (SSRF Prevention)
    // -------------------------------------------------------
    public static function validateUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) return false;

        $parsed = parse_url($url);
        if (!$parsed || !isset($parsed['scheme'], $parsed['host'])) return false;

        // Hanya izinkan HTTPS
        if (!in_array(strtolower($parsed['scheme']), ['https'], true)) return false;

        $host = strtolower($parsed['host']);

        // Blocklist: localhost & internal network
        $blocklist = [
            'localhost', '127.0.0.1', '::1', '0.0.0.0',
            '169.254.', '10.', '172.16.', '172.17.', '172.18.',
            '172.19.', '172.20.', '172.21.', '172.22.', '172.23.',
            '172.24.', '172.25.', '172.26.', '172.27.', '172.28.',
            '172.29.', '172.30.', '172.31.', '192.168.',
        ];
        foreach ($blocklist as $blocked) {
            if (str_starts_with($host, $blocked) || $host === $blocked) return false;
        }

        // Allowlist domain (isi sesuai kebutuhan)
        $allowlist = ['contractmgmt.id', 'api.contractmgmt.id'];
        foreach ($allowlist as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.' . $allowed)) return true;
        }

        return false;
    }

    // -------------------------------------------------------
    // Enkripsi / Dekripsi (AES-256-CBC)
    // -------------------------------------------------------
    public static function encrypt(string $plaintext): string
    {
        $iv  = random_bytes(16);
        $enc = openssl_encrypt($plaintext, ENCRYPT_ALGO, ENCRYPT_KEY, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $enc);
    }

    public static function decrypt(string $ciphertext): string|false
    {
        $raw = base64_decode($ciphertext);
        if ($raw === false || strlen($raw) < 16) return false;
        $iv  = substr($raw, 0, 16);
        $enc = substr($raw, 16);
        return openssl_decrypt($enc, ENCRYPT_ALGO, ENCRYPT_KEY, OPENSSL_RAW_DATA, $iv);
    }

    // -------------------------------------------------------
    // Rate Limiting
    // -------------------------------------------------------
    public static function checkRateLimit(string $identifier, string $action, int $maxAttempts, int $windowSeconds): bool
    {
        $pdo = Database::getInstance();
        $now = new DateTime();

        // Bersihkan entri kedaluwarsa
        $pdo->prepare("DELETE FROM rate_limits WHERE window_end < NOW()")->execute();

        $stmt = $pdo->prepare(
            "SELECT attempts, window_end FROM rate_limits WHERE identifier = ? AND action = ?"
        );
        $stmt->execute([$identifier, $action]);
        $row = $stmt->fetch();

        if (!$row) {
            $windowEnd = (clone $now)->modify("+{$windowSeconds} seconds")->format('Y-m-d H:i:s');
            $pdo->prepare(
                "INSERT INTO rate_limits (identifier, action, attempts, window_end) VALUES (?,?,1,?)"
            )->execute([$identifier, $action, $windowEnd]);
            return true;
        }

        if ($row['attempts'] >= $maxAttempts) return false;

        $pdo->prepare(
            "UPDATE rate_limits SET attempts = attempts + 1 WHERE identifier = ? AND action = ?"
        )->execute([$identifier, $action]);
        return true;
    }

    // -------------------------------------------------------
    // Content Security Policy Headers
    // -------------------------------------------------------
    public static function setSecurityHeaders(): void
    {
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: DENY");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
        header("Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' https://cdn.jsdelivr.net; "
            . "style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
            . "font-src 'self' https://cdn.jsdelivr.net; "
            . "img-src 'self' data:; "
            . "connect-src 'self'; "
            . "frame-ancestors 'none'");
    }
}
