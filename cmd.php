<?php
// Ulat ng ESP32 (pos, abs, homed) at susunod na utos ("id,type,value" o "0")
require __DIR__ . '/db.php';
$pid = device_patient($_GET['key'] ?? '');

function put($k, $v) {
  global $db, $pid;
  $v = (string)$v;
  $s = $db->prepare("INSERT INTO settings (patient_id, k, v) VALUES (?,?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)");
  $s->bind_param("iss", $pid, $k, $v);
  $s->execute();
}

$ack = (int)($_GET['ack'] ?? 0);
if ($ack > 0) $db->query("UPDATE device_cmd SET done=1 WHERE patient_id=$pid AND id<=$ack");

put('device_seen', time());
if (isset($_GET['pos']))   put('disk_pos',   (int)$_GET['pos']);
if (isset($_GET['abs']))   put('disk_abs',   (int)$_GET['abs']);
if (isset($_GET['homed'])) put('disk_homed', (int)$_GET['homed'] ? '1' : '0');

$r = $db->query("SELECT id, type, value FROM device_cmd
                 WHERE patient_id=$pid AND done=0 AND created_at >= (NOW() - INTERVAL 30 SECOND)
                 ORDER BY id ASC LIMIT 1")->fetch_assoc();
echo $r ? ($r['id'] . ',' . $r['type'] . ',' . $r['value']) : '0';