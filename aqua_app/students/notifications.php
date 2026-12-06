<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['student_id'])) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../connection.php';
$studentId = (int)$_SESSION['student_id'];
// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del = $pdo->prepare("DELETE FROM notifications WHERE id = :id AND student_id = :sid");
    $del->execute([
        ':id' => (int)$_POST['delete_id'],
        ':sid' => $studentId
    ]);
    
    // Preserve toggle state AND show success
    $params = ['deleted' => '1'];
    if (!empty($_POST['toggle_state']) && $_POST['toggle_state'] === 'on') {
        $params['toggle'] = 'on';
    }
    header("Location: " . $_SERVER['PHP_SELF'] . '?' . http_build_query($params));
    exit;
}
// Get toggle state from URL or cookie
$isToggleOn = false;
if (isset($_GET['toggle'])) {
    $isToggleOn = $_GET['toggle'] === 'on';
    setcookie('skip_confirm', $isToggleOn ? '1' : '0', time() + 86400 * 30, "/"); // 30 days
} elseif (isset($_COOKIE['skip_confirm'])) {
    $isToggleOn = $_COOKIE['skip_confirm'] === '1';
}
// Success message flag
$showSuccess = isset($_GET['deleted']) && $_GET['deleted'] === '1';
$rows = $pdo->prepare('SELECT * FROM notifications WHERE student_id = :sid ORDER BY id DESC LIMIT 50');
$rows->execute([':sid' => $studentId]);
$notifs = $rows->fetchAll();
// Group notifications by date
$grouped = [];
foreach ($notifs as $n) {
    $dateKey = date('Y-m-d', strtotime($n['created_at']));
    if (!isset($grouped[$dateKey])) {
        $grouped[$dateKey] = [
            'label' => date('F j, Y', strtotime($n['created_at'])),
            'items' => []
        ];
    }
    $grouped[$dateKey]['items'][] = $n;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Notifications</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    .notif-card {
      border-left: 4px solid;
      transition: all 0.25s ease;
      border-radius: 10px;
      margin-bottom: 0.6rem;
    }
    .notif-card:hover {
      box-shadow: 0 2px 8px rgba(0,0,0,0.08);
      transform: translateY(-1px);
    }
    .notif-card--unread { border-left-color: #dc3545; }
    .notif-card--read    { border-left-color: #198754; }
    .notif-card--danger  { background-color: #fdf2f2; }
    .notif-card--warning  { background-color: #fff9eb; }
    .notif-card--info     { background-color: #f0f7ff; }
    
    .notif-card-body {
      padding: 0.75rem 1rem;
    }
    .date-heading {
      font-size: 0.8rem;
      font-weight: 600;
      color: #6c757d;
      margin: 1.5rem 0 0.5rem;
      padding-bottom: 0.25rem;
      border-bottom: 1px solid #e9ecef;
    }
    /* ========== DELETE BUTTON / X ICON STYLES ========== */
    .delete-btn {
      border: none;
      background: transparent;
      color: #9ca3af;
      font-size: 1rem;
      padding: 0.35rem 0.5rem;
      line-height: 1;
      border-radius: 50%;
      transition: all 0.2s ease;
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .delete-btn:hover {
      color: #dc3545;
      background: rgba(220, 53, 69, 0.12);
    }
    /* Highlight delete button when instant delete is ON */
    .instant-delete-active .delete-btn {
      color: #ef4444;
      border: 1px solid rgba(239, 68, 68, 0.2);
    }
    .empty-state {
      padding: 2.5rem 1rem;
      text-align: center;
    }
    .empty-state-icon {
      font-size: 42px;
      color: #dee2e6;
      margin-bottom: 0.75rem;
    }
    .empty-state-title {
      font-weight: 600;
      color: #212529;
      margin-bottom: 0.4rem;
    }
    .empty-state-text {
      color: #6c757d;
      font-size: 0.85rem;
    }
    /* Toggle Switch */
    .toggle-container {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: #fff;
      padding: 0.9rem 1.25rem;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      margin-bottom: 0.75rem;
      flex-wrap: wrap;
      gap: 0.75rem;
    }
    .toggle-label-text {
      font-weight: 600;
      font-size: 0.9rem;
      color: #1e293b;
    }
    .toggle-desc {
      font-size: 0.78rem;
      color: #64748b;
      margin-top: 0.15rem;
    }
    .toggle-wrapper {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }
    .toggle-status-label {
      font-size: 0.8rem;
      font-weight: 600;
      min-width: 32px;
      text-align: center;
      transition: all 0.2s ease;
    }
    .toggle-status-label.on-label {
      color: #10b981;
    }
    .toggle-status-label.off-label {
      color: #94a3b8;
    }
    .switch {
      position: relative;
      display: inline-block;
      width: 48px;
      height: 26px;
    }
    .switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }
    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #cbd5e1;
      border-radius: 26px;
      transition: 0.3s;
    }
    .slider:before {
      position: absolute;
      content: "";
      height: 20px;
      width: 20px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      border-radius: 50%;
      transition: 0.3s;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    input:checked + .slider {
      background-color: #10b981;
    }
    input:checked + .slider:before {
      transform: translateX(22px);
    }
    /* Highlight Reminder */
    .reminder-alert {
      border-left: 4px solid #f59e0b;
      background-color: #fffbeb;
      color: #92400e;
      font-size: 0.8rem;
      padding: 0.75rem 1rem;
      border-radius: 0 8px 8px 0;
      margin-bottom: 1.25rem;
      transition: opacity 0.3s ease, transform 0.3s ease;
    }
    .reminder-alert.hidden {
      opacity: 0;
      transform: translateY(-5px);
      display: none;
    }
    .reminder-alert i {
      color: #f59e0b;
    }
  </style>
</head>
<body class="<?php echo $isToggleOn ? 'instant-delete-active' : ''; ?>">
<div class="d-flex" id="appWrapper">
<?php $activePage = 'notifications'; include __DIR__ . '/_sidebar.php'; ?>
<div id="pageContent">
  <?php $pageTitle = 'Notifications'; $pageIcon = 'bi-bell-fill'; include __DIR__ . '/_topbar.php'; ?>
  <div class="p-4">
    <div class="mb-3">
      <a href="javascript:history.back()" class="d-inline-flex align-items-center text-decoration-none text-secondary fw-medium">
        <i class="bi bi-arrow-left me-1"></i> Go Back
      </a>
    </div>
    
    <!-- Highlight Reminder -->
    <div id="instantDeleteReminder" class="reminder-alert <?php echo $isToggleOn ? '' : 'hidden'; ?>">
      <i class="bi bi-lightning-charge me-2"></i>
      <strong>Instant Delete Mode Active:</strong> Clicking the 
      <span class="badge bg-danger-subtle text-danger-emphasis rounded-pill px-2 py-1 mx-1" style="font-size: 0.75rem;">
        <i class="bi bi-x-lg me-1"></i>Delete
      </span>
      icon will remove this notification immediately — no confirmation will be shown.
    </div>
    
    <!-- Success Alert - Shows for BOTH modes -->
    <?php if ($showSuccess): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="bi bi-check-circle me-2"></i>Notification deleted successfully!
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <!-- Toggle Section -->
    <div class="toggle-container">
      <div>
        <div class="toggle-label-text">Skip Delete Confirmation</div>
        <div class="toggle-desc">ON = delete instantly. OFF = confirm first.</div>
      </div>
      <div class="toggle-wrapper">
        <span id="offLabel" class="toggle-status-label off-label">Off</span>
        <label class="switch">
          <input type="checkbox" id="confirmToggle" <?php echo $isToggleOn ? 'checked' : ''; ?>>
          <span class="slider"></span>
        </label>
        <span id="onLabel" class="toggle-status-label on-label">On</span>
      </div>
    </div>
    
    <?php if (!$notifs): ?>
      <div class="card">
        <div class="empty-state">
          <div class="empty-state-icon"><i class="bi bi-bell"></i></div>
          <div class="empty-state-title">No notifications</div>
          <div class="empty-state-text">You're all caught up!</div>
        </div>
      </div>
    <?php else: ?>
      <?php foreach ($grouped as $dateGroup): ?>
        <h6 class="date-heading"><?php echo htmlspecialchars($dateGroup['label']); ?></h6>
        <?php foreach ($dateGroup['items'] as $n):
          $sev = (string)($n['severity'] ?? 'info');
          $sevClass = $sev === 'danger' ? 'notif-card--danger' : ($sev === 'warning' ? 'notif-card--warning' : 'notif-card--info');
          $readClass = empty($n['is_read']) ? 'notif-card--unread' : 'notif-card--read';
        ?>
          <div class="notif-card <?php echo $sevClass . ' ' . $readClass; ?>">
            <div class="notif-card-body">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="fw-bold flex-grow-1" style="font-size: 0.925rem;"><?php echo htmlspecialchars((string)$n['title']); ?></div>
                <small class="text-muted text-nowrap me-2" style="font-size: 0.75rem;">
                  <?php echo date('g:i A', strtotime($n['created_at'])); ?>
                </small>
                <!-- DELETE BUTTON with X icon -->
                <button 
                  type="button" 
                  class="delete-btn" 
                  data-delete-id="<?php echo (int)$n['id']; ?>"
                  title="Delete notification"
                >
                  <i class="bi bi-x-lg" aria-label="Delete"></i>
                </button>
              </div>
              <div class="mt-1 text-muted" style="font-size: 0.825rem; line-height: 1.4;">
                <?php echo htmlspecialchars((string)$n['message']); ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
</div>
<!-- REMOVED: Bootstrap Modal - Replaced with SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const confirmToggle = document.getElementById('confirmToggle');
  const instantDeleteReminder = document.getElementById('instantDeleteReminder');
  const offLabel = document.getElementById('offLabel');
  const onLabel = document.getElementById('onLabel');
  
  // Update UI based on toggle state
  function updateToggleDisplay() {
    const isOn = confirmToggle.checked;
    instantDeleteReminder.classList.toggle('hidden', !isOn);
    offLabel.classList.toggle('off-label', !isOn);
    offLabel.style.opacity = isOn ? '0.5' : '1';
    onLabel.classList.toggle('on-label', isOn);
    onLabel.style.opacity = isOn ? '1' : '0.5';
  }
  
  // Initial state
  updateToggleDisplay();
  
  // Save toggle preference to URL & cookie when changed
  confirmToggle.addEventListener('change', () => {
    const newUrl = new URL(window.location);
    if (confirmToggle.checked) {
      newUrl.searchParams.set('toggle', 'on');
    } else {
      newUrl.searchParams.set('toggle', 'off');
    }
    newUrl.searchParams.delete('deleted');
    window.location.replace(newUrl);
  });
  
  // Direct delete function (toggle ON - no confirmation)
  function deleteNow(id) {
    const params = new URLSearchParams();
    params.set('deleted', '1');
    params.set('toggle', 'on');
    
    const formData = new FormData();
    formData.append('delete_id', id);
    formData.append('toggle_state', 'on');
    
    fetch(window.location.href, {
      method: 'POST',
      body: formData
    })
    .then(() => {
      window.location.href = window.location.pathname + '?' + params.toString();
    });
  }
  
  // SweetAlert2 confirmation matching your style
  function showDeleteConfirmation(id) {
    Swal.fire({
      title: '<span style="color:#991b1b;">Delete this Notification?</span>',
      text: 'Are you sure you want to permanently remove this notification? This action cannot be undone.',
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
        // Submit deletion via fetch
        const formData = new FormData();
        formData.append('delete_id', id);
        formData.append('toggle_state', 'off');
        
        const params = new URLSearchParams();
        params.set('deleted', '1');
        
        fetch(window.location.href, {
          method: 'POST',
          body: formData
        })
        .then(() => {
          window.location.href = window.location.pathname + '?' + params.toString();
        });
      }
    });
  }
  
  // Handle delete button clicks
  document.querySelectorAll('.delete-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-delete-id');
      
      if (confirmToggle.checked) {
        // Toggle ON → instant delete
        deleteNow(id);
      } else {
        // Toggle OFF → show SweetAlert2 confirmation
        showDeleteConfirmation(id);
      }
    });
  });
</script>
<script src="../assets/js/app.js"></script>
</body>
</html>