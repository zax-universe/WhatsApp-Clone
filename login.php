<?php
require_once __DIR__ . '/config/config.php';
if (sid()) { header('Location: app.php'); exit; }
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>WhatsApp webs — Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=SF+Pro+Display:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --g:#25D366;--gd:#128C7E;--gdd:#075E54;
  --bg:#0a1628;--card:rgba(255,255,255,.07);
  --bd:rgba(255,255,255,.12);--txt:#e9edf0;--muted:#8696a0;
}
body{
  min-height:100vh;
  background:radial-gradient(ellipse at 20% 20%,rgba(37,211,102,.12) 0%,transparent 60%),
             radial-gradient(ellipse at 80% 80%,rgba(18,140,126,.1) 0%,transparent 60%),
             var(--bg);
  font-family:'SF Pro Display',-apple-system,sans-serif;
  display:flex;align-items:center;justify-content:center;
  padding:20px;
}
.wrap{width:100%;max-width:440px}
.card{
  background:var(--card);
  backdrop-filter:blur(40px);-webkit-backdrop-filter:blur(40px);
  border:1px solid var(--bd);
  border-radius:32px;
  padding:48px 40px;
  box-shadow:0 40px 100px rgba(0,0,0,.5),inset 0 1px 0 rgba(255,255,255,.1);
  animation:up .6s cubic-bezier(.34,1.56,.64,1);
}
@keyframes up{from{opacity:0;transform:translateY(40px) scale(.95)}to{opacity:1;transform:none}}

/* Logo */
.logo{text-align:center;margin-bottom:40px}
.logo-ring{
  width:80px;height:80px;border-radius:24px;
  background:linear-gradient(135deg,var(--g),var(--gd));
  display:inline-flex;align-items:center;justify-content:center;
  font-size:40px;margin-bottom:14px;
  box-shadow:0 16px 40px rgba(37,211,102,.3);
}
.logo h1{color:var(--txt);font-size:22px;font-weight:600;letter-spacing:-.3px}
.logo p{color:var(--muted);font-size:14px;margin-top:4px}

/* Steps */
.step{display:none}.step.active{display:block;animation:up .4s ease}
label{display:block;color:var(--muted);font-size:13px;font-weight:500;margin-bottom:8px}
input{
  width:100%;background:rgba(255,255,255,.06);border:1px solid var(--bd);
  border-radius:14px;padding:14px 18px;color:var(--txt);font-size:16px;outline:none;
  transition:.2s;margin-bottom:16px;
}
input:focus{border-color:var(--g);box-shadow:0 0 0 3px rgba(37,211,102,.15);background:rgba(255,255,255,.09)}
input::placeholder{color:rgba(255,255,255,.25)}
.btn{
  width:100%;padding:16px;
  background:linear-gradient(135deg,var(--g),var(--gd));
  border:none;border-radius:14px;color:#fff;font-size:16px;font-weight:600;
  cursor:pointer;transition:.2s;
  box-shadow:0 8px 24px rgba(37,211,102,.3);
}
.btn:hover{transform:translateY(-1px);box-shadow:0 12px 32px rgba(37,211,102,.4)}
.btn:active{transform:none}.btn:disabled{opacity:.5;cursor:default;transform:none}

/* Pairing code display */
.code-wrap{margin:20px 0;text-align:center}
.code-grid{
  display:flex;gap:6px;justify-content:center;margin:14px 0;
}
.code-seg{
  background:rgba(37,211,102,.1);border:2px solid rgba(37,211,102,.3);
  border-radius:12px;padding:14px 10px;
  color:var(--g);font-size:28px;font-weight:700;letter-spacing:2px;
  min-width:72px;text-align:center;font-family:monospace;
}
.code-hint{color:var(--muted);font-size:13px;line-height:1.7;padding:0 10px}
.code-steps{background:rgba(255,255,255,.04);border-radius:14px;padding:16px;margin:16px 0;text-align:left}
.code-steps p{color:var(--muted);font-size:13px;margin-bottom:8px;display:flex;align-items:baseline;gap:8px}
.code-steps p span{color:var(--g);font-weight:600;flex-shrink:0}

/* Status */
.status-dot{width:10px;height:10px;border-radius:50%;display:inline-block;margin-right:6px;animation:pulse 1.5s infinite}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.4}}
.status-dot.green{background:var(--g)}
.status-dot.orange{background:#f59e0b}
.status-msg{color:var(--muted);font-size:14px;text-align:center;margin-top:14px;display:flex;align-items:center;justify-content:center}
.err{background:rgba(255,82,82,.1);border:1px solid rgba(255,82,82,.2);border-radius:12px;padding:12px 16px;color:#f87171;font-size:14px;margin-bottom:16px}
.timer{color:var(--muted);font-size:12px;text-align:center;margin-top:8px}
</style>
</head>
<body>
<div class="wrap">
<div class="card">
  <div class="logo">
    <div class="logo-ring">💬</div>
    <h1>WA Skin 2026</h1>
    <p>Tampilan iPhone glassmorphism untuk WhatsApp</p>
  </div>

  <!-- Step 1: Input phone -->
  <div class="step active" id="step1">
    <div id="errBox" class="err" style="display:none"></div>
    <label>Nomor WhatsApp (dengan kode negara)</label>
    <input type="tel" id="phone" placeholder="Contoh: 6281234567890" autocomplete="tel">
    <button class="btn" id="connectBtn" onclick="connect()">Hubungkan WhatsApp →</button>
  </div>

  <!-- Step 2: Pairing code -->
  <div class="step" id="step2">
    <div class="code-wrap">
      <p style="color:var(--txt);font-size:15px;font-weight:600;margin-bottom:4px">Kode Pairing Anda</p>
      <p style="color:var(--muted);font-size:13px">Masukkan kode ini di WhatsApp</p>
      <div class="code-grid" id="codeGrid">
        <div class="code-seg" id="seg1">----</div>
        <div class="code-seg" id="seg2">----</div>
      </div>
      <div class="timer" id="timer">Berlaku selama 60 detik</div>
    </div>
    <div class="code-steps">
      <p><span>1.</span> Buka WhatsApp di ponsel Anda</p>
      <p><span>2.</span> Ketuk ⋮ → Perangkat Tertaut → Tautkan Perangkat</p>
      <p><span>3.</span> Ketuk "Tautkan dengan nomor telepon"</p>
      <p><span>4.</span> Masukkan kode 8 digit di atas</p>
    </div>
    <div class="status-msg" id="statusMsg">
      <span class="status-dot orange"></span> Menunggu konfirmasi...
    </div>
  </div>

</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/socket.io/4.7.2/socket.io.min.js"></script>
<script>
const NODE = '<?= NODE_URL ?>';
let socket, sessionId, pollInterval;

async function connect() {
  const phone = document.getElementById('phone').value.replace(/\D/g,'');
  const errBox = document.getElementById('errBox');
  errBox.style.display = 'none';

  if (phone.length < 10) {
    errBox.textContent = 'Nomor tidak valid. Contoh: 6281234567890';
    errBox.style.display = 'block'; return;
  }

  const btn = document.getElementById('connectBtn');
  btn.disabled = true; btn.textContent = 'Menghubungkan...';

  sessionId = 'sess_' + phone + '_' + Date.now();

  // Connect socket first
  socket = io(NODE, { transports: ['websocket','polling'] });
  socket.on('connect', () => socket.emit('subscribe', sessionId));

  socket.on('session:pairing_code', ({ code }) => {
    showPairingCode(code);
  });

  socket.on('session:connected', ({ user }) => {
    clearInterval(pollInterval);
    document.getElementById('statusMsg').innerHTML = '<span class="status-dot green"></span> WhatsApp terhubung! Masuk...';
    // Save session to PHP
    fetch('api/session.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'save', sessionId, user }),
    }).then(() => window.location.href = 'app.php');
  });

  socket.on('session:disconnected', () => {
    document.getElementById('statusMsg').innerHTML = '<span class="status-dot" style="background:#ef4444"></span> Terputus';
  });

  // Start session on node
  try {
    const r = await fetch(`${NODE}/session/start`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Api-Key': '<?= API_KEY ?>' },
      body: JSON.stringify({ sessionId, phone }),
    });
    const d = await r.json();
    if (d.pairingCode) showPairingCode(d.pairingCode);
    else if (!d.success) throw new Error(d.error);
  } catch (e) {
    errBox.textContent = 'Gagal terhubung ke Node.js service: ' + e.message;
    errBox.style.display = 'block';
    btn.disabled = false; btn.textContent = 'Hubungkan WhatsApp →';
  }
}

function showPairingCode(code) {
  document.getElementById('step1').classList.remove('active');
  document.getElementById('step2').classList.add('active');
  const parts = String(code).replace(/\s/g,'').match(/.{1,4}/g) || [code];
  document.getElementById('seg1').textContent = parts[0] || '----';
  document.getElementById('seg2').textContent = parts[1] || '----';
  startTimer(60);
}

function startTimer(sec) {
  const el = document.getElementById('timer');
  const interval = setInterval(() => {
    el.textContent = `Berlaku selama ${sec} detik`;
    if (--sec < 0) { clearInterval(interval); el.textContent = 'Kode kedaluwarsa — muat ulang'; }
  }, 1000);
}
</script>
</body>
</html>
