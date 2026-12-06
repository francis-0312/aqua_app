<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../connection.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Solar & Battery Specifications - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <style>
    :root {
      --solar-primary: #f97316;
      --battery-primary: #10b981;
      --text-dark: #0f172a;
      --text-muted: #64748b;
      --border-light: #e2e8f0;
    }
    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
      min-height: 100vh;
    }
    .spec-card {
      background: #ffffff;
      border-radius: 16px;
      padding: 1.1rem;
      box-shadow: 0 1px 2px rgba(0,0,0,0.04);
      border: 1px solid var(--border-light);
      transition: all 0.3s ease;
      height: 100%;
      position: relative;
      overflow: hidden;
    }
    .spec-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
    }
    .spec-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 15px -3px rgba(0,0,0,0.08);
      border-color: transparent;
    }
    /* ✅ SOLAR — FULL COLOR VISIBILITY */
    .spec-card.solar {
      background: linear-gradient(to bottom, #fff7ed, #ffffff);
    }
    .spec-card.solar::before {
      background: linear-gradient(90deg, #f97316, #fb923c, #fdba74);
    }
    .spec-card.solar:hover {
      background: linear-gradient(to bottom, #ffedd5, #ffffff);
    }
    /* ✅ BATTERY — FULL COLOR VISIBILITY */
    .spec-card.battery {
      background: linear-gradient(to bottom, #ecfdf5, #ffffff);
    }
    .spec-card.battery::before {
      background: linear-gradient(90deg, #10b981, #34d399, #6ee7b7);
    }
    .spec-card.battery:hover {
      background: linear-gradient(to bottom, #d1fae5, #ffffff);
    }
    .spec-icon-wrapper {
      display: flex;
      align-items: center;
      gap: 0.6rem;
      margin-bottom: 0.9rem;
    }
    .spec-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
      flex-shrink: 0;
    }
    .spec-icon.orange {
      background: linear-gradient(135deg, #f97316, #fb923c);
      color: #ffffff;
      box-shadow: 0 3px 10px rgba(249, 115, 22, 0.35);
    }
    .spec-icon.green {
      background: linear-gradient(135deg, #10b981, #34d399);
      color: #ffffff;
      box-shadow: 0 3px 10px rgba(16, 185, 129, 0.35);
    }
    .spec-title-group h5 {
      font-size: 0.98rem;
      font-weight: 700;
      margin: 0;
    }
    .solar .spec-title-group h5 { color: #c2410c; }
    .battery .spec-title-group h5 { color: #047857; }
    .spec-subtitle {
      font-size: 0.73rem;
      color: var(--text-muted);
      margin-top: 0.1rem;
    }
    .spec-list {
      display: flex;
      flex-direction: column;
      gap: 0.15rem;
    }
    .spec-item {
      padding: 0.45rem 0.75rem;
      border-radius: 8px;
      transition: background 0.2s ease;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 0.5rem;
    }
    .solar .spec-item {
      border-left: 2px solid transparent;
      transition: all 0.2s ease;
    }
    .solar .spec-item:hover {
      background: #ffedd5;
      border-left-color: #f97316;
    }
    .battery .spec-item {
      border-left: 2px solid transparent;
      transition: all 0.2s ease;
    }
    .battery .spec-item:hover {
      background: #d1fae5;
      border-left-color: #10b981;
    }
    .spec-label {
      font-size: 0.8rem;
      font-weight: 600;
      color: var(--text-dark);
      flex: 0 0 42%;
    }
    .spec-value {
      font-size: 0.8rem;
      color: var(--text-muted);
      text-align: right;
      flex: 1;
      line-height: 1.35;
    }
    .page-header {
      margin-bottom: 1rem;
    }
    .page-title {
      font-size: 1.15rem;
      font-weight: 700;
      color: var(--text-dark);
    }
    .verified-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      padding: 0.3rem 0.7rem;
      border-radius: 50px;
      font-size: 0.75rem;
      font-weight: 600;
      background: linear-gradient(135deg, #d1fae5, #a7f3d0);
      color: #065f46;
      border: 1px solid #6ee7b7;
    }
    .row.g-3 {
      --bs-gutter-y: 0.5rem;
    }

    @media (max-width: 767.98px) {
      .spec-item {
        flex-direction: column;
        gap: 0.15rem;
        align-items: flex-start;
      }
      .spec-value {
        text-align: left;
      }
    }
  </style>
</head>
<body>
<div class="d-flex" id="appWrapper">
<?php $activePage = 'battery-solar'; include __DIR__ . '/_sidebar.php'; ?>
<div id="pageContent">
  <?php $pageTitle = 'Solar & Battery Specifications'; $pageIcon = 'bi-sun-fill'; include __DIR__ . '/_topbar.php'; ?>
  <div class="p-4">
    <div class="mb-4">
      <a href="javascript:history.back()" class="text-decoration-none d-flex align-items-center gap-2 text-secondary">
        <i class="bi bi-arrow-left"></i> Go Back
      </a>
    </div>
    
    <div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
      <div>
        <h5 class="page-title mb-1">
          Portable Power Station — Specifications
        </h5>
      </div>
      <span class="verified-badge">
        <i class="bi bi-patch-check-fill"></i> Verified from Trusted Shop 
      </span>
    </div>
    
    <div class="row g-3">
      
      <!-- Solar & Charging Input -->
      <div class="col-md-6">
        <div class="spec-card solar">
          <div class="spec-icon-wrapper">
            <div class="spec-icon orange">
              <i class="bi bi-sun-fill"></i>
            </div>
            <div class="spec-title-group">
              <h5>Solar & Charging Input</h5>
              <p class="spec-subtitle">Sources & charging details</p>
            </div>
          </div>
          
          <div class="spec-list">
            <div class="spec-item">
              <span class="spec-label">Solar Input</span>
              <span class="spec-value">DC 15–20V<br>Max 20W</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Compatible Range</span>
              <span class="spec-value">12V – 30W</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">AC Adapter</span>
              <span class="spec-value">DC 12V / 3A</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Solar Charge</span>
              <span class="spec-value">6–14.5 hrs</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Adapter Charge</span>
              <span class="spec-value">5–6 hrs</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Power Source</span>
              <span class="spec-value">Solar / outlet</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Recommended Use</span>
              <span class="spec-value">Outdoor · Emergency</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Operating Temp</span>
              <span class="spec-value">-10°C to 40°C</span>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Battery & Power Output -->
      <div class="col-md-6">
        <div class="spec-card battery">
          <div class="spec-icon-wrapper">
            <div class="spec-icon green">
              <i class="bi bi-battery-charging"></i>
            </div>
            <div class="spec-title-group">
              <h5>Battery & Power Output</h5>
              <p class="spec-subtitle">Capacity & performance</p>
            </div>
          </div>
          
          <div class="spec-list">
            <div class="spec-item">
              <span class="spec-label">Battery Type</span>
              <span class="spec-value">Li-Ion<br>Maintenance-Free</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Capacity</span>
              <span class="spec-value">144Wh<br>12.8V / 68.8Ah</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">AC Waveform</span>
              <span class="spec-value">Pure Sine Wave</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Cont/Peak</span>
              <span class="spec-value">150W / 300W</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">AC Voltage</span>
              <span class="spec-value">110V/220V<br>Selectable</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Output Ports</span>
              <span class="spec-value">1×AC · 3×DC12V ·<br>2×USB 5V/2.4A</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Display & Light</span>
              <span class="spec-value">LCD · LED (4 modes)</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Cycle Life</span>
              <span class="spec-value">800+ cycles</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Dimensions/Wt</span>
              <span class="spec-value">225×130×175mm<br>~4.25kg</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>