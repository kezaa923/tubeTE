<?php
require_once __DIR__ . '/../../bootstrap.php';
SessionManager::requireAuth();

$db   = Database::getInstance();
$role = $_SESSION['role'];

// ── Stats query ──────────────────────────────────────────
if ($role === 'admin') {
    $totalContracts = $db->query("SELECT COUNT(*) FROM contracts")->fetchColumn();
    $totalSuppliers = $db->query("SELECT COUNT(*) FROM suppliers WHERE is_active=1")->fetchColumn();
    $totalDist      = $db->query("SELECT COUNT(*) FROM distributors WHERE is_active=1")->fetchColumn();
    $totalPayments  = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='verified'")->fetchColumn();
    $pendingPay     = $db->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetchColumn();

    // Kontrak terbaru (tambahkan id)
    $recentContracts = $db->query(
        "SELECT c.id, c.contract_number, c.title, c.value, c.status, c.start_date,
                s.company_name AS supplier_name, d.company_name AS distributor_name
         FROM contracts c
         JOIN suppliers s ON s.id = c.supplier_id
         JOIN distributors d ON d.id = c.distributor_id
         ORDER BY c.id DESC LIMIT 5"
    )->fetchAll();

    $recentAudit = $db->query(
        "SELECT a.action, a.module, a.status, a.created_at, u.username
         FROM audit_logs a
         LEFT JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC LIMIT 8"
    )->fetchAll();

} elseif ($role === 'supplier') {
    $sid = $_SESSION['supplier_id'];
    $totalContracts = $db->prepare("SELECT COUNT(*) FROM contracts WHERE supplier_id=?");
    $totalContracts->execute([$sid]); 
    $totalContracts = $totalContracts->fetchColumn();
    
    // Perbaiki query totalPayments (ambil dari join)
    $totalPayments = $db->prepare("
        SELECT COALESCE(SUM(p.amount),0) 
        FROM payments p 
        JOIN contracts c ON c.id = p.contract_id 
        WHERE c.supplier_id = ? AND p.status = 'verified'
    ");
    $totalPayments->execute([$sid]); 
    $totalPayments = $totalPayments->fetchColumn();
    
    // Tambahkan id ke query
    $recentContracts = $db->prepare(
        "SELECT c.id, c.contract_number, c.title, c.value, c.status, c.start_date, 
                d.company_name AS distributor_name
         FROM contracts c 
         JOIN distributors d ON d.id = c.distributor_id
         WHERE c.supplier_id = ? 
         ORDER BY c.id DESC LIMIT 5"
    ); 
    $recentContracts->execute([$sid]); 
    $recentContracts = $recentContracts->fetchAll();

} elseif ($role === 'distributor') {
    $did = $_SESSION['distributor_id'];
    $totalContracts = $db->prepare("SELECT COUNT(*) FROM contracts WHERE distributor_id=?");
    $totalContracts->execute([$did]); 
    $totalContracts = $totalContracts->fetchColumn();
    
    // Perbaiki query totalPayments (yang lama salah)
    $totalPayments = $db->prepare("
        SELECT COALESCE(SUM(p.amount),0) 
        FROM payments p 
        JOIN contracts c ON c.id = p.contract_id 
        WHERE c.distributor_id = ? AND p.status = 'verified'
    ");
    $totalPayments->execute([$did]); 
    $totalPayments = $totalPayments->fetchColumn();
    
    // Tambahkan id ke query
    $recentContracts = $db->prepare(
        "SELECT c.id, c.contract_number, c.title, c.value, c.status, c.start_date, 
                s.company_name AS supplier_name
         FROM contracts c 
         JOIN suppliers s ON s.id = c.supplier_id
         WHERE c.distributor_id = ? 
         ORDER BY c.id DESC LIMIT 5"
    ); 
    $recentContracts->execute([$did]); 
    $recentContracts = $recentContracts->fetchAll();
}

$pageTitle = 'Dashboard';
include __DIR__ . '/../layout/header.php';
?>

<div class="row g-3 mb-4">
  <!-- Stats Cards -->
  <div class="col-md-3">
    <div class="card border-0 shadow-sm bg-primary text-white">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <p class="mb-1 small opacity-75">Total Kontrak</p>
          <h3 class="mb-0 fw-bold"><?= (int)$totalContracts ?></h3>
        </div>
        <i class="bi bi-file-earmark-text" style="font-size:2.5rem;opacity:.5;"></i>
      </div>
    </div>
  </div>

  <?php if ($role === 'admin'): ?>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm bg-success text-white">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <p class="mb-1 small opacity-75">Supplier Aktif</p>
          <h3 class="mb-0 fw-bold"><?= (int)$totalSuppliers ?></h3>
        </div>
        <i class="bi bi-truck" style="font-size:2.5rem;opacity:.5;"></i>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm bg-info text-white">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <p class="mb-1 small opacity-75">Distributor Aktif</p>
          <h3 class="mb-0 fw-bold"><?= (int)$totalDist ?></h3>
        </div>
        <i class="bi bi-shop" style="font-size:2.5rem;opacity:.5;"></i>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card border-0 shadow-sm bg-warning text-dark">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <p class="mb-1 small opacity-75">Pembayaran Pending</p>
          <h3 class="mb-0 fw-bold"><?= (int)$pendingPay ?></h3>
        </div>
        <i class="bi bi-clock-history" style="font-size:2.5rem;opacity:.3;"></i>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="col-md-3">
    <div class="card border-0 shadow-sm bg-dark text-white">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <p class="mb-1 small opacity-75">Total Pembayaran Terverifikasi</p>
          <h4 class="mb-0 fw-bold">Rp <?= number_format((float)$totalPayments, 0, ',', '.') ?></h4>
        </div>
        <i class="bi bi-cash-stack" style="font-size:2.5rem;opacity:.5;"></i>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- Tabel Kontrak Terbaru -->
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Kontrak Terbaru</span>
        <a href="/views/contracts/index.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-sm mb-0">
            <thead class="table-light">
              <tr>
                <th>No. Kontrak</th>
                <th>Judul</th>
                <?php if ($role === 'admin'): ?>
                  <th>Supplier</th>
                  <th>Distributor</th>
                <?php elseif ($role === 'supplier'): ?>
                  <th>Distributor</th>
                <?php else: ?>
                  <th>Supplier</th>
                <?php endif; ?>
                <th>Nilai (Rp)</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentContracts as $c): ?>
              <tr>
                <td>
                  <a href="/views/contracts/detail.php?id=<?= (int)($c['id'] ?? 0) ?>" class="fw-semibold text-decoration-none">
                    <?= Security::e($c['contract_number']) ?>
                  </a>
                </td>
                <td><?= Security::e($c['title']) ?></td>
                <?php if ($role === 'admin'): ?>
                  <td><?= Security::e($c['supplier_name']) ?></td>
                  <td><?= Security::e($c['distributor_name']) ?></td>
                <?php elseif ($role === 'supplier'): ?>
                  <td><?= Security::e($c['distributor_name']) ?></td>
                <?php else: ?>
                  <td><?= Security::e($c['supplier_name']) ?></td>
                <?php endif; ?>
                <td class="text-end"><?= number_format((float)$c['value'], 0, ',', '.') ?></td>
                <td>
                  <?php
                  $badge = match($c['status']) {
                    'active'    => 'success',
                    'draft'     => 'secondary',
                    'completed' => 'primary',
                    'terminated'=> 'danger',
                    default     => 'light'
                  };
                  ?>
                  <span class="badge bg-<?= $badge ?>"><?= Security::e(ucfirst($c['status'])) ?></span>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($recentContracts)): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">Belum ada kontrak</td></tr>
              <?php endif; ?>
            </tbody>
           </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Audit Log (admin only) / Info Panel -->
  <div class="col-lg-4">
    <?php if ($role === 'admin' && !empty($recentAudit)): ?>
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-bottom">
        <span class="fw-semibold"><i class="bi bi-shield-check me-2 text-success"></i>Aktivitas Terbaru</span>
      </div>
      <div class="card-body p-0">
        <ul class="list-group list-group-flush">
          <?php foreach ($recentAudit as $log): ?>
          <li class="list-group-item py-2 px-3">
            <div class="d-flex justify-content-between">
              <span class="badge bg-<?= $log['status'] === 'success' ? 'success' : ($log['status'] === 'failure' ? 'danger' : 'warning') ?> me-2">
                <?= Security::e($log['action']) ?>
              </span>
              <small class="text-muted"><?= Security::e(substr($log['created_at'], 11, 5)) ?></small>
            </div>
            <small class="text-muted"><?= Security::e($log['username'] ?? 'Guest') ?> — <?= Security::e($log['module']) ?></small>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php else: ?>
    <div class="card border-0 shadow-sm bg-light">
      <div class="card-body text-center py-4">
        <i class="bi bi-shield-lock text-primary" style="font-size:3rem;"></i>
        <h6 class="mt-3 fw-semibold">Sistem Aman</h6>
        <p class="text-muted small">Akses Anda dibatasi sesuai peran dan kontrak yang dimiliki.</p>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>