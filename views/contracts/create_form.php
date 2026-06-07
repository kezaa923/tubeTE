<?php
// View untuk form create kontrak
// Data $suppliers, $distributors sudah disiapkan controller
include __DIR__ . '/../layout/header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="/views/dashboard/index.php">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="/views/contracts/list.php">Kontrak</a></li>
    <li class="breadcrumb-item active">Tambah Baru</li>
  </ol>
</nav>

<div class="row justify-content-center">
  <div class="col-md-9">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0 fw-bold"><i class="bi bi-file-earmark-plus me-2"></i>Tambah Kontrak Baru</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="/controllers/contract_store.php">
          <?= $csrfField ?>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Nomor Kontrak <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="contract_number" maxlength="10" placeholder="DK01" required>
              <div class="form-text">Format: DK01, DK02, dst.</div>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
              <select class="form-select" name="status" required>
                <option value="draft" selected>Draft</option>
                <option value="active">Active</option>
                <option value="completed">Completed</option>
                <option value="terminated">Terminated</option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold">Supplier <span class="text-danger">*</span></label>
              <select class="form-select" name="supplier_id" required>
                <option value="">-- Pilih Supplier --</option>
                <?php foreach ($suppliers as $s): ?>
                <option value="<?= (int)$s['id'] ?>"><?= Security::e($s['supplier_code']) ?> - <?= Security::e($s['company_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold">Distributor <span class="text-danger">*</span></label>
              <select class="form-select" name="distributor_id" required>
                <option value="">-- Pilih Distributor --</option>
                <?php foreach ($distributors as $d): ?>
                <option value="<?= (int)$d['id'] ?>"><?= Security::e($d['distributor_code']) ?> - <?= Security::e($d['company_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label fw-semibold">Judul Kontrak <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="title" maxlength="200" placeholder="Kontrak Distribusi..." required>
            </div>

            <div class="col-12">
              <label class="form-label fw-semibold">Deskripsi</label>
              <textarea class="form-control" name="description" rows="3" maxlength="5000" placeholder="Deskripsi kontrak..."></textarea>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-semibold">Nilai Kontrak (Rp) <span class="text-danger">*</span></label>
              <input type="number" class="form-control" name="value" min="1" step="0.01" placeholder="1000000" required>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
              <input type="date" class="form-control" name="start_date" required>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
              <input type="date" class="form-control" name="end_date" required>
            </div>
          </div>

          <hr class="my-4">

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save me-1"></i>Simpan Kontrak
            </button>
            <a href="/views/contracts/list.php" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
