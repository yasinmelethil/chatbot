<?php
// admin_chat.php - staff panel (simple auth)
session_start();
$ADMIN_USER = "admin";
$ADMIN_PASS = "1234";

if (isset($_GET['logout'])) { session_destroy(); header("Location: admin_chat.php"); exit; }
if (isset($_POST['user'], $_POST['pass'])) {
    if ($_POST['user'] === $ADMIN_USER && $_POST['pass'] === $ADMIN_PASS) { $_SESSION['admin'] = true; }
    else $error = "Invalid credentials";
}
if (!($_SESSION['admin'] ?? false)) {
    ?>
    <!doctype html><html><head><meta charset="utf-8"><title>Login</title></head><body>
    <h3>Staff Login</h3>
    <?php if (!empty($error)) echo "<div style='color:red'>$error</div>"; ?>
    <form method="post"><input name="user" placeholder="user"><br><input name="pass" placeholder="pass" type="password"><br><button>Login</button></form>
    </body></html>
    <?php exit;
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8"><title>Staff Chat Panel</title>
<style>
body{font-family:Arial;padding:12px}
.container{display:flex;gap:12px}
.left{width:320px;border-right:1px solid #ddd;padding-right:12px}
.right{flex:1;padding-left:12px}
.session{padding:8px;border:1px solid #eee;margin-bottom:8px;cursor:pointer}
.msg{padding:6px;border-radius:6px;margin-bottom:6px}
.msg.user{background:#e6f7ff}
.msg.staff{background:#fff6e6;border:1px solid #ffe4b5}
</style>
</head>
<body>
  <div style="display:flex;justify-content:space-between;align-items:center">
    <h2>Staff Chat</h2>
    <div><a href="?logout=1">Logout</a></div>
  </div>

  <div class="container">
    <div class="left">
      <h3>Active Sessions</h3>
      <div id="sessions">Loading...</div>
    </div>
    <div class="right">
      <h3 id="sessionTitle">Select a session</h3>
      <div id="chatBox" style="height:400px;overflow:auto;border:1px solid #eee;padding:8px"></div>
      <div style="margin-top:8px">
        <input id="replyText" style="width:70%" placeholder="Type reply...">
        <button id="sendReply">Send</button>
      </div>
    </div>
  </div>

<script>
const API = "api/chat.php";
let currentSession = null;
let poller = null;

async function listSessions(){
  const r = await fetch(API + "?list=1&t=" + Date.now());
  const j = await r.json();
  const el = document.getElementById('sessions');
  el.innerHTML = '';
  (j.sessions || []).forEach(s=>{
    const d = document.createElement('div');
    d.className = 'session';
    d.innerHTML = `<strong>${s.session}</strong><div style="font-size:12px;color:#666">${s.last_sender}: ${s.last_message}</div>`;
    d.onclick = ()=> openSession(s.session);
    el.appendChild(d);
  });
}

async function openSession(sid){
  currentSession = sid;
  document.getElementById('sessionTitle').textContent = 'Session: ' + sid;
  await loadMessages();
  if (poller) clearInterval(poller);
  poller = setInterval(loadMessages, 2000);
}

async function loadMessages(){
  if (!currentSession) return;
  const r = await fetch(API + "?session=" + encodeURIComponent(currentSession) + "&t=" + Date.now());
  const j = await r.json();
  const box = document.getElementById('chatBox');
  box.innerHTML = '';
  (j.messages || []).forEach(m=>{
    const p = document.createElement('div');
    p.className = 'msg ' + (m.sender === 'user' ? 'user' : 'staff');
    p.textContent = (m.sender === 'user' ? 'Customer: ' : 'You: ') + m.message;
    box.appendChild(p);
  });
  box.scrollTop = box.scrollHeight;
}

document.getElementById('sendReply').addEventListener('click', async ()=>{
  if (!currentSession) return alert('Select session');
  const text = document.getElementById('replyText').value.trim();
  if (!text) return;
  await fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'post', session:currentSession, sender:'staff', message:text }) });
  document.getElementById('replyText').value = '';
  loadMessages();
});

listSessions();
setInterval(listSessions, 5000);
</script>
</body>
</html>
