<?php
$_tbName = (string)($_SESSION['student_full_name'] ?? 'Student');
$_tbSR = (string)($_SESSION['student_sr_code'] ?? '');
$_tbInitial = strtoupper(substr($_tbName, 0, 1));
$_tbTitle = $pageTitle ?? 'Dashboard';
$_tbIcon = $pageIcon ?? 'bi-speedometer2';
$_tbNotifs = [];
$_tbNotifCount = 0;

if (isset($pdo) && isset($_SESSION['student_id'])) {
    $_sid = (int)$_SESSION['student_id'];

    // AJAX: Mark single as read
    if (!empty($_POST['mark_read_id']) && is_numeric($_POST['mark_read_id'])) {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND student_id = ?");
        $stmt->execute([$_POST['mark_read_id'], $_sid]);
        
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE student_id = ? AND is_read = 0");
        $countStmt->execute([$_sid]);
        $newCount = (int)$countStmt->fetchColumn();
        exit(json_encode(['status' => 'ok', 'unread_count' => $newCount]));
    }

    // AJAX: Mark all as read
    if (!empty($_POST['mark_all_read'])) {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE student_id = ? AND is_read = 0");
        $stmt->execute([$_sid]);
        exit(json_encode(['status' => 'ok', 'unread_count' => 0]));
    }

    // AJAX: Poll for new notifications
    if (!empty($_POST['poll_notifs'])) {
        $lastId = !empty($_POST['last_id']) ? (int)$_POST['last_id'] : 0;
        
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE student_id = ? AND is_read = 0");
        $countStmt->execute([$_sid]);
        $unreadCount = (int)$countStmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT id, title, message, severity, created_at, is_read
                              FROM notifications
                              WHERE student_id = ? AND id > ?
                              ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$_sid, $lastId]);
        $newNotifs = $stmt->fetchAll();

        exit(json_encode([
            'unread_count' => $unreadCount,
            'new_notifs' => $newNotifs
        ]));
    }

    // Initial load — ALL notifications for this student (no time limit for now)
    $stmt = $pdo->prepare("SELECT id, title, message, severity, created_at, is_read
                          FROM notifications
                          WHERE student_id = ?
                          ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$_sid]);
    $_tbNotifs = $stmt->fetchAll();

    // Count unread — NO time limit
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE student_id = ? AND is_read = 0");
    $stmt->execute([$_sid]);
    $_tbNotifCount = (int)$stmt->fetchColumn();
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
      <button class="topbar-btn" onclick="toggleNotifDropdown(event)" title="Notifications" id="notifBell">
        <i class="bi bi-bell"></i>
        <?php if ($_tbNotifCount > 0): ?>
          <span class="notif-badge" id="badgeNum"><?php echo $_tbNotifCount; ?></span>
        <?php endif; ?>
      </button>
      <div class="notif-dropdown" id="notifDropdown">
        <div class="notif-dropdown-header">
          <span class="fw-semibold" style="font-size:0.85rem;">Notifications</span>
          <div>
            <span id="headerWrap">
              <?php if ($_tbNotifCount > 0): ?>
                <span class="badge-danger" id="headerCount"><?php echo $_tbNotifCount; ?> unread</span>
                <button type="button" class="mark-all-link" onclick="markAllAsRead()">Mark all read</button>
              <?php endif; ?>
            </span>
          </div>
        </div>
        <div class="notif-dropdown-body" id="notifBody">
          <?php if (empty($_tbNotifs)): ?>
            <div class="notif-dropdown-empty">
              <i class="bi bi-bell-slash"></i>
              <div>No notifications yet</div>
            </div>
          <?php else: ?>
            <?php foreach ($_tbNotifs as $_n):
              $__sev = (string)($_n['severity'] ?? 'info');
              $__iconClass = $__sev === 'danger' ? 'danger' : ($__sev === 'warning' ? 'warning' : 'info');
              $__icon = $__sev === 'danger' ? 'exclamation-triangle-fill' : ($__sev === 'warning' ? 'exclamation-circle-fill' : 'info-circle-fill');
            ?>
              <div class="notif-dropdown-item" id="notif-<?php echo $_n['id']; ?>" style="<?php echo !empty($_n['is_read']) ? 'opacity:0.5;' : ''; ?>">
                <div class="notif-dropdown-icon notif-dropdown-icon--<?php echo $__iconClass; ?>">
                  <i class="bi bi-<?php echo $__icon; ?>"></i>
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="notif-dropdown-title"><?php echo htmlspecialchars((string)$_n['title']); ?></div>
                  <?php if (!empty($_n['message'])): ?>
                    <div class="notif-dropdown-text"><?php echo htmlspecialchars(mb_strimwidth((string)$_n['message'], 0, 60, '...')); ?></div>
                  <?php endif; ?>
                  <div class="notif-dropdown-time"><?php echo htmlspecialchars((string)$_n['created_at']); ?></div>
                </div>
                <?php if (empty($_n['is_read'])): ?>
                  <button type="button" class="mark-read-btn" onclick="markAsRead(<?php echo $_n['id']; ?>)" title="Mark as read">
                    <i class="bi bi-check2"></i>
                  </button>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <a href="notifications.php" class="notif-dropdown-footer">
          View all notifications <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
    <div class="topbar-divider"></div>
    <div class="topbar-profile">
      <button class="topbar-profile-btn" onclick="toggleProfileDropdown(event)">
        <div class="topbar-profile-avatar"><?php echo htmlspecialchars($_tbInitial); ?></div>
        <div class="topbar-profile-info d-none d-lg-block">
          <div class="topbar-profile-name"><?php echo htmlspecialchars($_tbName); ?></div>
          <div class="topbar-profile-role"><?php echo htmlspecialchars($_tbSR); ?></div>
        </div>
        <i class="bi bi-chevron-down d-none d-lg-block" style="font-size:0.65rem;color:#9ca3af;"></i>
      </button>
      <div class="topbar-dropdown" id="profileDropdown">
        <div class="topbar-dropdown-header">
          <div class="fw-semibold" style="font-size:0.85rem;"><?php echo htmlspecialchars($_tbName); ?></div>
          <div class="text-muted" style="font-size:0.72rem;"><?php echo htmlspecialchars($_tbSR); ?></div>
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
</style>

<script>
let lastSeenNotifId = 0;
let pollTimer;

function getNotifIcon(severity) {
  const sev = severity || 'info';
  const icon = sev === 'danger' ? 'exclamation-triangle-fill' : 
               sev === 'warning' ? 'exclamation-circle-fill' : 'info-circle-fill';
  const cls = sev === 'danger' ? 'danger' : 
              sev === 'warning' ? 'warning' : 'info';
  return { icon, cls };
}

function updateCount(count) {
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
}

function prependNotification(notif) {
  const body = document.getElementById('notifBody');
  const empty = body.querySelector('.notif-dropdown-empty');
  if (empty) empty.remove();

  const { icon, cls } = getNotifIcon(notif.severity);
  const item = document.createElement('div');
  item.className = 'notif-dropdown-item';
  item.id = `notif-${notif.id}`;
  item.style.opacity = notif.is_read ? '0.5' : '1';
  item.innerHTML = `
    <div class="notif-dropdown-icon notif-dropdown-icon--${cls}">
      <i class="bi bi-${icon}"></i>
    </div>
    <div class="flex-grow-1 min-w-0">
      <div class="notif-dropdown-title">${escapeHtml(notif.title)}</div>
      ${notif.message ? `<div class="notif-dropdown-text">${escapeHtml(notif.message.substring(0, 60))}${notif.message.length > 60 ? '...' : ''}</div>` : ''}
      <div class="notif-dropdown-time">${escapeHtml(notif.created_at)}</div>
    </div>
    ${!notif.is_read ? `<button type="button" class="mark-read-btn" onclick="markAsRead(${notif.id})" title="Mark as read"><i class="bi bi-check2"></i></button>` : ''}
  `;
  body.insertBefore(item, body.firstChild);
  
  if (notif.id > lastSeenNotifId) lastSeenNotifId = notif.id;
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

function markAsRead(id) {
  const item = document.getElementById('notif-' + id);
  if (!item) return;

  fetch('', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'mark_read_id=' + encodeURIComponent(id)
  })
  .then(response => {
    if (!response.ok) throw new Error('Unable to mark notification as read.');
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
    if (!response.ok) throw new Error('Unable to mark notifications as read.');
    window.location.reload();
  })
  .catch(err => console.error('Mark all error:', err));
}

function pollNotifications() {
  fetch('', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'poll_notifs=1&last_id=' + lastSeenNotifId
  })
  .then(r => r.json())
  .then(res => {
    updateCount(res.unread_count);
    if (res.new_notifs && res.new_notifs.length > 0) {
      res.new_notifs.reverse().forEach(prependNotification);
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
  // Find highest ID from displayed items
  const items = document.querySelectorAll('.notif-dropdown-item');
  items.forEach(item => {
    const id = parseInt(item.id.replace('notif-', ''), 10);
    if (id > lastSeenNotifId) lastSeenNotifId = id;
  });
  
  // Start polling
  pollTimer = setInterval(pollNotifications, 10000);
  
  // Debug info
  console.log('Last seen ID:', lastSeenNotifId);
  console.log('Initial unread count:', <?php echo $_tbNotifCount; ?>);
});
</script>