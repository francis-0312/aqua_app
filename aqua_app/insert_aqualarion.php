<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

$db_host = "localhost";
$db_name = "aqualarion_app";
$db_user = "root";
$db_pass = "";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
  die(json_encode([
    "status" => "error",
    "message" => "DB connect failed: " . $conn->connect_error
  ]));
}

$rawInput = file_get_contents("php://input");
$data = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE) {
  die(json_encode(["status" => "error", "message" => "Invalid JSON received"]));
}

$required = ['ph', 'turbidity', 'tds', 'temperature_c', 'safe_status'];
foreach ($required as $key) {
  if (!isset($data[$key])) {
    die(json_encode(["status" => "error", "message" => "Missing field: $key"]));
  }
}

$student_id = !empty($data['student_id']) ? (int)$data['student_id'] : null;
$ph = (float)$data['ph'];
$turbidity = (float)$data['turbidity'];
$tds = (float)$data['tds'];
$temperature_c = (float)$data['temperature_c'];
$safe_status = (string)$data['safe_status'];

$stmt = $conn->prepare("INSERT INTO water_diagnostics 
  (student_id, ph, turbidity, tds, temperature_c, safe_status, created_at)
  VALUES (?, ?, ?, ?, ?, ?, NOW())");

$stmt->bind_param("sdddds",
  $student_id,
  $ph,
  $turbidity,
  $tds,
  $temperature_c,
  $safe_status
);

if ($stmt->execute()) {
  echo json_encode([
    "status" => "success",
    "message" => "Data saved successfully",
    "insert_id" => $conn->insert_id
  ]);
} else {
  echo json_encode([
    "status" => "error",
    "message" => "Insert failed: " . $stmt->error
  ]);
}

$stmt->close();
$conn->close();
?>