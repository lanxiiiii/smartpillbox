<?php
// Disk monitor: makikita kung aling slot ang wala nang laman
require __DIR__ . '/auth.php';
require_owner();

if (isset($_GET['status'])) {
  header('Content-Type: application/json');
  header('Cache-Control: no-store');
  $seen = (int)get_setting('device_seen');
  echo json_encode([
    'seen_ago' => $seen ? time() - $seen : null,
    'pos'      => (int)get_setting('disk_pos'),
    'abs'      => (int)get_setting('disk_abs'),
    'homed'    => get_setting('disk_homed') === '1',
  ]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $type = $_POST['type'] ?? '';
  if (!in_array($type, ['move', 'home', 'next', 'prev'], true)) { http_response_code(400); exit; }
  $val = $type === 'move' ? max(-40, min(40, (int)($_POST['value'] ?? 0))) : 0;
  $p = pid();
  $db->query("DELETE FROM device_cmd WHERE created_at < (NOW() - INTERVAL 1 DAY)");
  $s = $db->prepare("INSERT INTO device_cmd (patient_id, type, value) VALUES (?,?,?)");
  $s->bind_param("isi", $p, $type, $val);
  $s->execute();
  exit('OK');
}

page_start('Disk monitor', true);
?>
<style>
  #diskSvg{width:100%;max-width:330px;display:block;margin:10px auto}
  #disk{transform-origin:160px 160px;transition:transform 1s}
  .jog{display:flex;gap:8px;flex-wrap:wrap}
  .jog button{flex:1 1 130px}
  summary{cursor:pointer;font-weight:700;margin-top:14px}
</style>

<div class="card">
  <h2>Disk monitor</h2>
  <div id="st" class="err">Connecting to device...</div>
  <div id="info" class="center"></div>
  <svg id="diskSvg" viewBox="0 0 320 326" aria-label="Medicine disk">
    <g id="disk"><circle cx="160" cy="160" r="128" style="fill:var(--card);stroke:var(--brand2);stroke-width:3"/></g>
    <circle cx="160" cy="260" r="19" style="fill:none;stroke:var(--brand);stroke-width:3;stroke-dasharray:5 4"/>
    <text x="160" y="310" text-anchor="middle" style="fill:var(--brand);font:700 12px Arial">HOLE</text>
  </svg>
  <div class="muted" style="text-align:center">Green = has medicine · Gray = empty · Red = space</div>

  <details id="setup" hidden>
    <summary>Setup (set the start position)</summary>
    <p class="muted">Use Fine until slot 22 (SPACE) is exactly at the hole of the real disk, then press Set as START. All slots will show as full.</p>
    <div class="jog">
      <button type="button" class="ghost" data-t="move" data-v="-10">&lsaquo; Fine</button>
      <button type="button" class="ghost" data-t="move" data-v="10">Fine &rsaquo;</button>
    </div>
    <button type="button" class="full" data-t="home">Set as START</button>
  </details>
</div>

<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>;
  var NS = 'http://www.w3.org/2000/svg', disk = document.getElementById('disk');
  var st = document.getElementById('st'), info = document.getElementById('info');
  var dots = [];
  for (var j = 1; j <= 22; j++) {
    var th = (180 - j * 360 / 22) * Math.PI / 180;
    var x = 160 + 100 * Math.sin(th), y = 160 - 100 * Math.cos(th);
    var c = document.createElementNS(NS, 'circle'), t = document.createElementNS(NS, 'text');
    c.setAttribute('cx', x); c.setAttribute('cy', y); c.setAttribute('r', 12);
    t.setAttribute('x', x); t.setAttribute('y', y + 4); t.setAttribute('text-anchor', 'middle');
    t.setAttribute('style', 'font:700 10px Arial;fill:var(--text)');
    t.textContent = j;
    disk.appendChild(c); disk.appendChild(t); dots.push(c);
  }

  function paint(s) {
    dots.forEach(function (c, i) {
      var n = i + 1;
      var fill = n === 22 ? 'var(--badbg)' : !s.homed ? 'var(--bg)' : n <= s.pos ? 'var(--pendbg)' : 'var(--okbg)';
      c.style.fill = fill;
      c.style.stroke = n === 22 ? 'var(--bad)' : (s.homed && n > s.pos) ? 'var(--ok)' : 'var(--line)';
    });
    document.getElementById('setup').hidden = s.homed && location.search !== '?setup=1';
    disk.style.transform = 'rotate(' + (s.abs * 360 / 4096) + 'deg)';
    info.textContent = s.homed ? 'Empty: ' + s.pos + ' · With medicine: ' + (21 - s.pos)
                               : 'START not set yet. Open Setup below.';
  }

  document.querySelectorAll('button[data-t]').forEach(function (b) {
    b.onclick = function () {
      if (b.dataset.t !== 'move' && !confirm(b.textContent.trim() + '?')) return;
      var body = new URLSearchParams({ csrf: CSRF, type: b.dataset.t, value: b.dataset.v || 0 });
      fetch('calibrate.php', { method: 'POST', body: body });
    };
  });

  function refresh() {
    fetch('calibrate.php?status=1', { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (s) {
        var on = s.seen_ago !== null && s.seen_ago <= 8;
        st.className = on ? 'msg' : 'err';
        st.textContent = on ? 'Device online.' : 'Device offline.';
        paint(s);
      })
      .catch(function () {});
  }
  setInterval(refresh, 1500); refresh();
})();
</script>
<?php page_end();