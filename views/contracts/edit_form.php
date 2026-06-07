<?php
// View untuk form edit kontrak
// Data $contract, $suppliers, $distributors sudah disiapkan controller
include __DIR__ . '/../layout/header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="/views/dashboard/index.php">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="/views/contracts/list.php">Kontrak</a></li>
    <li class="breadcrumb-item"><a href="/views/contracts/detail.php?id=<?= (int)$contract['id'] ?>"><?= Security::e($contract['contract_number']) ?></a></li>
    <li class="breadcrumb-item active">Edit</li>
  </ol>
</nav>

<div class="row justify-content-center">
  <div class="col-md-9">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-warning text-dark">
        <h5 class="mb-0 fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Kontrak — <?= Security::e($contract['contract_number']) ?></h5>
      </div>
      <div class="card-body">
        <form method="POST" action="/controllers/contract_update.php?id=<?= (int)$contract['id'] ?>">
          <?= $csrfField ?>

          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Nomor Kontrak</label>
              <input type="text" class="form-control" value="<?= Security::e($contract['contract_number']) ?>" disabled>
              <div class="form-text">Nomor kontrak tidak dapat diubah</div>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
              <select class="form-select" name="status" required>
                <option value="draft" <?= $contract['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="active" <?= $contract['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="completed" <?= $contract['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="terminated" <?= $contract['status'] === 'terminated' ? 'selected' : '' ?>>Terminated</option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold">Supplier <span class="text-danger">*</span></label>
              <select class="form-select" name="supplier_id" required>
                <?php foreach ($suppliers as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= $s['id'] == $contract['supplier_id'] ? 'selected' : '' ?>>
                  <?= Security::e($s['supplier_code']) ?> - <?= Security::e($s['company_name']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold">Distributor <span class="text-danger">*</span></label>
              <select class="form-select" name="distributor_id" required>
                <?php foreach ($distributors as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= $d['id'] == $contract['distributor_id'] ? 'selected' : '' ?>>
                  <?= Security::e($d['distributor_code']) ?> - <?= Security::e($d['company_name']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label fw-semibold">Judul Kontrak <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="title" maxlength="200"
                     value="<?= Security::e($contract['title']) ?>" required>
            </div>

            <div class="col-12">
              <label class="form-label fw-semibold">Deskripsi</label>
              <textarea class="form-control" name="description" rows="3" maxlength="5000"><?= Security::e($contract['description']) ?></textarea>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-semibold">Nilai Kontrak (Rp) <span class="text-danger">*</span></label>
              <input type="number" class="form-control" name="value" min="1" step="0.01"
                     value="<?= (float)$contract['value'] ?>" required>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
              <input type="date" class="form-control" name="start_date"
                     value="<?= Security::e($contract['start_date']) ?>" required>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
              <input type="date" class="form-control" name="end_date"
                     value="<?= Security::e($contract['end_date']) ?>" required>
            </div>
          </div>

          <hr class="my-4">

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-warning">
              <i class="bi bi-save me-1"></i>Update Kontrak
            </button>
            <a href="/views/contracts/detail.php?id=<?= (int)$contract['id'] ?>" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
