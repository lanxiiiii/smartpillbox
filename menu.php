<?php
// Sidebar (desktop) / bottom tab bar (phone). Isinasama sa index.php at page_start().
// Walang lalabas kapag hindi naka-login (login at register page).
$mu = current_user();
if (!$mu) return;
$pg = basename($_SERVER['SCRIPT_NAME']);
$isOwner = $mu['role'] === 'owner';

// [file, buong pangalan, maikling pangalan (phone), icon]
$links = [
  ['index.php',   'Dashboard',          'Home',    'home'],
  ['patient.php', 'Patient & Medicine', 'Patient', 'user'],
];
if ($isOwner) {
  $links[] = ['settings.php',  'Settings',     'Settings', 'sliders'];
  $links[] = ['calibrate.php', 'Disk Monitor', 'Disk',     'disk'];
}
?>
<style>
  .app-main{margin-left:264px;min-width:0;animation:pagein .4s cubic-bezier(.2,.7,.2,1) backwards}
  .app-main.leaving{opacity:0;transform:translateY(8px);transition:opacity .16s ease,transform .16s ease}
  .side a.nv{position:relative}
  .side a.nv .i{transition:transform .2s}
  .side a.nv:hover{transform:translateX(3px)}
  .side a.nv:hover .i{transform:scale(1.15) rotate(-6deg)}
  .side a.nv:active{transform:scale(.97)}
  .side a.nv.on:hover{transform:none}
  .side a.nv.on::before{content:"";position:absolute;left:-14px;top:12px;bottom:12px;width:4px;border-radius:0 4px 4px 0;background:var(--brand2);animation:pop .35s ease backwards}
  .side{position:fixed;top:0;bottom:0;left:0;width:264px;z-index:50;display:flex;flex-direction:column;gap:6px;
        padding:20px 14px;background:var(--card);border-right:1px solid var(--line);box-shadow:var(--shadow);overflow-y:auto}
  .side .brand{display:flex;align-items:center;gap:12px;padding:4px 8px 18px;margin-bottom:6px;border-bottom:1px solid var(--line)}
  .side .brand .mk{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;flex:none;
                   background:linear-gradient(135deg,var(--hdr1),var(--hdr2))}
  .side .brand b{display:block;font-size:1.05rem;line-height:1.2;color:var(--text)}
  .side .brand small{color:var(--muted);font-size:.78rem}
  .side nav{display:flex;flex-direction:column;gap:6px}
  .side a.nv{display:flex;align-items:center;gap:12px;min-height:48px;padding:10px 14px;border-radius:14px;
             color:var(--text);font-weight:600;font-size:.98rem;text-decoration:none;transition:background .15s,color .15s}
  .side a.nv .i{color:var(--brand)}
  .side a.nv:hover{background:var(--sky)}
  .side a.nv.on{background:linear-gradient(120deg,var(--brand),var(--brand2));color:var(--onbrand);box-shadow:0 4px 12px rgba(11,127,166,.25)}
  .side a.nv.on .i{color:var(--onbrand)}
  .side a.nv .sh{display:none}
  .side .grow{flex:1}
  .side .who{display:flex;align-items:center;gap:10px;padding:12px;border-radius:16px;background:var(--sky)}
  .side .who .av{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;flex:none;
                 background:var(--brand);color:var(--onbrand);font-weight:800}
  .side .who b{display:block;font-size:.92rem;line-height:1.2;color:var(--text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:150px}
  .side .who small{color:var(--muted);font-size:.8rem}
  .side a.out{color:var(--bad)}
  .side a.out .i{color:var(--bad)}
  .side a.out:hover{background:var(--badbg)}
  .side a.nv:focus-visible{outline:3px solid var(--brand2);outline-offset:2px}

  /* ---- phone / maliit na screen: tab bar sa ibaba ---- */
  @media(max-width:860px){
    .app-main{margin-left:0;padding-bottom:88px}
    .side{top:auto;width:auto;right:0;flex-direction:row;align-items:stretch;gap:2px;
          padding:6px 6px calc(6px + env(safe-area-inset-bottom));border-right:0;border-top:1px solid var(--line);
          box-shadow:0 -6px 20px rgba(11,79,120,.12);overflow:visible}
    .side .brand,.side .who,.side .grow{display:none}
    .side nav{flex:1;flex-direction:row;gap:2px}
    .side a.nv{flex:1;flex-direction:column;justify-content:center;gap:2px;min-height:56px;padding:6px 2px;
               font-size:.72rem;text-align:center;border-radius:12px}
    .side a.nv .fl{display:none}
    .side a.nv .sh{display:inline}
    .side a.out{flex:0 0 22%}
  }
  @media(max-width:860px){
    .side a.nv:hover{transform:none}
    .side a.nv.on::before{display:none}
    .side a.nv.on .i{animation:pop .35s ease}
  }
  @media(prefers-reduced-motion:reduce){.side a.nv,.side a.nv .i,.app-main,.app-main.leaving{transition:none;animation:none}}
</style>
<aside class="side" aria-label="Main menu">
  <div class="brand">
    <span class="mk"><?= logo_svg(26) ?></span>
    <span><b>Smart Pill</b><small>Dispenser</small></span>
  </div>
  <nav>
    <?php foreach ($links as [$file, $full, $short, $ic]): ?>
      <a class="nv<?= $pg === $file ? ' on' : '' ?>" href="<?= $file ?>"<?= $pg === $file ? ' aria-current="page"' : '' ?>>
        <?= icon($ic, 22) ?><span class="fl"><?= e($full) ?></span><span class="sh"><?= e($short) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="grow"></div>
  <div class="who">
    <span class="av"><?= e(mb_strtoupper(mb_substr($mu['name'], 0, 1))) ?></span>
    <span><b><?= e($mu['name']) ?></b><small><?= $isOwner ? 'Patient' : 'Family member' ?></small></span>
  </div>
  <a class="nv out" href="logout.php">
    <?= icon('logout', 22) ?><span class="fl">Log out</span><span class="sh">Log out</span>
  </a>
</aside>
<script>
  // Smooth na paglipat ng page: mag-fade out ang laman, hindi mag-flash ang screen
  (function () {
    var main = document.querySelector('.app-main');
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.side a.nv').forEach(function (a) {
      a.addEventListener('click', function (ev) {
        if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.button !== 0 || reduce || !main) return;
        if (a.classList.contains('on')) { ev.preventDefault(); return; }   // nasa page na
        ev.preventDefault();
        document.querySelectorAll('.side a.nv.on').forEach(function (x) { x.classList.remove('on'); });
        if (!a.classList.contains('out')) a.classList.add('on');
        main.classList.add('leaving');
        setTimeout(function () { location.href = a.href; }, 170);
      });
    });
    window.addEventListener('pageshow', function (e) { if (e.persisted && main) main.classList.remove('leaving'); });
  })();
  // Hindi na babalik sa taas pag pinindot ang filter buttons
  document.addEventListener('click', function (ev) {
    if (ev.target.closest('a.chip')) sessionStorage.setItem('y', window.scrollY);
  });
  window.addEventListener('load', function () {
    var y = sessionStorage.getItem('y');
    if (y !== null) { window.scrollTo(0, +y); sessionStorage.removeItem('y'); }
  });
</script> 