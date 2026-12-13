<?php
// Impormasyon ng pasyente at gamot. Puwedeng i-edit ng patient at family.
require __DIR__ . '/auth.php';
require_login();

$info = ['p_name' => 'Full name', 'p_age' => 'Age', 'p_address' => 'Address',
         'p_contact' => 'Contact number', 'p_condition' => 'Medical condition',
         'p_emergency' => 'Emergency contact'];
$doses = ['Morning', 'Afternoon', 'Evening'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  foreach ($info as $k => $l) set_setting($k, mb_substr(trim($_POST[$k] ?? ''), 0, 100));
  foreach ($doses as $d) {
    set_setting("med_$d", mb_substr(trim($_POST["med_$d"] ?? ''), 0, 100));
    set_setting("qty_$d", (string)max(0, min(20, (int)($_POST["qty_$d"] ?? 0))));
  }
  $msg = 'Saved.';
}

page_start('Patient & Medicine', true);
?>
<?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?>
<form method="post">
  <?php csrf_field(); ?>
  <div class="card">
    <h2>Patient information</h2>
    <?php foreach ($info as $k => $l): ?>
      <label><?= e($l) ?></label>
      <input name="<?= $k ?>" maxlength="100" value="<?= e(get_setting($k)) ?>">
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h2>Medicine per intake</h2>
    <?php foreach ($doses as $d): ?>
      <label><?= $d ?>: medicine name</label>
      <input name="med_<?= $d ?>" maxlength="100" value="<?= e(get_setting("med_$d")) ?>">
      <label><?= $d ?>: number of pills</label>
      <input type="number" name="qty_<?= $d ?>" min="0" max="20" value="<?= (int)get_setting("qty_$d") ?>">
    <?php endforeach; ?>
    <button class="full">Save</button>
  </div>
</form>
<?php page_end();