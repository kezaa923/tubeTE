<?php
require_once __DIR__ . '/../bootstrap.php';

class ContractController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // -------------------------------------------------------
    // List Kontrak (dengan RBAC + IDOR Prevention)
    // -------------------------------------------------------
    public function index(): void
    {
        SessionManager::requireAuth();

        $userId   = $_SESSION['user_id'];
        $role     = $_SESSION['role'];

        if ($role === 'admin') {
            $stmt = $this->db->prepare(
                "SELECT c.*, s.company_name AS supplier_name, d.company_name AS distributor_name
                 FROM contracts c
                 JOIN suppliers s ON s.id = c.supplier_id
                 JOIN distributors d ON d.id = c.distributor_id
                 ORDER BY c.contract_number"
            );
            $stmt->execute();
        } elseif ($role === 'supplier') {
            $supplierId = $_SESSION['supplier_id'] ?? 0;
            $stmt = $this->db->prepare(
                "SELECT c.*, s.company_name AS supplier_name, d.company_name AS distributor_name
                 FROM contracts c
                 JOIN suppliers s ON s.id = c.supplier_id
                 JOIN distributors d ON d.id = c.distributor_id
                 WHERE c.supplier_id = ?
                 ORDER BY c.contract_number"
            );
            $stmt->execute([$supplierId]);
        } elseif ($role === 'distributor') {
            $distributorId = $_SESSION['distributor_id'] ?? 0;
            $stmt = $this->db->prepare(
                "SELECT c.*, s.company_name AS supplier_name, d.company_name AS distributor_name
                 FROM contracts c
                 JOIN suppliers s ON s.id = c.supplier_id
                 JOIN distributors d ON d.id = c.distributor_id
                 WHERE c.distributor_id = ?
                 ORDER BY c.contract_number"
            );
            $stmt->execute([$distributorId]);
        } else {
            http_response_code(403);
            exit;
        }

        $contracts = $stmt->fetchAll();
        AuditLog::write($userId, 'LIST_CONTRACTS', 'contract');
        include BASE_PATH . '/views/contracts/index.php';
    }

    // -------------------------------------------------------
    // Detail Kontrak - dengan validasi kepemilikan (IDOR)
    // -------------------------------------------------------
    public function show(int $id): void
    {
        SessionManager::requireAuth();

        $contract = $this->getContractWithOwnershipCheck($id);
        if (!$contract) {
            AuditLog::write($_SESSION['user_id'], 'VIEW_CONTRACT', 'contract', $id, 'failure', ['reason' => 'IDOR_OR_NOT_FOUND']);
            http_response_code(403);
            include BASE_PATH . '/views/errors/403.php';
            exit;
        }

        // Ambil file terkait
        $stmtFiles = $this->db->prepare(
            "SELECT f.id, f.original_name, f.file_size, f.mime_type, f.created_at,
                    u.full_name AS uploaded_by_name
             FROM file_uploads f
             JOIN users u ON u.id = f.uploaded_by
             WHERE f.contract_id = ? AND f.is_active = 1"
        );
        $stmtFiles->execute([$id]);
        $files = $stmtFiles->fetchAll();

        // Ambil pembayaran
        $stmtPay = $this->db->prepare(
            "SELECT p.*, u.full_name AS paid_by_name
             FROM payments p
             JOIN users u ON u.id = p.paid_by
             WHERE p.contract_id = ?
             ORDER BY p.created_at DESC"
        );
        $stmtPay->execute([$id]);
        $payments = $stmtPay->fetchAll();

        AuditLog::write($_SESSION['user_id'], 'VIEW_CONTRACT', 'contract', $id, 'success', ['contract_number' => $contract['contract_number']]);
        include BASE_PATH . '/views/contracts/show.php';
    }

    // -------------------------------------------------------
    // Form Create Kontrak (GET)
    // -------------------------------------------------------
    public function create(): void
    {
        SessionManager::requireRole('admin');

        // Ambil daftar supplier dan distributor untuk dropdown
        $suppliers = $this->db->query(
            "SELECT id, supplier_code, company_name FROM suppliers WHERE is_active = 1 ORDER BY supplier_code"
        )->fetchAll();

        $distributors = $this->db->query(
            "SELECT id, distributor_code, company_name FROM distributors WHERE is_active = 1 ORDER BY distributor_code"
        )->fetchAll();

        $pageTitle = 'Tambah Kontrak Baru';
        $csrfField = Security::csrfField();
        include BASE_PATH . '/views/contracts/create_form.php';
    }

    // -------------------------------------------------------
    // Proses Create Kontrak (POST)
    // -------------------------------------------------------
    public function store(): void
    {
        SessionManager::requireRole('admin');
        Security::verifyCsrf();

        // Validasi input
        $contractNumber = Security::sanitizeString($_POST['contract_number'] ?? '', 10);
        $supplierId     = Security::sanitizeInt($_POST['supplier_id'] ?? null);
        $distributorId  = Security::sanitizeInt($_POST['distributor_id'] ?? null);
        $title          = Security::sanitizeString($_POST['title'] ?? '', 200);
        $description    = Security::sanitizeString($_POST['description'] ?? '', 5000);
        $value          = Security::sanitizeDecimal($_POST['value'] ?? 0);
        $startDate      = Security::sanitizeString($_POST['start_date'] ?? '', 10);
        $endDate        = Security::sanitizeString($_POST['end_date'] ?? '', 10);
        $status         = Security::sanitizeString($_POST['status'] ?? 'draft', 20);

        // Validasi
        if (empty($contractNumber) || empty($supplierId) || empty($distributorId) || empty($title) || $value <= 0) {
            $_SESSION['flash_error'] = 'Data kontrak tidak lengkap';
            header('Location: /views/contracts/create.php');
            exit;
        }

        // Cek duplikat contract_number
        $stmt = $this->db->prepare("SELECT id FROM contracts WHERE contract_number = ?");
        $stmt->execute([$contractNumber]);
        if ($stmt->fetch()) {
            $_SESSION['flash_error'] = 'Nomor kontrak sudah digunakan';
            header('Location: /views/contracts/create.php');
            exit;
        }

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO contracts
                    (contract_number, supplier_id, distributor_id, title, description, value, start_date, end_date, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $contractNumber,
                $supplierId,
                $distributorId,
                $title,
                $description,
                $value,
                $startDate,
                $endDate,
                $status,
                $_SESSION['user_id']
            ]);

            $contractId = (int)$this->db->lastInsertId();
            AuditLog::write($_SESSION['user_id'], 'CREATE_CONTRACT', 'contract', $contractId, 'success', ['contract_number' => $contractNumber]);

            $_SESSION['flash_success'] = 'Kontrak berhasil dibuat';
            header('Location: /views/contracts/detail.php?id=' . $contractId);
            exit;
        } catch (Exception $e) {
            error_log('[CONTRACT CREATE ERROR] ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal membuat kontrak';
            header('Location: /views/contracts/create.php');
            exit;
        }
    }

    // -------------------------------------------------------
    // Form Edit Kontrak (GET)
    // -------------------------------------------------------
    public function edit(int $id): void
    {
        SessionManager::requireRole('admin');

        $stmt = $this->db->prepare(
            "SELECT c.* FROM contracts c WHERE c.id = ?"
        );
        $stmt->execute([$id]);
        $contract = $stmt->fetch();

        if (!$contract) {
            $_SESSION['flash_error'] = 'Kontrak tidak ditemukan';
            header('Location: /views/contracts/list.php');
            exit;
        }

        // Ambil daftar supplier dan distributor
        $suppliers = $this->db->query(
            "SELECT id, supplier_code, company_name FROM suppliers WHERE is_active = 1 ORDER BY supplier_code"
        )->fetchAll();

        $distributors = $this->db->query(
            "SELECT id, distributor_code, company_name FROM distributors WHERE is_active = 1 ORDER BY distributor_code"
        )->fetchAll();

        $pageTitle = 'Edit Kontrak — ' . Security::e($contract['contract_number']);
        $csrfField = Security::csrfField();
        include BASE_PATH . '/views/contracts/edit_form.php';
    }

    // -------------------------------------------------------
    // Proses Update Kontrak (POST)
    // -------------------------------------------------------
    public function update(int $id): void
    {
        SessionManager::requireRole('admin');
        Security::verifyCsrf();

        // Validasi input
        $supplierId    = Security::sanitizeInt($_POST['supplier_id'] ?? null);
        $distributorId = Security::sanitizeInt($_POST['distributor_id'] ?? null);
        $title         = Security::sanitizeString($_POST['title'] ?? '', 200);
        $description   = Security::sanitizeString($_POST['description'] ?? '', 5000);
        $value         = Security::sanitizeDecimal($_POST['value'] ?? 0);
        $startDate     = Security::sanitizeString($_POST['start_date'] ?? '', 10);
        $endDate       = Security::sanitizeString($_POST['end_date'] ?? '', 10);
        $status        = Security::sanitizeString($_POST['status'] ?? 'draft', 20);

        if (empty($supplierId) || empty($distributorId) || empty($title) || $value <= 0) {
            $_SESSION['flash_error'] = 'Data kontrak tidak lengkap';
            header('Location: /views/contracts/edit.php?id=' . $id);
            exit;
        }

        try {
            $stmt = $this->db->prepare(
                "UPDATE contracts
                 SET supplier_id = ?, distributor_id = ?, title = ?, description = ?,
                     value = ?, start_date = ?, end_date = ?, status = ?
                 WHERE id = ?"
            );
            $stmt->execute([
                $supplierId,
                $distributorId,
                $title,
                $description,
                $value,
                $startDate,
                $endDate,
                $status,
                $id
            ]);

            AuditLog::write($_SESSION['user_id'], 'UPDATE_CONTRACT', 'contract', $id, 'success');

            $_SESSION['flash_success'] = 'Kontrak berhasil diupdate';
            header('Location: /views/contracts/detail.php?id=' . $id);
            exit;
        } catch (Exception $e) {
            error_log('[CONTRACT UPDATE ERROR] ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal mengupdate kontrak';
            header('Location: /views/contracts/edit.php?id=' . $id);
            exit;
        }
    }

    // -------------------------------------------------------
    // Upload Dokumen Kontrak
    // -------------------------------------------------------
    public function uploadFile(int $contractId): void
    {
        SessionManager::requireRole('admin', 'supplier');
        Security::verifyCsrf();

        $contract = $this->getContractWithOwnershipCheck($contractId);
        if (!$contract) {
            http_response_code(403);
            echo json_encode(['error' => 'Akses ditolak']);
            exit;
        }

        if (!isset($_FILES['contract_file']) || $_FILES['contract_file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['error' => 'File tidak valid atau upload gagal']);
            exit;
        }

        $file     = $_FILES['contract_file'];
        $tmpPath  = $file['tmp_name'];
        $origName = Security::sanitizeString(basename($file['name']), 255);

        // Validasi ukuran
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            echo json_encode(['error' => 'Ukuran file melebihi batas 5MB']);
            exit;
        }

        // Validasi ekstensi
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
            AuditLog::write($_SESSION['user_id'], 'UPLOAD_BLOCKED', 'file', $contractId, 'failure', ['reason' => 'invalid_extension', 'ext' => $ext]);
            echo json_encode(['error' => 'Ekstensi file tidak diizinkan']);
            exit;
        }

        // Validasi MIME type dengan finfo (server-side, tidak percaya header)
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $mimeReal = finfo_file($finfo, $tmpPath);
        finfo_close($finfo);

        if (!in_array($mimeReal, ALLOWED_MIME_TYPES, true)) {
            AuditLog::write($_SESSION['user_id'], 'UPLOAD_BLOCKED', 'file', $contractId, 'failure', ['reason' => 'invalid_mime', 'mime' => $mimeReal]);
            echo json_encode(['error' => 'Tipe file tidak diizinkan']);
            exit;
        }

        // Rename file secara acak
        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetDir  = UPLOAD_PATH . '/' . $contractId;
        if (!is_dir($targetDir)) mkdir($targetDir, 0750, true);

        $targetPath = $targetDir . '/' . $storedName;
        if (!move_uploaded_file($tmpPath, $targetPath)) {
            echo json_encode(['error' => 'Gagal menyimpan file']);
            exit;
        }

        // Hash integritas
        $checksum = hash_file('sha256', $targetPath);

        // Simpan ke DB
        $stmt = $this->db->prepare(
            "INSERT INTO file_uploads
                (contract_id, uploaded_by, original_name, stored_name, file_path, mime_type, file_size, checksum_sha256)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $contractId,
            $_SESSION['user_id'],
            $origName,
            $storedName,
            $contractId . '/' . $storedName,
            $mimeReal,
            $file['size'],
            $checksum,
        ]);

        AuditLog::write($_SESSION['user_id'], 'UPLOAD', 'file', $contractId, 'success', [
            'filename' => $origName, 'size' => $file['size'], 'mime' => $mimeReal
        ]);
        echo json_encode(['success' => true, 'message' => 'File berhasil diupload']);
    }

    // -------------------------------------------------------
    // Download Dokumen - dengan validasi kepemilikan
    // -------------------------------------------------------
    public function downloadFile(int $fileId): void
    {
        SessionManager::requireAuth();

        // Ambil info file
        $stmt = $this->db->prepare(
            "SELECT f.*, c.supplier_id, c.distributor_id
             FROM file_uploads f
             JOIN contracts c ON c.id = f.contract_id
             WHERE f.id = ? AND f.is_active = 1"
        );
        $stmt->execute([$fileId]);
        $file = $stmt->fetch();

        if (!$file) {
            http_response_code(404);
            echo 'File tidak ditemukan';
            exit;
        }

        // Validasi kepemilikan
        if (!$this->hasAccessToContract(
            $_SESSION['role'],
            $_SESSION['supplier_id'] ?? null,
            $_SESSION['distributor_id'] ?? null,
            $file['supplier_id'],
            $file['distributor_id']
        )) {
            AuditLog::write($_SESSION['user_id'], 'DOWNLOAD_BLOCKED', 'file', $fileId, 'failure', ['reason' => 'IDOR']);
            http_response_code(403);
            echo 'Akses ditolak';
            exit;
        }

        $fullPath = UPLOAD_PATH . '/' . $file['file_path'];

        if (!file_exists($fullPath)) {
            http_response_code(404);
            echo 'File tidak ditemukan di server';
            exit;
        }

        // Verifikasi integritas
        if (hash_file('sha256', $fullPath) !== $file['checksum_sha256']) {
            AuditLog::write($_SESSION['user_id'], 'DOWNLOAD_INTEGRITY_FAIL', 'file', $fileId, 'failure');
            http_response_code(500);
            echo 'Integritas file gagal';
            exit;
        }

        AuditLog::write($_SESSION['user_id'], 'DOWNLOAD', 'file', $fileId, 'success', ['filename' => $file['original_name']]);

        // Kirim file via PHP (tidak exposed path asli)
        header('Content-Type: ' . $file['mime_type']);
        header('Content-Disposition: attachment; filename="' . Security::e($file['original_name']) . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('X-Content-Type-Options: nosniff');
        readfile($fullPath);
        exit;
    }

    // -------------------------------------------------------
    // Helper: cek kepemilikan kontrak
    // -------------------------------------------------------
    private function getContractWithOwnershipCheck(int $contractId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, s.company_name AS supplier_name, d.company_name AS distributor_name
             FROM contracts c
             JOIN suppliers s ON s.id = c.supplier_id
             JOIN distributors d ON d.id = c.distributor_id
             WHERE c.id = ?"
        );
        $stmt->execute([$contractId]);
        $contract = $stmt->fetch();

        if (!$contract) return false;

        $role = $_SESSION['role'];
        $supplierId    = $_SESSION['supplier_id'] ?? null;
        $distributorId = $_SESSION['distributor_id'] ?? null;

        if (!$this->hasAccessToContract($role, $supplierId, $distributorId, $contract['supplier_id'], $contract['distributor_id'])) {
            return false;
        }

        return $contract;
    }

    private function hasAccessToContract(
        string $role,
        ?int   $userSupplierId,
        ?int   $userDistributorId,
        int    $contractSupplierId,
        int    $contractDistributorId
    ): bool {
        if ($role === 'admin') return true;
        if ($role === 'supplier'    && $userSupplierId    === $contractSupplierId)    return true;
        if ($role === 'distributor' && $userDistributorId === $contractDistributorId) return true;
        return false;
    }
}
