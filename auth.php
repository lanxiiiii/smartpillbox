<?php
// Login/session helpers para sa mga page ng tao (index, settings, login, register)
require_once __DIR__ . '/db.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');   // ngrok
session_set_cookie_params([
  'lifetime' => 0, 'path' => '/', 'secure' => $https,
  'httponly' => true, 'samesite' => 'Lax',
]);
session_start();

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function current_user() {
  global $db;
  static $u = false;
  if ($u !== false) return $u;
  $u = null;
  if (!empty($_SESSION['uid'])) {
    $s = $db->prepare("SELECT id, name, email, role, patient_id FROM users WHERE id=?");
    $s->bind_param("i", $_SESSION['uid']);
    $s->execute();
    $u = $s->get_result()->fetch_assoc() ?: null;
    if (!$u) unset($_SESSION['uid']);
  }
  return $u;
}

// ID ng pasyente na tinitingnan ng naka-login
function pid() { return (int)(current_user()['patient_id'] ?? 0); }

function require_login() {
  $u = current_user();
  if (!$u) { header('Location: login.php'); exit; }
  return $u;
}

function require_owner() {
  $u = require_login();
  if ($u['role'] !== 'owner') { http_response_code(403); exit('Only the patient account can open this page.'); }
  return $u;
}

function login_user($id) {
  session_regenerate_id(true);
  $_SESSION['uid'] = (int)$id;
}

// ---- CSRF ----
function csrf_token() {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
  return $_SESSION['csrf'];
}
function csrf_field() { echo '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(400);
    exit('Invalid request. Go back, refresh the page and try again.');
  }
}

// ---- settings (invite code) ----
function get_setting($k) {
  global $db;
  $p = pid();
  $s = $db->prepare("SELECT v FROM settings WHERE patient_id=? AND k=?");
  $s->bind_param("is", $p, $k);
  $s->execute();
  $r = $s->get_result()->fetch_assoc();
  return $r ? $r['v'] : null;
}
function set_setting($k, $v) {
  global $db;
  $p = pid();
  $s = $db->prepare("INSERT INTO settings (patient_id, k, v) VALUES (?,?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)");
  $s->bind_param("iss", $p, $k, $v);
  $s->execute();
}
function new_invite_code() { return strtoupper(bin2hex(random_bytes(4))); }
function invite_code() {
  $c = get_setting('invite_code');
  if (!$c) { $c = new_invite_code(); set_setting('invite_code', $c); }
  return $c;
}

// =====================================================================
//  ICONS (inline SVG, walang external na library)
// =====================================================================
function icon($name, $size = 20) {
  $p = [
    'check'   => '<path d="M20 6 9 17l-5-5"/>',
    'x'       => '<path d="M18 6 6 18M6 6l12 12"/>',
    'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'pill'    => '<path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/>',
    'alert'   => '<path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17.5v.01"/>',
    'percent' => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
    'sunrise' => '<path d="M12 3v4M5.6 8.6l1.8 1.8M2 17h2M20 17h2M16.6 10.4l1.8-1.8M7 17a5 5 0 0 1 10 0M3 21h18"/>',
    'sun'     => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'moon'    => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    'download'=> '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
    'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>',
    'disk'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><path d="M12 3v3"/>',
    'back'    => '<path d="M15 18l-6-6 6-6"/>',
    'home'    => '<path d="M3 11 12 3l9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
    'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'sliders' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'logout'  => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
  ];
  $s = (int)$size;
  return '<svg class="i" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
       . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

// icon para sa status badge (hindi lang kulay ang nagsasabi ng status)
function status_icon($status, $size = 14) {
  $m = ['TAKEN' => 'check', 'NOT_TAKEN' => 'x', 'DISPENSED' => 'pill', 'PENDING' => 'clock'];
  return icon($m[$status] ?? 'clock', $size);
}

// logo (medical cross + capsule)
function logo_svg($size = 30) {
  $s = (int)$size;
  return '<svg class="logomark" width="' . $s . '" height="' . $s . '" viewBox="0 0 32 32" aria-hidden="true">'
       . '<rect x="12" y="3" width="8" height="26" rx="2.5" fill="#fff"/>'
       . '<rect x="3" y="12" width="26" height="8" rx="2.5" fill="#fff"/>'
       . '<g transform="rotate(-45 22 22)"><rect x="14.5" y="18.5" width="15" height="7" rx="3.5" fill="#0a8383" stroke="#fff" stroke-width="1.6"/></g>'
       . '</svg>';
}

// heartbeat / ECG line (dekorasyon sa header)
function ecg_svg() {
  return '<svg class="ecg" viewBox="0 0 600 60" preserveAspectRatio="none" aria-hidden="true">'
       . '<path vector-effect="non-scaling-stroke" d="M0 34 H170 l10 -5 l10 5 H232 l8 -24 l11 46 l10 -38 l6 16 H330 l10 -7 l12 7 H600"/></svg>';
}

// =====================================================================
//  THEME (iisa ang kulay at switch ng dashboard, login, register, settings)
// =====================================================================
function theme_css() {
  return <<<'CSS'
:root{
  --bg:#f3f9fc; --card:#ffffff; --text:#12304a; --muted:#546e86; --line:#d9e7f0; --input:#ffffff;
  --brand:#0b7fa6; --brand2:#12a4a0; --onbrand:#ffffff; --hdr1:#0a5b86; --hdr2:#0a8383;
  --mint:#d9f5ee; --sky:#e3f2fb; --zebra:#f5fafd;
  --ok:#0e7a44; --okbg:#d6f4e3; --warn:#8a5300; --warnbg:#fff0c4;
  --bad:#b3202b; --badbg:#fde2e2; --pend:#3d5a73; --pendbg:#e1edf5;
  --bar:#0a4d70; --barfg:#eaf8fb; --barlink:#8be9e0;
  --shadow:0 6px 24px rgba(11,79,120,.10);
  --radius:20px;
  --font:"Inter","Segoe UI",system-ui,-apple-system,Arial,sans-serif;
  --pattern:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56'%3E%3Cpath d='M28 21v14M21 28h14' stroke='white' stroke-opacity='.12' stroke-width='3' stroke-linecap='round'/%3E%3Ccircle cx='6' cy='6' r='2' fill='white' fill-opacity='.08'/%3E%3C/svg%3E");
}
:root[data-theme="dark"]{
  color-scheme:dark;
  --bg:#0b1c2b; --card:#12293b; --text:#e6f1f7; --muted:#9db6c7; --line:#25435a; --input:#0e2132;
  --brand:#4fd1c5; --brand2:#2bb5ad; --onbrand:#04201e; --hdr1:#0b4468; --hdr2:#0b7a78;
  --mint:#153b3f; --sky:#12354a; --zebra:#0f2536;
  --ok:#6ee7a8; --okbg:#14402e; --warn:#fbd065; --warnbg:#4a3d14;
  --bad:#ff9b9b; --badbg:#55252b; --pend:#c5d6e2; --pendbg:#234259;
  --bar:#08151f; --barfg:#e6f1f7; --barlink:#4fd1c5;
  --shadow:0 6px 24px rgba(0,0,0,.35);
}
:focus-visible{outline:3px solid var(--brand2);outline-offset:2px}
.i{flex:none;vertical-align:-.2em}
.ecg{position:absolute;left:0;right:0;bottom:0;width:100%;height:56px;opacity:.35;pointer-events:none}
.ecg path{fill:none;stroke:#fff;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
@media (prefers-reduced-motion:no-preference){
  .ecg path{stroke-dasharray:700;stroke-dashoffset:700;animation:ecgdraw 5s linear infinite}
}
@keyframes ecgdraw{to{stroke-dashoffset:-700}}
.switch{display:inline-block;position:relative;width:60px;height:32px;flex:none}
.switch input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer;z-index:2}
.switch .track{position:absolute;inset:0;border-radius:999px;background:rgba(255,255,255,.28);display:flex;align-items:center;justify-content:space-between;padding:0 8px;transition:background .2s}
.switch .track svg{width:15px;height:15px;stroke:#fff;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.switch .knob{position:absolute;top:4px;left:4px;width:24px;height:24px;border-radius:50%;background:#fff;box-shadow:0 2px 6px rgba(0,0,0,.25);transition:transform .22s}
.switch input:checked + .track .knob{transform:translateX(28px)}
.switch input:focus-visible + .track{outline:3px solid #fff;outline-offset:2px}

/* ---------- ANIMATIONS (shared) ---------- */
html{background:var(--bg)}
@keyframes rise{from{opacity:0;transform:translateY(18px)}}
@keyframes pagein{from{opacity:0;transform:translateY(10px)}}
@keyframes pop{from{opacity:0;transform:scale(.6)}60%{transform:scale(1.12)}}
@keyframes glow{0%,100%{box-shadow:0 0 0 0 rgba(224,161,0,.55)}50%{box-shadow:0 0 0 7px rgba(224,161,0,0)}}
html.theming *,html.theming *::before,html.theming *::after{transition:background-color .35s,color .35s,border-color .35s,fill .35s!important}
@media (prefers-reduced-motion:reduce){
  *,*::before,*::after{animation:none!important;transition:none!important}
}
CSS;
}

function theme_head_script() {
  echo "<script>try{var t=localStorage.getItem('theme');"
     . "if(!t)t=(window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches)?'dark':'light';"
     . "document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>"
     . "<script>try{var d=document.documentElement;"
     . "if(!(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)"
     . "&&(!sessionStorage.getItem('introSeen')||/[?&]intro=1/.test(location.search))){"
     . "d.classList.add('introing');setTimeout(function(){d.classList.remove('introing')},4500);}}catch(e){}</script>";
}

// =====================================================================
//  INTRO: bumabagsak na capsule, nahahati, tapos lilitaw ang website
//  Lalabas isang beses kada tab/session. Dagdagan ng ?intro=1 sa URL para ulitin.
// =====================================================================
function intro_html() {
  return <<<'HTML'
<div id="intro" aria-hidden="true">
<style>
html:not(.introing) #intro{display:none}
html.introing body > :not(#intro),html.introing body > :not(#intro) *{animation-play-state:paused!important}
#intro{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;align-content:center;gap:22px;cursor:pointer;
  background:radial-gradient(circle at 50% 42%,#ffffff 0%,#d3e8fb 45%,#8dbdf0 100%)}
:root[data-theme="dark"] #intro{background:radial-gradient(circle at 50% 42%,#17496a 0%,#0b1c2b 72%)}
#intro.out{opacity:0;transform:scale(1.08);pointer-events:none;transition:opacity .7s ease,transform .7s ease}
#intro .cap{width:min(78vw,360px);height:auto;overflow:visible;filter:drop-shadow(0 22px 26px rgba(10,60,120,.35));
  animation:capDrop 1s cubic-bezier(.2,.85,.25,1) both,capFloat 1.2s ease-in-out 1s 1}
#intro .L,#intro .R{transform-box:fill-box;transform-origin:center}
#intro .L{animation:splitL .85s cubic-bezier(.65,0,.2,1) 1.45s forwards}
#intro .R{animation:splitR .85s cubic-bezier(.65,0,.2,1) 1.45s forwards}
#intro .core{transform-box:fill-box;transform-origin:center;opacity:0;animation:coreIn .7s cubic-bezier(.2,.9,.3,1.3) 1.75s forwards}
#intro .glow{transform-box:fill-box;transform-origin:center;opacity:0;animation:glowIn 1s ease 1.7s forwards}
#intro .name{margin:0;text-align:center;font:800 1.15rem/1.3 "Inter","Segoe UI",system-ui,sans-serif;letter-spacing:.3px;color:#0a4f8f;
  animation:nameIn .7s ease .9s backwards}
:root[data-theme="dark"] #intro .name{color:#d7f3ff}
#intro .name small{display:block;font-weight:600;font-size:.82rem;opacity:.75;letter-spacing:.4px}
@keyframes capDrop{0%{transform:translate(-28vw,-62vh) rotate(-130deg) scale(.15);opacity:0}45%{opacity:1}100%{transform:none}}
@keyframes capFloat{50%{transform:translateY(-10px) rotate(-2deg)}}
@keyframes splitL{to{transform:translateX(-78px) rotate(-5deg)}}
@keyframes splitR{to{transform:translateX(78px) rotate(5deg)}}
@keyframes coreIn{from{opacity:0;transform:scale(.2)}to{opacity:1;transform:scale(1)}}
@keyframes glowIn{from{opacity:0;transform:scale(.3)}to{opacity:.9;transform:scale(1)}}
@keyframes nameIn{from{opacity:0;transform:translateY(12px)}}
</style>
<svg class="cap" viewBox="0 0 300 120">
  <defs>
    <linearGradient id="igL" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7cc6ff"/><stop offset=".5" stop-color="#1b7fe0"/><stop offset="1" stop-color="#0b4fa6"/></linearGradient>
    <linearGradient id="igR" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".55" stop-color="#e4edf6"/><stop offset="1" stop-color="#aebfd2"/></linearGradient>
    <radialGradient id="igG"><stop offset="0" stop-color="#ffffff"/><stop offset=".45" stop-color="#9fe3ff" stop-opacity=".8"/><stop offset="1" stop-color="#4fb3ff" stop-opacity="0"/></radialGradient>
  </defs>
  <circle class="glow" cx="150" cy="60" r="70" fill="url(#igG)"/>
  <g class="core">
    <rect x="140" y="38" width="20" height="44" rx="5" fill="#fff" stroke="#1b7fe0" stroke-width="2"/>
    <rect x="128" y="50" width="44" height="20" rx="5" fill="#fff" stroke="#1b7fe0" stroke-width="2"/>
    <rect x="142" y="40" width="16" height="40" rx="3" fill="#1b7fe0"/>
    <rect x="130" y="52" width="40" height="16" rx="3" fill="#1b7fe0"/>
  </g>
  <g class="L">
    <path fill="url(#igL)" d="M60 0H150L138 20L158 40L138 60L158 80L138 100L150 120H60A60 60 0 0 1 60 0Z"/>
    <path d="M62 15H128" stroke="#fff" stroke-opacity=".6" stroke-width="8" stroke-linecap="round" fill="none"/>
  </g>
  <g class="R">
    <path fill="url(#igR)" d="M150 0H240A60 60 0 0 1 240 120H150L138 100L158 80L138 60L158 40L138 20Z"/>
    <path d="M168 15H236" stroke="#fff" stroke-opacity=".9" stroke-width="8" stroke-linecap="round" fill="none"/>
  </g>
</svg>
<p class="name">Smart Pill Dispenser<small>Secure &amp; Traceable Medicine Dispensing</small></p>
<script>
(function () {
  var r = document.documentElement, o = document.getElementById('intro');
  if (!o) { r.classList.remove('introing'); return; }
  if (!r.classList.contains('introing')) { o.remove(); return; }
  try { sessionStorage.setItem('introSeen', '1'); } catch (e) {}
  var done = false, t;
  function end() {
    if (done) return; done = true; clearTimeout(t);
    r.classList.remove('introing');          // saka pa lang gagalaw ang mga animation ng page
    o.classList.add('out');
    setTimeout(function () { o.remove(); }, 800);
  }
  t = setTimeout(end, 2700);
  o.addEventListener('click', end);
})();
</script>
</div>
HTML;
}

function theme_switch_html() {
  echo '<label class="switch" title="Light / Dark mode"><input type="checkbox" id="themeSwitch" aria-label="Dark mode">'
     . '<span class="track">'
     . '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>'
     . '<svg viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>'
     . '<span class="knob"></span></span></label>';
}

function theme_switch_js() {
  echo "<script>(function(){var r=document.documentElement,s=document.getElementById('themeSwitch');if(!s)return;"
     . "s.checked=r.getAttribute('data-theme')==='dark';"
     . "s.addEventListener('change',function(){var t=s.checked?'dark':'light';"
     . "r.classList.add('theming');r.setAttribute('data-theme',t);setTimeout(function(){r.classList.remove('theming')},500);"
     . "try{localStorage.setItem('theme',t)}catch(e){}});})();</script>";
}

// ---- layout para sa login/register/settings/patient/calibrate ----
// Kapag naka-login: may sidebar (menu.php) at nasa loob ng .app-main ang laman.
function page_start($title, $wide = false) {
  $hasVideo = file_exists(__DIR__ . '/logo.mp4');   // kung may logo.mp4 sa folder, iyon ang gagamitin
  $user = current_user();
  echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
     . '<meta name="viewport" content="width=device-width, initial-scale=1">'
     . '<title>' . e($title) . ' · Smart Pill Dispenser</title>';
  theme_head_script();
  echo '<style>' . theme_css();
  echo <<<'CSS'
*{box-sizing:border-box}
html{font-size:16px}
body{margin:0;min-height:100vh;background:var(--bg);color:var(--text);font-family:var(--font);font-size:1rem;line-height:1.55}
.hero{position:relative;overflow:hidden;background:var(--pattern),linear-gradient(120deg,var(--hdr1),var(--hdr2));color:#fff;text-align:center;padding:24px 16px 104px;border-radius:0 0 36px 36px}
.hero::before,.hero::after{content:"";position:absolute;z-index:0;border-radius:50%;background:rgba(255,255,255,.08)}
.hero::before{width:300px;height:300px;top:-150px;left:-90px}
.hero::after{width:380px;height:380px;bottom:-250px;right:-120px}
.hero > *{position:relative;z-index:1}
.hero .ecg{position:absolute;left:0;right:0;bottom:0;z-index:0}
.hero .sw{position:absolute;top:14px;right:14px;z-index:2}
.hero h1{margin:6px 0 4px;font-size:clamp(1.6rem,6.5vw,2.2rem);font-weight:800;letter-spacing:-.4px}
.hero small{opacity:.95;font-size:.98rem}
.pillsvg{display:block;margin:0 auto;animation:bob 3.2s ease-in-out infinite;filter:drop-shadow(0 8px 12px rgba(0,0,0,.22))}
.pillsvg .cap{transform-origin:60px 50px;transform:rotate(-45deg);animation:tilt 3.2s ease-in-out infinite}
.pillsvg .badge{transform-box:fill-box;transform-origin:center;animation:pulse 1.8s ease-in-out infinite}
@keyframes bob{50%{transform:translateY(-7px)}}
@keyframes tilt{0%,100%{transform:rotate(-49deg)}50%{transform:rotate(-40deg)}}
@keyframes pulse{50%{transform:scale(1.15)}}
.logovid{display:block;margin:0 auto;height:130px;max-width:100%;border-radius:18px}
.box{position:relative;max-width:460px;margin:-70px auto 0;padding:0 14px 40px}
.box.wide{max-width:720px}
.card{background:var(--card);border-radius:var(--radius);padding:24px;margin-bottom:18px;border:1px solid var(--line);box-shadow:var(--shadow)}
h2{display:flex;align-items:center;gap:12px;font-size:1.3rem;font-weight:800;color:var(--text);margin:0 0 12px}
label{display:block;font-size:.95rem;font-weight:600;color:var(--text);margin:16px 0 6px}
input{width:100%;min-height:48px;padding:12px 14px;border-radius:14px;border:1.5px solid var(--line);background:var(--input);color:var(--text);font-family:inherit;font-size:1rem;transition:border-color .15s,box-shadow .15s}
input:focus{outline:none;border-color:var(--brand2);box-shadow:0 0 0 4px rgba(18,164,160,.22)}
input::placeholder{color:var(--muted);opacity:.8}
input::-ms-reveal,input::-ms-clear{display:none}
.pw{position:relative}.pw input{padding-right:52px}
button.eye{position:absolute;right:4px;top:50%;transform:translateY(-50%);margin:0;padding:10px;min-height:0;background:none;border:0;border-radius:999px;box-shadow:none;color:var(--muted);display:grid;place-items:center;cursor:pointer}
button.eye:hover{color:var(--text);background:none;filter:none}
button,a.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:46px;border:0;background:linear-gradient(120deg,var(--brand),var(--brand2));color:var(--onbrand);padding:12px 24px;border-radius:999px;font-family:inherit;font-size:1rem;font-weight:700;cursor:pointer;text-decoration:none;margin-top:18px;transition:filter .15s,transform .1s,box-shadow .15s;box-shadow:0 4px 12px rgba(11,127,166,.25)}
button:hover,a.btn:hover{filter:brightness(1.07)}
button:active,a.btn:active{transform:scale(.98)}
button.full{width:100%}
button.danger{background:#d92d3a;color:#fff;margin:0;padding:8px 18px;min-height:44px;font-size:.9rem;box-shadow:none}
button.ghost{background:transparent;color:var(--brand);border:2px solid var(--brand);box-shadow:none}
.err,.msg{padding:12px 14px;border-radius:14px;margin-bottom:14px;font-size:.95rem;font-weight:600;border-left:5px solid currentColor}
.err{background:var(--badbg);color:var(--bad)}
.msg{background:var(--okbg);color:var(--ok)}
.muted{color:var(--muted);font-size:.92rem}
.center{text-align:center;margin:18px 0 0;color:var(--muted)}
.code{font:700 1.7rem/1 Consolas,monospace;letter-spacing:4px;padding:16px;background:var(--mint);color:var(--brand);border:2px dashed var(--brand2);border-radius:16px;text-align:center;margin-top:6px;word-break:break-all}
table{width:100%;border-collapse:collapse}td{padding:10px 6px;border-bottom:1px solid var(--line);font-size:.95rem}
a{color:var(--brand);font-weight:600}
a.back{display:inline-flex;align-items:center;gap:4px;min-height:44px;text-decoration:none}
a.back:hover{text-decoration:underline}
.row{display:flex;gap:12px;align-items:center;justify-content:space-between}
.types{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:6px 0 4px}
.type{position:relative;display:block;margin:0;padding:14px;border:1.5px solid var(--line);border-radius:16px;font-weight:400;cursor:pointer;background:var(--card)}
.type input{position:absolute;opacity:0;pointer-events:none}
.type b{display:block;font-size:1rem}
.type span{display:block;font-size:.85rem;color:var(--muted);margin-top:2px}
.type em{display:block;font-size:.8rem;color:var(--warn);font-style:normal;margin-top:6px}
.type.on{border-color:var(--brand2);background:var(--mint);box-shadow:0 0 0 3px rgba(18,164,160,.2)}
.type.off{opacity:.55;cursor:not-allowed}
@media(max-width:420px){.types{grid-template-columns:1fr}}
/* animations ng page: lumilitaw nang isa-isa */
.hero h1{animation:rise .6s cubic-bezier(.2,.7,.2,1) .05s backwards}
.hero small{animation:rise .6s cubic-bezier(.2,.7,.2,1) .15s backwards}
.box .card,.box .msg,.box .err{animation:rise .6s cubic-bezier(.2,.7,.2,1) .2s backwards}
.box .card:nth-of-type(2){animation-delay:.3s}
.box .card:nth-of-type(3){animation-delay:.4s}
.box .card:nth-of-type(4){animation-delay:.5s}
.type{transition:border-color .2s,background-color .2s,box-shadow .2s,transform .15s}
.type:hover{transform:translateY(-2px)}
button.danger:hover{filter:brightness(1.1)}
tr:hover td{background:var(--sky)}
CSS;
  echo '</style></head><body' . ($user ? ' class="has-side"' : '') . '>';
  echo intro_html();
  if ($user) {
    include __DIR__ . '/menu.php';      // sidebar
    echo '<div class="app-main">';
  }
  echo '<div class="hero"><div class="sw">';
  theme_switch_html();
  echo '</div>';
  echo ecg_svg();
  if ($hasVideo) {
    echo '<video class="logovid" src="logo.mp4" autoplay muted loop playsinline></video>';
  } else {
    echo <<<'SVG'
<svg class="pillsvg" width="140" height="108" viewBox="0 0 130 100" aria-hidden="true">
  <g class="cap">
    <rect x="20" y="35" width="80" height="30" rx="15" fill="#fff"/>
    <path d="M60 35H85A15 15 0 0 1 85 65H60Z" fill="#0a7a8f"/>
    <path d="M68 43H85" stroke="#fff" stroke-opacity=".45" stroke-width="4" stroke-linecap="round"/>
    <rect x="20" y="35" width="80" height="30" rx="15" fill="none" stroke="#073f5e" stroke-width="5"/>
  </g>
  <g class="badge" fill="#d9f5ee">
    <rect x="108" y="12" width="9" height="26" rx="2.5"/>
    <rect x="99.5" y="20.5" width="26" height="9" rx="2.5"/>
  </g>
</svg>
SVG;
  }
  echo '<h1>Smart Pill Dispenser</h1><small>IoT-Based Secure &amp; Traceable Medicine Dispensing</small></div>'
     . '<div class="box' . ($wide ? ' wide' : '') . '">';
  if (!$user && basename($_SERVER['SCRIPT_NAME']) === 'register.php') {
    echo '<p><a class="back" href="login.php">' . icon('back', 18) . ' Back to login</a></p>';
  }
}

function page_end() {
  echo '</div>';                                   // .box
  if (current_user()) echo '</div>';               // .app-main
  theme_switch_js();
  echo <<<'JS'
<script>
(function () {
  var EYE = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var EYE_OFF = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 5c6 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12A3 3 0 1 1 9.88 9.88"/><path d="M1 1l22 22"/></svg>';
  document.querySelectorAll('input[type=password]').forEach(function (i) {
    var w = document.createElement('div'); w.className = 'pw';
    i.parentNode.insertBefore(w, i); w.appendChild(i);
    var b = document.createElement('button'); b.type = 'button'; b.className = 'eye';
    b.setAttribute('aria-label', 'Show password'); b.innerHTML = EYE;
    b.onclick = function () {
      var show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.innerHTML = show ? EYE_OFF : EYE;
      b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    };
    w.appendChild(b);
  });
})();
</script>
JS;
  echo '</body></html>';
}