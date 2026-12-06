<?php
declare(strict_types=1);
session_start();
session_regenerate_id(true);
if (!isset($_SESSION['student_id'])) {
  header('Location: ../login.php');
  exit;
}
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 01 Jan 2000 00:00:00 GMT");
require_once __DIR__ . '/../connection.php';
$studentId = (int)$_SESSION['student_id'];
// Get latest reading
$latest = $pdo->prepare("
  SELECT * FROM water_diagnostics 
  WHERE student_id = :sid 
  ORDER BY created_at DESC, id DESC 
  LIMIT 1
");
$latest->execute([':sid' => $studentId]);
$diag = $latest->fetch();
$ph = $turb = $tds = $temp = null;
$safeStatus = 'safe';
$updatedAt = '';
if ($diag) {
  $ph = isset($diag['ph']) ? (float)$diag['ph'] : null;
  $turb = isset($diag['turbidity']) ? (float)$diag['turbidity'] : null;
  $tds = isset($diag['tds']) ? (float)$diag['tds'] : null;
  $temp = isset($diag['temperature_c']) ? (float)$diag['temperature_c'] : null;
  $safeStatus = (string)($diag['safe_status'] ?? 'safe');
  $updatedAt = (string)$diag['created_at'];
}
// Get historical data for chart (last 10 readings)
$history = $pdo->prepare("
  SELECT ph, turbidity, tds, temperature_c, created_at 
  FROM water_diagnostics 
  WHERE student_id = :sid 
  ORDER BY created_at DESC, id DESC 
  LIMIT 10
");
$history->execute([':sid' => $studentId]);
$historyRows = array_reverse($history->fetchAll());
$notifStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE student_id = :sid AND is_read = 0');
$notifStmt->execute([':sid' => $studentId]);
$unreadCount = (int)$notifStmt->fetchColumn();
function sensorStatus($value, $low, $high): string {
  if ($value === null) return 'none';
  return ($value >= $low && $value <= $high) ? 'safe' : 'unsafe';
}
$sensors = [
  [
    'label' => 'pH Level',
    'value' => $ph,
    'low' => 6.5,
    'high' => 8.5,
    'unit' => '',
    'icon' => 'bi-droplet-half',
    'desc' => 'Acidity / Alkalinity',
    'range' => '6.5 – 8.5',
    'tooltip' => '⚖️ Measures acidity & alkalinity. Balanced water tastes better & is safe!'
  ],
  [
    'label' => 'Turbidity',
    'value' => $turb,
    'low' => 0,
    'high' => 5,
    'unit' => 'NTU',
    'icon' => 'bi-eye',
    'desc' => 'Water Clarity',
    'range' => '0 – 5 NTU',
    'tooltip' => '👁️ How clear the water is. Cloudy = may carry dirt or germs!'
  ],
  [
    'label' => 'TDS',
    'value' => $tds,
    'low' => 0,
    'high' => 500,
    'unit' => 'ppm',
    'icon' => 'bi-moisture',
    'desc' => 'Dissolved Solids',
    'range' => '0 – 500 ppm',
    'tooltip' => '🧂 Minerals & salts dissolved. Too much = affects taste & health!'
  ],
  [
    'label' => 'Temperature',
    'value' => $temp,
    'low' => 20,
    'high' => 30,
    'unit' => '°C',
    'icon' => 'bi-thermometer-half',
    'desc' => 'Water Temperature',
    'range' => '20 – 30°C',
    'tooltip' => '🌡️ Warm water grows germs faster. Cooler = fresher & safer!'
  ],
];
$safeCount = 0; $unsafeCount = 0; $noData = 0;
foreach ($sensors as $s) {
  $st = sensorStatus($s['value'], $s['low'], $s['high']);
  if ($st === 'safe') $safeCount++;
  elseif ($st === 'unsafe') $unsafeCount++;
  else $noData++;
}
if (isset($_GET['new']) && $_GET['new'] === '1') {
  echo '<script>
  document.addEventListener("DOMContentLoaded", function() {
      Swal.fire({
          icon: "success",
          title: "Account Created!",
          text: "Your SR-Code has been registered successfully. Welcome to AquaLaRion!",
          confirmButtonColor: "#C8102E"
      });
  });
  </script>';
}
function sensorPercent($value, $low, $high): int {
  if ($value === null) return 0;
  $range = $high - $low;
  if ($range <= 0) return 50;
  $pos = (($value - $low) / $range) * 100;
  return max(0, min(100, (int)round($pos)));
}
$chartLabels = [];
$phData = [];
$turbData = [];
$tdsData = [];
$tempData = [];
foreach ($historyRows as $row) {
  $chartLabels[] = date('M j g:i', strtotime($row['created_at']));
  $phData[] = $row['ph'] !== null ? (float)$row['ph'] : null;
  $turbData[] = $row['turbidity'] !== null ? (float)$row['turbidity'] : null;
  $tdsData[] = $row['tds'] !== null ? (float)$row['tds'] : null;
  $tempData[] = $row['temperature_c'] !== null ? (float)$row['temperature_c'] : null;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title>Student Dashboard</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;500;600&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <style>
    :root {
      --chart-green: #10B981;
      --chart-blue: #3B82F6;
      --chart-amber: #F59E0B;
      --chart-rose: #EC4899;
      --red-primary: #C8102E;
      --red-dark: #A61B27;
      --dark: #1F2937;
    }
    html, body {
      overflow-x: hidden;
    }
    .sensor-card {
      position: relative;
      overflow: visible !important;
      border-radius: 16px;
      background: #FFFFFF;
    }
    .sensor-tooltip {
      position: absolute;
      bottom: calc(100% + 10px);
      left: 50%;
      transform: translateX(-50%);
      width: 240px;
      max-width: 90vw;
      padding: 12px 16px;
      border-radius: 10px;
      background-color: #C8102E;
      color: #FFFFFF;
      font-family: 'Courier Prime', 'Courier New', monospace;
      font-size: 0.82rem;
      line-height: 1.5;
      font-weight: 500;
      opacity: 0;
      visibility: hidden;
      transition: all 0.25s ease;
      z-index: 9999;
      box-shadow: 0 6px 20px rgba(200,16,46,0.35);
      pointer-events: none;
    }
    .sensor-tooltip::after {
      content: '';
      position: absolute;
      top: 100%;
      left: 50%;
      transform: translateX(-50%);
      border-width: 7px;
      border-style: solid;
      border-color: #C8102E transparent transparent transparent;
    }
    .sensor-card:hover .sensor-tooltip,
    .sensor-card:focus .sensor-tooltip {
      opacity: 1;
      visibility: visible;
    }
    .dash-hero {
      background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
      border-radius: 16px;
      padding: 1.5rem;
      color: #fff;
      position: relative;
      overflow: hidden;
    }
    .dash-hero::before {
      content: '';
      position: absolute;
      top: -40%;
      right: -10%;
      width: 300px;
      height: 300px;
      background: radial-gradient(circle, rgba(200,16,46,0.15) 0%, transparent 70%);
      border-radius: 50%;
    }
    .dash-hero::after {
      content: '';
      position: absolute;
      bottom: -30%;
      left: 20%;
      width: 200px;
      height: 200px;
      background: radial-gradient(circle, rgba(13,110,253,0.08) 0%, transparent 70%);
      border-radius: 50%;
    }
    .dash-hero-inner {
      position: relative;
      z-index: 1;
    }
    .dash-hero-avatar {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      background: linear-gradient(135deg, var(--red-primary), var(--red-dark));
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 1.1rem;
      color: #fff;
      flex-shrink: 0;
      box-shadow: 0 4px 12px rgba(200,16,46,0.35);
    }
    .dash-hero-greeting {
      font-size: 0.75rem;
      color: rgba(255,255,255,0.5);
      text-transform: uppercase;
      letter-spacing: 1.5px;
      font-weight: 600;
      margin: 0;
    }
    .dash-hero-name {
      font-size: 1.2rem;
      font-weight: 800;
      letter-spacing: -0.3px;
      margin: 0;
    }
    .dash-hero-school {
      font-size: 0.75rem;
      color: rgba(255,255,255,0.45);
      margin: 0;
    }
    .dash-hero-status {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 16px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 0.8rem;
      letter-spacing: 0.5px;
      white-space: nowrap;
    }
    .dash-hero-status.safe {
      background: rgba(5,150,105,0.15);
      color: #34D399;
      border: 1px solid rgba(5,150,105,0.25);
    }
    .dash-hero-status.unsafe {
      background: rgba(220,38,38,0.15);
      color: #F87171;
      border: 1px solid rgba(220,38,38,0.25);
      animation: pulse-red 2s ease-in-out infinite;
    }
    @keyframes pulse-red {
      0%, 100% { box-shadow: 0 0 0 0 rgba(220,38,38,0.2); }
      50% { box-shadow: 0 0 0 8px rgba(220,38,38,0); }
    }
    .dash-hero-meta {
      display: flex;
      gap: 1rem;
      margin-top: 1rem;
      padding-top: 0.75rem;
      border-top: 1px solid rgba(255,255,255,0.06);
      flex-wrap: wrap;
    }
    .dash-meta-item {
      display: flex;
      align-items: center;
      gap: 4px;
      font-size: 0.7rem;
      color: rgba(255,255,255,0.4);
    }
    .dash-meta-item i { 
      font-size: 0.8rem; 
      color: rgba(255,255,255,0.25); 
    }
    .dash-meta-item strong { 
      color: rgba(255,255,255,0.7); 
      font-weight: 600; 
    }
    
    .side-by-side-row {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      margin-bottom: 1rem;
    }
    .chart-column,
    .sensor-column {
      width: 100%;
      min-width: 0;
    }
    .chart-section {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.05);
      padding: 1rem;
      height: 100%;
    }
    .chart-header {
      margin-bottom: 0.75rem;
    }
    .chart-title {
      font-weight: 700;
      font-size: 0.95rem;
      color: #1f2937;
      margin: 0 0 0.25rem 0;
    }
    .chart-subtitle {
      font-size: 0.7rem;
      color: #9CA3AF;
      margin: 0;
    }
    .chart-container {
      position: relative;
      height: 240px;
      width: 100%;
    }
    .chart-legend {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
      margin-top: 0.75rem;
      justify-content: center;
    }
    .legend-item {
      display: flex;
      align-items: center;
      gap: 4px;
      font-size: 0.75rem;
      color: #6B7280;
      font-weight: 500;
    }
    .legend-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
    }
    
    .sensor-section {
      background: #FFFFFF;
      border-radius: 16px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.04);
      overflow: visible; /* Allow tooltip to show */
      height: 100%;
      padding: 1rem 1rem 0; /* Extra space at bottom */
    }
    .sensor-section-header {
      padding: 0 0 1rem 0;
      border-bottom: 1px solid #f0f0f0;
    }
    .sensor-section-title {
      font-weight: 700;
      font-size: 0.95rem;
      margin: 0;
      letter-spacing: -0.3px;
      color: var(--dark);
    }
    .sensor-section-sub {
      font-size: 0.7rem;
      color: #9CA3AF;
      margin-top: 2px;
      margin-bottom: 0;
    }
    .sensor-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
      padding: 1rem 0 1.5rem; /* Extra bottom padding for tooltips */
      background: #FFFFFF;
      overflow: visible;
    }
    .sensor-grid .sensor-card {
      transition: all 0.25s ease;
      filter: blur(0);
      opacity: 1;
      box-shadow: 0 2px 6px rgba(0,0,0,0.04);
    }
    .sensor-grid .sensor-card:hover {
      background: #faf8f5;
      z-index: 10;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .sensor-card-body {
      padding: 1rem;
      position: relative;
      z-index: 1;
    }
    .sensor-card-top {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      margin-bottom: 0.5rem;
    }
    .sensor-icon-wrap {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.9rem;
    }
    .sensor-icon-wrap.safe   { background: #E8F8F0; color: #059669; }
    .sensor-icon-wrap.unsafe { background: #FEE2E2; color: #DC2626; }
    .sensor-icon-wrap.none   { background: #F3F4F6; color: #9CA3AF; }
    .sensor-status-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      margin-top: 6px;
    }
    .sensor-status-dot.safe   { background: #10B981; box-shadow: 0 0 6px rgba(16,185,129,0.4); }
    .sensor-status-dot.unsafe { background: #EF4444; box-shadow: 0 0 6px rgba(239,68,68,0.4); }
    .sensor-status-dot.none   { background: #D1D5DB; }
    .sensor-label {
      font-size: 0.65rem;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      color: #9CA3AF;
      font-weight: 600;
      margin: 0;
    }
    .sensor-value {
      font-size: 1.25rem;
      font-weight: 800;
      color: var(--dark);
      line-height: 1.1;
      margin: 4px 0 2px;
      letter-spacing: -0.5px;
    }
    .sensor-value .sensor-unit {
      font-size: 0.7rem;
      font-weight: 500;
      color: #9CA3AF;
      margin-left: 2px;
    }
    .sensor-desc {
      font-size: 0.7rem;
      color: #B0B7C3;
      margin: 0 0 0.5rem 0;
    }
    .sensor-gauge {
      margin-top: 0.5rem;
    }
    .sensor-gauge-bar {
      height: 4px;
      border-radius: 4px;
      background: #F0F1F3;
      overflow: hidden;
    }
    .sensor-gauge-fill {
      height: 100%;
      border-radius: 4px;
      transition: width 1s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .sensor-gauge-fill.safe   { background: linear-gradient(90deg, #10B981, #34D399); }
    .sensor-gauge-fill.unsafe { background: linear-gradient(90deg, #EF4444, #F87171); }
    .sensor-gauge-fill.none   { background: #D1D5DB; }
    .sensor-gauge-range {
      display: flex;
      justify-content: space-between;
      margin-top: 4px;
      font-size: 0.6rem;
      color: #C4C9D4;
      font-weight: 500;
    }
    .usage-guide-card {
      background: #FFF8E1;
      border: 1px solid #FFE082;
      border-radius: 12px;
      padding: 1rem;
      margin-bottom: 1rem;
    }
    .usage-guide-header {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin-bottom: 0.75rem;
    }
    .usage-guide-icon {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      background: #F59E0B;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1rem;
      flex-shrink: 0;
    }
    .usage-guide-title {
      font-weight: 700;
      font-size: 0.9rem;
      color: #92400E;
      margin: 0 0 0.25rem 0;
    }
    .usage-guide-subtitle {
      font-size: 0.75rem;
      color: #B45309;
      margin: 0;
    }
    .usage-guide-list {
      padding-left: 1.25rem;
      margin-bottom: 0;
    }
    .usage-guide-list li {
      font-size: 0.8rem;
      color: #78350F;
      margin-bottom: 0.4rem;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .usage-guide-list li i {
      color: #F59E0B;
      font-size: 0.85rem;
    }
    .usage-guide-note {
      font-size: 0.75rem;
      color: #92400E;
      margin-top: 0.75rem;
      padding-top: 0.75rem;
      border-top: 1px solid rgba(245, 158, 11, 0.2);
    }
    /* Tablet & Up */
    @media (min-width: 768px) {
      .chart-column {
        flex: 1 1 55%;
      }
      .sensor-column {
        flex: 1 1 45%;
      }
      .chart-container {
        height: 320px;
      }
      .sensor-grid {
        gap: 16px;
        padding: 1rem 0 1.5rem;
      }
      .dash-hero {
        padding: 2rem;
      }
    }
    /* Small Phones */
    @media (max-width: 480px) {
      .p-4 {
        padding: 0.75rem !important;
      }
      .side-by-side-row {
        flex-direction: column;
      }
      .sensor-grid {
        grid-template-columns: 1fr;
        gap: 12px;
        padding: 0.5rem 0 1.5rem;
      }
      .chart-container {
        height: 200px;
      }
      .dash-hero-status {
        width: 100%;
        justify-content: center;
        margin-top: 0.75rem;
      }
      .dash-hero-meta {
        gap: 0.75rem;
      }
      .sensor-tooltip {
        width: 200px;
      }
    }
    /* Extra Small Devices */
    @media (max-width: 360px) {
      .dash-hero-name {
        font-size: 1rem;
      }
      .sensor-value {
        font-size: 1.1rem;
      }
      .dash-meta-item {
        font-size: 0.65rem;
      }
    }
  </style>
</head>
<body>
<div class="d-flex" id="appWrapper">
<?php $activePage = 'dashboard'; include __DIR__ . '/_sidebar.php'; ?>
<div id="pageContent">
  <?php $pageTitle = 'Dashboard'; $pageIcon = 'bi-speedometer2'; include __DIR__ . '/_topbar.php'; ?>
  <div class="p-4">
    <div class="dash-hero mb-4">
      <div class="dash-hero-inner">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
          <div class="d-flex align-items-center gap-3">
            <div class="dash-hero-avatar"><?php echo strtoupper(substr((string)($_SESSION['student_full_name'] ?? 'S'), 0, 1)); ?></div>
            <div>
              <div class="dash-hero-greeting">Welcome, </div>
              <div class="dash-hero-name"><?php echo htmlspecialchars((string)($_SESSION['student_full_name'] ?? 'Student')); ?></div>
              <div class="dash-hero-school"><?php echo htmlspecialchars((string)($_SESSION['student_school_name'] ?? '')); ?></div>
            </div>
          </div>
          <div class="dash-hero-status <?php echo $safeStatus; ?>">
            <i class="bi <?php echo $safeStatus === 'unsafe' ? 'bi-exclamation-triangle-fill' : 'bi-shield-check'; ?>"></i>
            Water is <?php echo strtoupper($safeStatus); ?>
          </div>
        </div>
        <div class="dash-hero-meta">
          <div class="dash-meta-item">
            <i class="bi bi-clock"></i>
            <?php if ($updatedAt): ?>
              Last updated: <strong><?php echo htmlspecialchars($updatedAt); ?></strong>
            <?php else: ?>
              No readings yet
            <?php endif; ?>
          </div>
          <div class="dash-meta-item">
            <i class="bi bi-check2-circle"></i>
            <strong><?php echo $safeCount; ?></strong>/<?php echo count($sensors); ?> sensors OK
          </div>
          <?php if ($unreadCount > 0): ?>
          <div class="dash-meta-item">
            <i class="bi bi-bell"></i>
            <strong><?php echo $unreadCount; ?></strong> unread notification<?php echo $unreadCount > 1 ? 's' : ''; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    
    <?php if ($safeStatus === 'unsafe'): ?>
    <div class="usage-guide-card mb-4">
      <div class="usage-guide-header">
        <div class="usage-guide-icon">
          <i class="bi bi-exclamation-triangle"></i>
        </div>
        <div>
          <h5 class="usage-guide-title">This water is NOT safe for drinking or personal use</h5>
          <p class="usage-guide-subtitle">It can still be safely used for these purposes around school:</p>
        </div>
      </div>
      <ul class="usage-guide-list">
        <li><i class="bi bi-check-circle-fill"></i> Watering school gardens and plants</li>
        <li><i class="bi bi-check-circle-fill"></i> Cleaning classrooms, hallways, and facilities</li>
        <li><i class="bi bi-check-circle-fill"></i> Flushing toilets and restroom use</li>
        <li><i class="bi bi-check-circle-fill"></i> Washing school equipment and tools</li>
        <li><i class="bi bi-check-circle-fill"></i> Filling science experiment tanks (non-consumable)</li>
      </ul>
      <p class="usage-guide-note">
        <strong>Important:</strong> Do not drink, wash food, brush teeth, or bathe with this water. Always use properly treated water for personal needs.
      </p>
    </div>
    <?php endif; ?>
    <div class="side-by-side-row">
      <!-- SENSOR READINGS FIRST -->
      <div class="sensor-column">
        <div class="sensor-section">
          <div class="sensor-section-header">
            <h6 class="sensor-section-title">Sensor Readings</h6>
            <p class="sensor-section-sub mb-0">Hover for info 💡</p>
          </div>
          <div class="sensor-grid">
            <?php foreach ($sensors as $s):
              $st = sensorStatus($s['value'], $s['low'], $s['high']);
              $pct = sensorPercent($s['value'], $s['low'], $s['high']);
            ?>
            <div class="sensor-card" tabindex="0">
              <div class="sensor-tooltip">
                <?php echo $s['tooltip']; ?>
              </div>
              <div class="sensor-card-body">
                <div class="sensor-card-top">
                  <div class="sensor-icon-wrap <?php echo $st; ?>">
                    <i class="bi <?php echo $s['icon']; ?>"></i>
                  </div>
                  <div class="sensor-status-dot <?php echo $st; ?>"></div>
                </div>
                <div class="sensor-label"><?php echo htmlspecialchars($s['label']); ?></div>
                <div class="sensor-value">
                  <?php echo $s['value'] !== null ? htmlspecialchars((string)$s['value']) : '—'; ?>
                  <?php if ($s['value'] !== null && $s['unit']): ?>
                    <span class="sensor-unit"><?php echo $s['unit']; ?></span>
                  <?php endif; ?>
                </div>
                <div class="sensor-desc"><?php echo htmlspecialchars($s['desc']); ?></div>
                <div class="sensor-gauge">
                  <div class="sensor-gauge-bar">
                    <div class="sensor-gauge-fill <?php echo $st; ?>" style="width:<?php echo $s['value'] !== null ? $pct : 0; ?>%;"></div>
                  </div>
                  <div class="sensor-gauge-range">
                    <span>Safe: <?php echo $s['range']; ?></span>
                    <?php if ($st === 'safe'): ?>
                      <span style="color:#10B981; font-weight:600;">SAFE</span>
                    <?php elseif ($st === 'unsafe'): ?>
                      <span style="color:#EF4444; font-weight:600;">ALERT</span>
                    <?php else: ?>
                      <span>—</span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <!-- SENSOR USAGE GRAPH SECOND -->
      <div class="chart-column">
        <div class="chart-section">
          <div class="chart-header">
            <h6 class="chart-title">📊 Sensor Usage Graph</h6>
            <p class="chart-subtitle">Last 10 readings — track changes over time</p>
          </div>
          <div class="chart-container">
            <canvas id="trendChart"></canvas>
          </div>
          <div class="chart-legend">
            <div class="legend-item"><span class="legend-dot" style="background: var(--chart-green);"></span> pH</div>
            <div class="legend-item"><span class="legend-dot" style="background: var(--chart-blue);"></span> Turbidity</div>
            <div class="legend-item"><span class="legend-dot" style="background: var(--chart-amber);"></span> TDS</div>
            <div class="legend-item"><span class="legend-dot" style="background: var(--chart-rose);"></span> Temperature</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  history.pushState(null, null, location.href);
  window.onpopstate = function () {
    history.go(1);
  };
  document.addEventListener('DOMContentLoaded', () => {
    const labels = <?php echo json_encode($chartLabels); ?>;
    const phData = <?php echo json_encode($phData); ?>;
    const turbData = <?php echo json_encode($turbData); ?>;
    const tdsData = <?php echo json_encode($tdsData); ?>;
    const tempData = <?php echo json_encode($tempData); ?>;
    const trendCtx = document.getElementById('trendChart').getContext('2d');
    new Chart(trendCtx, {
      type: 'line',
      data: {
        labels: labels.length ? labels : ['No data yet'],
        datasets: [
          {
            label: 'pH',
            data: phData.length ? phData : [null],
            borderColor: '#10B981',
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#10B981',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
          },
          {
            label: 'Turbidity',
            data: turbData.length ? turbData : [null],
            borderColor: '#3B82F6',
            backgroundColor: 'rgba(59, 130, 246, 0.08)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#3B82F6',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
          },
          {
            label: 'TDS',
            data: tdsData.length ? tdsData : [null],
            borderColor: '#F59E0B',
            backgroundColor: 'rgba(245, 158, 11, 0.08)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#F59E0B',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
          },
          {
            label: 'Temperature',
            data: tempData.length ? tempData : [null],
            borderColor: '#EC4899',
            backgroundColor: 'rgba(236, 72, 153, 0.08)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#EC4899',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
          mode: 'index',
          intersect: false
        },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: '#1F2937',
            titleColor: '#fff',
            bodyColor: '#E5E7EB',
            borderColor: '#374151',
            borderWidth: 1,
            padding: 12,
            cornerRadius: 10,
            boxPadding: 6,
            usePointStyle: true
          }
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: {
              color: '#9CA3AF',
              font: { size: 10 }
            }
          },
          y: {
            grid: { color: '#F3F4F6' },
            ticks: {
              color: '#9CA3AF',
              font: { size: 11 }
            }
          }
        }
      }
    });
  });
</script>
<script src="../assets/js/app.js"></script>
</body>
</html>