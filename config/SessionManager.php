<?php
/**
 * Session Manager - Secure Session Handling
 * Anti session hijacking, timeout, fingerprinting
 */
class SessionManager
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => SESSION_SECURE,
            'httponly' => SESSION_HTTPONLY,
            'samesite' => SESSION_SAMESITE,
        ]);

        session_start();

        // Regenerate session ID setiap request untuk mencegah fixation
        if (empty($_SESSION['_initiated'])) {
            session_regenerate_id(true);
            $_SESSION['_initiated']  = true;
            $_SESSION['_created_at'] = time();
            $_SESSION['_fingerprint']= self::fingerprint();
        }

        // Validasi fingerprint (anti session hijacking)
        if ($_SESSION['_fingerprint'] !== self::fingerprint()) {
            self::destroy();
            http_response_code(401);
            header('Location: /login.php?err=session_invalid');
            exit;
        }

        // Timeout inactivity
        if (isset($_SESSION['_last_activity'])) {
            if (time() - $_SESSION['_last_activity'] > SESSION_LIFETIME) {
                self::destroy();
                header('Location: /login.php?err=timeout');
                exit;
            }
        }
        $_SESSION['_last_activity'] = time();
    }

    private static function fingerprint(): string
    {
        return hash('sha256',
            ($_SERVER['HTTP_USER_AGENT'] ?? '') .
            ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') .
            (defined('APP_ENV') ? APP_ENV : '')
        );
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }

    public static function setUser(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role_name'];
        $_SESSION['role_id']   = (int)$user['role_id'];
        $_SESSION['full_name'] = $user['full_name'];
        if (!empty($user['supplier_id'])) $_SESSION['supplier_id']    = (int)$user['supplier_id'];
        if (!empty($user['distributor_id'])) $_SESSION['distributor_id'] = (int)$user['distributor_id'];
    }

    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function requireAuth(): void
    {
        if (!self::isLoggedIn()) {
            header('Location: /login.php');
            exit;
        }
    }

    public static function requireRole(string ...$roles): void
    {
        self::requireAuth();
        if (!in_array($_SESSION['role'], $roles, true)) {
            http_response_code(403);
            include BASE_PATH . '/views/errors/403.php';
            exit;
        }
    }
}
