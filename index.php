<?php
// Smart Pill Dispenser - Dashboard
require __DIR__ . '/auth.php';
require_login();
$pid = pid();   // sariling data lang ng pasyente

// ---------- CSV EXPORT ----------
if (isset($_GET['export'])) {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="medicine_log_' . date('Y-m-d') . '.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, ['ID', 'Date/Time', 'Dose', 'Status']);
  $res = $db->query("SELECT id, created_at, dose_name, status FROM dose_log WHERE patient_id=$pid ORDER BY id DESC");
  while ($r = $res->fetch_assoc()) fputcsv($out, [$r['id'], $r['created_at'], $r['dose_name'], $r['status']]);
  exit;
}

// ---------- HELPERS ----------
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ago($ts) {
  $d = time() - strtotime($ts);
  if ($d < 0) $d = 0;
  if ($d < 60) return $d . 's ago';
  if ($d < 3600) return floor($d / 60) . ' min ago';
  if ($d < 86400) return floor($d / 3600) . ' hr ago';
  return floor($d / 86400) . ' day(s) ago';
}
function label($s) {
  return ['TAKEN' => 'Taken', 'NOT_TAKEN' => 'Missed', 'DISPENSED' => 'Waiting in tray', 'PENDING' => 'Pending'][$s] ?? $s;
}
function tm($m) { return date('g:i A', mktime(intdiv($m, 60), $m % 60)); }

// ---------- FILTERS ----------
$fStatus = $_GET['status'] ?? 'ALL';
$fDose   = $_GET['dose'] ?? 'ALL';
if (!in_array($fStatus, ['ALL', 'TAKEN', 'NOT_TAKEN', 'DISPENSED'])) $fStatus = 'ALL';
if (!in_array($fDose, ['ALL', 'Morning', 'Afternoon', 'Evening'])) $fDose = 'ALL';

// ---------- TODAY STATS ----------
$cnt = ['TAKEN' => 0, 'NOT_TAKEN' => 0, 'DISPENSED' => 0];
$res = $db->query("SELECT status, COUNT(*) c FROM dose_log WHERE patient_id=$pid AND DATE(created_at)=CURDATE() GROUP BY status");
while ($r = $res->fetch_assoc()) if (isset($cnt[$r['status']])) $cnt[$r['status']] = (int)$r['c'];
$todayRate = ($cnt['TAKEN'] + $cnt['NOT_TAKEN']) > 0 ? round($cnt['TAKEN'] / ($cnt['TAKEN'] + $cnt['NOT_TAKEN']) * 100) : null;

// ---------- TODAY SCHEDULE (huling status ng bawat dose ngayong araw) ----------
$sch = ['Morning' => 480, 'Afternoon' => 780, 'Evening' => 1140];
$rs = $db->query("SELECT dose_name, minutes FROM schedule WHERE patient_id=$pid");
while ($x = $rs->fetch_assoc()) $sch[$x['dose_name']] = (int)$x['minutes'];
$slots = [
  'Morning'   => ['time' => 'Scheduled: ' . tm($sch['Morning'])],
  'Afternoon' => ['time' => 'Scheduled: ' . tm($sch['Afternoon'])],
  'Evening'   => ['time' => 'Scheduled: ' . tm($sch['Evening'])],
];
foreach ($slots as $k => $v) { $slots[$k]['status'] = 'PENDING'; $slots[$k]['at'] = null; }
$res = $db->query("SELECT dose_name, status, created_at FROM dose_log WHERE patient_id=$pid AND DATE(created_at)=CURDATE() ORDER BY id ASC");
while ($r = $res->fetch_assoc()) {
  if (isset($slots[$r['dose_name']])) {
    $slots[$r['dose_name']]['status'] = $r['status'];
    $slots[$r['dose_name']]['at'] = $r['created_at'];
  }
}
$waiting = 0; $missed = 0;
foreach ($slots as $s) {
  if ($s['status'] === 'DISPENSED') $waiting++;
  if ($s['status'] === 'NOT_TAKEN') $missed++;
}

// ---------- 7-DAY HISTORY ----------
$days = [];
for ($i = 6; $i >= 0; $i--) {
  $d = date('Y-m-d', strtotime("-$i day"));
  $days[$d] = ['t' => 0, 'n' => 0, 'd' => 0];
}
$res = $db->query("SELECT DATE(created_at) d, SUM(status='TAKEN') t, SUM(status='NOT_TAKEN') n, SUM(status='DISPENSED') ds
                   FROM dose_log WHERE patient_id=$pid AND created_at >= CURDATE() - INTERVAL 6 DAY GROUP BY DATE(created_at)");
while ($r = $res->fetch_assoc()) {
  if (isset($days[$r['d']])) $days[$r['d']] = ['t' => (int)$r['t'], 'n' => (int)$r['n'], 'd' => (int)$r['ds']];
}
$wTaken = 0; $wMissed = 0;
foreach ($days as $v) { $wTaken += $v['t']; $wMissed += $v['n']; }
$weekRate = ($wTaken + $wMissed) > 0 ? round($wTaken / ($wTaken + $wMissed) * 100) : null;

// ---------- LAST ACTIVITY ----------
$last = $db->query("SELECT created_at, dose_name, status FROM dose_log WHERE patient_id=$pid ORDER BY id DESC LIMIT 1")->fetch_assoc();

// ---------- LOG TABLE ----------
$where = ["patient_id=$pid"]; $types = ''; $params = [];
if ($fStatus !== 'ALL') { $where[] = "status=?";    $types .= 's'; $params[] = $fStatus; }
if ($fDose !== 'ALL')   { $where[] = "dose_name=?"; $types .= 's'; $params[] = $fDose; }
$sql = "SELECT id, dose_name, status, created_at FROM dose_log"
     . ($where ? " WHERE " . implode(" AND ", $where) : "")
     . " ORDER BY id DESC LIMIT 50";
$stmt = $db->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result();

function qs($over = []) {
  $q = array_merge(['status' => $_GET['status'] ?? 'ALL', 'dose' => $_GET['dose'] ?? 'ALL'], $over);
  return '?' . http_build_query($q);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Smart Pill Dispenser</title>
<?php theme_head_script(); ?>
<style>
  <?= theme_css() ?>
  *{box-sizing:border-box}
  html{font-size:16px}
  body{margin:0;background:var(--bg);color:var(--text);font-family:var(--font);font-size:1rem;line-height:1.55}
  .wrap{max-width:1040px;margin:0 auto;padding:0 16px 40px}

  /* ---------- header ---------- */
  header{position:relative;overflow:hidden;background:var(--pattern),linear-gradient(120deg,var(--hdr1),var(--hdr2));color:#fff;padding:24px 0 80px;border-radius:0 0 36px 36px}
  header .wrap{position:relative;z-index:1;padding-bottom:0;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
  header .ecg{z-index:0}
  .logo{display:flex;align-items:center;gap:14px}
  .logo .ic{width:54px;height:54px;border-radius:18px;background:rgba(255,255,255,.2);display:grid;place-items:center;animation:bob 3.2s ease-in-out infinite}
  .logo h1{margin:0;font-size:1.35rem;font-weight:800;letter-spacing:-.3px}
  .logo small{opacity:.95}
  .right{text-align:right}
  #clock{font-size:1.7rem;font-weight:800;letter-spacing:.5px;font-variant-numeric:tabular-nums}
  #date{opacity:.95;font-size:.92rem}
  .tools{display:flex;gap:10px;justify-content:flex-end;align-items:center;margin-top:8px}
  .btn{display:inline-flex;align-items:center;gap:6px;min-height:44px;border:0;background:rgba(255,255,255,.22);color:#fff;padding:8px 16px;border-radius:999px;cursor:pointer;font-size:.92rem;font-weight:600;text-decoration:none;transition:background .15s}
  .btn:hover{background:rgba(255,255,255,.36)}
  .btn:focus-visible{outline-color:#fff}
  @keyframes bob{50%{transform:translateY(-5px)}}

  main{position:relative;z-index:2;margin-top:-52px}

  /* ---------- alerts ---------- */
  .alert{border-radius:18px;padding:16px 18px;margin-bottom:18px;display:flex;gap:12px;align-items:center;font-weight:700;box-shadow:var(--shadow);border-left:6px solid currentColor}
  .alert.warn{background:var(--warnbg);color:var(--warn)}
  .alert.bad{background:var(--badbg);color:var(--bad)}
  .alert.ok{background:var(--okbg);color:var(--ok)}

  /* ---------- cards & stats ---------- */
  .grid4{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:18px}
  .card{background:var(--card);border-radius:var(--radius);padding:18px;box-shadow:var(--shadow);border:1px solid var(--line)}
  .stat{display:flex;align-items:center;gap:14px}
  .stat .si{width:48px;height:48px;border-radius:50%;display:grid;place-items:center;flex:none;background:var(--sky);color:var(--brand)}
  .stat.warn .si{background:var(--warnbg);color:var(--warn)}
  .stat.ok .si{background:var(--okbg);color:var(--ok)}
  .stat.bad .si{background:var(--badbg);color:var(--bad)}
  .stat .n{font-size:2.2rem;font-weight:800;line-height:1.1;font-variant-numeric:tabular-nums}
  .stat .l{color:var(--muted);font-size:.88rem;margin-top:2px}
  .stat.ok .n{color:var(--ok)} .stat.bad .n{color:var(--bad)} .stat.warn .n{color:var(--warn)}
  h2{font-size:1.15rem;font-weight:800;margin:26px 0 12px;display:flex;align-items:center;gap:8px}
  h2::before{content:"";width:5px;height:20px;border-radius:4px;background:linear-gradient(var(--brand),var(--brand2))}

  /* ---------- schedule slots ---------- */
  .slots{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}
  .slot{display:flex;flex-direction:column;gap:8px;border-left:6px solid var(--pend)}
  .slot.s-TAKEN{border-left-color:var(--ok)}
  .slot.s-NOT_TAKEN{border-left-color:var(--bad)}
  .slot.s-DISPENSED{border-left-color:#e0a100}
  .slot .top{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
  .slot .nm{display:flex;align-items:center;gap:10px;font-weight:800;font-size:1.1rem}
  .slot .sico{width:38px;height:38px;border-radius:12px;background:var(--mint);color:var(--brand);display:grid;place-items:center}
  .slot .tm{color:var(--muted);font-size:.9rem}
  .slot .med{display:flex;align-items:center;gap:6px;font-size:.92rem;font-weight:600;color:var(--text)}
  .slot .med .i{color:var(--brand)}
  .slot .at{color:var(--muted);font-size:.88rem;min-height:1.3em}
  .badge{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:999px;font-size:.82rem;font-weight:700;white-space:nowrap}
  .TAKEN{background:var(--okbg);color:var(--ok)}
  .NOT_TAKEN{background:var(--badbg);color:var(--bad)}
  .DISPENSED{background:var(--warnbg);color:var(--warn)}
  .PENDING{background:var(--pendbg);color:var(--pend)}

  /* ---------- 7-day chart ---------- */
  .two{display:grid;grid-template-columns:2fr 1fr;gap:14px}
  .bars{display:flex;align-items:flex-end;gap:10px;height:170px;margin-top:8px}
  .bar{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:4px}
  .bar .col{width:100%;max-width:46px;border-radius:12px 12px 6px 6px;background:var(--sky);position:relative;overflow:hidden;height:100%;display:flex;flex-direction:column;justify-content:flex-end}
  .bar .t{background:linear-gradient(var(--brand2),var(--brand));width:100%;border-radius:8px 8px 0 0}
  .bar .m{background:var(--bad);width:100%}
  .bar .v{font-size:.78rem;color:var(--muted);font-weight:600}
  .legend{display:flex;gap:16px;font-size:.85rem;color:var(--muted);margin-top:12px}
  .legend i{display:inline-block;width:11px;height:11px;border-radius:4px;margin-right:6px}
  @property --p{syntax:'<number>';inherits:false;initial-value:0}
  .ring{--p:0;width:140px;height:140px;border-radius:50%;margin:6px auto 10px;display:grid;place-items:center;
        background:conic-gradient(var(--brand2) calc(var(--p)*1%), var(--sky) 0)}
  .ring div{width:108px;height:108px;border-radius:50%;background:var(--card);display:grid;place-items:center;font-size:1.8rem;font-weight:800;color:var(--brand)}
  .center{text-align:center;color:var(--muted);font-size:.9rem}

  /* animation sa unang load lang (hindi inuulit ng 5-sec auto refresh) */
  body.first .bar .col > div{transform-origin:bottom;animation:grow .9s cubic-bezier(.2,.7,.2,1) both}
  body.first .ring{animation:ringin 1.1s ease-out}
  @keyframes grow{from{transform:scaleY(0)}}
  @keyframes ringin{from{--p:0}}

  /* ---------- log table ---------- */
  .filters{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
  .chip{display:inline-flex;align-items:center;min-height:44px;padding:6px 16px;border-radius:999px;background:var(--card);border:1.5px solid var(--line);color:var(--muted);text-decoration:none;font-size:.9rem;font-weight:600;transition:background .15s,border-color .15s}
  .chip:hover{border-color:var(--brand2);color:var(--text)}
  .chip.on{background:var(--brand);color:var(--onbrand);border-color:var(--brand)}
  .tbl{overflow:auto;max-height:560px;border-radius:14px}
  table{width:100%;border-collapse:collapse}
  th{position:sticky;top:0;z-index:1;background:var(--card);color:var(--muted);font-size:.8rem;text-transform:uppercase;letter-spacing:.6px}
  th,td{padding:14px 12px;border-bottom:1px solid var(--line);text-align:left;font-size:.95rem}
  tr:nth-child(even) td{background:var(--zebra)}
  tr:last-child td{border-bottom:0}
  .empty{text-align:center;color:var(--muted);padding:28px}
  footer{text-align:center;color:var(--muted);font-size:.85rem;margin-top:28px}
  .live{display:inline-block;width:9px;height:9px;border-radius:50%;background:#22c55e;margin-right:6px;animation:p 1.6s infinite}
  @keyframes p{50%{opacity:.3}}

  /* ---------- animations ---------- */
  .stat,.slot{transition:transform .22s ease,box-shadow .22s ease}
  .stat:hover,.slot:hover{transform:translateY(-4px);box-shadow:0 14px 30px rgba(11,79,120,.18)}
  .chip:active,.btn:active{transform:scale(.96)}
  .badge.DISPENSED{animation:glow 2s ease-in-out infinite}
  .bar .col{transition:filter .2s}.bar:hover .col{filter:brightness(1.08)}
  body.first .alert .i{animation:pop .6s ease .3s backwards}
  /* paglitaw nang isa-isa sa unang bukas lang (hindi inuulit ng 5-sec refresh) */
  body.first #app > .alert,body.first #app > h2,body.first #app > .two,body.first #app > .card,body.first #app > footer,
  body.first .grid4 > *,body.first .slots > *{animation:rise .65s cubic-bezier(.2,.7,.2,1) backwards}
  body.first .grid4 > :nth-child(1){animation-delay:.05s} body.first .grid4 > :nth-child(2){animation-delay:.12s}
  body.first .grid4 > :nth-child(3){animation-delay:.19s} body.first .grid4 > :nth-child(4){animation-delay:.26s}
  body.first #app > h2:nth-of-type(1){animation-delay:.3s}
  body.first .slots > :nth-child(1){animation-delay:.35s} body.first .slots > :nth-child(2){animation-delay:.43s}
  body.first .slots > :nth-child(3){animation-delay:.51s}
  body.first #app > h2:nth-of-type(2){animation-delay:.55s} body.first #app > .two{animation-delay:.6s}
  body.first #app > h2:nth-of-type(3){animation-delay:.7s} body.first #app > .card{animation-delay:.75s}
  body.first #app > footer{animation-delay:.9s}
  @media(max-width:1100px){ .two{grid-template-columns:1fr} }
  @media(max-width:860px){
    .right{text-align:left}.tools{justify-content:flex-start}
    header{border-radius:0 0 28px 28px}
  }
  @media(max-width:480px){
    .grid4{grid-template-columns:repeat(2,1fr)}
    .stat{flex-direction:column;align-items:flex-start;gap:8px}
    .stat .n{font-size:2rem}
  }
  @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}
</style>
</head>
<body class="first has-side">
<?= intro_html() ?>
<?php include __DIR__ . '/menu.php'; ?>
<div class="app-main">
<header>
  <?= ecg_svg() ?>
  <div class="wrap">
    <div class="logo">
      <div class="ic"><?= logo_svg(32) ?></div>
      <div>
        <h1>Smart Pill Dispenser</h1>
        <small>IoT-Based Secure &amp; Traceable Medicine Dispensing</small>
      </div>
    </div>
    <div class="right">
      <div id="clock">--:--:--</div>
      <div id="date"></div>
      <div class="tools">
        <?php theme_switch_html(); ?>
        <a class="btn" href="?export=1"><?= icon('download', 18) ?> Export CSV</a>
      </div>
    </div>
  </div>
</header>

<div class="wrap">
<main>
<div id="app">

  <?php if ($missed > 0): ?>
    <div class="alert bad" role="alert"><?= icon('x', 24) ?><span><?= $missed ?> dose(s) were not taken today.</span></div>
  <?php elseif ($waiting > 0): ?>
    <div class="alert warn" role="status"><?= icon('alert', 24) ?><span>Medicine is waiting in the tray — not yet taken.</span></div>
  <?php elseif ($cnt['TAKEN'] > 0): ?>
    <div class="alert ok" role="status"><?= icon('check', 24) ?><span>All dispensed doses today have been taken.</span></div>
  <?php endif; ?>

  <div class="grid4">
    <div class="card stat warn"><div class="si"><?= icon('pill', 24) ?></div><div><div class="n"><?= $cnt['DISPENSED'] ?></div><div class="l">Dispensed today</div></div></div>
    <div class="card stat ok"><div class="si"><?= icon('check', 24) ?></div><div><div class="n"><?= $cnt['TAKEN'] ?></div><div class="l">Taken today</div></div></div>
    <div class="card stat bad"><div class="si"><?= icon('alert', 24) ?></div><div><div class="n"><?= $cnt['NOT_TAKEN'] ?></div><div class="l">Missed today</div></div></div>
    <div class="card stat"><div class="si"><?= icon('percent', 24) ?></div><div><div class="n"><?= $todayRate === null ? '—' : $todayRate . '%' ?></div><div class="l">Adherence today</div></div></div>
  </div>

  <h2>Today's Schedule</h2>
  <div class="slots">
    <?php foreach ($slots as $name => $s): ?>
      <div class="card slot s-<?= h($s['status']) ?>">
        <div class="top"><span class="nm"><span class="sico"><?= icon(['Morning' => 'sunrise', 'Afternoon' => 'sun', 'Evening' => 'moon'][$name] ?? 'clock', 22) ?></span><?= h($name) ?></span>
          <span class="badge <?= h($s['status']) ?>"><?= status_icon($s['status']) ?><?= h(label($s['status'])) ?></span></div>
        <div class="tm"><?= h($s['time']) ?></div>
        <div class="med"><?= icon('pill', 18) ?><?= h(get_setting("med_$name") ?: 'No medicine set') ?> · <?= (int)get_setting("qty_$name") ?> pc(s)</div>
        <div class="at"><?= $s['at'] ? 'Last update: ' . h(date('h:i A', strtotime($s['at']))) : 'No activity yet' ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <h2>Last 7 Days</h2>
  <div class="two">
    <div class="card">
      <div class="bars">
        <?php
          $max = 1;
          foreach ($days as $v) $max = max($max, $v['t'] + $v['n']);
          foreach ($days as $d => $v):
            $tot = $v['t'] + $v['n'];
            $th = $tot ? $v['t'] / $max * 100 : 0;
            $mh = $tot ? $v['n'] / $max * 100 : 0;
        ?>
          <div class="bar" title="<?= h($d) ?>: <?= $v['t'] ?> taken, <?= $v['n'] ?> missed">
            <div class="v"><?= $tot ?: '' ?></div>
            <div class="col"><div class="m" style="height:<?= $mh ?>%"></div><div class="t" style="height:<?= $th ?>%"></div></div>
            <div class="v"><?= h(date('D', strtotime($d))) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="legend"><span><i style="background:var(--brand2)"></i>Taken</span><span><i style="background:var(--bad)"></i>Missed</span></div>
    </div>
    <div class="card">
      <div class="ring" style="--p:<?= (int)($weekRate ?? 0) ?>"><div><?= $weekRate === null ? '—' : $weekRate . '%' ?></div></div>
      <div class="center">7-day adherence<br><?= $wTaken ?> taken · <?= $wMissed ?> missed</div>
    </div>
  </div>

  <h2>Medicine Intake Log</h2>
  <div class="card">
    <div class="filters">
      <?php foreach (['ALL' => 'All', 'DISPENSED' => 'Dispensed', 'TAKEN' => 'Taken', 'NOT_TAKEN' => 'Missed'] as $k => $v): ?>
        <a class="chip <?= $fStatus === $k ? 'on' : '' ?>" href="<?= h(qs(['status' => $k])) ?>"><?= $v ?></a>
      <?php endforeach; ?>
      <span style="flex:1"></span>
      <?php foreach (['ALL' => 'Any dose', 'Morning' => 'Morning', 'Afternoon' => 'Afternoon', 'Evening' => 'Evening'] as $k => $v): ?>
        <a class="chip <?= $fDose === $k ? 'on' : '' ?>" href="<?= h(qs(['dose' => $k])) ?>"><?= $v ?></a>
      <?php endforeach; ?>
    </div>
    <div class="tbl">
      <table>
        <tr><th>Date / Time</th><th>Dose</th><th>Status</th></tr>
        <?php $any = false; while ($r = $rows->fetch_assoc()): $any = true; ?>
          <tr>
            <td><?= h(date('M d, Y · h:i:s A', strtotime($r['created_at']))) ?>
                <div style="color:var(--muted);font-size:.8rem"><?= h(ago($r['created_at'])) ?></div></td>
            <td><?= h($r['dose_name']) ?></td>
            <td><span class="badge <?= h($r['status']) ?>"><?= status_icon($r['status']) ?><?= h(label($r['status'])) ?></span></td>
          </tr>
        <?php endwhile; ?>
        <?php if (!$any): ?><tr><td colspan="3" class="empty">No records found.</td></tr><?php endif; ?>
      </table>
    </div>
  </div>

  <footer>
    <span class="live"></span>Live — auto-updates every 5 seconds
    <?php if ($last): ?> · Last device activity: <?= h(ago($last['created_at'])) ?> (<?= h($last['dose_name']) ?> – <?= h(label($last['status'])) ?>)<?php endif; ?>
    <br>Capstone Project · PLM CITCS · BSIT
  </footer>
</div>
</main>
</div>
</div><!-- /.app-main -->

<?php theme_switch_js(); ?>
<script>
  // Live clock
  function tick() {
    var n = new Date();
    document.getElementById('clock').textContent = n.toLocaleTimeString('en-US');
    document.getElementById('date').textContent = n.toLocaleDateString('en-US', {weekday:'long', month:'long', day:'numeric', year:'numeric'});
  }
  tick(); setInterval(tick, 1000);

  // Bilang na umaakyat (count-up) sa stat cards, sa unang load lang
  (function () {
    if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('.stat .n').forEach(function (el) {
      var end = parseInt(el.textContent, 10);
      if (isNaN(end) || end <= 0 || /%/.test(el.textContent)) return;
      var t0 = null;
      var wait = document.documentElement.classList.contains('introing') ? 2800 : 0;   // hintayin matapos ang intro
      el.textContent = '0';
      function step(t) {
        if (t0 === null) t0 = t;
        var p = Math.min((t - t0) / 800, 1);
        el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
      }
      setTimeout(function () { requestAnimationFrame(step); }, wait);
    });
  })();

  // Animation ng chart/ring sa unang load lang
  setTimeout(function () { document.body.classList.remove('first'); }, document.documentElement.classList.contains('introing') ? 4800 : 1800);

  // Auto-update nang hindi nire-reload ang buong page
  setInterval(function () {
    fetch(location.href, {cache: 'no-store'})
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.getElementById('app');
        if (fresh) document.getElementById('app').innerHTML = fresh.innerHTML;
      })
      .catch(function () {});
  }, 5000);
</script>
</body>
</html>