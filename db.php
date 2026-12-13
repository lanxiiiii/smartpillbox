<?php
// Connection lang. Ginagamit din ng log.php, api.php at cmd.php (device), kaya walang session dito.
date_default_timezone_set('Asia/Manila');
$db = new mysqli("localhost", "root", "", "pillbox");
$db->set_charset("utf8mb4");

// Aling pasyente ang may-ari ng device key? Forbidden kapag wala.
function device_patient($key) {
  global $db;
  $key = (string)$key;
  $s = $db->prepare("SELECT id FROM users WHERE role='owner' AND device_key=?");
  $s->bind_param("s", $key);
  $s->execute();
  $r = $s->get_result()->fetch_assoc();
  if (!$r) { http_response_code(403); exit("Forbidden"); }
  return (int)$r['id'];
}