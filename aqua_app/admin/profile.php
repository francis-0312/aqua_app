<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../connection.php';

$adminId = (int)$_SESSION['admin_id'];
$adminUsername = (string)($_SESSION['admin_username'] ?? 'admin');

$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPass = (string)($_POST['current_password'] ?? '');
    $newPass     = (string)($_POST['new_password'] ?? '');
    $confirmPass = (string)($_POST['confirm_password'] ?? '');

    $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $adminId]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPass, $row['password_hash'])) {
        $msg = 'Current password is incorrect.';
        $msgType = 'error';
    } elseif (strlen($newPass) < 8) {
        $msg = 'New password must be at least 8 characters.';
        $msgType = 'warning';
    } elseif ($newPass !== $confirmPass) {
        $msg = 'New passwords do not match.';
        $msgType = 'warning';
    } else {
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $upd = $pdo->prepare('UPDATE admins SET password_hash = :h WHERE id = :id');
        $upd->execute([':h' => $hash, ':id' => $adminId]);
        $msg = 'Password updated successfully.';
        $msgType = 'success';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Profile Settings - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    /* Password Strength Progress Bar Styles */
    .strength-bar-wrapper {
      height: 8px;
      border-radius: 4px;
      background-color: #e9ecef;
      overflow: hidden;
      margin-top: 8px;
      box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
    }
    .strength-bar-fill {
      height: 100%;
      width: 0%;
      border-radius: 4px;
      transition: width 0.4s ease, background-color 0.4s ease;
    }
    .strength-text {
      font-size: 0.8rem;
      margin-top: 6px;
      min-height: 1.3rem;
      font-weight: 500;
    }
    /* Strength Level Colors */
    .strength-empty .strength-bar-fill {
      width: 0%;
      background-color: #ced4da;
    }
    .strength-weak .strength-bar-fill {
      width: 25%;
      background-color: #dc2626;
      box-shadow: 0 0 6px rgba(220, 38, 38, 0.4);
    }
    .strength-fair .strength-bar-fill {
      width: 50%;
      background-color: #f97316;
      box-shadow: 0 0 6px rgba(249, 115, 22, 0.4);
    }
    .strength-good .strength-bar-fill {
      width: 75%;
      background-color: #eab308;
      box-shadow: 0 0 6px rgba(234, 179, 8, 0.4);
    }
    .strength-strong .strength-bar-fill {
      width: 100%;
      background-color: #16a34a;
      box-shadow: 0 0 6px rgba(22, 163, 74, 0.4);
    }
    /* Show/Hide Password Toggle */
    .password-input-group {
      position: relative;
    }
    .password-toggle-btn {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: #6c757d;
      font-size: 1.1rem;
      padding: 0;
      cursor: pointer;
      transition: color 0.2s ease;
    }
    .password-toggle-btn:hover,
    .password-toggle-btn:focus {
      color: #212529;
      outline: none;
    }
  </style>
</head>
<body>
<div class="d-flex" id="appWrapper">
<?php $activePage = 'profile'; include __DIR__ . '/_sidebar.php'; ?>
<div id="pageContent">
  <?php $pageTitle = 'Profile'; $pageIcon = 'bi-gear-fill'; include __DIR__ . '/_topbar.php'; ?>
  <div class="p-4">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-8">

        <!-- Profile Header Card -->
        <div class="card mb-4">
          <div class="card-body">
            <div class="d-flex align-items-center gap-4 flex-wrap">
              <div class="profile-avatar" style="width:72px;height:72px;font-size:1.5rem;">
                <?php echo strtoupper(substr($adminUsername, 0, 1)); ?>
              </div>
              <div>
                <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($adminUsername); ?></h4>
                <div class="text-muted"><i class="bi bi-shield-check me-1"></i>Administrator</div>
                <div class="text-muted small mt-1"><i class="bi bi-clock me-1"></i>Session active</div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4">
          <!-- Account Info -->
          <div class="col-md-5">
            <div class="card h-100">
              <div class="card-body">
                <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2 text-muted"></i>Account Info</h6>
                <div class="d-flex flex-column gap-3">
                  <div>
                    <div class="text-muted small">Username</div>
                    <div class="fw-semibold"><?php echo htmlspecialchars($adminUsername); ?></div>
                  </div>
                  <div>
                    <div class="text-muted small">Role</div>
                    <div class="fw-semibold">Administrator</div>
                  </div>
                  <div>
                    <div class="text-muted small">Status</div>
                    <div><span class="badge-active">ACTIVE</span></div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Change Password -->
          <div class="col-md-7">
            <div class="card h-100">
              <div class="card-body">
                <h6 class="fw-bold mb-3"><i class="bi bi-lock me-2 text-muted"></i>Change Password</h6>
                <form method="POST" action="profile.php" id="profileForm">
                  <div class="mb-3">
                    <label for="current_password" class="form-label small fw-semibold">Current Password</label>
                    <div class="password-input-group">
                      <input type="password" class="form-control" id="current_password" name="current_password" required />
                      <button type="button" class="password-toggle-btn" data-target="current_password" aria-label="Toggle password visibility">
                        <i class="bi bi-eye-slash-fill"></i>
                      </button>
                    </div>
                  </div>
                  <div class="mb-3">
                    <label for="new_password" class="form-label small fw-semibold">New Password</label>
                    <div class="password-input-group">
                      <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8" />
                      <button type="button" class="password-toggle-btn" data-target="new_password" aria-label="Toggle password visibility">
                        <i class="bi bi-eye-slash-fill"></i>
                      </button>
                    </div>
                    
                    <!-- Password Strength Progress Bar -->
                    <div id="strengthWrapper" class="strength-bar-wrapper strength-empty">
                      <div id="strengthFill" class="strength-bar-fill"></div>
                    </div>
                    <div id="strengthText" class="strength-text text-muted">
                      <i class="bi bi-info-circle me-1"></i>Enter a password to check strength
                    </div>
                    
                    <div class="form-text mt-2">
                      <strong>Requirements:</strong> At least 8 characters with uppercase, lowercase, numbers, and symbols.
                    </div>
                  </div>
                  <div class="mb-3">
                    <label for="confirm_password" class="form-label small fw-semibold">Confirm New Password</label>
                    <div class="password-input-group">
                      <input type="password" class="form-control" id="confirm_password" name="confirm_password" required />
                      <button type="button" class="password-toggle-btn" data-target="confirm_password" aria-label="Toggle password visibility">
                        <i class="bi bi-eye-slash-fill"></i>
                      </button>
                    </div>
                  </div>
                  <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Update Password</button>
                </form>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
</div>

<?php if ($msg !== ''): ?>
<script>
Swal.fire({
  icon: <?php echo json_encode($msgType); ?>,
  title: <?php echo $msgType === 'success' ? json_encode('Updated!') : json_encode('Error'); ?>,
  text: <?php echo json_encode($msg); ?>
});
</script>
<?php endif; ?>

<script>
// Password Strength Checker with Enhanced Colors
const newPassword = document.getElementById('new_password');
const strengthWrapper = document.getElementById('strengthWrapper');
const strengthFill = document.getElementById('strengthFill');
const strengthText = document.getElementById('strengthText');

function checkStrength(password) {
  if (!password) {
    return { 
      level: 'empty', 
      label: 'Enter a password to check strength',
      icon: 'bi-info-circle'
    };
  }

  const checks = {
    length: password.length >= 8,
    lowercase: /[a-z]/.test(password),
    uppercase: /[A-Z]/.test(password),
    numbers: /\d/.test(password),
    symbols: /[^A-Za-z0-9]/.test(password)
  };

  const score = Object.values(checks).filter(Boolean).length;

  if (score <= 2) {
    return {
      level: 'weak',
      label: 'Weak password - add more characters types',
      icon: 'bi-exclamation-triangle-fill'
    };
  } else if (score === 3) {
    return {
      level: 'fair',
      label: 'Fair password - add one more character type',
      icon: 'bi-shield-half'
    };
  } else if (score === 4) {
    return {
      level: 'good',
      label: 'Good password',
      icon: 'bi-shield-check'
    };
  } else {
    return {
      level: 'strong',
      label: 'Strong password!',
      icon: 'bi-shield-lock-fill'
    };
  }
}

function updateStrength() {
  const result = checkStrength(newPassword.value);
  
  // Reset all classes
  strengthWrapper.classList.remove('strength-empty', 'strength-weak', 'strength-fair', 'strength-good', 'strength-strong');
  
  // Apply current level class
  strengthWrapper.classList.add(`strength-${result.level}`);
  
  // Update text with icon
  strengthText.innerHTML = `<i class="bi ${result.icon} me-1"></i>${result.label}`;
  
  // Update text color
  const colorClasses = {
    empty: 'text-muted',
    weak: 'text-danger',
    fair: 'text-warning',
    good: 'text-success',
    strong: 'text-success'
  };
  strengthText.className = `strength-text ${colorClasses[result.level]}`;
}

newPassword.addEventListener('input', updateStrength);

// Show/Hide Password Toggle
document.querySelectorAll('.password-toggle-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    const targetId = this.getAttribute('data-target');
    const input = document.getElementById(targetId);
    const icon = this.querySelector('i');
    
    if (input.type === 'password') {
      input.type = 'text';
      icon.classList.remove('bi-eye-slash-fill');
      icon.classList.add('bi-eye-fill');
    } else {
      input.type = 'password';
      icon.classList.remove('bi-eye-fill');
      icon.classList.add('bi-eye-slash-fill');
    }
  });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>
