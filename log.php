<?php
// Tinatawag ng ESP32 para i-record ang DISPENSED / TAKEN / NOT_TAKEN
require __DIR__ . '/db.php';
$pid = device_patient($_POST['key'] ?? '');   // alamin kung kaninong dispenser ito

$dose   = $_POST['dose']   ?? '';
$status = $_POST['status'] ?? '';
if (in_array($dose, ['Morning', 'Afternoon', 'Evening'], true) &&
    in_array($status, ['DISPENSED', 'TAKEN', 'NOT_TAKEN'], true)) {
  $stmt = $db->prepare("INSERT INTO dose_log (patient_id, dose_name, status) VALUES (?, ?, ?)");
  $stmt->bind_param("iss", $pid, $dose, $status);
  $stmt->execute();
  echo "OK";
} else {
  http_response_code(400);
  echo "Missing or invalid data";
}