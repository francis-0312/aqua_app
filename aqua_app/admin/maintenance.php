<?php
declare(strict_types=1);
session_start();
// Auth check
if (!isset($_SESSION['admin_id'])) { 
    header('Location: ../login.php'); 
    exit; 
}
// Database connection with error handling
$connPath = __DIR__ . '/../connection.php';
if (!file_exists($connPath)) {
    $_SESSION['error'] = "Database configuration file missing!";
    header('Location: ../login.php');
    exit;
}
require_once $connPath;
if (!isset($pdo) || !$pdo instanceof PDO) {
    $_SESSION['error'] = "Database connection failed!";
    header('Location: ../login.php');
    exit;
}

// Get selected location
$selectedLocation = $_GET['location'] ?? 'all';

// Pagination setup — 5 records per page
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 5;
$offset = ($page - 1) * $perPage;

// Get all distinct locations
$locationsStmt = $pdo->query("SELECT DISTINCT location FROM maintenance WHERE location IS NOT NULL AND location != '' ORDER BY location");
$locations = $locationsStmt->fetchAll(PDO::FETCH_COLUMN);

// Build WHERE clause
$where = '';
$params = [];
if ($selectedLocation !== 'all') {
    $where = "WHERE location = ?";
    $params[] = $selectedLocation;
}

// UPLOAD PROOF PHOTO + MARK AS DONE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_proof') {
    $id = (int)($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        $_SESSION['error'] = "Invalid task ID!";
        header('Location: maintenance.php');
        exit;
    }
    try {
        $checkStmt = $pdo->prepare("SELECT status FROM maintenance WHERE id = ?");
        $checkStmt->execute([$id]);
        $currentStatus = $checkStmt->fetchColumn();
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header('Location: maintenance.php');
        exit;
    }
    if ($currentStatus === 'done') {
        $_SESSION['error'] = "Task is already completed!";
        header('Location: maintenance.php');
        exit;
    }
    if (!isset($_FILES['proof_photo']) || $_FILES['proof_photo']['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => "File too large (server limit)",
            UPLOAD_ERR_FORM_SIZE => "File too large (form limit)",
            UPLOAD_ERR_PARTIAL => "Partial upload, try again",
            UPLOAD_ERR_NO_FILE => "Please select a photo to upload!"
        ];
        $errCode = $_FILES['proof_photo']['error'] ?? UPLOAD_ERR_NO_FILE;
        $_SESSION['error'] = $errors[$errCode] ?? "Upload error (code: $errCode)";
        header('Location: maintenance.php');
        exit;
    }
    if ($_FILES['proof_photo']['size'] > 5 * 1024 * 1024) {
        $_SESSION['error'] = "File too large! Maximum 5MB.";
        header('Location: maintenance.php');
        exit;
    }
    $uploadDir = __DIR__ . '/../uploads/maintenance/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            $_SESSION['error'] = "Failed to create upload folder. Check permissions.";
            header('Location: maintenance.php');
            exit;
        }
    }
    $extension = strtolower(pathinfo($_FILES['proof_photo']['name'], PATHINFO_EXTENSION));
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($extension, $allowedTypes, true)) {
        $_SESSION['error'] = "Only JPG, PNG, GIF & WebP files are allowed!";
        header('Location: maintenance.php');
        exit;
    }
    $safeFilename = preg_replace('/[^A-Za-z0-9_\-]/', '_', "proof_{$id}_" . time()) . ".$extension";
    $filepath = $uploadDir . $safeFilename;
    $dbPath = 'uploads/maintenance/' . $safeFilename;
    if (move_uploaded_file($_FILES['proof_photo']['tmp_name'], $filepath)) {
        try {
            $stmt = $pdo->prepare("UPDATE maintenance SET proof_photo = ?, status = 'done' WHERE id = ?");
            $stmt->execute([$dbPath, $id]);
            $_SESSION['success'] = "Proof uploaded! Task marked as Done.";
        } catch (PDOException $e) {
            @unlink($filepath);
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Failed to save file. Check folder permissions.";
    }
    
    header('Location: maintenance.php' . ($selectedLocation !== 'all' ? "?location=" . urlencode($selectedLocation) : ''));
    exit;
}

// CREATE TASK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_task') {
    $title = trim((string)($_POST['title'] ?? ''));
    
    // Handle location: use selected or new input
    $locationSelect = trim((string)($_POST['location_select'] ?? ''));
    $locationNew = trim((string)($_POST['location_new'] ?? ''));
    
    if ($locationSelect === 'add_new' && !empty($locationNew)) {
        $location = $locationNew;
    } elseif ($locationSelect !== 'add_new' && !empty($locationSelect)) {
        $location = $locationSelect;
    } else {
        $location = '';
    }
    
    $scheduled_for = trim((string)($_POST['scheduled_for'] ?? ''));
    $details = trim((string)($_POST['details'] ?? ''));
    $status = 'in_progress';
    
    if (empty($title)) {
        $_SESSION['error'] = "Task title is required!";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO maintenance (title, location, scheduled_for, details, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $location ?: null, $scheduled_for ?: null, $details, $status]);
            $_SESSION['success'] = "New task created successfully!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
    
    header('Location: maintenance.php');
    exit;
}

// DELETE TASK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_task') {
    $id = (int)($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        $_SESSION['error'] = "Invalid task ID!";
    } else {
        try {
            $getPhoto = $pdo->prepare("SELECT proof_photo FROM maintenance WHERE id = ?");
            $getPhoto->execute([$id]);
            $photo = $getPhoto->fetchColumn();
            
            if ($photo && is_string($photo)) {
                $fullPath = __DIR__ . '/../' . ltrim($photo, '/');
                if (file_exists($fullPath) && is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
            
            $stmt = $pdo->prepare("DELETE FROM maintenance WHERE id = ?");
            $stmt->execute([$id]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['success'] = "Task deleted successfully!";
            } else {
                $_SESSION['error'] = "Task not found!";
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
    
    header('Location: maintenance.php' . ($selectedLocation !== 'all' ? "?location=" . urlencode($selectedLocation) : ''));
    exit;
}

// Get total records (filtered)
$countSql = "SELECT COUNT(*) FROM maintenance $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalRecords / $perPage);

// Get KPI counts (filtered)
$progressCount = $doneCount = 0;
$kpiSql = "SELECT status FROM maintenance $where";
$kpiStmt = $pdo->prepare($kpiSql);
$kpiStmt->execute($params);
$allStatuses = $kpiStmt->fetchAll();
foreach ($allStatuses as $r) {
    if (($r['status'] ?? 'in_progress') === 'done') $doneCount++; else $progressCount++;
}

// Get paginated records (filtered)
$sql = "SELECT * FROM maintenance $where ORDER BY id DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

function formatDate(?string $datetime): string {
    if (empty($datetime)) return '<span class="text-muted fst-italic">—</span>';
    try {
        $dt = new DateTime($datetime);
        return htmlspecialchars($dt->format('M j, Y g:i A'));
    } catch (Exception $e) {
        return htmlspecialchars($datetime);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Maintenance Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <style>
    :root {
      --red-primary: #dc2626;
      --red-dark: #991b1b;
      --red-darker: #7f1d1d;
      --red-light: #fef2f2;
      --red-border: #fecaca;
      --success: #16a34a;
      --info: #0284c7;
      --gray-50: #f9fafb;
      --gray-100: #f3f4f6;
      --gray-200: #e5e7eb;
      --gray-700: #374151;
      --gray-800: #1f2937;
      --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
      --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
      --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }
    * { box-sizing: border-box; }
    body { 
      font-family: 'Inter', sans-serif; 
      background-color: #f8fafc;
      color: var(--gray-800);
      line-height: 1.5;
    }
    .page-header {
      margin-bottom: 2rem;
      padding-bottom: 1rem;
      border-bottom: 1px solid var(--gray-200);
    }
    .page-title {
      font-weight: 700;
      font-size: 1.75rem;
      color: var(--gray-800);
      margin: 0;
    }
    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 0.375rem;
      color: var(--gray-700);
      text-decoration: none;
      font-size: 0.875rem;
      margin-bottom: 1rem;
      transition: color 0.2s ease;
    }
    .back-link:hover { color: var(--red-dark); }
    
    /* Location Filter */
    .filter-section {
      background: var(--red-light);
      border-radius: 12px;
      padding: 1rem 1.25rem;
      margin-bottom: 1.5rem;
      border: 1px solid var(--red-border);
    }
    .filter-section h6 { 
      color: var(--red-dark); 
      font-weight: 600;
      margin-bottom: 0.5rem;
    }
    .location-badge {
      display: inline-block;
      padding: 6px 14px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 500;
      margin: 2px;
      background: #fff;
      color: #495057;
      border: 1px solid #e5e7eb;
      transition: all 0.25s ease;
      text-decoration: none;
    }
    .location-badge:hover, .location-badge.active {
      background: var(--red-dark);
      color: #fff;
      border-color: var(--red-dark);
      box-shadow: 0 2px 8px rgba(153, 27, 27, 0.25);
    }
    .location-badge.all {
      background: #1f2937;
      color: #fff;
      border-color: #1f2937;
    }
    .location-badge.all:hover, .location-badge.all.active {
      background: var(--red-dark);
      border-color: var(--red-dark);
    }
    
    /* Location link in table */
    .location-link {
      color: var(--red-dark) !important;
      text-decoration: none;
      font-weight: 600;
    }
    .location-link:hover {
      color: var(--red-darker) !important;
      text-decoration: underline;
    }
    
    .kpi-card {
      background: #ffffff;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: var(--shadow-md);
      border: 1px solid var(--gray-200);
      transition: all 0.3s ease;
      height: 100%;
    }
    .kpi-card:hover { 
      transform: translateY(-4px); 
      box-shadow: var(--shadow-lg);
    }
    .kpi-card.in-progress { border-left: 4px solid var(--info); }
    .kpi-card.done { border-left: 4px solid var(--success); }
    .kpi-icon {
      width: 48px;
      height: 48px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
      margin-bottom: 1rem;
    }
    .kpi-icon.in-progress { background: rgba(2, 132, 199, 0.08); color: var(--info); }
    .kpi-icon.done { background: rgba(22, 163, 74, 0.08); color: var(--success); }
    .kpi-value { font-size: 2rem; font-weight: 800; line-height: 1; margin-bottom: 0.25rem; }
    .kpi-label { 
      font-size: 0.875rem; 
      color: #6b7280; 
      font-weight: 500; 
    }
    .kpi-label small { 
      font-weight: 400; 
      opacity: 0.8; 
    }
    .status-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.375rem;
      padding: 0.375rem 0.875rem;
      border-radius: 50px;
      font-size: 0.8125rem;
      font-weight: 600;
      letter-spacing: 0.01em;
    }
    .status-badge.in-progress { background: rgba(2, 132, 199, 0.1); color: var(--info); }
    .status-badge.done { background: rgba(22, 163, 74, 0.1); color: var(--success); }
    .status-display {
      display: inline-flex;
      align-items: center;
      gap: 0.375rem;
      padding: 0.375rem 0.875rem;
      border-radius: 50px;
      font-size: 0.8125rem;
      font-weight: 600;
      background: rgba(2, 132, 199, 0.1);
      color: var(--info);
      cursor: default;
      user-select: none;
    }
    .btn-primary-red {
      background: linear-gradient(135deg, var(--success), #15803d);
      border: none;
      color: white;
      font-weight: 600;
      padding: 0.5rem 1.25rem;
      border-radius: 8px;
      transition: all 0.2s ease;
      box-shadow: 0 2px 4px rgba(22, 163, 74, 0.2);
    }
    .btn-primary-red:hover {
      background: linear-gradient(135deg, #15803d, #166534);
      color: white;
      box-shadow: 0 4px 12px rgba(22, 163, 74, 0.3);
      transform: translateY(-1px);
    }
    .btn-upload {
      background: linear-gradient(135deg, #1e40af, #1e3a8a);
      border: none;
      color: white;
      font-weight: 600;
      padding: 0.4rem 1rem;
      border-radius: 8px;
      font-size: 0.8125rem;
      transition: all 0.2s ease;
      box-shadow: 0 2px 4px rgba(30, 64, 175, 0.2);
    }
    .btn-upload:hover:not(:disabled) {
      background: linear-gradient(135deg, #1e3a8a, #172554);
      color: white;
      box-shadow: 0 4px 10px rgba(30, 64, 175, 0.3);
      transform: translateY(-1px);
    }
    .btn-upload:disabled {
      background: #93c5fd;
      cursor: not-allowed;
      opacity: 0.7;
      transform: none;
      box-shadow: none;
    }
    .btn-loading {
      pointer-events: none;
      opacity: 0.85;
    }
    .btn-loading .spinner-border {
      width: 1rem;
      height: 1rem;
      border-width: 0.15em;
      margin-right: 0.5rem;
      vertical-align: middle;
    }
    .table-card {
      background: white;
      border-radius: 12px;
      box-shadow: var(--shadow-md);
      border: 1px solid var(--gray-200);
      overflow: hidden;
    }
    .table-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1rem 1.5rem;
      border-bottom: 1px solid var(--gray-100);
      background: var(--gray-50);
    }
    .table thead { background: var(--gray-50); }
    .table th {
      font-weight: 600;
      font-size: 0.8125rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #6b7280;
      border-bottom: 1px solid var(--gray-200);
      padding: 0.875rem 1rem;
    }
    .table td {
      padding: 1rem;
      vertical-align: middle;
      border-bottom: 1px solid var(--gray-100);
    }
    .table tbody tr { transition: background-color 0.15s ease; }
    .table tbody tr:hover { background-color: var(--gray-50); }
    .proof-photo-preview {
      width: 64px;
      height: 44px;
      border-radius: 6px;
      object-fit: cover;
      cursor: pointer;
      border: 1px solid var(--gray-200);
      transition: all 0.2s ease;
    }
    .proof-photo-preview:hover { 
      transform: scale(1.15); 
      box-shadow: var(--shadow-md);
    }
    .upload-form-cell { min-width: 260px; }
    .file-input-wrapper { width: 100%; }
    .form-control-file-custom {
      border: 1px solid var(--red-border);
      border-radius: 8px;
      padding: 0.5rem;
      font-size: 0.8125rem;
      background: var(--red-light);
    }
    .selected-preview-img {
      max-width: 100%;
      max-height: 260px;
      object-fit: contain;
      border-radius: 10px;
      border: 3px solid var(--red-border);
      margin: 0.75rem 0;
      background: #fff;
      padding: 0.5rem;
      box-shadow: var(--shadow-sm);
    }
    .file-name-text { 
      font-size: 0.8125rem; 
      color: #6b7280; 
      margin-top: 0.5rem; 
    }
    .delete-btn {
      color: var(--red-primary);
      background: transparent;
      border: none;
      padding: 0.375rem 0.5rem;
      border-radius: 6px;
      transition: all 0.2s ease;
    }
    .delete-btn:hover { 
      background: var(--red-light); 
      color: var(--red-dark);
    }
    .empty-state { 
      padding: 3rem 1rem; 
      text-align: center; 
    }
    .empty-state-icon { 
      font-size: 3rem; 
      color: var(--gray-200); 
      margin-bottom: 1rem; 
    }
    .empty-state-title { 
      font-weight: 700; 
      color: var(--gray-800); 
      margin-bottom: 0.5rem; 
    }
    .empty-state-text { 
      color: #6b7280; 
      font-size: 0.875rem; 
    }
    .alert {
      border: none;
      border-radius: 8px;
      box-shadow: var(--shadow-sm);
    }
    .alert-success {
      background: #f0fdf4;
      color: #166534;
      border-left: 4px solid var(--success);
    }
    .alert-danger {
      background: var(--red-light);
      color: var(--red-dark);
      border-left: 4px solid var(--red-primary);
    }
    .modal-header {
      border-bottom: 1px solid var(--gray-100);
      padding: 1rem 1.25rem;
    }
    .modal-title {
      font-weight: 700;
      font-size: 1.125rem;
    }
    .modal-footer {
      border-top: 1px solid var(--gray-100);
      padding: 1rem 1.25rem;
    }
    .btn-close:focus { box-shadow: none; }
    
    /* Pagination */
    .pagination-container {
      padding: 1rem 1.25rem;
      border-top: 1px solid rgba(0,0,0,0.05);
      background: #fff;
    }
    .page-link {
      border: 1px solid #e5e7eb !important;
      color: #4b5563 !important;
      border-radius: 10px !important;
      margin: 0 4px;
      font-weight: 500;
      padding: 0.5rem 0.85rem;
      transition: all 0.25s ease;
      background: #fff !important;
    }
    .page-link:hover {
      background: var(--red-light) !important;
      border-color: var(--red-dark) !important;
      color: var(--red-dark) !important;
      transform: translateY(-1px);
    }
    .page-item.active .page-link {
      background: var(--red-dark) !important;
      border-color: var(--red-dark) !important;
      color: #fff !important;
      box-shadow: 0 4px 10px rgba(153, 27, 27, 0.3);
    }
    .page-item.disabled .page-link {
      color: #9ca3af !important;
      background: #f3f4f6 !important;
      border-color: #e5e7eb !important;
      box-shadow: none;
      transform: none;
    }
    .pagination-info {
      font-size: 0.875rem;
      color: #6b7280;
      font-weight: 500;
    }
    
    /* New location input toggle */
    #newLocationGroup {
      display: none;
    }
  </style>
</head>
<body>
<div class="d-flex" id="appWrapper">
<?php $activePage = 'maintenance'; include __DIR__ . '/_sidebar.php'; ?>
<div id="pageContent">
  <?php $pageTitle = 'Maintenance Management'; $pageIcon = 'bi-tools'; include __DIR__ . '/_topbar.php'; ?>
  <div class="p-4">
     <div class="mb-4">
      <a href="javascript:history.back()" class="text-decoration-none d-flex align-items-center gap-2 text-secondary">
        <i class="bi bi-arrow-left"></i> Go Back
      </a>
    </div>
    
    <?php if (isset($_SESSION['success'])): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <!-- Location Filter Section -->
    <div class="filter-section">
      <h6 class="mb-2">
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
        <div class="kpi-card in-progress">
          <div class="kpi-icon in-progress"><i class="bi bi-clock-history"></i></div>
          <div class="kpi-value"><?php echo $progressCount; ?></div>
          <div class="kpi-label">
            Tasks In Progress
            <?php if ($selectedLocation !== 'all'): ?>
              <small class="d-block mt-1">in <?php echo htmlspecialchars($selectedLocation); ?></small>
            <?php else: ?>
              <small class="d-block mt-1">across all locations</small>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="kpi-card done">
          <div class="kpi-icon done"><i class="bi bi-check-circle"></i></div>
          <div class="kpi-value"><?php echo $doneCount; ?></div>
          <div class="kpi-label">
            Tasks Done
            <?php if ($selectedLocation !== 'all'): ?>
              <small class="d-block mt-1">in <?php echo htmlspecialchars($selectedLocation); ?></small>
            <?php else: ?>
              <small class="d-block mt-1">across all locations</small>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h5 class="fw-semibold mb-0">Task List</h5>
      <button class="btn btn-primary-red" data-bs-toggle="modal" data-bs-target="#addTaskModal">
        <i class="bi bi-plus-lg me-1"></i> Create New Task
      </button>
    </div>

    <!-- Add Task Modal — Choose or Add Location -->
    <div class="modal fade" id="addTaskModal" tabindex="-1" aria-labelledby="addTaskModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST">
            <div class="modal-header">
              <h5 class="modal-title" id="addTaskModalLabel">
                <i class="bi bi-tools text-danger me-2"></i>New Maintenance Task
              </h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="action" value="create_task">
              <div class="mb-3">
                <label class="form-label fw-semibold">Task Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" required placeholder="Enter maintenance task title" autofocus>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Location</label>
                <select name="location_select" id="locationSelect" class="form-select">
                  <option value="">— Select Location —</option>
                  <?php foreach ($locations as $loc): ?>
                    <option value="<?php echo htmlspecialchars($loc); ?>">
                      <?php echo htmlspecialchars($loc); ?>
                    </option>
                  <?php endforeach; ?>
                  <option value="add_new">➕ Add New Location...</option>
                </select>
              </div>
              <div class="mb-3" id="newLocationGroup">
                <label class="form-label fw-semibold">New Location Name</label>
                <input type="text" name="location_new" id="locationNew" class="form-control" placeholder="Enter new location name">
              </div>
              <div class="mb-3">
              <label class="form-label fw-semibold">Scheduled Date & Time</label>
              <?php 
                // Get current datetime in ISO format (YYYY-MM-DDTHH:MM) for min attribute
                $minDateTime = date('Y-m-d\TH:i');
              ?>
              <input type="datetime-local" name="scheduled_for" class="form-control" 
                    min="<?php echo $minDateTime; ?>">
              <small class="text-muted d-block mt-1">Cannot select past date/time</small>
            </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Details & Description</label>
                <textarea name="details" class="form-control" rows="4" placeholder="Enter task details and notes..."></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn-primary-red">Create Task</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="table-card">
      <div class="table-card-header">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-list-check" style="color: var(--red-dark);"></i>
          <span class="fw-semibold">Task List</span>
        </div>
      </div>
      
      <?php if (empty($rows)): ?>
        <div class="empty-state">
          <div class="empty-state-icon"><i class="bi bi-inbox"></i></div>
          <div class="empty-state-title">No Tasks Found</div>
          <div class="empty-state-text">
            <?php if ($selectedLocation !== 'all'): ?>
              No tasks in <strong><?php echo htmlspecialchars($selectedLocation); ?></strong>. 
              <a href="?location=all" class="location-link">View all locations</a>
            <?php else: ?>
              Click "Create New Task" to add your first maintenance record.
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th style="width:48px;"></th>
                <th>Task Title</th>
                <th>Location</th>
                <th>Current Status</th>
                <th>Proof of Completion</th>
                <th>Scheduled Date</th>
                <th>Details</th>
                <th class="text-center" style="width:70px;">Remove</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $m): 
                $st = (string)($m['status'] ?? 'in_progress');
                $hasProof = !empty($m['proof_photo']);
                $loc = (string)($m['location'] ?? '');
              ?>
                <tr>
                  <td>
                    <?php if ($st === 'done'): ?>
                      <span class="d-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle" style="width:32px;height:32px;">
                        <i class="bi bi-check-lg"></i>
                      </span>
                    <?php else: ?>
                      <span class="d-flex align-items-center justify-content-center bg-info bg-opacity-10 text-info rounded-circle" style="width:32px;height:32px;">
                        <i class="bi bi-clock"></i>
                      </span>
                    <?php endif; ?>
                  </td>
                  <td class="fw-semibold text-dark"><?php echo htmlspecialchars((string)($m['title'] ?? '')); ?></td>
                  <td>
                    <?php if (!empty($loc)): ?>
                      <a href="?location=<?php echo urlencode($loc); ?>" class="location-link">
                        <?php echo htmlspecialchars($loc); ?>
                      </a>
                    <?php else: ?>
                      <span class="text-muted fst-italic">N/A</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($st === 'done'): ?>
                      <span class="status-badge done">Done</span>
                    <?php else: ?>
                      <span class="status-display">In Progress</span>
                    <?php endif; ?>
                  </td>
                  
                  <td class="upload-form-cell">
                    <?php if ($hasProof): ?>
                      <a href="../<?php echo htmlspecialchars(ltrim((string)$m['proof_photo'], '/')); ?>" target="_blank" title="Click to view full-size proof">
                        <img src="../<?php echo htmlspecialchars(ltrim((string)$m['proof_photo'], '/')); ?>" 
                             class="proof-photo-preview" alt="Proof of completion">
                      </a>
                    <?php elseif ($st === 'in_progress'): ?>
                      <form method="POST" enctype="multipart/form-data" class="file-input-wrapper" id="uploadForm-<?php echo (int)$m['id']; ?>">
                        <input type="hidden" name="action" value="upload_proof">
                        <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
                        <input type="hidden" name="location" value="<?php echo htmlspecialchars($selectedLocation); ?>">
                        <input type="file" name="proof_photo" accept="image/*" required 
                               class="form-control form-control-file-custom mb-2" id="file-<?php echo (int)$m['id']; ?>"
                               onchange="previewPhoto(<?php echo (int)$m['id']; ?>, this)">
                        <button type="button" class="btn-upload w-100" 
                                id="uploadBtn-<?php echo (int)$m['id']; ?>"
                                onclick="confirmUpload(<?php echo (int)$m['id']; ?>)" disabled>
                          Upload & Mark Done
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted fst-italic">—</span>
                    <?php endif; ?>
                  </td>
                  
                  <td><?php echo formatDate((string)($m['scheduled_for'] ?? '')); ?></td>
                  <td class="text-wrap text-muted small">
                    <?php 
                    $details = (string)($m['details'] ?? '');
                    echo !empty($details) ? nl2br(htmlspecialchars($details)) : '<span class="fst-italic">No details provided</span>'; 
                    ?>
                  </td>
                  <td class="text-center">
                    <button type="button" class="delete-btn" 
                            data-id="<?php echo (int)$m['id']; ?>" title="Delete this task">
                      <i class="bi bi-trash3"></i>
                    </button>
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
            Showing <?php echo $offset + 1; ?>–<?php echo min($offset + $perPage, $totalRecords); ?> • Page <?php echo $page; ?> of <?php echo $totalPages; ?>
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
<script>
// Toggle new location input
document.getElementById('locationSelect').addEventListener('change', function() {
  const newGroup = document.getElementById('newLocationGroup');
  const newInput = document.getElementById('locationNew');
  if (this.value === 'add_new') {
    newGroup.style.display = 'block';
    newInput.required = true;
    newInput.focus();
  } else {
    newGroup.style.display = 'none';
    newInput.required = false;
    newInput.value = '';
  }
});

let photoPreviewData = {};
function previewPhoto(taskId, input) {
  if (!input.files || !input.files[0]) {
    photoPreviewData[taskId] = null;
    const btn = document.getElementById(`uploadBtn-${taskId}`);
    if (btn) btn.disabled = true;
    return;
  }
  const file = input.files[0];
  photoPreviewData[taskId] = {
    file: file,
    name: file.name,
    size: (file.size / 1024 / 1024).toFixed(2) + ' MB'
  };
  const reader = new FileReader();
  reader.onload = function(e) {
    photoPreviewData[taskId].dataUrl = e.target.result;
    const btn = document.getElementById(`uploadBtn-${taskId}`);
    if (btn) btn.disabled = false;
  };
  reader.readAsDataURL(file);
}
function confirmUpload(taskId) {
  const preview = photoPreviewData[taskId];
  if (!preview || !preview.dataUrl) {
    Swal.fire({
      icon: 'warning',
      title: 'Please Select a Photo',
      text: 'Choose an image file first before submitting proof.',
      confirmButtonColor: '#991b1b',
      timer: 2500
    });
    return;
  }
  
  Swal.fire({
    title: '<span style="color:#991b1b;font-weight:700;">Review Proof Photo</span>',
    html: `
      <div style="text-align:center; padding: 0.5rem 0;">
        <p style="color:#6b7280; font-size:0.875rem; margin-bottom:0.5rem;">
          Please verify that this is the correct photo before submitting:
        </p>
        <img src="${preview.dataUrl}" class="selected-preview-img" alt="Preview of selected photo">
        <div class="file-name-text">
          <strong style="color:#1f2937;">${preview.name}</strong><br>
          File size: ${preview.size}
        </div>
        <p style="margin-top:1rem; font-size:0.8125rem; color:#991b1b; font-weight:500;">
          Once submitted, the task will be marked as <strong>Done</strong> and cannot be modified.
        </p>
      </div>
    `,
    showCancelButton: true,
    confirmButtonColor: '#af1e1e',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Yes, Submit & Mark Done',
    cancelButtonText: 'Cancel',
    focusCancel: true,
    showLoaderOnConfirm: true,
    preConfirm: () => {
      return new Promise(resolve => {
        const btn = document.getElementById(`uploadBtn-${taskId}`);
        if (btn) {
          btn.classList.add('btn-loading');
          btn.innerHTML = 'Uploading...';
          btn.disabled = true;
        }
        const form = document.getElementById(`uploadForm-${taskId}`);
        if (form) form.submit();
        resolve();
      });
    },
    allowOutsideClick: () => !Swal.isLoading()
  });
}
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      const id = btn.dataset.id;
      Swal.fire({
        title: '<span style="color:#991b1b;">Delete Task?</span>',
        text: 'This action cannot be undone — proceed with caution.',
        icon: 'warning',
        iconColor: '#dcc009',
        showCancelButton: true,
        confirmButtonColor: '#991b1b',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Delete',
        cancelButtonText: 'Cancel',
        focusCancel: true
      }).then((result) => {
        if (result.isConfirmed) {
          const form = document.createElement('form');
          form.method = 'POST';
          form.style.display = 'none';
          form.innerHTML = `
            <input type="hidden" name="action" value="delete_task">
            <input type="hidden" name="id" value="${id}">
            <input type="hidden" name="location" value="<?php echo htmlspecialchars($selectedLocation); ?>">
          `;
          document.body.appendChild(form);
          form.submit();
        }
      });
    });
  });
});
</script>
<script src="../assets/js/app.js"></script>
</body>
</html>