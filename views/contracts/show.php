<?php
// View hanya menampilkan data
// Data $contract, $files, $payments sudah disiapkan sebelum include view ini
$pageTitle = 'Detail Kontrak — ' . Security::e($contract['contract_number']);
include __DIR__ . '/../layout/header.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="/views/dashboard/index.php">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="/views/contracts/list.php">Kontrak</a></li>
    <li class="breadcrumb-item active"><?= Security::e($contract['contract_number']) ?></li>
  </ol>
</nav>

<div class="row g-3">
  <!-- Info Kontrak -->
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-file-earmark-text me-2"></i><?= Security::e($contract['contract_number']) ?></span>
        <?php
        $b = match($contract['status']) {
          'active'=>'success','draft'=>'warning','completed'=>'light','terminated'=>'danger',default=>'secondary'
        }; ?>
        <span class="badge bg-<?= $b ?> text-dark"><?= Security::e(ucfirst($contract['status'])) ?></span>
      </div>
      <div class="card-body">
        <h5 class="fw-bold mb-3"><?= Security::e($contract['title']) ?></h5>
        <div class="row g-3">
          <div class="col-md-6">
            <table class="table table-sm table-borderless mb-0">
              <tr><td class="text-muted" width="40%">Supplier</td><td class="fw-semibold"><?= Security::e($contract['supplier_name']) ?></td></tr>
              <tr><td class="text-muted">Distributor</td><td class="fw-semibold"><?= Security::e($contract['distributor_name']) ?></td></tr>
              <tr><td class="text-muted">Nilai Kontrak</td><td class="fw-bold text-success">Rp <?= number_format((float)$contract['value'], 0, ',', '.') ?></td></tr>
            </table>
          </div>
          <div class="col-md-6">
            <table class="table table-sm table-borderless mb-0">
              <tr><td class="text-muted" width="40%">Mulai</td><td><?= Security::e($contract['start_date']) ?></td></tr>
              <tr><td class="text-muted">Selesai</td><td><?= Security::e($contract['end_date']) ?></td></tr>
              <tr><td class="text-muted">Ditandatangani</td><td><?= $contract['signed_at'] ? Security::e(substr($contract['signed_at'],0,10)) : '<span class="text-muted">Belum</span>' ?></td></tr>
            </table>
          </div>
        </div>
        <?php if (!empty($contract['description'])): ?>
        <hr>
        <p class="text-muted mb-0"><i class="bi bi-card-text me-2"></i><?= Security::e($contract['description']) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Dokumen Kontrak -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-paperclip me-2 text-primary"></i>Dokumen Kontrak</span>
        <?php if (in_array($_SESSION['role'], ['admin','supplier'])): ?>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
          <i class="bi bi-upload me-1"></i>Upload
        </button>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (empty($files)): ?>
        <p class="text-center text-muted py-4 mb-0"><i class="bi bi-folder2-open me-2"></i>Belum ada dokumen diupload</p>
        <?php else: ?>
        <ul class="list-group list-group-flush">
          <?php foreach ($files as $f): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <i class="bi bi-file-earmark-pdf text-danger me-2"></i>
              <span class="fw-semibold"><?= Security::e($f['original_name']) ?></span>
              <small class="text-muted ms-2"><?= number_format($f['file_size']/1024, 1) ?> KB</small>
              <small class="text-muted ms-2">oleh <?= Security::e($f['uploaded_by_name']) ?></small>
            </div>
            <a href="/controllers/download.php?file_id=<?= (int)$f['id'] ?>"
               class="btn btn-sm btn-outline-success">
              <i class="bi bi-download me-1"></i>Download
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </div>

    <!-- Riwayat Pembayaran -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><i class="bi bi-cash-coin me-2 text-success"></i>Riwayat Pembayaran</span>
        <?php if ($_SESSION['role'] === 'distributor' && $contract['status'] === 'active'): ?>
        <a href="/views/payments/create.php?contract_id=<?= (int)$contract['id'] ?>"
           class="btn btn-sm btn-success">
          <i class="bi bi-plus-lg me-1"></i>Bayar
        </a>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (empty($payments)): ?>
        <p class="text-center text-muted py-4 mb-0"><i class="bi bi-receipt me-2"></i>Belum ada pembayaran</p>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th>Kode</th><th>Jumlah (Rp)</th><th>Metode</th><th>Oleh</th><th>Status</th><th>Tanggal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($payments as $p): ?>
              <tr>
                <td class="fw-semibold"><?= Security::e($p['payment_code']) ?></td>
                <td class="text-end"><?= number_format((float)$p['amount'], 0, ',', '.') ?></td>
                <td><?= Security::e($p['payment_method']) ?></td>
                <td><?= Security::e($p['paid_by_name']) ?></td>
                <td>
                  <?php $pb = match($p['status']) {'verified'=>'success','pending'=>'warning','rejected'=>'danger',default=>'secondary'}; ?>
                  <span class="badge bg-<?= $pb ?>"><?= Security::e(ucfirst($p['status'])) ?></span>
                </td>
                <td><?= Security::e(substr($p['paid_at'], 0, 10)) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Sidebar Info -->
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm bg-light">
      <div class="card-body">
        <h6 class="fw-bold mb-3"><i class="bi bi-shield-check me-2 text-success"></i>Informasi Keamanan</h6>
        <ul class="list-unstyled small text-muted">
          <li class="mb-1"><i class="bi bi-check-circle-fill text-success me-2"></i>Akses sesuai hak Anda</li>
          <li class="mb-1"><i class="bi bi-check-circle-fill text-success me-2"></i>Dokumen disimpan aman</li>
          <li class="mb-1"><i class="bi bi-check-circle-fill text-success me-2"></i>Setiap akses tercatat</li>
          <li class="mb-1"><i class="bi bi-check-circle-fill text-success me-2"></i>Download terenkripsi</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<!-- Upload Modal -->
<?php if (in_array($_SESSION['role'], ['admin','supplier'])): ?>
<div class="modal fade" id="uploadModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Upload Dokumen Kontrak</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="uploadAlert"></div>
        <form id="uploadForm" enctype="multipart/form-data">
          <?= Security::csrfField() ?>
          <input type="hidden" name="contract_id" value="<?= (int)$contract['id'] ?>">
          <div class="mb-3">
            <label class="form-label fw-semibold">File Dokumen</label>
            <input type="file" class="form-control" name="contract_file" id="fileInput"
                   accept=".pdf,.jpg,.jpeg,.png" required>
            <div class="form-text">Format: PDF, JPG, PNG. Maks: 5MB</div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="btnUpload">
          <i class="bi bi-upload me-1"></i>Upload
        </button>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('btnUpload').addEventListener('click', function () {
  const form    = document.getElementById('uploadForm');
  const formData = new FormData(form);
  const alertEl  = document.getElementById('uploadAlert');
  const btn      = this;

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Uploading...';

  fetch('/controllers/upload.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        alertEl.innerHTML = '<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>' + data.message + '</div>';
        setTimeout(() => location.reload(), 1500);
      } else {
        alertEl.innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>' + (data.error || 'Upload gagal') + '</div>';
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-upload me-1"></i>Upload';
      }
    })
    .catch(() => {
      alertEl.innerHTML = '<div class="alert alert-danger">Terjadi kesalahan koneksi</div>';
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-upload me-1"></i>Upload';
    });
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/../layout/footer.php'; ?>
