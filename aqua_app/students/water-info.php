<?php
declare(strict_types=1);
session_start();
session_regenerate_id(true);
if (!isset($_SESSION['student_id'])) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../connection.php';
$studentId = (int)$_SESSION['student_id'];
$stmt = $pdo->prepare('SELECT * FROM water_diagnostics WHERE student_id = :sid ORDER BY created_at DESC, id DESC LIMIT 1');
$stmt->execute([':sid' => $studentId]);
$diag = $stmt->fetch();
$ph = $turb = $tds = $temp = null;
$safeStatus = 'safe';
if ($diag) {
    $ph = isset($diag['ph']) ? (float)$diag['ph'] : null;
    $turb = isset($diag['turbidity']) ? (float)$diag['turbidity'] : null;
    $tds = isset($diag['tds']) ? (float)$diag['tds'] : null;
    $temp = isset($diag['temperature_c']) ? (float)$diag['temperature_c'] : null;
    $safeStatus = (string)($diag['safe_status'] ?? 'safe');
}
function sensorStatus($value): string {
    if ($value === null) return '<span class="text-secondary small"><i class="bi bi-x-circle me-1"></i>Not Working</span>';
    return '<span class="text-success small"><i class="bi bi-check-circle me-1"></i>Working</span>';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Water Info</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <style>
    .sensor-row { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
    .sensor-label { flex: 1; min-width: 90px; }
    .sensor-status { flex-shrink: 0; text-align: center; min-width: 110px; }
    .simple-desc { font-size: 0.85rem; line-height: 1.5; color: #555; }
    
    /* Card Layout */
    .sensor-card-row { display: flex; gap: 1rem; align-items: flex-start; }
    .sensor-img-col { 
      flex-shrink: 0; 
      position: relative;
      cursor: help;
    }
    .sensor-img {
      width: 130px;
      height: 100%;
      min-height: 200px;
      object-fit: cover;
      object-position: center;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.08);
      transition: transform 0.3s ease;
    }
    .sensor-img-col:hover .sensor-img {
      transform: scale(1.05);
    }
    
    /* Trivia Popup */
    .trivia-popup {
      position: absolute;
      top: 0;
      left: 140px;
      width: 260px;
      background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
      border: 1px solid #fcd34d;
      border-radius: 12px;
      padding: 1rem;
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
      z-index: 100;
      opacity: 0;
      visibility: hidden;
      transform: translateY(10px);
      transition: all 0.3s ease;
    }
    .trivia-popup::before {
      content: '';
      position: absolute;
      left: -8px;
      top: 20px;
      border-width: 8px;
      border-style: solid;
      border-color: transparent #fcd34d transparent transparent;
    }
    .trivia-popup h6 {
      font-size: 0.85rem;
      font-weight: 700;
      color: #92400e;
      margin-bottom: 0.5rem;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .trivia-popup p {
      font-size: 0.78rem;
      color: #78350f;
      margin-bottom: 0.25rem;
      line-height: 1.4;
    }
    .trivia-popup .trivia-fact {
      font-style: italic;
      color: #b45309;
      margin-top: 0.5rem;
      padding-top: 0.5rem;
      border-top: 1px dashed #fcd34d;
    }
    .sensor-img-col:hover .trivia-popup {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
    }
    
    .sensor-content-col { flex: 1; min-width: 0; }
    
    /* Responsive */
    @media (max-width: 991px) {
      .sensor-card-row { flex-direction: column; }
      .sensor-img { width: 100%; height: 140px; min-height: auto; }
      .trivia-popup { display: none; }
    }
  </style>
</head>
<body>
<div class="d-flex" id="appWrapper">
<?php $activePage = 'water-info'; include __DIR__ . '/_sidebar.php'; ?>
<div id="pageContent">
  <?php $pageTitle = 'Water Info'; $pageIcon = 'bi-droplet-half'; include __DIR__ . '/_topbar.php'; ?>
  <div class="p-4">
    <!-- Back Button -->
    <div class="mb-3">
      <a href="javascript:history.back()" class="d-inline-flex align-items-center text-decoration-none text-secondary fw-medium">
        <i class="bi bi-arrow-left me-1"></i> Go Back
      </a>
    </div>
    <div class="card mb-4">
      <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
          <h5 class="mb-1 fw-bold">Water Quality Overview</h5>
          <div class="text-muted small">Hover over images to see fun facts 📜</div>
        </div>
        <?php if ($safeStatus === 'unsafe'): ?>
          <span class="badge bg-danger fs-6 px-3 py-2">UNSAFE</span>
        <?php endif; ?>
      </div>
    </div>
    <?php
      $items = [
        [
          'label'=>'pH Level',
          'value'=>$ph,
          'low'=>6.5,
          'high'=>8.5,
          'image'=>'ph.jpg',
          'desc'=>'Tells if water is too acidic, too basic, or just right. Balanced water tastes fresh and is good for daily use.',
          'more'=>'Think of it like vinegar (acidic) vs soap (basic). Good water sits right in the middle — balanced and clean.',
          'trivia_inventor'=>'Søren Peder Lauritz Sørensen',
          'trivia_year'=>'1909',
          'trivia_fact'=>'Danish biochemist who created the pH scale. He also worked on proteins and enzymes, and was nominated for the Nobel Prize over 30 times!'
        ],
        [
          'label'=>'Turbidity (NTU)',
          'value'=>$turb,
          'low'=>0,
          'high'=>5,
          'image'=>'turbidity.jpg',
          'desc'=>'Shows how clear or cloudy the water is. Clear water is usually better; cloudy water may have dirt or tiny particles.',
          'more'=>'Hold a glass up to light — if you can see clearly through it, turbidity is low and good.',
          'trivia_inventor'=>'Whipple & Jackson',
          'trivia_year'=>'1900',
          'trivia_fact'=>'They developed the first standard turbidity scale using a candle and glass tube — called the Jackson Candle Turbidimeter. You could see the flame until it disappeared!'
        ],
        [
          'label'=>'TDS (ppm)',
          'value'=>$tds,
          'low'=>0,
          'high'=>500,
          'image'=>'tds.jpg',
          'desc'=>'Counts dissolved minerals and particles. Some minerals are good — too many can affect taste and quality.',
          'more'=>'Like salt dissolving — you can\'t see it but it changes the water. Good water has just the right amount.',
          'trivia_inventor'=>'Justus von Liebig',
          'trivia_year'=>'1841',
          'trivia_fact'=>'German chemist who pioneered analysis of dissolved minerals in water. He also invented modern agricultural chemistry and the mineral theory of plant nutrition!'
        ],
        [
          'label'=>'Temperature (°C)',
          'value'=>$temp,
          'low'=>20,
          'high'=>30,
          'image'=>'temperature.jpg',
          'desc'=>'Shows how warm or cold the water is. Cooler water stays fresher longer.',
          'more'=>'Room-temperature or slightly cool water is best. Warm water can spoil faster.',
          'trivia_inventor'=>'Galileo Galilei',
          'trivia_year'=>'1593',
          'trivia_fact'=>'Italian scientist invented the first water-based thermometer using air expansion. Later, Anders Celsius created the centigrade scale we use today in 1742!'
        ],
      ];
    ?>
    <!-- 2 ROWS × 2 COLUMNS GRID -->
    <div class="row g-4 mb-4">
      <?php foreach ($items as $it):
        $v = $it['value'];
        $imgPath = 'sensorIMG/' . $it['image'];
      ?>
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-body sensor-card-row">
              <!-- Image with Hover Trivia -->
              <div class="sensor-img-col">
                <img 
                  src="<?php echo htmlspecialchars($imgPath); ?>" 
                  alt="<?php echo htmlspecialchars($it['label']); ?>" 
                  class="sensor-img" 
                  loading="lazy"
                >
                <!-- Trivia Popup -->
                <div class="trivia-popup">
                  <h6><i class="bi bi-lightbulb-fill"></i> Did You Know?</h6>
                  <p><strong>Inventor:</strong> <?php echo htmlspecialchars($it['trivia_inventor']); ?></p>
                  <p><strong>Year:</strong> <?php echo htmlspecialchars($it['trivia_year']); ?></p>
                  <p class="trivia-fact"><?php echo htmlspecialchars($it['trivia_fact']); ?></p>
                </div>
              </div>
              <!-- Content on the right -->
              <div class="sensor-content-col">
                <div class="sensor-row mb-2">
                  <div class="sensor-label fw-bold fs-6"><?php echo htmlspecialchars((string)$it['label']); ?></div>
                  <div class="sensor-status"><?php echo sensorStatus($v); ?></div>
                </div>
                <div class="fs-4 fw-bold mb-1">
                  <?php echo $v === null ? '<span class="text-muted">—</span>' : htmlspecialchars((string)$v); ?>
                </div>
                <div class="text-muted small mb-2">Range: <?php echo $it['low']; ?> – <?php echo $it['high']; ?></div>
                <div class="simple-desc mb-1"><strong>What it means:</strong> <?php echo htmlspecialchars((string)$it['desc']); ?></div>
                <div class="simple-desc"><strong>Easy example:</strong> <?php echo htmlspecialchars((string)$it['more']); ?></div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="alert <?php echo $safeStatus === 'unsafe' ? 'alert-danger' : 'alert-success'; ?> mb-0">
      <?php if ($safeStatus === 'unsafe'): ?>
        <strong>Warning:</strong> This water is not for drinking, washing food, or bathing. Use only for watering plants or cleaning.
      <?php else: ?>
        <strong>Note:</strong> Water meets recommended standards for daily use.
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