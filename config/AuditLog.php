<?php
/**
 * Audit Log Writer
 * Mencatat seluruh aktivitas penting ke tabel audit_logs
 */
class AuditLog
{
    public static function write(
        ?int   $userId,
        string $action,
        string $module,
        ?int   $targetId = null,
        string $status   = 'success',
        array  $detail   = []
    ): void {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                "INSERT INTO audit_logs
                    (user_id, action, module, target_id, ip_address, user_agent, request_uri, status, detail)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $userId,
                strtoupper($action),
                $module,
                $targetId,
                self::getIp(),
                mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300),
                mb_substr($_SERVER['REQUEST_URI']     ?? '', 0, 500),
                $status,
                !empty($detail) ? json_encode($detail) : null,
            ]);
        } catch (Throwable $e) {
            error_log('[AUDIT ERROR] ' . $e->getMessage());
        }
    }

    private static function getIp(): string
    {
        foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
            }
        }
        return '0.0.0.0';
    }
}
