<?php
$_tbUser = (string)($_SESSION['admin_username'] ?? 'admin');
$_tbInitial = strtoupper(substr($_tbUser, 0, 1));
$_tbTitle = $pageTitle ?? 'Dashboard';
$_tbIcon = $pageIcon ?? 'bi-speedometer2';
$_tbAlerts = [];
$_tbAlertCount = 0;

// Get maintenance IN_PROGRESS count
$_tbMaintenanceCount = 0;
if (isset($pdo)) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM maintenance WHERE status = 'in_progress'");
    $_tbMaintenanceCount = (int)$stmt->fetchColumn();
}

if (isset($pdo)) {
    // AJAX: Mark single as read
    if (!empty($_POST['mark_read_id']) && is_numeric($_POST['mark_read_id'])) {
        $stmt = $pdo->prepare("UPDATE alerts SET is_read = 1 WHERE id = ?");
        $stmt->execute([$_POST['mark_read_id']]);
        exit(json_encode(['status' => 'ok']));
    }
    // AJAX: Mark all as read
    if (!empty($_POST['mark_all_read'])) {
        $pdo->query("UPDATE alerts SET is_read = 1 WHERE is_read = 0");
        exit(json_encode(['status' => 'ok']));
    }
    // AJAX: Poll / Refresh alerts
    if (!empty($_POST['refresh_alerts'])) {
        $lastId = !empty($_POST['last_id']) ? (int)$_POST['last_id'] : 0;
        
        // Unread count
        $countStmt = $pdo->query("SELECT COUNT(*) FROM alerts WHERE is_read = 0");
        $unreadCount = (int)$countStmt->fetchColumn();
        // All alerts (fresh from DB)
        $stmt = $pdo->query("SELECT id, title, severity, details, created_at, is_read
                             FROM alerts ORDER BY created_at DESC LIMIT 5");
        $alerts = $stmt->fetchAll();
        // New alerts since last seen
        $stmt2 = $pdo->prepare("SELECT id, title, severity, details, created_at, is_read
                                FROM alerts WHERE id > ? ORDER BY created_at DESC LIMIT 5");
        $stmt2->execute([$lastId]);
        $newAlerts = $stmt2->fetchAll();
        // Maintenance count — in_progress
        $maintStmt = $pdo->query("SELECT COUNT(*) FROM maintenance WHERE status = 'in_progress'");
        $maintenanceCount = (int)$maintStmt->fetchColumn();
        exit(json_encode([
            'unread_count' => $unreadCount,
            'alerts' => $alerts,
            'new_alerts' => $newAlerts,
            'maintenance_count' => $maintenanceCount
        ]));
    }
    // Initial load
    $_tbAlerts = $pdo->query("SELECT id, title, severity, details, created_at, is_read
                             FROM alerts ORDER BY created_at DESC LIMIT 5")->fetchAll();
    
    $_tbAlertCount = (int)$pdo->query("SELECT COUNT(*) FROM alerts 
                                        WHERE is_read = 0")->fetchColumn();
}
?>
<div class="topbar">
  <button class="btn btn-light btn-sm d-lg-none" id="sidebarToggle" onclick="toggleSidebar()">
    <i class="bi bi-list fs-5"></i>
  </button>
  <div class="d-flex align-items-center gap-2">
    <div class="page-header-icon"><i class="bi <?php echo $_tbIcon; ?>"></i></div>
    <span class="fw-semibold"><?php echo htmlspecialchars($_tbTitle); ?></span>
  </div>
  <div class="ms-auto topbar-actions">
    <div class="topbar-notif">
      <button class="topbar-btn" onclick="toggleNotifDropdown(event)" title="Alerts" id="notifBell">
        <i class="bi bi-bell"></i>
        <?php if ($_tbAlertCount > 0): ?>
          <span class="notif-badge" id="badgeNum"><?php echo $_tbAlertCount; ?></span>
        <?php endif; ?>
      </button>
      <div class="notif-dropdown" id="notifDropdown">
        <div class="notif-dropdown-header">
          <span class="fw-semibold" style="font-size:0.85rem;">Alerts</span>
          <div>
            <span id="headerWrap">
              <?php if ($_tbAlertCount > 0): ?>
                <span class="badge-danger" id="headerCount"><?php echo $_tbAlertCount; ?> unread</span>
                <button type="button" class="mark-all-link" onclick="markAllAsRead()">Mark all read</button>
              <?php endif; ?>
            </span>
          </div>
        </div>
        <div class="notif-dropdown-body" id="notifBody">
          <?php if (empty($_tbAlerts)): ?>
            <div class="notif-dropdown-empty">
              <i class="bi bi-bell-slash"></i>
              <div>No alerts yet</div>
            </div>
          <?php else: ?>
            <?php foreach ($_tbAlerts as $_a):
              $__sev = (string)($_a['severity'] ?? 'warning');
              $__iconClass = $__sev === 'danger' ? 'danger' : 'warning';
              $__icon = $__sev === 'danger' ? 'exclamation-triangle-fill' : 'exclamation-circle-fill';
            ?>
              <div class="notif-dropdown-item" id="alert-<?php echo $_a['id']; ?>" style="<?php echo !empty($_a['is_read']) ? 'opacity:0.5;' : ''; ?>">
                <div class="notif-dropdown-icon notif-dropdown-icon--<?php echo $__iconClass; ?>">
                  <i class="bi bi-<?php echo $__icon; ?>"></i>
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="notif-dropdown-title"><?php echo htmlspecialchars((string)$_a['title']); ?></div>
                  <?php if (!empty($_a['details'])): ?>
                    <div class="notif-dropdown-text"><?php echo htmlspecialchars(mb_strimwidth((string)$_a['details'], 0, 60, '...')); ?></div>
                  <?php endif; ?>
                  <div class="notif-dropdown-time"><?php echo htmlspecialchars((string)$_a['created_at']); ?></div>
                </div>
                <?php if (empty($_a['is_read'])): ?>
                  <button type="button" class="mark-read-btn" onclick="markAsRead(<?php echo $_a['id']; ?>)" title="Mark as read">
                    <i class="bi bi-check2"></i>
                  </button>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <a href="alerts.php" class="notif-dropdown-footer">
          View all alerts <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
    <a href="maintenance.php" class="topbar-btn d-none d-sm-flex" id="maintBtn">
      <i class="bi bi-tools"></i>
      <?php if ($_tbMaintenanceCount > 0): ?>
        <span class="notif-badge" id="maintBadge"><?php echo $_tbMaintenanceCount; ?></span>
      <?php endif; ?>
      <span class="maint-tooltip" id="maintTooltip">You have a total of <span class="num-highlight"><?php echo $_tbMaintenanceCount; ?></span> tasks in progress status</span>
    </a>
    <div class="topbar-divider"></div>
    <div class="topbar-profile">
      <button class="topbar-profile-btn" onclick="toggleProfileDropdown(event)">
        <div class="topbar-profile-avatar"><?php echo htmlspecialchars($_tbInitial); ?></div>
        <div class="topbar-profile-info d-none d-lg-block">
          <div class="topbar-profile-name"><?php echo htmlspecialchars($_tbUser); ?></div>
          <div class="topbar-profile-role">Administrator</div>
        </div>
        <i class="bi bi-chevron-down d-none d-lg-block" style="font-size:0.65rem;color:#9ca3af;"></i>
      </button>
      <div class="topbar-dropdown" id="profileDropdown">
        <div class="topbar-dropdown-header">
          <div class="fw-semibold" style="font-size:0.85rem;"><?php echo htmlspecialchars($_tbUser); ?></div>
          <div class="text-muted" style="font-size:0.72rem;">Administrator</div>
        </div>
        <a href="profile.php" class="topbar-dropdown-item">
          <i class="bi bi-person"></i> My Profile
        </a>
        <div class="topbar-dropdown-divider"></div>
        <a href="../logout.php" class="topbar-dropdown-item text-danger btn-logout">
          <i class="bi bi-box-arrow-left"></i> Logout
        </a>
      </div>
    </div>
  </div>
</div>
<style>
.notif-badge {
  position: absolute;
  top: 2px;
  right: 2px;
  background: #dc2626;
  color: white;
  font-size: 0.65rem;
  font-weight: 600;
  min-width: 16px;
  height: 16px;
  line-height: 16px;
  text-align: center;
  border-radius: 10px;
  padding: 0 3px;
}
.topbar-btn { position: relative; }
.notif-dropdown-item {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 10px 12px;
  transition: opacity 0.3s ease;
}
.mark-read-btn {
  background: none;
  border: none;
  color: #9ca3af;
  cursor: pointer;
  padding: 2px 6px;
  border-radius: 4px;
  flex-shrink: 0;
}
.mark-read-btn:hover {
  background: #e5e7eb;
  color: #16a34a;
}
.mark-all-link {
  background: none;
  border: none;
  color: #3b82f6;
  font-size: 0.7rem;
  cursor: pointer;
  margin-left: 8px;
}
.mark-all-link:hover { text-decoration: underline; }
.notif-dropdown-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.notif-dropdown-empty {
  text-align: center;
  padding: 20px;
  color: #6b7280;
}
/* Number highlight — blue text, black background */
.num-highlight {
  background: #000000;
  color: #3b82f6;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 4px;
  margin: 0 3px;
}
/* Maintenance Tooltip Styles — DOWNWARD */
.maint-tooltip {
  position: absolute;
  top: 100%;
  left: 50%;
  transform: translateX(-50%);
  background: #1f2937;
  color: #fff;
  font-size: 0.75rem;
  font-weight: 500;
  padding: 8px 12px;
  border-radius: 6px;
  white-space: nowrap;
  opacity: 0;
  visibility: hidden;
  transition: all 0.2s ease;
  z-index: 50;
  margin-top: 8px;
  pointer-events: none;
}
.maint-tooltip::after {
  content: '';
  position: absolute;
  bottom: 100%;
  left: 50%;
  transform: translateX(-50%);
  border-width: 6px;
  border-style: solid;
  border-color: transparent transparent #1f2937 transparent;
}
#maintBtn:hover .maint-tooltip {
  opacity: 1;
  visibility: visible;
}
</style>
<script>
let lastSeenAlertId = 0;
let pollTimer;
function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}
function updateCount(count, maintenanceCount = null) {
  const bell = document.getElementById('notifBell');
  let badge = document.getElementById('badgeNum');
  const headerWrap = document.getElementById('headerWrap');
  if (count > 0) {
    if (!badge) {
      badge = document.createElement('span');
      badge.id = 'badgeNum';
      badge.className = 'notif-badge';
      bell.appendChild(badge);
    }
    badge.textContent = count;
    headerWrap.innerHTML = `
      <span class="badge-danger" id="headerCount">${count} unread</span>
      <button type="button" class="mark-all-link" onclick="markAllAsRead()">Mark all read</button>
    `;
  } else {
    if (badge) badge.remove();
    headerWrap.innerHTML = '';
  }
  
  // Update maintenance badge and tooltip
  if (maintenanceCount !== null) {
    const maintBtn = document.getElementById('maintBtn');
    let maintBadge = document.getElementById('maintBadge');
    const maintTooltip = document.getElementById('maintTooltip');
    
    if (maintenanceCount > 0) {
      if (!maintBadge) {
        maintBadge = document.createElement('span');
        maintBadge.id = 'maintBadge';
        maintBadge.className = 'notif-badge';
        maintBtn.appendChild(maintBadge);
      }
      maintBadge.textContent = maintenanceCount;
      maintTooltip.innerHTML = `You have a total of <span class="num-highlight">${maintenanceCount}</span> tasks in progress status`;
    } else {
      if (maintBadge) maintBadge.remove();
      maintTooltip.textContent = '';
    }
  }
}
// Render full list from fresh data
function renderAlerts(alerts) {
  const body = document.getElementById('notifBody');
  
  if (!alerts || alerts.length === 0) {
    body.innerHTML = `
      <div class="notif-dropdown-empty">
        <i class="bi bi-bell-slash"></i>
        <div>No alerts yet</div>
      </div>
    `;
    return;
  }
  let html = '';
  alerts.forEach(a => {
    const sev = a.severity || 'warning';
    const icon = sev === 'danger' ? 'exclamation-triangle-fill' : 'exclamation-circle-fill';
    const cls = sev === 'danger' ? 'danger' : 'warning';
    html += `
      <div class="notif-dropdown-item" id="alert-${a.id}" style="${a.is_read ? 'opacity:0.5;' : ''}">
        <div class="notif-dropdown-icon notif-dropdown-icon--${cls}">
          <i class="bi bi-${icon}"></i>
        </div>
        <div class="flex-grow-1 min-w-0">
          <div class="notif-dropdown-title">${escapeHtml(a.title)}</div>
          ${a.details ? `<div class="notif-dropdown-text">${escapeHtml(a.details.substring(0, 60))}${a.details.length > 60 ? '...' : ''}</div>` : ''}
          <div class="notif-dropdown-time">${escapeHtml(a.created_at)}</div>
        </div>
        ${!a.is_read ? `<button type="button" class="mark-read-btn" onclick="markAsRead(${a.id})" title="Mark as read"><i class="bi bi-check2"></i></button>` : ''}
      </div>
    `;
    if (a.id > lastSeenAlertId) lastSeenAlertId = a.id;
  });
  
  body.innerHTML = html;
}
// Refresh everything from server
function refreshAll() {
  fetch('', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'refresh_alerts=1&last_id=' + lastSeenAlertId
  })
  .then(r => r.json())
  .then(res => {
    updateCount(res.unread_count, res.maintenance_count ?? null);
    renderAlerts(res.alerts);
  })
  .catch(err => console.error('Refresh error:', err));
}
function markAsRead(id) {
  fetch('', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'mark_read_id=' + encodeURIComponent(id)
  })
  .then(response => {
    if (!response.ok) throw new Error('Unable to mark alert as read.');
    window.location.reload();
  })
  .catch(err => console.error('Mark read error:', err));
}
function markAllAsRead() {
  fetch('', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'mark_all_read=1'
  })
  .then(response => {
    if (!response.ok) throw new Error('Unable to mark alerts as read.');
    window.location.reload();
  })
  .catch(err => console.error('Mark all error:', err));
}
function pollAlerts() {
  fetch('', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'refresh_alerts=1&last_id=' + lastSeenAlertId
  })
  .then(r => r.json())
  .then(res => {
    updateCount(res.unread_count, res.maintenance_count ?? null);
    if (res.new_alerts && res.new_alerts.length > 0) {
      res.new_alerts.reverse().forEach(alert => {
        const body = document.getElementById('notifBody');
        const empty = body.querySelector('.notif-dropdown-empty');
        if (empty) empty.remove();
        
        const sev = alert.severity || 'warning';
        const icon = sev === 'danger' ? 'exclamation-triangle-fill' : 'exclamation-circle-fill';
        const cls = sev === 'danger' ? 'danger' : 'warning';
        
        const item = document.createElement('div');
        item.className = 'notif-dropdown-item';
        item.id = `alert-${alert.id}`;
        item.style.opacity = alert.is_read ? '0.5' : '1';
        item.innerHTML = `
          <div class="notif-dropdown-icon notif-dropdown-icon--${cls}">
            <i class="bi bi-${icon}"></i>
          </div>
          <div class="flex-grow-1 min-w-0">
            <div class="notif-dropdown-title">${escapeHtml(alert.title)}</div>
            ${alert.details ? `<div class="notif-dropdown-text">${escapeHtml(alert.details.substring(0, 60))}${alert.details.length > 60 ? '...' : ''}</div>` : ''}
            <div class="notif-dropdown-time">${escapeHtml(alert.created_at)}</div>
          </div>
          ${!alert.is_read ? `<button type="button" class="mark-read-btn" onclick="markAsRead(${alert.id})" title="Mark as read"><i class="bi bi-check2"></i></button>` : ''}
        `;
        body.insertBefore(item, body.firstChild);
        if (alert.id > lastSeenAlertId) lastSeenAlertId = alert.id;
      });
    }
  })
  .catch(err => console.error('Poll error:', err));
}
function toggleNotifDropdown(e) {
  e.stopPropagation();
  const dd = document.getElementById('notifDropdown');
  dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
}
function toggleProfileDropdown(e) {
  e.stopPropagation();
  const dd = document.getElementById('profileDropdown');
  dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
}
document.addEventListener('click', () => {
  document.getElementById('notifDropdown').style.display = 'none';
  document.getElementById('profileDropdown').style.display = 'none';
});
document.querySelector('.topbar').addEventListener('click', (e) => {
  if (e.target.closest(
    '#notifBell, #notifDropdown, #profileDropdown, .topbar-profile-btn, #sidebarToggle, a'
  )) return;

  window.location.reload();
});
document.addEventListener('DOMContentLoaded', () => {
  const items = document.querySelectorAll('.notif-dropdown-item');
  items.forEach(item => {
    const id = parseInt(item.id.replace('alert-', ''), 10);
    if (id > lastSeenAlertId) lastSeenAlertId = id;
  });
  
  pollTimer = setInterval(pollAlerts, 10000);
  console.log('Ready — last seen alert ID:', lastSeenAlertId);
});
</script>