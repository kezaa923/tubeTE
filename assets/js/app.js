/**
 * ContractMgmt — Main JavaScript
 * Security: Tidak ada eval(), tidak ada innerHTML dari user input
 */

'use strict';

// ============================================================
// CSRF Token helper untuk fetch requests
// ============================================================
function getCsrfToken() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.content : '';
}

// ============================================================
// Utility: Escape HTML (XSS prevention pada sisi client)
// ============================================================
function escHtml(str) {
  const div = document.createElement('div');
  div.appendChild(document.createTextNode(String(str)));
  return div.innerHTML;
}

// ============================================================
// Auto-dismiss flash alerts after 5s
// ============================================================
document.querySelectorAll('.alert.alert-dismissible').forEach(function(el) {
  setTimeout(function() {
    const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
    if (bsAlert) bsAlert.close();
  }, 5000);
});

// ============================================================
// Konfirmasi sebelum aksi berbahaya
// ============================================================
document.querySelectorAll('[data-confirm]').forEach(function(el) {
  el.addEventListener('click', function(e) {
    if (!confirm(this.dataset.confirm)) {
      e.preventDefault();
    }
  });
});

// ============================================================
// Format angka sebagai Rupiah (input number)
// ============================================================
document.querySelectorAll('input[data-format="currency"]').forEach(function(input) {
  input.addEventListener('blur', function() {
    const val = parseFloat(this.value.replace(/\D/g, ''));
    if (!isNaN(val)) this.dataset.raw = val;
  });
});

// ============================================================
// Session timeout warning (client-side indicator)
// ============================================================
(function() {
  const SESSION_TIMEOUT_MS = 28 * 60 * 1000; // 28 menit (2 menit sebelum server timeout)
  let warned = false;

  setTimeout(function() {
    if (!warned) {
      warned = true;
      const toast = document.createElement('div');
      toast.className = 'position-fixed bottom-0 end-0 p-3';
      toast.style.zIndex = '9999';
      toast.innerHTML = `
        <div class="toast show bg-warning text-dark" role="alert">
          <div class="toast-header bg-warning">
            <strong class="me-auto"><i class="bi bi-clock-history me-1"></i>Peringatan Sesi</strong>
          </div>
          <div class="toast-body">
            Sesi Anda akan berakhir dalam 2 menit. Simpan pekerjaan Anda.
          </div>
        </div>`;
      document.body.appendChild(toast);
      setTimeout(() => toast.remove(), 15000);
    }
  }, SESSION_TIMEOUT_MS);
})();
