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
$locationsStmt = $pdo->query("SELECT DISTINCT location FROM water_diagnostics WHERE location IS NOT NULL AND location != '' ORDER BY location");
$locations = $locationsStmt->fetchAll(PDO::FETCH_COLUMN);
// Build WHERE clause
$where = '';
$params = [];
if ($selectedLocation !== 'all') {
    $where = "WHERE location = ?";
    $params[] = $selectedLocation;
}
// Get total records (filtered)
$countSql = "SELECT COUNT(*) FROM water_diagnostics $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalRecords / $perPage);
// Get KPI counts (filtered)
$safeCount = 0;
$unsafeCount = 0;
$kpiSql = "SELECT safe_status FROM water_diagnostics $where";
$kpiStmt = $pdo->prepare($kpiSql);
$kpiStmt->execute($params);
$allStatuses = $kpiStmt->fetchAll();
foreach ($allStatuses as $r) {
    if (($r['safe_status'] ?? 'safe') === 'unsafe') $unsafeCount++; else $safeCount++;
}
// Get paginated records (filtered)
$sql = "SELECT * FROM water_diagnostics $where ORDER BY id DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$latest = $stmt->fetchAll();
$latestReading = !empty($latest) ? $latest[0] : null;
function sensorOk($val, $min, $max) {
    if ($val === null || $val === '') return null;
    return ($val >= $min && $val <= $max);
}
function getMeterPercent($val, $min, $max) {
    if ($val === null || $val === '') return -1;
    $range = $max - $min;
    if ($range == 0) return 50;
    $clamped = max($min, min($max, $val));
    return (($clamped - $min) / $range) * 100;
}
$sensors = [
    ['name' => 'pH Level',        'icon' => 'bi-droplet-half',       'val' => $latestReading['ph'] ?? null,         'min' => 6.5,  'max' => 8.5,   'unit' => '',    'desc' => 'Measures water acidity or alkalinity'],
    ['name' => 'Turbidity Level',       'icon' => 'bi-eye',                'val' => $latestReading['turbidity'] ?? null,  'min' => 0,    'max' => 5,     'unit' => 'NTU', 'desc' => 'Measures water clarity'],
    ['name' => 'Total Dissolved Solids Level',           'icon' => 'bi-moisture',           'val' => $latestReading['tds'] ?? null,        'min' => 0,    'max' => 500,   'unit' => 'ppm', 'desc' => 'Total Dissolved Solids'],
    ['name' => 'Temperature Level',     'icon' => 'bi-thermometer-half',   'val' => $latestReading['temperature_c'] ?? null,'min' => 20,   'max' => 30,    'unit' => '°C',  'desc' => 'Water temperature']
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Water Quality - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        :root {
            --red-dark: #991b1b;
            --red-darker: #7f1d1d;
            --red-light: #fef2f2;
            --red-border: #fecaca;
            --success: #16a34a;
            --success-bright: #22c55e;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gauge-green: #10B981;
            --gauge-yellow: #f59e0b;
            --gauge-red: #EF4444;
        }
        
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
        
        .location-link {
            color: var(--red-dark) !important;
            text-decoration: none;
            font-weight: 600;
        }
        .location-link:hover {
            color: var(--red-darker) !important;
            text-decoration: underline;
        }
        
        .stat-card {
            background: #ffffff; border-radius: 12px; padding: 24px;
            position: relative; overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .stat-card::before {
            content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
        }
        .stat-card.total::before     { background: #F97316; }
        .stat-card.safe::before      { background: #10B981; }
        .stat-card.unsafe::before    { background: #EF4444; }
        .stat-icon {
            width: 40px; height: 40px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; margin-bottom: 16px;
        }
        .stat-card.total .stat-icon  { background: #FFEDD8; color: #F97316; }
        .stat-card.safe .stat-icon   { background: #DDFCEE; color: #10B981; }
        .stat-card.unsafe .stat-icon { background: #FEE7E7; color: #EF4444; }
        .stat-value {
            font-size: 36px; font-weight: 700; color: #111827;
            line-height: 1; margin-bottom: 6px;
        }
        .stat-label { font-size: 15px; font-weight: 500; color: #6B7280; }
        .stat-label small { font-weight: 400; opacity: 0.8; }
        
        .sensor-card {
            background: #fff; border-radius: 16px; padding: 20px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            border: 1px solid rgba(0,0,0,0.05);
            transition: all 0.3s ease; 
            border-left: 4px solid #adb5bd;
            position: relative;
        }
        .sensor-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .sensor-card.status-ok    { border-left-color: #198754; }
        .sensor-card.status-fail  { border-left-color: #dc3545; }
        .sensor-card.status-none  { border-left-color: #adb5bd; }
        .sensor-icon {
            width: 44px; height: 44px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; margin-bottom: 8px;
            background: rgba(108,117,125,0.08); color: #6c757d;
        }
        .sensor-card.status-ok    .sensor-icon { background: rgba(25,135,84,0.08); color: #198754; }
        .sensor-card.status-fail  .sensor-icon { background: rgba(220,53,69,0.08); color: #dc3545; }
        .sensor-card.status-none  .sensor-icon { background: rgba(108,117,125,0.08); color: #adb5bd; }
        .sensor-name { font-size: 14px; font-weight: 600; color: #495057; margin-bottom: 2px; }
        .sensor-value { font-size: 22px; font-weight: 700; color: #1f2937; margin-bottom: 16px; }
        
        /* Improved Meter Styles */
        .gauge-section {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        
        .gauge-scale {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: 140px;
            font-size: 11px;
            font-weight: 600;
            color: #4b5563;
            line-height: 1;
            min-width: 45px;
        }
        
        .gauge-scale .mid-value {
            color: #6b7280;
            font-weight: 500;
        }
        
        .gauge-container {
            width: 36px;
            height: 140px;
            border-radius: 18px;
            position: relative;
            overflow: hidden;
            border: 2px solid #e5e7eb;
            background: linear-gradient(to top, 
                var(--gauge-red) 0%, 
                var(--gauge-yellow) 25%, 
                var(--gauge-green) 40%, 
                var(--gauge-green) 85%, 
                var(--gauge-red) 100%);
        }
        
        .gauge-mask {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: #fff;
            transition: height 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        
        .gauge-needle {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 7px solid transparent;
            border-right: 7px solid transparent;
            border-bottom: 9px solid #1f2937;
            filter: drop-shadow(0 2px 2px rgba(0,0,0,0.2));
            transition: bottom 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
            z-index: 2;
        }
        
        .gauge-current-value {
            font-size: 13px;
            font-weight: 700;
            color: #1f2937;
            min-width: 50px;
            text-align: right;
        }
        
        .gauge-no-data {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
            color: #9ca3af;
            background: rgba(255,255,255,0.95);
            z-index: 3;
        }
        
        .sensor-status-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 6px 12px; border-radius: 12px;
            font-size: 0.78rem; font-weight: 500;
        }
        .status-ok    { background: rgba(25,135,84,0.1); color: #198754; }
        .status-fail  { background: rgba(220,53,69,0.1); color: #dc3545; }
        .status-none  { background: rgba(108,117,125,0.1); color: #6c757d; }
        
        .table-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            border: 1px solid rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .table-card-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1rem 1.25rem; border-bottom: 1px solid rgba(0,0,0,0.05);
            background: #f9fafb;
        }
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
        .table tbody tr { 
            cursor: pointer; 
            transition: all 0.25s ease;
        }
        .table tbody tr:hover { 
            background-color: var(--red-light); 
        }
        .table tbody tr.active-row { 
            background-color: #fef2f2; 
            box-shadow: inset 3px 0 0 var(--red-dark);
        }
        
        .badge-safe {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 6px 12px; border-radius: 20px;
            font-size: 0.8rem; font-weight: 500;
            background: rgba(22, 163, 74, 0.1); color: #16a34a;
        }
        .badge-unsafe {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 6px 12px; border-radius: 20px;
            font-size: 0.8rem; font-weight: 500;
            background: rgba(220, 38, 38, 0.1); color: #dc2626;
        }
        
        .empty-state { padding: 3rem 1rem; text-align: center; }
        .empty-state-icon { font-size: 48px; color: #dee2e6; margin-bottom: 1rem; }
        .empty-state-title { font-weight: 600; color: #212529; margin-bottom: 0.5rem; }
        .empty-state-text { color: #6c757d; font-size: 0.9rem; }
        
        /* TOOLTIP — RED BACKGROUND + ARROW + TYPEWRITER FONT + GREEN NUMBERS */
        .sensor-tooltip {
            position: absolute; 
            bottom: 100%; 
            left: 50%; 
            transform: translateX(-50%);
            background: #dc2626;
            color: #fff;
            padding: 12px 16px; 
            border-radius: 10px;
            font-size: 13px; 
            line-height: 1.7;
            opacity: 0; 
            visibility: hidden; 
            transition: all 0.25s ease;
            z-index: 100; 
            margin-bottom: 12px;
            box-shadow: 0 4px 16px rgba(220, 38, 38, 0.4);
            min-width: 260px;
            font-family: 'JetBrains Mono', 'Courier New', Courier, monospace;
            white-space: normal;
        }
        /* Arrow */
        .sensor-tooltip::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border-width: 10px;
            border-style: solid;
            border-color: #dc2626 transparent transparent transparent;
        }
        .sensor-tooltip strong { 
            display: block; 
            margin-bottom: 6px; 
            font-size: 14px; 
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .sensor-tooltip .num { 
            color: #86efac;
            font-weight: 600;
        }
        .sensor-card:hover .sensor-tooltip { 
            opacity: 1; 
            visibility: visible; 
        }
        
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
        
        /* Animation classes */
        .gauge-container.animate .gauge-mask {
            animation: gaugeReveal 1s ease-out forwards;
        }
        .gauge-container.animate .gauge-needle {
            animation: needlePop 1s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }
        @keyframes gaugeReveal {
            0% { height: 100%; }
        }
        @keyframes needlePop {
            0% { transform: translateX(-50%) translateY(20px); opacity: 0; }
            30% { opacity: 1; }
            100% { transform: translateX(-50%) translateY(0); opacity: 1; }
        }
    </style>
</head>
<body>
<div class="d-flex" id="appWrapper">
<?php $activePage = 'water-quality'; include __DIR__ . '/_sidebar.php'; ?>
<div id="pageContent">
    <?php $pageTitle = 'Water Quality'; $pageIcon = 'bi-droplet-half'; include __DIR__ . '/_topbar.php'; ?>
    <div class="p-4">
        <div class="mb-4">
            <a href="javascript:history.back()" class="text-decoration-none d-flex align-items-center gap-2 text-secondary">
                <i class="bi bi-arrow-left"></i> Go Back
            </a>
        </div>
        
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
            <div class="col-md-4">
                <div class="stat-card total">
                    <div class="stat-icon"><i class="bi bi-bar-chart"></i></div>
                    <div class="stat-value"><?php echo $totalRecords; ?></div>
                    <div class="stat-label">
                        Total Records
                        <?php if ($selectedLocation !== 'all'): ?>
                            <small class="d-block mt-1">in <?php echo htmlspecialchars($selectedLocation); ?></small>
                        <?php else: ?>
                            <small class="d-block mt-1">across all locations</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card safe">
                    <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
                    <div class="stat-value"><?php echo $safeCount; ?></div>
                    <div class="stat-label">
                        Safe Readings
                        <?php if ($selectedLocation !== 'all'): ?>
                            <small class="d-block mt-1">in <?php echo htmlspecialchars($selectedLocation); ?></small>
                        <?php else: ?>
                            <small class="d-block mt-1">across all locations</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card unsafe">
                    <div class="stat-icon"><i class="bi bi-x-circle"></i></div>
                    <div class="stat-value"><?php echo $unsafeCount; ?></div>
                    <div class="stat-label">
                        Unsafe Readings
                        <?php if ($selectedLocation !== 'all'): ?>
                            <small class="d-block mt-1">in <?php echo htmlspecialchars($selectedLocation); ?></small>
                        <?php else: ?>
                            <small class="d-block mt-1">across all locations</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sensor Cards with Improved Meters -->
        <?php if ($latestReading): ?>
        <div class="row g-3 mb-4" id="sensorCards">
            <?php foreach ($sensors as $s):
                $ok = sensorOk($s['val'], $s['min'], $s['max']);
                $meterPercent = getMeterPercent($s['val'], $s['min'], $s['max']);
                $hasData = $meterPercent !== -1;
                
                if ($ok === true) {
                    $statusClass = 'status-ok';
                    $statusText  = '<i class="bi bi-check-circle-fill"></i> Within Range';
                } elseif ($ok === false) {
                    $statusClass = 'status-fail';
                    $statusText  = '<i class="bi bi-exclamation-triangle-fill"></i> Out of Range';
                } else {
                    $statusClass = 'status-none';
                    $statusText  = '<i class="bi bi-dash-circle"></i> No Data';
                }
                
                $unitText = !empty($s['unit']) ? ' ' . $s['unit'] : '';
                $displayVal = $hasData ? htmlspecialchars((string)$s['val']) . $unitText : '—';
                $needleBottom = $hasData ? ($meterPercent) . '%' : '0';
                $maskHeight = $hasData ? (100 - $meterPercent) . '%' : '100%';
                
                $midVal = ($s['min'] + $s['max']) / 2;
                $decimals = ($midVal == floor($midVal)) ? 0 : 1;
            ?>
            <div class="col-md-4 col-xl" data-sensor-index="<?php echo $s['name']; ?>">
                <div class="sensor-card <?php echo $statusClass; ?>" data-min="<?php echo $s['min']; ?>" data-max="<?php echo $s['max']; ?>" data-unit="<?php echo $s['unit']; ?>">
                    <div class="sensor-tooltip">
                        <strong><?php echo $s['name']; ?></strong>
                        <?php echo htmlspecialchars($s['desc']); ?><br>
                        Acceptable range: 
                        <span class="num"><?php echo $s['min']; ?></span> – 
                        <span class="num"><?php echo $s['max']; ?></span><?php echo htmlspecialchars($unitText); ?>
                    </div>
                    
                    <div class="sensor-icon"><i class="bi <?php echo $s['icon']; ?>"></i></div>
                    <div class="sensor-name"><?php echo $s['name']; ?></div>
                    <div class="sensor-value"><?php echo $displayVal; ?></div>
                    
                    <div class="gauge-section">
                        <div class="gauge-scale">
                            <span><?php echo $s['max']; ?></span>
                            <span class="mid-value"><?php echo number_format($midVal, $decimals); ?></span>
                            <span><?php echo $s['min']; ?></span>
                        </div>
                        
                        <div class="gauge-container animate">
                            <div class="gauge-needle" style="bottom: calc(100% - <?php echo $needleBottom; ?>);"></div>
                            <div class="gauge-mask" style="height: <?php echo $maskHeight; ?>;"></div>
                            <?php if (!$hasData): ?><div class="gauge-no-data">N/A</div><?php endif; ?>
                        </div>
                        
                        <div class="gauge-current-value">
                            <?php echo $displayVal; ?>
                        </div>
                    </div>
                    
                    <div class="sensor-status-badge <?php echo $statusClass; ?>">
                        <?php echo $statusText; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <!-- Readings Table -->
        <div class="card table-card">
            <div class="table-card-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-droplet-half" style="color: var(--red-dark);"></i>
                    <span class="fw-semibold">Water Quality Readings</span>
                </div>
            </div>
            
            <?php if (empty($latest)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="bi bi-droplet"></i></div>
                    <div class="empty-state-title">No Readings Found</div>
                    <div class="empty-state-text">
                        <?php if ($selectedLocation !== 'all'): ?>
                            No readings in <strong><?php echo htmlspecialchars($selectedLocation); ?></strong>. 
                            <a href="?location=all" class="location-link">View all locations</a>
                        <?php else: ?>
                            Water quality readings will appear here.
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Location</th>
                                <th>pH</th>
                                <th>Turbidity</th>
                                <th>TDS</th>
                                <th>Temp (°C)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="readingsBody">
                            <?php foreach ($latest as $index => $row): 
                                $loc = (string)($row['location'] ?? '');
                            ?>
                            <tr data-reading='<?php echo json_encode([
                                'ph' => $row['ph'],
                                'turbidity' => $row['turbidity'],
                                'tds' => $row['tds'],
                                'temperature_c' => $row['temperature_c'],
                                'safe_status' => $row['safe_status'] ?? 'safe'
                            ]); ?>' class="<?php echo $index === 0 ? 'active-row' : ''; ?>">
                                <td><?php echo htmlspecialchars((string)$row['created_at']); ?></td>
                                <td>
                                    <?php if (!empty($loc)): ?>
                                        <a href="?location=<?php echo urlencode($loc); ?>" class="location-link">
                                            <?php echo htmlspecialchars($loc); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars((string)$row['ph']); ?></td>
                                <td><?php echo htmlspecialchars((string)$row['turbidity']); ?></td>
                                <td><?php echo htmlspecialchars((string)$row['tds']); ?></td>
                                <td><?php echo htmlspecialchars((string)$row['temperature_c']); ?></td>
                                <td>
                                    <?php if (($row['safe_status'] ?? 'safe') === 'unsafe'): ?>
                                        <span class="badge-unsafe"><i class="bi bi-x-circle-fill"></i> Unsafe</span>
                                    <?php else: ?>
                                        <span class="badge-safe"><i class="bi bi-check-circle-fill"></i> Safe</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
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
<script src="../assets/js/app.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sensorOrder = ['pH Level', 'Turbidity Level', 'Total Dissolved Solids Level', 'Temperature Level'];
        
        function getMeterPercent(val, min, max) {
            if (val === null || val === '' || val === undefined) return -1;
            const num = parseFloat(val);
            if (isNaN(num)) return -1;
            const range = max - min;
            if (range === 0) return 50;
            const clamped = Math.max(min, Math.min(max, num));
            return ((clamped - min) / range) * 100;
        }
        
        function isOk(val, min, max) {
            if (val === null || val === '' || val === undefined) return null;
            const num = parseFloat(val);
            if (isNaN(num)) return null;
            return num >= min && num <= max;
        }
        
        function updateAllSensors(reading) {
            const values = [reading.ph, reading.turbidity, reading.tds, reading.temperature_c];
            
            document.querySelectorAll('#sensorCards > div').forEach((col, idx) => {
                const card = col.querySelector('.sensor-card');
                const val = values[idx];
                const min = parseFloat(card.dataset.min);
                const max = parseFloat(card.dataset.max);
                const unit = card.dataset.unit;
                
                const meterPercent = getMeterPercent(val, min, max);
                const hasData = meterPercent !== -1;
                const okStatus = isOk(val, min, max);
                
                // Update status classes and text
                card.classList.remove('status-ok', 'status-fail', 'status-none');
                let statusClass, statusText;
                if (okStatus === true) {
                    statusClass = 'status-ok';
                    statusText = '<i class="bi bi-check-circle-fill"></i> Within Range';
                } else if (okStatus === false) {
                    statusClass = 'status-fail';
                    statusText = '<i class="bi bi-exclamation-triangle-fill"></i> Out of Range';
                } else {
                    statusClass = 'status-none';
                    statusText = '<i class="bi bi-dash-circle"></i> No Data';
                }
                card.classList.add(statusClass);
                
                const unitText = unit ? ' ' + unit : '';
                const displayVal = hasData ? `${val}${unitText}` : '—';
                const needleBottom = hasData ? `${meterPercent}%` : '0';
                const maskHeight = hasData ? `${100 - meterPercent}%` : '100%';
                
                // Update displayed value
                card.querySelector('.sensor-value').textContent = displayVal;
                card.querySelector('.gauge-current-value').textContent = displayVal;
                
                // Update gauge with animation
                const container = card.querySelector('.gauge-container');
                container.classList.remove('animate');
                void container.offsetWidth; // trigger reflow
                container.classList.add('animate');
                
                card.querySelector('.gauge-needle').style.bottom = `calc(100% - ${needleBottom})`;
                card.querySelector('.gauge-mask').style.height = maskHeight;
                
                const noDataEl = card.querySelector('.gauge-no-data');
                if (hasData) {
                    noDataEl?.remove();
                } else if (!noDataEl) {
                    const nodata = document.createElement('div');
                    nodata.className = 'gauge-no-data';
                    nodata.textContent = 'N/A';
                    container.appendChild(nodata);
                }
                
                // Update badge
                const badge = card.querySelector('.sensor-status-badge');
                badge.className = `sensor-status-badge ${statusClass}`;
                badge.innerHTML = statusText;
            });
        }
        
        // Row click handler
        document.querySelectorAll('#readingsBody tr').forEach(row => {
            row.addEventListener('click', function() {
                // Remove active from all
                document.querySelectorAll('#readingsBody tr').forEach(r => r.classList.remove('active-row'));
                // Add active to clicked
                this.classList.add('active-row');
                // Update meters
                const reading = JSON.parse(this.dataset.reading);
                updateAllSensors(reading);
            });
        });
        
        // Location links re-animate gauges
        const locationLinks = document.querySelectorAll('.location-badge');
        locationLinks.forEach(link => {
            link.addEventListener('click', function() {
                const gauges = document.querySelectorAll('.gauge-container');
                gauges.forEach(g => {
                    g.classList.remove('animate');
                    void g.offsetWidth;
                    g.classList.add('animate');
                });
            });
        });
        
        // Initial animation
        const gauges = document.querySelectorAll('.gauge-container');
        gauges.forEach(g => {
            g.classList.remove('animate');
            void g.offsetWidth;
            g.classList.add('animate');
        });
    });
</script>
</body>
</html>