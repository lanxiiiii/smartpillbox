<?php $__u = current_user(); if ($__u): ?>
<div style="background:var(--bar);color:var(--barfg);font:13px 'Segoe UI',Arial,sans-serif;padding:8px 16px;display:flex;gap:14px;flex-wrap:wrap;justify-content:flex-end;align-items:center">
  <span><?= e($__u['name']) ?> · <?= $__u['role'] === 'owner' ? 'Patient' : 'Family' ?></span>
  <a href="logout.php" style="color:var(--barlink);text-decoration:none">Logout</a>
</div>
<?php endif; ?>