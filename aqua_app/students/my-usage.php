<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['student_id'])) {
    header('Location: ../login.php');
    exit;
}
require_once __DIR__ . '/../connection.php';
$studentId = (int)$_SESSION['student_id'];
// --- Pagination setup ---
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page);
$perPage = 5;
$offset = ($page - 1) * $perPage;
// --- Total records - ONLY logged-in student ---
$countStmt = $pdo->prepare('
    SELECT COUNT(*) 
    FROM water_diagnostics 
    WHERE student_id = :sid
');
$countStmt->execute([':sid' => $studentId]);
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = $totalRecords > 0 ? (int)ceil($totalRecords / $perPage) : 1;
// --- Prevent invalid page ---
if ($page > $totalPages) {
    header('Location: ?page=' . $totalPages);
    exit;
}
// --- Get paginated records - ONLY logged-in student ---
$stmt = $pdo->prepare('
    SELECT * 
    FROM water_diagnostics
    WHERE student_id = :sid
    ORDER BY id DESC
    LIMIT :limit OFFSET :offset
');
$stmt->bindValue(':sid', $studentId, PDO::PARAM_INT);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();
// --- Format date helper ---
function formatDateTime(?string $datetime): string {
    if (empty($datetime)) {
        return '<span class="text-muted fst-italic">—</span>';
    }
    try {
        $dt = new DateTime($datetime);
        return htmlspecialchars($dt->format('M j, Y g:i A'));
    } catch (Exception $e) {
        return htmlspecialchars($datetime);
    }
}
// --- Format Location helper ---
function formatLocation(?string $location): string {
    if (empty(trim((string)$location))) {
        return '<span class="text-muted fst-italic">Not specified</span>';
    }
    return '<span class="location-darkred">' . htmlspecialchars((string)$location) . '</span>';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>My Usage</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <style>
    :root {
      --red-dark: #991b1b;
      --red-light: #fef2f2;
      --gray-100: #f3f4f6;
      --gray-200: #e5e7eb;
    }
    /* Dark red for location text */
    .location-darkred {
      color: var(--red-dark);
      font-weight: 500;
    }
    .badge-safe {
      display:inline-flex; align-items:center; gap:6px;
      padding:6px 12px; border-radius:20px;
      font-size:0.8rem; font-weight:500;
      background:rgba(25,135,84,0.1); color:#198754;
      border:1px solid rgba(25,135,84,0.2);
    }
    .badge-unsafe {
      display:inline-flex; align-items:center; gap:6px;
      padding:6px 12px; border-radius:20px;
      font-size:0.8rem; font-weight:500;
      background:rgba(220,53,69,0.1); color:#dc3545;
      border:1px solid rgba(220,53,69,0.2);
    }
    .table-card {
      background: white; border-radius: 12px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.06);
      border: 1px solid rgba(0,0,0,0.05); overflow: hidden;
    }
    .table-card-header {
      display: flex; align-items: center; justify-content: space-between;
      padding: 1rem 1.25rem; border-bottom: 1px solid rgba(0,0,0,0.05);
      background: #f9fafb;
    }
    .table th {
      font-weight: 600; font-size: 0.8125rem;
      text-transform: uppercase; letter-spacing: 0.05em;
      color: #6b7280; border-bottom: 1px solid var(--gray-200);
      padding: 0.875rem 1rem;
    }
    .table td {
      padding: 1rem; vertical-align: middle;
      border-bottom: 1px solid var(--gray-100);
    }
    .table tbody tr:hover { background-color: var(--red-light); }
    .empty-state { padding: 3rem 1rem; text-align: center; }
    .empty-state-icon { font-size: 48px; color: #dee2e6; margin-bottom: 1rem; }
    .empty-state-title { font-weight: 600; color: #212529; margin-bottom: 0.5rem; }
    .empty-state-text { color: #6c757d; font-size: 0.9rem; }
    /* Pagination */
    .pagination-container {
      padding: 1rem 1.25rem; border-top: 1px solid rgba(0,0,0,0.05);
      background: #fff;
    }
    .page-link {
      border: 1px solid #e5e7eb !important; color: #4b5563 !important;
      border-radius: 10px !important; margin: 0 4px;
      font-weight: 500; padding: 0.5rem 0.85rem;
      transition: all 0.25s ease; background: #fff !important;
    }
    .page-link:hover {
      background: var(--red-light) !important; border-color: var(--red-dark) !important;
      color: var(--red-dark) !important; transform: translateY(-1px);
    }
    .page-item.active .page-link {
      background: var(--red-dark) !important; border-color: var(--red-dark) !important;
      color: #fff !important;
      box-shadow: 0 4px 10px rgba(153, 27, 27, 0.3);
    }
    .page-item.disabled .page-link {
      color: #9ca3af !important; background: #f3f4f6 !important;
      border-color: #e5e7eb !important; box-shadow: none; transform: none;
    }
    .pagination-info {
      font-size: 0.875rem; color: #6b7280; font-weight: 500;
    }
  </style>
</head>
<body>
<div class="d-flex" id="appWrapper">
<?php $activePage = 'my-usage'; include __DIR__ . '/_sidebar.php'; ?>
<div id="pageContent">
  <?php $pageTitle = 'My Usage'; $pageIcon = 'bi-clock-history'; include __DIR__ . '/_topbar.php'; ?>
  <div class="p-4">
    <!-- Back Button -->
    <div class="mb-3">
      <a href="javascript:history.back()" class="d-inline-flex align-items-center text-decoration-none text-secondary fw-medium">
        <i class="bi bi-arrow-left me-1"></i> Go Back
      </a>
    </div>
    <div class="card table-card">
      <div class="table-card-header">
        <span class="fw-semibold">Water Diagnostics History</span>
        <span class="badge bg-light text-dark">
          <?php echo htmlspecialchars((string)$totalRecords); ?> 
          record<?php echo $totalRecords !== 1 ? 's' : ''; ?>
        </span>
      </div>
      
      <?php if ($totalRecords === 0): ?>
        <div class="empty-state">
          <div class="empty-state-icon"><i class="bi bi-clock-history"></i></div>
          <div class="empty-state-title">No usage records yet</div>
          <div class="empty-state-text">Your water diagnostics history will appear here.</div>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th>Date & Time</th>
                <th>Location</th>
                <th>pH</th>
                <th>Turbidity (NTU)</th>
                <th>TDS (ppm)</th>
                <th>Temp (°C)</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="small"><?php echo formatDateTime((string)$r['created_at']); ?></td>
                  <td><?php echo formatLocation($r['location'] ?? null); ?></td>
                  <td><?php echo $r['ph'] !== null ? htmlspecialchars((string)$r['ph']) : '<span class="text-muted">--</span>'; ?></td>
                  <td><?php echo $r['turbidity'] !== null ? htmlspecialchars((string)$r['turbidity']) : '<span class="text-muted">--</span>'; ?></td>
                  <td><?php echo $r['tds'] !== null ? htmlspecialchars((string)$r['tds']) : '<span class="text-muted">--</span>'; ?></td>
                  <td><?php echo $r['temperature_c'] !== null ? htmlspecialchars((string)$r['temperature_c']) : '<span class="text-muted">--</span>'; ?></td>
                  <td>
                    <?php if (($r['safe_status'] ?? 'safe') === 'unsafe'): ?>
                      <span class="badge-unsafe"><i class="bi bi-x-circle-fill"></i> UNSAFE</span>
                    <?php else: ?>
                      <span class="badge-safe"><i class="bi bi-check-circle-fill"></i> SAFE</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination-container d-flex flex-wrap align-items-center justify-content-between gap-3">
          <div class="pagination-info">
            Showing <?php echo htmlspecialchars((string)($offset + 1)); ?>–<?php echo htmlspecialchars((string)min($offset + $perPage, $totalRecords)); ?> 
            • Page <?php echo htmlspecialchars((string)$page); ?> of <?php echo htmlspecialchars((string)$totalPages); ?>
          </div>
          <nav>
            <ul class="pagination mb-0">
              <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo htmlspecialchars((string)($page - 1)); ?>">
                  <i class="bi bi-chevron-left"></i> Previous
                </a>
              </li>
              <?php
              $start = max(1, $page - 2);
              $end = min($totalPages, $page + 2);
              for ($i = $start; $i <= $end; $i++):
              ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                  <a class="page-link" href="?page=<?php echo htmlspecialchars((string)$i); ?>">
                    <?php echo htmlspecialchars((string)$i); ?>
                  </a>
                </li>
              <?php endfor; ?>
              <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo htmlspecialchars((string)($page + 1)); ?>">
                  Next <i class="bi bi-chevron-right"></i>
                </a>
              </li>
            </ul>
          </nav>
        </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <div class="mt-3 text-muted small">
      Safe ranges: pH 6.5–8.5, Turbidity 0–5 NTU, TDS 0–500 ppm, Temp 20–30°C.
    </div>
  </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>