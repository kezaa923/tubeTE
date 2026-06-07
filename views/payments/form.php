<?php
// View hanya menampilkan data
// Data $contract sudah disiapkan sebelum include view ini
$pageTitle = 'Pembayaran Kontrak — ' . Security::e($contract['contract_number']);
include __DIR__ . '/../layout/header.php';

// Idempotency key baru setiap kali form dibuka
$idempotencyKey = bin2hex(random_bytes(16));
?>

<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="/views/dashboard/index.php">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="/views/contracts/list.php">Kontrak</a></li>
    <li class="breadcrumb-item"><a href="/views/contracts/detail.php?id=<?= (int)$contract['id'] ?>"><?= Security::e($contract['contract_number']) ?></a></li>
    <li class="breadcrumb-item active">Pembayaran</li>
  </ol>
</nav>

<div class="row justify-content-center">
  <div class="col-md-7">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-success text-white">
        <h5 class="mb-0 fw-bold"><i class="bi bi-cash-coin me-2"></i>Form Pembayaran Kontrak</h5>
      </div>
      <div class="card-body">

        <!-- Info Kontrak -->
        <div class="alert alert-info mb-3 py-2">
          <strong><?= Security::e($contract['contract_number']) ?></strong> —
          <?= Security::e($contract['title']) ?><br>
          <small>Nilai kontrak: <strong>Rp <?= number_format((float)$contract['value'], 0, ',', '.') ?></strong></small><br>
          <small class="text-muted">
            <i class="bi bi-info-circle me-1"></i>
            Pembayaran maksimal 50% per termin:
            <strong>Rp <?= number_format($contract['value'] * 0.5, 0, ',', '.') ?></strong>
          </small>
        </div>

        <div id="paymentAlert"></div>

        <form id="paymentForm">
          <?= $csrfField ?>
          <input type="hidden" name="contract_id" value="<?= (int)$contract['id'] ?>">
          <!-- Idempotency key mencegah double submit -->
          <input type="hidden" name="idempotency_key" value="<?= Security::e($idempotencyKey) ?>">

          <div class="mb-3">
            <label class="form-label fw-semibold">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text">Rp</span>
              <input type="number"
                     class="form-control"
                     name="amount"
                     id="amount"
                     min="1"
                     max="<?= (int)($contract['value'] * 0.5) ?>"
                     step="1000"
                     required
                     placeholder="Masukkan nominal">
            </div>
            <div class="form-text">Maks: Rp <?= number_format($contract['value'] * 0.5, 0, ',', '.') ?></div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Metode Pembayaran <span class="text-danger">*</span></label>
            <select class="form-select" name="payment_method" required>
              <option value="">-- Pilih Metode --</option>
              <option value="transfer">Transfer Bank</option>
              <option value="virtual_account">Virtual Account</option>
              <option value="e_wallet">E-Wallet</option>
            </select>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">Nomor Referensi / Bukti Transfer</label>
            <input type="text" class="form-control" name="reference_no"
                   maxlength="100" placeholder="Contoh: REF-BCA-20250601-001">
            <div class="form-text">Opsional. Nomor referensi dari bank atau e-wallet.</div>
          </div>

          <!-- Security Notice -->
          <div class="alert alert-warning py-2 small mb-3">
            <i class="bi bi-shield-exclamation me-2"></i>
            Nominal pembayaran akan divalidasi ulang di sisi server. Manipulasi tidak akan berhasil.
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success" id="btnPay">
              <i class="bi bi-send-check me-2"></i>Submit Pembayaran
            </button>
            <a href="/views/contracts/detail.php?id=<?= (int)$contract['id'] ?>"
               class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('paymentForm').addEventListener('submit', function (e) {
  e.preventDefault();
  const btn      = document.getElementById('btnPay');
  const alertEl  = document.getElementById('paymentAlert');
  const formData = new FormData(this);

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';

  fetch('/controllers/payment_process.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        alertEl.innerHTML = `<div class="alert alert-success">
          <i class="bi bi-check-circle-fill me-2"></i>${data.message}<br>
          <strong>Kode Pembayaran: ${data.payment_code}</strong>
        </div>`;
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Tersubmit';
      } else {
        alertEl.innerHTML = `<div class="alert alert-danger">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>${data.error || 'Gagal memproses pembayaran'}
        </div>`;
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send-check me-2"></i>Submit Pembayaran';
      }
    })
    .catch(() => {
      alertEl.innerHTML = '<div class="alert alert-danger">Kesalahan koneksi server</div>';
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-send-check me-2"></i>Submit Pembayaran';
    });
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
