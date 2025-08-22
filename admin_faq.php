<?php
// admin_faq.php - simple admin with minimal auth
session_start();
// Change these credentials before using publicly
define('ADMIN_USER','admin');
define('ADMIN_PASS','changeme'); // <-- change this!

$API_ENDPOINT = 'api/faqs_json.php';
$ESCALATION_FILE = 'data/escalations.json';

// simple login handling
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_faq.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_user'])) {
    $u = $_POST['login_user'];
    $p = $_POST['login_pass'];
    if ($u === ADMIN_USER && $p === ADMIN_PASS) {
        $_SESSION['admin_logged'] = true;
        header('Location: admin_faq.php');
        exit;
    } else {
        $login_error = "Invalid credentials";
    }
}

$logged = !empty($_SESSION['admin_logged']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <title>FAQ Admin</title>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <style>
    body{font-family:Arial,Helvetica,sans-serif;background:#f6f8fb;padding:18px}
    .wrap{max-width:980px;margin:auto;background:#fff;padding:16px;border-radius:8px;box-shadow:0 8px 28px rgba(0,0,0,.06)}
    h1{margin-top:0}
    .btn{padding:8px 12px;border-radius:6px;border:0;cursor:pointer}
    .btn-primary{background:#0fa5d7;color:#fff}
    .btn-danger{background:#e74c3c;color:#fff}
    .faq{background:#fafafa;padding:10px;border-radius:6px;border:1px solid #eee;margin-bottom:8px;display:flex;justify-content:space-between;gap:10px}
    .meta{flex:1}
    input,textarea{width:100%;padding:8px;border-radius:6px;border:1px solid #ddd;margin-top:6px}
    .flex{display:flex;gap:8px}
  </style>
</head>
<body>
  <div class="wrap">
    <h1>FAQ Manager</h1>

<?php if (!$logged): ?>
  <p>Login to manage FAQs (change credentials in the file before deploying).</p>
  <?php if (!empty($login_error)) echo "<div style='color:#c33;padding:8px;background:#fee;border-radius:6px'>$login_error</div>"; ?>
  <form method="post">
    <div style="max-width:360px">
      <label>User</label>
      <input name="login_user" />
      <label>Password</label>
      <input name="login_pass" type="password" />
      <div style="margin-top:10px"><button class="btn btn-primary">Login</button></div>
    </div>
  </form>
<?php else: ?>
  <div style="display:flex;justify-content:space-between;align-items:center">
    <div>Logged in as <strong><?=htmlspecialchars(ADMIN_USER)?></strong></div>
    <div><a href="?logout=1"><button class="btn">Logout</button></a></div>
  </div>

  <hr/>

  <h3>Add new FAQ</h3>
  <div style="max-width:900px">
    <label>Question (keyword)</label>
    <input id="newQ" placeholder="e.g. shipping" />
    <label>Answer</label>
    <textarea id="newA" rows="3" placeholder="Answer text"></textarea>
    <div style="margin-top:8px">
      <button id="addBtn" class="btn btn-primary">Add</button>
    </div>
  </div>

  <hr/>
  <h3>Existing FAQs</h3>
  <div id="faqList">Loading...</div>

  <hr/>
  <h3>Escalations</h3>
  <div id="escList">Loading escalations...</div>

  <script>
    const API = "<?= $API_ENDPOINT ?>";
    const ESC_FILE = "<?= $ESCALATION_FILE ?>";

    async function fetchJSON(url, opts) {
      const r = await fetch(url, opts);
      return await r.json();
    }

    async function render() {
      const list = document.getElementById('faqList');
      list.textContent = 'Loading...';
      try {
        const data = await fetchJSON(API);
        if (!data.ok) { list.textContent = 'Failed to load'; return; }
        const faqs = data.faqs || [];
        if (!faqs.length) { list.textContent = 'No FAQs yet.'; return; }
        list.innerHTML = '';
        faqs.forEach(f => {
          const wrap = document.createElement('div'); wrap.className='faq';
          const meta = document.createElement('div'); meta.className='meta';
          meta.innerHTML = `<div style="font-weight:600">${escapeHtml(f.q)}</div><div style="color:#333;margin-top:6px">${escapeHtml(f.a)}</div>`;
          const actions = document.createElement('div');
          const editBtn = document.createElement('button'); editBtn.className='btn'; editBtn.textContent='Edit';
          editBtn.onclick = ()=> editFAQ(f);
          const delBtn = document.createElement('button'); delBtn.className='btn btn-danger'; delBtn.textContent='Delete';
          delBtn.onclick = ()=> deleteFAQ(f.id);
          actions.appendChild(editBtn); actions.appendChild(delBtn);
          wrap.appendChild(meta); wrap.appendChild(actions);
          list.appendChild(wrap);
        });
      } catch (e) { list.textContent = 'Error loading FAQs'; console.error(e); }
    }

    document.getElementById('addBtn').addEventListener('click', async () => {
      const q = document.getElementById('newQ').value.trim();
      const a = document.getElementById('newA').value.trim();
      if (!q || !a) return alert('Enter both fields');
      try {
        const res = await fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'add', q, a })});
        const j = await res.json();
        if (j.ok) { document.getElementById('newQ').value=''; document.getElementById('newA').value=''; render(); }
        else alert(j.msg || 'Add failed');
      } catch (e) { alert('Network error'); }
    });

    function editFAQ(f) {
      const nq = prompt('Question (keyword):', f.q);
      if (nq === null) return;
      const na = prompt('Answer:', f.a);
      if (na === null) return;
      fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'update', id: f.id, q: nq, a: na })})
        .then(r=>r.json()).then(j => { if (j.ok) render(); else alert(j.msg||'Update failed'); });
    }

    function deleteFAQ(id) {
      if (!confirm('Delete?')) return;
      fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'delete', id })})
        .then(r=>r.json()).then(j => { if (j.ok) render(); else alert(j.msg||'Delete failed'); });
    }

    function escapeHtml(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

    async function loadEscalations() {
      const el = document.getElementById('escList');
      el.textContent = 'Loading...';
      try {
        const res = await fetch('data/faqs.json?t=' + Date.now());
        const txt = await res.text();
        if (!txt) { el.textContent = 'No escalations.'; return; }
        const j = JSON.parse(txt);
        if (!Array.isArray(j) || !j.length) { el.textContent = 'No escalations.'; return; }
        el.innerHTML = '';
        j.reverse().forEach(x => {
          const d = document.createElement('div'); d.style.padding='8px'; d.style.border='1px solid #eee'; d.style.marginBottom='8px'; d.style.borderRadius='6px';
          d.innerHTML = `<div style="font-weight:600">${escapeHtml(x.name||'Anonymous')} — ${escapeHtml(x.email||'')}</div>
                         <div style="font-size:12px;color:#666;margin-top:6px">${escapeHtml(x.details||'')}</div>
                         <div style="margin-top:8px"><strong>Transcript:</strong></div>`;
          (x.transcript||[]).forEach(m => {
            const p = document.createElement('div'); p.style.padding='6px 8px'; p.style.borderRadius='6px'; p.style.marginTop='6px';
            p.style.background = m.from === 'user' ? '#e6f7ff' : '#f6f6f6';
            p.textContent = (m.from||'') + ': ' + (m.text||'');
            d.appendChild(p);
          });
          el.appendChild(d);
        });
      } catch (e) { el.textContent = 'Failed to load escalations'; console.error(e); }
    }

    // initial
    render();
    loadEscalations();
  </script>

<?php endif; ?>
  </div>
</body>
</html>
