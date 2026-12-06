<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../connection.php';

// Get selected location
$selectedLocation = $_GET['location'] ?? 'all';

// Pagination setup — 5 records per page
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 5;
$offset = ($page - 1) * $perPage;

// Get all distinct locations
$locationsStmt = $pdo->query("SELECT DISTINCT location FROM alerts WHERE location IS NOT NULL AND location != '' ORDER BY location");
$locations = $locationsStmt->fetchAll(PDO::FETCH_COLUMN);

// Build WHERE clause
$where = '';
$params = [];
if ($selectedLocation !== 'all') {
    $where = "WHERE a.location = ?";
    $params[] = $selectedLocation;
}

// Get total records (filtered)
$countSql = "SELECT COUNT(*) FROM alerts a $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalAlerts = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalAlerts / $perPage);

// Get KPI counts (filtered)
$dangerCount = 0; $warningCount = 0;
$kpiSql = "SELECT severity FROM alerts a $where";
$kpiStmt = $pdo->prepare($kpiSql);
$kpiStmt->execute($params);
$allRows = $kpiStmt->fetchAll();
foreach ($allRows as $r) {
    if (($r['severity'] ?? 'warning') === 'danger') $dangerCount++; else $warningCount++;
}

// Get paginated records (filtered)
$sql = "SELECT a.*, w.safe_status 
        FROM alerts a 
        LEFT JOIN water_diagnostics w ON w.id = a.water_diagnostic_id 
        $where
        ORDER BY a.id DESC 
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Alerts - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <style>
    :root {
      --red-dark: #991b1b;
    }
    .kpi-card {
      background: #ffffff;
      border-radius: 16px;
      padding: 24px;
      box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
      border: 1px solid rgba(0, 0, 0, 0.05);
      transition: all 0.3s ease;
    }
    .kpi-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }
    .kpi-card.danger { border-left: 4px solid var(--red-dark); }
    .kpi-card.warning { border-left: 4px solid #ffc107; }
    .kpi-icon {
      width: 48px; height: 48px; border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      font-size: 22px; margin-bottom: 16px;
    }
    .kpi-icon.danger { background: rgba(153, 27, 27, 0.1); color: var(--red-dark); }
    .kpi-icon.warning { background: rgba(255, 193, 7, 0.1); color: #d97706; }
    .kpi-value {
      font-size: 32px; font-weight: 700; color: #212529;
      line-height: 1; margin-bottom: 4px;
    }
    .kpi-label { font-size: 14px; font-weight: 500; color: #6c757d; }
    
    .badge-danger {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 6px 12px; border-radius: 20px;
      font-size: 0.8rem; font-weight: 500;
      background: rgba(153, 27, 27, 0.1); color: var(--red-dark);
      border: 1px solid rgba(153, 27, 27, 0.2);
    }
    .badge-warning {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 6px 12px; border-radius: 20px;
      font-size: 0.8rem; font-weight: 500;
      background: rgba(255, 193, 7, 0.1); color: #92400e;
      border: 1px solid #fde68a;
    }
    .location-badge {
      display: inline-block; padding: 6px 14px; border-radius: 20px;
      font-size: 0.8rem; font-weight: 500; margin: 2px;
      background: #f8f9fa; color: #495057;
      border: 1px solid #e9ecef;
      transition: all 0.2s ease; text-decoration: none;
    }
    .location-badge:hover, .location-badge.active {
      background: var(--red-dark); color: #fff; border-color: var(--red-dark);
      box-shadow: 0 2px 8px rgba(153, 27, 27, 0.25);
    }
    .location-badge.all { background: #212529; color: #fff; border-color: #212529; }
    .location-badge.all:hover, .location-badge.all.active {
      background: var(--red-dark); border-color: var(--red-dark);
    }
    .table-card {
      border-radius: 16px; border: 1px solid rgba(0,0,0,0.05);
      box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06); overflow: hidden;
    }
    .table-card-header {
      display: flex; align-items: center; justify-content: space-between;
      padding: 1rem 1.25rem; border-bottom: 1px solid rgba(0,0,0,0.05);
      background: #fff;
    }
    .filter-section {
      background: #fef2f2; border-radius: 12px; padding: 1rem 1.25rem;
      margin-bottom: 1.5rem; border: 1px solid #fecaca;
    }
    .filter-section h6 { color: var(--red-dark); }
    .empty-state { padding: 3rem 1rem; text-align: center; }
    .empty-state-icon { font-size: 48px; color: #dee2e6; margin-bottom: 1rem; }
    .empty-state-title { font-weight: 600; color: #212529; margin-bottom: 0.5rem; }
    .empty-state-text { color: #6c757d; font-size: 0.9rem; }
    
    .pagination-container {
      padding: 1rem 1.25rem; border-top: 1px solid rgba(0,0,0,0.05); background: #fff;
    }
    .page-link {
      border: 1px solid #e5e7eb !important; color: #4b5563 !important;
      border-radius: 10px !important; margin: 0 4px; font-weight: 500;
      padding: 0.5rem 0.85rem; transition: all 0.25s ease;
      background: #fff !important;
    }
    .page-link:hover {
      background: #fef2f2 !important; border-color: var(--red-dark) !important;
      color: var(--red-dark) !important; transform: translateY(-1px);
    }
    .page-item.active .page-link {
      background: var(--red-dark) !important; border-color: var(--red-dark) !important; color: #fff !important;
      box-shadow: 0 4px 10px rgba(153, 27, 27, 0.3);
    }
    .page-item.disabled .page-link {
      color: #9ca3af !important; background: #f3f4f6 !important;
      border-color: #e5e7eb !important; box-shadow: none; transform: none;
    }
    .pagination-info { font-size: 0.875rem; color: #6b7280; font-weight: 500; }
    
    /* Dark red location link in table */
    .location-link {
      color: var(--red-dark) !important;
      text-decoration: none;
      font-weight: 600;
    }
    .location-link:hover {
      color: #7f1d1d !important;
      text-decoration: underline;
    }
  </style>
</head>
<body>
<div class="d-flex" id="appWrapper">
<?php $activePage = 'alerts'; include __DIR__ . '/_sidebar.php'; ?>
<div id="pageContent">
  <?php $pageTitle = 'Alerts'; $pageIcon = 'bi-bell-fill'; include __DIR__ . '/_topbar.php'; ?>
  <div class="p-4">
    <div class="mb-4">
      <a href="javascript:history.back()" class="text-decoration-none d-flex align-items-center gap-2 text-secondary">
        <i class="bi bi-arrow-left"></i> Go Back
      </a>
    </div>

    <!-- Location Filter Section -->
    <div class="filter-section">
      <h6 class="fw-semibold mb-2">
        <i class="bi bi-geo-alt-fill me-2"></i>Location
      </h6>
      <div class="d-flex flex-wrap gap-2 mt-2">
        <a href="?location=all" class="location-badge all <?php echo $selectedLocation === 'all' ? 'active' : ''; ?>">
          <i class="bi bi-grid-3x3-gap-fill me-1"></i> All Locations
        </a>
        <?php foreach ($locations as $loc): ?>
          <a href="?location=<?php echo urlencode($loc); ?>" 
             class="location-badge <?php echo $selectedLocation === $loc ? 'active' : ''; ?>">
            <?php echo htmlspecialchars($loc); ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- KPI Cards -->
    <div class="row g-4 mb-4">
      <div class="col-md-6">
        <div class="kpi-card danger">
          <div class="kpi-icon danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
          </div>
          <div class="kpi-value"><?php echo $dangerCount; ?></div>
          <div class="kpi-label">
            Danger Alerts
            <?php if ($selectedLocation !== 'all'): ?>
              <small class="text-muted d-block mt-1">in <?php echo htmlspecialchars($selectedLocation); ?></small>
            <?php else: ?>
              <small class="text-muted d-block mt-1">across all locations</small>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="kpi-card warning">
          <div class="kpi-icon warning">
            <i class="bi bi-exclamation-circle-fill"></i>
          </div>
          <div class="kpi-value"><?php echo $warningCount; ?></div>
          <div class="kpi-label">
            Warning Alerts
            <?php if ($selectedLocation !== 'all'): ?>
              <small class="text-muted d-block mt-1">in <?php echo htmlspecialchars($selectedLocation); ?></small>
            <?php else: ?>
              <small class="text-muted d-block mt-1">across all locations</small>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Alerts Table Card -->
    <div class="card table-card">
      <div class="table-card-header">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-bell-fill text-muted"></i>
          <span class="fw-semibold">System Alerts</span>
          <!-- REMOVED: location badge beside title -->
        </div>
        <!-- REMOVED: record count text -->
      </div>

      <?php if (!$rows): ?>
        <div class="empty-state">
          <div class="empty-state-icon"><i class="bi bi-bell"></i></div>
          <div class="empty-state-title">No alerts</div>
          <div class="empty-state-text">
            <?php if ($selectedLocation !== 'all'): ?>
              No alerts found in <strong><?php echo htmlspecialchars($selectedLocation); ?></strong>. 
              <a href="?location=all" class="location-link">View all locations</a>
            <?php else: ?>
              System alerts will appear here.
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th style="width:48px;"></th>
                <th>Task Title</th>
                <th>Location</th>
                <th>Severity</th>
                <th>Created</th>
                <th>Details</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $a): ?>
                <?php $sev = (string)($a['severity'] ?? 'warning'); ?>
                <tr>
                  <td>
                    <div class="notif-dropdown-icon notif-dropdown-icon--<?php echo $sev === 'danger' ? 'danger' : 'warning'; ?>">
                      <i class="bi bi-<?php echo $sev === 'danger' ? 'exclamation-triangle-fill' : 'exclamation-circle-fill'; ?>"></i>
                    </div>
                  </td>
                  <td><?php echo htmlspecialchars((string)$a['title']); ?></td>
                  <td>
                    <a href="?location=<?php echo urlencode($a['location'] ?? ''); ?>" 
                       class="location-link">
                      <?php echo htmlspecialchars((string)($a['location'] ?? 'N/A')); ?>
                    </a>
                  </td>
                  <td>
                    <?php if ($sev === 'danger'): ?>
                      <span class="badge-danger">Danger</span>
                    <?php else: ?>
                      <span class="badge-warning">Warning</span>
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars((string)$a['created_at']); ?></td>
                  <td><?php echo htmlspecialchars((string)($a['details'] ?? '')); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Styled Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination-container d-flex flex-wrap align-items-center justify-content-between gap-3">
          <div class="pagination-info">
            Showing <?php echo $offset + 1; ?>–<?php echo min($offset + $perPage, $totalAlerts); ?> • Page <?php echo $page; ?> of <?php echo $totalPages; ?>
          </div>
          <nav>
            <ul class="pagination mb-0">
              <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?location=<?php echo urlencode($selectedLocation); ?>&page=<?php echo $page - 1; ?>">
                  <i class="bi bi-chevron-left"></i> Previous
                </a>
              </li>
              <?php
              $start = max(1, $page - 2);
              $end = min($totalPages, $page + 2);
              for ($i = $start; $i <= $end; $i++):
              ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                  <a class="page-link" href="?location=<?php echo urlencode($selectedLocation); ?>&page=<?php echo $i; ?>">
                    <?php echo $i; ?>
                  </a>
                </li>
              <?php endfor; ?>
              <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                <a class="page-link" href="?location=<?php echo urlencode($selectedLocation); ?>&page=<?php echo $page + 1; ?>">
                  Next <i class="bi bi-chevron-right"></i>
                </a>
              </li>
            </ul>
          </nav>
        </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>