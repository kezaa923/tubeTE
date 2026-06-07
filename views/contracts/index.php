
<?php
// Tambahkan ini di PALING ATAS file views/contracts/index.php
// ============================================
// AMBIL DATA LANGSUNG (temporary fix)
// ============================================
require_once __DIR__ . '/../../bootstrap.php';
SessionManager::requireAuth();

$db = Database::getInstance();
$role = $_SESSION['role'];

// Ambil data contracts berdasarkan role
if ($role === 'admin') {
    $sql = "
        SELECT c.*, 
               s.company_name AS supplier_name, 
               d.company_name AS distributor_name
        FROM contracts c
        JOIN suppliers s ON s.id = c.supplier_id
        JOIN distributors d ON d.id = c.distributor_id
        ORDER BY c.id DESC
    ";
    $contracts = $db->query($sql)->fetchAll();
    
} elseif ($role === 'supplier') {
    $supplierId = $_SESSION['supplier_id'];
    $sql = "
        SELECT c.*, d.company_name AS distributor_name
        FROM contracts c
        JOIN distributors d ON d.id = c.distributor_id
        WHERE c.supplier_id = ?
        ORDER BY c.id DESC
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute([$supplierId]);
    $contracts = $stmt->fetchAll();
    
} elseif ($role === 'distributor') {
    $distributorId = $_SESSION['distributor_id'];
    $sql = "
        SELECT c.*, s.company_name AS supplier_name
        FROM contracts c
        JOIN suppliers s ON s.id = c.supplier_id
        WHERE c.distributor_id = ?
        ORDER BY c.id DESC
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute([$distributorId]);
    $contracts = $stmt->fetchAll();
    
} else {
    $contracts = [];
}

//<?php
// View hanya menampilkan data, tidak panggil controller
// Data $contracts sudah disiapkan oleh routing/controller sebelum include view ini
$pageTitle = 'Daftar Kontrak';
include __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Daftar Kontrak</h5>
  <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
  <a href="/views/contracts/create.php" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-lg me-1"></i>Tambah Kontrak
  </a>
  <?php endif; ?>
</div>

<!-- Filter -->
<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-2">
    <div class="row g-2 align-items-end">
      <div class="col-md-4">
        <input type="text" class="form-control form-control-sm" id="searchInput" placeholder="Cari nomor/judul kontrak...">
      </div>
      <div class="col-md-3">
        <select class="form-select form-select-sm" id="statusFilter">
          <option value="">Semua Status</option>
          <option value="active">Active</option>
          <option value="draft">Draft</option>
          <option value="completed">Completed</option>
          <option value="terminated">Terminated</option>
        </select>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" id="contractTable">
        <thead class="table-primary">
          <tr>
            <th>No. Kontrak</th>
            <th>Judul Kontrak</th>
            <?php if (($_SESSION['role'] ?? '') !== 'distributor'): ?>
            <th>Supplier</th>
            <?php endif; ?>
            <?php if (($_SESSION['role'] ?? '') !== 'supplier'): ?>
            <th>Distributor</th>
            <?php endif; ?>
            <th class="text-end">Nilai (Rp)</th>
            <th>Mulai</th>
            <th>Selesai</th>
            <th>Status</th>
            <th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($contracts as $c): ?>
        <tr data-status="<?= Security::e($c['status'] ?? '') ?>">
          <td class="fw-semibold text-primary"><?= Security::e($c['contract_number'] ?? '-') ?></td>
          <td><?= Security::e($c['title'] ?? '-') ?></td>
          
          <?php if (($_SESSION['role'] ?? '') !== 'distributor'): ?>
          <td><?= Security::e($c['supplier_name'] ?? '-') ?></td>
          <?php endif; ?>
          
          <?php if (($_SESSION['role'] ?? '') !== 'supplier'): ?>
          <td><?= Security::e($c['distributor_name'] ?? '-') ?></td>  <!-- LINE 122 -->
          <?php endif; ?>
          
          <td class="text-end"><?= number_format((float)($c['value'] ?? 0), 0, ',', '.') ?></td>
          <td><?= Security::e($c['start_date'] ?? '-') ?></td>
          <td><?= Security::e($c['end_date'] ?? '-') ?></td>
          <td>
            <?php
            $status = $c['status'] ?? 'draft';
            $b = match($status) {
              'active'=>'success',
              'draft'=>'secondary',
              'completed'=>'primary',
              'terminated'=>'danger',
              default=>'light'
            }; ?>
            <span class="badge bg-<?= $b ?>"><?= Security::e(ucfirst($status)) ?></span>
          </td>
          <td class="text-center">
            <a href="/views/contracts/detail.php?id=<?= (int)($c['id'] ?? 0) ?>"
              class="btn btn-sm btn-outline-primary" title="Detail">
              <i class="bi bi-eye"></i>
            </a>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="/views/contracts/edit.php?id=<?= (int)($c['id'] ?? 0) ?>"
              class="btn btn-sm btn-outline-warning" title="Edit">
              <i class="bi bi-pencil"></i>
            </a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
          
          <?php if (empty($contracts)): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada kontrak ditemukan</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card-footer bg-white text-muted small">
    Menampilkan <?= count($contracts) ?> kontrak
  </div>
</div>

<script>
// Filter tabel
const searchInput  = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const rows         = document.querySelectorAll('#contractTable tbody tr');

function filterTable() {
  const q      = searchInput.value.toLowerCase();
  const status = statusFilter.value.toLowerCase();
  rows.forEach(row => {
    const text   = row.textContent.toLowerCase();
    const rowSt  = row.dataset.status || '';
    const matchQ = !q || text.includes(q);
    const matchS = !status || rowSt === status;
    row.style.display = (matchQ && matchS) ? '' : 'none';
  });
}

searchInput.addEventListener('input', filterTable);
statusFilter.addEventListener('change', filterTable);
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
