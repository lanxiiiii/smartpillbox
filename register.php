<?php
require __DIR__ . '/auth.php';
if (current_user()) { header('Location: index.php'); exit; }

$err = ''; $name = ''; $email = ''; $type = 'owner';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $name  = trim($_POST['name'] ?? '');
  $email = strtolower(trim($_POST['email'] ?? ''));
  $pw    = $_POST['password'] ?? '';
  $code  = strtoupper(trim($_POST['code'] ?? ''));
  $type  = ($_POST['type'] ?? '') === 'family' ? 'family' : 'owner';

  $pid = 0;
  if ($type === 'family') {   // hanapin kung kaninong pasyente ang code
    $s = $db->prepare("SELECT patient_id FROM settings WHERE k='invite_code' AND v=?");
    $s->bind_param("s", $code);
    $s->execute();
    $pid = (int)($s->get_result()->fetch_assoc()['patient_id'] ?? 0);
  }
  $s = $db->prepare("SELECT id FROM users WHERE email=?");
  $s->bind_param("s", $email);
  $s->execute();

  if ($name === '' || mb_strlen($name) > 60)          $err = 'Please enter your name (max 60 characters).';
  elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid email.';
  elseif (strlen($pw) < 8)                            $err = 'Password must be at least 8 characters.';
  elseif ($pw !== ($_POST['password2'] ?? ''))        $err = 'Passwords do not match.';
  elseif ($type === 'family' && !$pid)                $err = 'Wrong invite code. Ask the patient for the code.';
  elseif ($s->get_result()->num_rows)                 $err = 'That email is already registered.';
  else {
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    $key  = $type === 'owner' ? 'pb_' . bin2hex(random_bytes(10)) : null;
    $s = $db->prepare("INSERT INTO users (name, email, password_hash, role, patient_id, device_key) VALUES (?,?,?,?,?,?)");
    $s->bind_param("ssssis", $name, $email, $hash, $type, $pid, $key);
    $s->execute();
    $id = $db->insert_id;
    if ($type === 'owner') $db->query("UPDATE users SET patient_id=id WHERE id=" . (int)$id);
    login_user($id);
    header('Location: index.php');
    exit;
  }
}

page_start('Create account');
?>
<div class="card">
  <h2>Create account</h2>
  <?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <?php csrf_field(); ?>
    <label>Account type</label>
    <div class="types">
      <label class="type"><input type="radio" name="type" value="owner" <?= $type === 'owner' ? 'checked' : '' ?>>
        <b>Patient</b><span>Takes the medicine. Own schedule and settings.</span></label>
      <label class="type"><input type="radio" name="type" value="family" <?= $type === 'family' ? 'checked' : '' ?>>
        <b>Family member</b><span>Needs the patient's invite code.</span></label>
    </div>
    <label>Name</label>
    <input name="name" value="<?= e($name) ?>" required maxlength="60">
    <label>Email</label>
    <input name="email" type="email" value="<?= e($email) ?>" required>
    <label>Password (8+ characters)</label>
    <input name="password" type="password" required minlength="8">
    <label>Confirm password</label>
    <input name="password2" type="password" required minlength="8">
    <div id="codeBox"><label>Invite code</label>
      <input name="code" id="code" style="text-transform:uppercase" maxlength="16"></div>
    <button class="full">Create account &rarr;</button>
  </form>
  <p class="center">Already have an account? <a href="login.php">Log in</a></p>
</div>
<script>
  function pick() {
    document.querySelectorAll('.type').forEach(function (l) { l.classList.toggle('on', l.querySelector('input').checked); });
    var fam = document.querySelector('[name=type]:checked').value === 'family';
    document.getElementById('codeBox').style.display = fam ? '' : 'none';
    document.getElementById('code').required = fam;
  }
  document.querySelectorAll('[name=type]').forEach(function (r) { r.onchange = pick; });
  pick();
</script>
<?php page_end();