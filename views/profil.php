<?php
require_once __DIR__ . '/../bootstrap.php';
SessionManager::requireAuth();

$db = Database::getInstance();
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Ambil data user
$stmt = $db->prepare("
    SELECT u.*, r.name as role_name 
    FROM users u 
    JOIN roles r ON r.id = u.role_id 
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: /dashboard.php');
    exit;
}

// Ambil data tambahan sesuai role
$profileData = [];
if ($role === 'supplier') {
    $stmt = $db->prepare("SELECT * FROM suppliers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $profileData = $stmt->fetch();
} elseif ($role === 'distributor') {
    $stmt = $db->prepare("SELECT * FROM distributors WHERE user_id = ?");
    $stmt->execute([$userId]);
    $profileData = $stmt->fetch();
}

// Proses update profile
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if ($fullName && $email) {
        // Update basic info
        $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
        $stmt->execute([$fullName, $email, $userId]);
        
        // Update password jika diisi
        if ($newPassword) {
            if ($newPassword === $confirmPassword) {
                // Verifikasi password lama
                $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $userData = $stmt->fetch();
                
                if (password_verify($currentPassword, $userData['password_hash'])) {
                    $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);
                    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $stmt->execute([$newHash, $userId]);
                    $message = "Profile berhasil diupdate!";
                } else {
                    $error = "Password saat ini salah!";
                }
            } else {
                $error = "Password baru tidak cocok!";
            }
        } else {
            $message = "Profile berhasil diupdate!";
        }
        
        // Refresh data
        $stmt = $db->prepare("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
    }
}

$pageTitle = 'Profil Saya';
include __DIR__ . '/layout/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi bi-person-circle me-2 text-primary"></i>
                        Profil Saya
                    </h5>
                </div>
                
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= Security::e($message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= Security::e($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row mb-3">
                            <label class="col-sm-3 col-form-label fw-semibold">Username</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control bg-light" value="<?= Security::e($user['username']) ?>" disabled>
                                <small class="text-muted">Username tidak dapat diubah</small>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <label class="col-sm-3 col-form-label fw-semibold">Role</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control bg-light" value="<?= Security::e(ucfirst($user['role_name'])) ?>" disabled>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <label for="full_name" class="col-sm-3 col-form-label fw-semibold">Nama Lengkap</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?= Security::e($user['full_name']) ?>" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <label for="email" class="col-sm-3 col-form-label fw-semibold">Email</label>
                            <div class="col-sm-9">
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= Security::e($user['email']) ?>" required>
                            </div>
                        </div>
                        
                        <?php if ($profileData && isset($profileData['company_name'])): ?>
                        <div class="row mb-3">
                            <label class="col-sm-3 col-form-label fw-semibold">Perusahaan</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control bg-light" 
                                       value="<?= Security::e($profileData['company_name']) ?>" disabled>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($profileData && isset($profileData['phone'])): ?>
                        <div class="row mb-3">
                            <label class="col-sm-3 col-form-label fw-semibold">Telepon</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control bg-light" 
                                       value="<?= Security::e($profileData['phone']) ?>" disabled>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <hr class="my-4">
                        
                        <h6 class="fw-bold mb-3">Ganti Password</h6>
                        
                        <div class="row mb-3">
                            <label for="current_password" class="col-sm-3 col-form-label fw-semibold">Password Saat Ini</label>
                            <div class="col-sm-9">
                                <input type="password" class="form-control" id="current_password" name="current_password">
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <label for="new_password" class="col-sm-3 col-form-label fw-semibold">Password Baru</label>
                            <div class="col-sm-9">
                                <input type="password" class="form-control" id="new_password" name="new_password">
                                <small class="text-muted">Minimal 8 karakter</small>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <label for="confirm_password" class="col-sm-3 col-form-label fw-semibold">Konfirmasi Password Baru</label>
                            <div class="col-sm-9">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-sm-9 offset-sm-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i>Simpan Perubahan
                                </button>
                                <a href="/dashboard.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left me-1"></i>Kembali
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/layout/footer.php'; ?>