<?php
require_once __DIR__ . '/../bootstrap.php';

class PaymentController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // -------------------------------------------------------
    // Form Pembayaran (GET)
    // -------------------------------------------------------
    public function showForm(int $contractId): void
    {
        SessionManager::requireRole('distributor', 'admin');

        $contract = $this->getContractForPayment($contractId);
        if (!$contract) {
            http_response_code(403);
            include BASE_PATH . '/views/errors/403.php';
            exit;
        }

        // Business Logic: hanya kontrak aktif boleh dibayar
        if ($contract['status'] !== 'active') {
            $_SESSION['flash_error'] = 'Pembayaran hanya dapat dilakukan untuk kontrak berstatus AKTIF.';
            header('Location: /views/contracts/show.php?id=' . $contractId);
            exit;
        }

        $csrfField = Security::csrfField();
        include BASE_PATH . '/views/payments/form.php';
    }

    // -------------------------------------------------------
    // Proses Pembayaran (POST)
    // -------------------------------------------------------
    public function process(): void
    {
        SessionManager::requireRole('distributor', 'admin');
        Security::verifyCsrf();

        $contractId    = Security::sanitizeInt($_POST['contract_id'] ?? null);
        $rawAmount     = $_POST['amount'] ?? '0';
        $paymentMethod = Security::sanitizeString($_POST['payment_method'] ?? '', 20);
        $referenceNo   = Security::sanitizeString($_POST['reference_no'] ?? '', 100);
        $idempotencyKey = Security::sanitizeString($_POST['idempotency_key'] ?? '', 64);

        if (!$contractId || empty($idempotencyKey)) {
            $this->jsonError('Data tidak lengkap');
        }

        // *** Security: Validasi nilai di SERVER SIDE ***
        // Tidak percaya nilai yang dikirim dari form
        $contract = $this->getContractForPayment($contractId);
        if (!$contract) {
            AuditLog::write($_SESSION['user_id'], 'PAYMENT_IDOR', 'payment', $contractId, 'failure');
            $this->jsonError('Kontrak tidak ditemukan atau akses ditolak');
        }

        // Business Logic: kontrak harus active & signed
        if ($contract['status'] !== 'active' || empty($contract['signed_at'])) {
            AuditLog::write($_SESSION['user_id'], 'PAYMENT_INVALID_STATUS', 'payment', $contractId, 'failure',
                ['status' => $contract['status']]);
            $this->jsonError('Pembayaran tidak dapat dilakukan: kontrak belum aktif/ditandatangani');
        }

        // *** Anti Parameter Tampering: Hitung amount dari DB ***
        // Pembayaran hanya boleh 50% dari nilai kontrak per termin
        // (aturan bisnis bisa disesuaikan)
        $maxPayment    = round($contract['value'] * 0.5, 2);
        $requestAmount = Security::sanitizeDecimal($rawAmount);

        if ($requestAmount === null || $requestAmount <= 0 || $requestAmount > $maxPayment) {
            AuditLog::write($_SESSION['user_id'], 'PAYMENT_AMOUNT_TAMPER', 'payment', $contractId, 'failure',
                ['requested' => $rawAmount, 'max_allowed' => $maxPayment]);
            $this->jsonError('Nominal pembayaran tidak valid (maks 50% nilai kontrak: Rp ' . number_format($maxPayment, 0, ',', '.') . ')');
        }

        // *** Anti Duplicate Payment (Idempotency Key) ***
        $stmtCheck = $this->db->prepare("SELECT id FROM payments WHERE idempotency_key = ?");
        $stmtCheck->execute([$idempotencyKey]);
        if ($stmtCheck->fetch()) {
            $this->jsonError('Pembayaran sudah pernah diproses (duplicate request)');
        }

        // Validasi metode pembayaran
        $allowedMethods = ['transfer', 'virtual_account', 'e_wallet'];
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            $this->jsonError('Metode pembayaran tidak valid');
        }

        // Generate kode pembayaran unik
        $paymentCode = 'PAY-' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO payments
                    (contract_id, paid_by, payment_code, amount, payment_method, reference_no, status, paid_at, idempotency_key)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW(), ?)"
            );
            $stmt->execute([
                $contractId,
                $_SESSION['user_id'],
                $paymentCode,
                $requestAmount,
                $paymentMethod,
                $referenceNo,
                $idempotencyKey,
            ]);
            $paymentId = (int)$this->db->lastInsertId();

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            error_log('[PAYMENT ERROR] ' . $e->getMessage());
            $this->jsonError('Gagal menyimpan pembayaran');
        }

        AuditLog::write($_SESSION['user_id'], 'PAYMENT_SUBMITTED', 'payment', $paymentId, 'success', [
            'contract_id' => $contractId,
            'amount'      => $requestAmount,
            'code'        => $paymentCode,
        ]);

        echo json_encode([
            'success'      => true,
            'payment_code' => Security::e($paymentCode),
            'message'      => 'Pembayaran berhasil disubmit, menunggu verifikasi admin.',
        ]);
        exit;
    }

    // -------------------------------------------------------
    // Verifikasi Pembayaran (Admin Only)
    // -------------------------------------------------------
    public function verify(int $paymentId): void
    {
        SessionManager::requireRole('admin');
        Security::verifyCsrf();

        $status = Security::sanitizeString($_POST['status'] ?? '', 20);
        if (!in_array($status, ['verified', 'rejected'], true)) {
            $this->jsonError('Status tidak valid');
        }

        $stmt = $this->db->prepare(
            "UPDATE payments
             SET status = ?, verified_at = NOW(), verified_by = ?
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$status, $_SESSION['user_id'], $paymentId]);

        if ($stmt->rowCount() === 0) {
            $this->jsonError('Pembayaran tidak ditemukan atau sudah diproses');
        }

        AuditLog::write($_SESSION['user_id'], 'PAYMENT_VERIFY', 'payment', $paymentId, 'success', ['status' => $status]);
        echo json_encode(['success' => true, 'message' => 'Pembayaran berhasil di' . $status]);
        exit;
    }

    // -------------------------------------------------------
    // Helper
    // -------------------------------------------------------
    private function getContractForPayment(int $contractId): array|false
    {
        $role          = $_SESSION['role'];
        $distributorId = $_SESSION['distributor_id'] ?? null;

        $params = [$contractId];
        $sql = "SELECT c.* FROM contracts c WHERE c.id = ?";

        if ($role === 'distributor') {
            $sql    .= " AND c.distributor_id = ?";
            $params[] = $distributorId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    private function jsonError(string $msg): never
    {
        http_response_code(400);
        echo json_encode(['error' => Security::e($msg)]);
        exit;
    }
}
