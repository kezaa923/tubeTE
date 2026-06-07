<?php
require_once __DIR__ . '/../../bootstrap.php';
SessionManager::requireRole('admin');

$db = Database::getInstance();

$users = $db->query(
    "SELECT u.*, r.name AS role_name,
            COALESCE(s.company_name, d.company_name) AS company_name,
            COALESCE(s.supplier_code, d.distributor_code) AS entity_code
     FROM users u
     JOIN roles r ON r.id = u.role_id
     LEFT JOIN suppliers s ON s.user_id = u.id
     LEFT JOIN distributors d ON d.user_id = u.id
     ORDER BY r.id, u.username"
)->fetchAll();

$pageTitle = 'Manajemen Pengguna';
include __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="bi bi-people me-2 text-primary"></i>Manajemen Pengguna</h5>
  <span class="badge bg-secondary"><?= count($users) ?> pengguna</span>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-primary">
          <tr>
            <th>Username</th><th>Nama Lengkap</th><th>Email</th>
            <th>Peran</th><th>Perusahaan</th><th>Status</th>
            <th>Login Terakhir</th><th class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td class="fw-semibold"><?= Security::e($u['username']) ?></td>
            <td><?= Security::e($u['full_name']) ?></td>
            <td><small><?= Security::e($u['email']) ?></small></td>
            <td>
              <?php $rb = match($u['role_name']) {'admin'=>'danger','supplier'=>'primary','distributor'=>'success',default=>'secondary'}; ?>
              <span class="badge bg-<?= $rb ?>"><?= Security::e(ucfirst($u['role_name'])) ?></span>
            </td>
            <td>
              <?php if ($u['entity_code']): ?>
              <span class="badge bg-light text-dark border me-1"><?= Security::e($u['entity_code']) ?></span>
              <?= Security::e($u['company_name'] ?? '') ?>
              <?php else: ?>
              <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($u['is_active']): ?>
              <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Aktif</span>
              <?php else: ?>
              <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Nonaktif</span>
              <?php endif; ?>
            </td>
            <td><small class="text-muted"><?= $u['last_login'] ? Security::e(substr($u['last_login'],0,16)) : '—' ?></small></td>
            <td class="text-center">
              <button class="btn btn-sm btn-outline-secondary" disabled title="Edit (coming soon)">
                <i class="bi bi-pencil"></i>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
