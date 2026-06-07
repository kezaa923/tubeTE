<?php
require_once __DIR__ . '/../bootstrap.php';

class AuthController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // -------------------------------------------------------
    // Halaman Login (GET)
    // -------------------------------------------------------
    public function showLogin(): void
    {
        if (SessionManager::isLoggedIn()) {
            header('Location: /views/dashboard/index.php');
            exit;
        }
        $error   = Security::e($_GET['err'] ?? '');
        $csrfField = Security::csrfField();
        include BASE_PATH . '/views/auth/login.php';
    }

    // -------------------------------------------------------
    // Proses Login (POST)
    // -------------------------------------------------------
    public function processLogin(): void
    {
        Security::verifyCsrf();

        $username = Security::sanitizeString($_POST['username'] ?? '', 50);
        $password = $_POST['password'] ?? '';

        // Validasi input dasar
        if (empty($username) || empty($password)) {
            $this->redirectWithError('login', 'Field tidak boleh kosong');
        }

        // Rate limiting per IP
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (!Security::checkRateLimit($ip, 'login', LOGIN_MAX_ATTEMPTS, LOGIN_LOCKOUT_MINUTES * 60)) {
            AuditLog::write(null, 'LOGIN_RATE_LIMITED', 'auth', null, 'failure', ['username' => $username]);
            $this->redirectWithError('login', 'Terlalu banyak percobaan. Coba lagi dalam ' . LOGIN_LOCKOUT_MINUTES . ' menit.');
        }

        // Ambil user dari database
        $stmt = $this->db->prepare(
            "SELECT u.*, r.name AS role_name,
                    s.id AS supplier_id,
                    d.id AS distributor_id
             FROM users u
             JOIN roles r ON r.id = u.role_id
             LEFT JOIN suppliers s ON s.user_id = u.id
             LEFT JOIN distributors d ON d.user_id = u.id
             WHERE u.username = ? AND u.is_active = 1
             LIMIT 1"
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();
      

        // Cek akun terkunci
        if ($user && !empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            AuditLog::write($user['id'], 'LOGIN_LOCKED', 'auth', null, 'failure');
            $this->redirectWithError('login', 'Akun terkunci. Hubungi administrator.');
        }

        // Verifikasi password (timing-safe dengan bcrypt)
        if (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $attempts = $user['failed_attempts'] + 1;
                $lockUntil = $attempts >= LOGIN_MAX_ATTEMPTS
                    ? date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_MINUTES * 60)
                    : null;
                $this->db->prepare(
                    "UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?"
                )->execute([$attempts, $lockUntil, $user['id']]);
            }
            AuditLog::write($user['id'] ?? null, 'LOGIN_FAILED', 'auth', null, 'failure', ['username' => $username]);
            $this->redirectWithError('login', 'Username atau password salah');
        }

        // Reset failed attempts
        $this->db->prepare(
            "UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?"
        )->execute([$user['id']]);

        // Simpan session
        SessionManager::setUser($user);

        // Simpan ke tabel sessions
        $this->db->prepare(
            "INSERT INTO sessions (id, user_id, ip_address, user_agent, last_activity)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE last_activity = ?, ip_address = ?"
        )->execute([
            session_id(), $user['id'], $ip,
            mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300),
            time(), time(), $ip
        ]);

        AuditLog::write($user['id'], 'LOGIN', 'auth', null, 'success');
        header('Location: /views/dashboard/index.php');
        exit;
    }

    // -------------------------------------------------------
    // Logout
    // -------------------------------------------------------
    public function logout(): void
    {
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
            $this->db->prepare("DELETE FROM sessions WHERE id = ?")->execute([session_id()]);
            AuditLog::write($userId, 'LOGOUT', 'auth');
        }
        SessionManager::destroy();
        header('Location: /login.php');
        exit;
    }

    private function redirectWithError(string $page, string $msg): never
    {
        header('Location: /' . $page . '.php?err=' . urlencode($msg));
        exit;
    }
}
