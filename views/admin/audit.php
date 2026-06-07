<?php
require_once __DIR__ . '/../../bootstrap.php';
SessionManager::requireRole('admin');

$db = Database::getInstance();

// Pagination
$page    = max(1, Security::sanitizeInt($_GET['page'] ?? 1));
$perPage = 30;
$offset  = ($page - 1) * $perPage;

// Filter
$filterAction = Security::sanitizeString($_GET['action'] ?? '', 50);
$filterUser   = Security::sanitizeString($_GET['user']   ?? '', 50);
$filterStatus = Security::sanitizeString($_GET['status'] ?? '', 20);

$where  = 'WHERE 1=1';
$params = [];
if ($filterAction) { $where .= ' AND a.action LIKE ?'; $params[] = '%' . $filterAction . '%'; }
if ($filterUser)   { $where .= ' AND u.username LIKE ?'; $params[] = '%' . $filterUser . '%'; }
if ($filterStatus) { $where .= ' AND a.status = ?'; $params[] = $filterStatus; }

$totalStmt = $db->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id $where");
$totalStmt->execute($params);
$total     = (int)$totalStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$stmt = $db->prepare(
    "SELECT a.*, u.username, u.full_name
     FROM audit_logs a
     LEFT JOIN users u ON u.id = a.user_id
     $where
     ORDER BY a.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$pageTitle = 'Audit Log';
include __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0 fw-bold"><i class="bi bi-shield-check me-2 text-success"></i>Audit Log Sistem</h5>
  <span class="badge bg-secondary"><?= number_format($total) ?> entri</span>
</div>

<!-- Filter Form -->
<div class="card border-0 shadow-sm mb-3">
  <div class="card-body py-2">
    <form method="GET" class="row g-2">
      <div class="col-md-3">
        <input type="text" class="form-control form-control-sm" name="action"
               value="<?= Security::e($filterAction) ?>" placeholder="Filter Action...">
      </div>
      <div class="col-md-3">
        <input type="text" class="form-control form-control-sm" name="user"
               value="<?= Security::e($filterUser) ?>" placeholder="Filter Username...">
      </div>
      <div class="col-md-2">
        <select class="form-select form-select-sm" name="status">
          <option value="">Semua Status</option>
          <option value="success" <?= $filterStatus === 'success' ? 'selected' : '' ?>>Success</option>
          <option value="failure" <?= $filterStatus === 'failure' ? 'selected' : '' ?>>Failure</option>
          <option value="warning" <?= $filterStatus === 'warning' ? 'selected' : '' ?>>Warning</option>
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Filter</button>
        <a href="/views/admin/audit.php" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0">
        <thead class="table-dark">
          <tr>
            <th>Waktu</th><th>User</th><th>Action</th><th>Module</th>
            <th>Target ID</th><th>IP</th><th>Status</th><th>Detail</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $log): ?>
          <tr>
            <td class="text-nowrap small"><?= Security::e(substr($log['created_at'],0,19)) ?></td>
            <td>
              <span class="fw-semibold"><?= Security::e($log['username'] ?? '—') ?></span>
              <small class="d-block text-muted"><?= Security::e($log['full_name'] ?? 'Guest') ?></small>
            </td>
            <td><code class="small"><?= Security::e($log['action']) ?></code></td>
            <td><span class="badge bg-light text-dark border"><?= Security::e($log['module']) ?></span></td>
            <td><?= $log['target_id'] ? (int)$log['target_id'] : '—' ?></td>
            <td class="small"><?= Security::e($log['ip_address']) ?></td>
            <td>
              <?php $sb = match($log['status']) {'success'=>'success','failure'=>'danger','warning'=>'warning',default=>'secondary'}; ?>
              <span class="badge bg-<?= $sb ?>"><?= Security::e(ucfirst($log['status'])) ?></span>
            </td>
            <td>
              <?php if ($log['detail']): ?>
              <button class="btn btn-xs btn-outline-secondary py-0 px-1 small"
                      data-bs-toggle="tooltip" title="<?= Security::e($log['detail']) ?>">
                <i class="bi bi-info-circle"></i>
              </button>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($logs)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada log ditemukan</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <div class="card-footer bg-white">
    <nav>
      <ul class="pagination pagination-sm mb-0 justify-content-center">
        <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?>&action=<?= urlencode($filterAction) ?>&user=<?= urlencode($filterUser) ?>&status=<?= urlencode($filterStatus) ?>">
            <?= $i ?>
          </a>
        </li>
        <?php endfor; ?>
      </ul>
    </nav>
  </div>
  <?php endif; ?>
</div>

<script>
// Bootstrap tooltips
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
