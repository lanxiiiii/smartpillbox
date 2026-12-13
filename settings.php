<?php
require __DIR__ . '/auth.php';
$me = require_owner();
$pid = pid();
$names = ['Morning', 'Afternoon', 'Evening'];
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $action = $_POST['action'] ?? '';
  if ($action === 'schedule') {
    $vals = [];
    foreach ($names as $n) {
      if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $_POST[$n] ?? '', $m)) { $err = "Invalid time for $n."; break; }
      $vals[$n] = (int)$m[1] * 60 + (int)$m[2];
    }
    if (!$err) {
      $s = $db->prepare("INSERT INTO schedule (patient_id, dose_name, minutes) VALUES (?,?,?) ON DUPLICATE KEY UPDATE minutes=VALUES(minutes)");
      foreach ($vals as $n => $min) { $s->bind_param("isi", $pid, $n, $min); $s->execute(); }
      $msg = 'Schedule saved. The device will update within 1 minute.';
    }
  } elseif ($action === 'regen') {
    set_setting('invite_code', new_invite_code());
    $msg = 'New invite code created.';
  } elseif ($action === 'remove') {
    $id = (int)($_POST['id'] ?? 0);
    $db->query("DELETE FROM users WHERE id=$id AND role='family' AND patient_id=$pid");
    $msg = 'Family member removed.';
  }
}

$t = ['Morning' => 480, 'Afternoon' => 780, 'Evening' => 1140];
$r = $db->query("SELECT dose_name, minutes FROM schedule WHERE patient_id=$pid");
while ($x = $r->fetch_assoc()) $t[$x['dose_name']] = (int)$x['minutes'];
$family = $db->query("SELECT id, name, email FROM users WHERE role='family' AND patient_id=$pid ORDER BY id");
$key = $db->query("SELECT device_key FROM users WHERE id=$pid")->fetch_assoc()['device_key'];

page_start('Settings', true);
?>
<?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<div class="card">
  <h2>Medicine schedule</h2>
  <form method="post">
    <?php csrf_field(); ?><input type="hidden" name="action" value="schedule">
    <?php foreach ($names as $n): ?>
      <label><?= $n ?></label>
      <input type="time" name="<?= $n ?>" value="<?= sprintf('%02d:%02d', intdiv($t[$n], 60), $t[$n] % 60) ?>" required>
    <?php endforeach; ?>
    <button>Save schedule</button>
  </form>
</div>
<div class="card">
  <h2>My dispenser</h2>
  <div class="muted">Put this DEVICE_KEY in the Arduino code of your dispenser. Keep it private.</div>
  <div class="code" style="font-size:1rem;letter-spacing:0"><?= e($key) ?></div>
  <a class="btn" href="calibrate.php">Open disk monitor</a>
</div>
<div class="card">
  <h2>Family access</h2>
  <div class="code"><?= e(invite_code()) ?></div>
  <form method="post">
    <?php csrf_field(); ?><input type="hidden" name="action" value="regen">
    <button class="ghost">Generate new code</button>
  </form>
  <table>
    <?php while ($f = $family->fetch_assoc()): ?>
      <tr><td><b><?= e($f['name']) ?></b><div class="muted"><?= e($f['email']) ?></div></td>
        <td style="text-align:right">
          <form method="post" onsubmit="return confirm('Remove this person?')">
            <?php csrf_field(); ?><input type="hidden" name="action" value="remove">
            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="danger">Remove</button>
          </form></td></tr>
    <?php endwhile; ?>
  </table>
</div>
<?php page_end();