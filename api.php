<?php
// Kinukuha ng ESP32 ang schedule dito: "480,780,1140"
require __DIR__ . '/db.php';
$pid = device_patient($_GET['key'] ?? '');

$r = $db->query("SELECT dose_name, minutes FROM schedule WHERE patient_id=$pid");
$o = [];
while ($x = $r->fetch_assoc()) $o[$x['dose_name']] = (int)$x['minutes'];
echo ($o['Morning'] ?? 480) . "," . ($o['Afternoon'] ?? 780) . "," . ($o['Evening'] ?? 1140);