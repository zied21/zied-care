<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

// ─── SECURITY ─────────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'dentist') {
    die("Access denied ❌");
}

// ─── AJAX HANDLER ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $body = json_decode(file_get_contents('php://input'), true);
    $action = $body['action'] ?? '';

    try {
        $pdo = $db;

        if ($action === 'get_teeth') {
            $stmt = $pdo->prepare("SELECT * FROM teeth WHERE dentist_username = ? ORDER BY id");
            $stmt->execute([$_SESSION['username']]);
            echo json_encode(['success' => true, 'teeth' => $stmt->fetchAll()]);

        } elseif ($action === 'update_status') {
            $id = (int)($body['id'] ?? 0);
            $new_status = $body['status'] ?? '';
            $allowed = ['to_do', 'in_progress', 'done'];
            if (!$id || !in_array($new_status, $allowed)) {
                echo json_encode(['success' => false, 'error' => 'Invalid params']);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE teeth SET status_work = ? WHERE id = ?");
            $stmt->execute([$new_status, $id]);
            echo json_encode(['success' => true]);

        } else {
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sbitar — Gestion des Dents</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg: #f4f5f7;
    --surface: #ffffff;
    --border: #e0e4eb;
    --text: #1a1d23;
    --text-muted: #6b7280;
    --text-light: #9ca3af;
    --blue-bg: #e6f1fb; --blue-text: #185fa5; --blue-border: #85b7eb;
    --amber-bg: #faeeda; --amber-text: #854f0b; --amber-border: #efb745;
    --green-bg: #eaf3de; --green-text: #3b6d11; --green-border: #97c459;
    --red-bg: #fcebeb; --red-text: #a32d2d;
    --radius: 10px;
    --radius-sm: 6px;
  }

  body {
    font-family: 'Segoe UI', system-ui, sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
  }

  /* ── HEADER ── */
  header {
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    padding: 16px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  header h1 {
    font-size: 18px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  header h1 span.logo {
    background: #1a1d23;
    color: #fff;
    padding: 4px 10px;
    border-radius: var(--radius-sm);
    font-size: 14px;
    letter-spacing: 0.04em;
  }
  header p { font-size: 13px; color: var(--text-muted); }
  #last-update { font-size: 12px; color: var(--text-light); }

  /* ── SUMMARY STATS ── */
  .stats {
    display: flex;
    gap: 12px;
    padding: 20px 28px 0;
  }
  .stat {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 12px 20px;
    min-width: 120px;
  }
  .stat-label { font-size: 12px; color: var(--text-muted); margin-bottom: 4px; }
  .stat-num { font-size: 26px; font-weight: 600; }
  .stat-todo .stat-num { color: var(--blue-text); }
  .stat-prog .stat-num { color: var(--amber-text); }
  .stat-done .stat-num { color: var(--green-text); }

  /* ── KANBAN BOARD ── */
  .board {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    padding: 20px 28px 40px;
  }

  .column {
    background: var(--bg);
    border-radius: var(--radius);
    border: 1px solid var(--border);
    min-height: 300px;
    display: flex;
    flex-direction: column;
  }

  .col-header {
    padding: 12px 14px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
    border-radius: var(--radius) var(--radius) 0 0;
  }
  .col-todo   .col-header { background: var(--blue-bg);  color: var(--blue-text);  }
  .col-prog   .col-header { background: var(--amber-bg); color: var(--amber-text); }
  .col-done   .col-header { background: var(--green-bg); color: var(--green-text); }

  .col-count {
    margin-left: auto;
    background: rgba(0,0,0,0.08);
    border-radius: 20px;
    padding: 1px 9px;
    font-size: 12px;
  }

  .col-body { padding: 12px; display: flex; flex-direction: column; gap: 10px; flex: 1; }

  /* ── TOOTH CARD ── */
  .tooth-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 14px;
    transition: border-color 0.15s, transform 0.1s;
  }
  .tooth-card:hover { border-color: #b0b8c8; }

  .card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 6px;
  }
  .tooth-code { font-size: 14px; font-weight: 600; }
  .badge {
    font-size: 11px;
    font-weight: 500;
    padding: 2px 9px;
    border-radius: 20px;
  }
  .badge-caries    { background: var(--red-bg);   color: var(--red-text); }
  .badge-fracture  { background: var(--amber-bg); color: var(--amber-text); }
  .badge-implant   { background: var(--blue-bg);  color: var(--blue-text); }
  .badge-healthy   { background: var(--green-bg); color: var(--green-text); }

  .card-meta {
    font-size: 12px;
    color: var(--text-muted);
    line-height: 1.6;
    margin-bottom: 10px;
  }
  .card-meta strong { color: var(--text); }

  .op-pill {
    display: inline-block;
    font-size: 11px;
    font-weight: 500;
    padding: 2px 8px;
    border-radius: 20px;
    margin-bottom: 10px;
    border: 1px solid;
  }
  .op-extraction { background: #fff3e0; color: #e65100; border-color: #ffcc80; }
  .op-clean      { background: var(--green-bg); color: var(--green-text); border-color: var(--green-border); }
  .op-implant    { background: var(--blue-bg);  color: var(--blue-text);  border-color: var(--blue-border); }

  .card-btn {
    width: 100%;
    padding: 8px;
    border-radius: var(--radius-sm);
    border: 1px solid;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: opacity 0.15s, transform 0.1s;
  }
  .card-btn:active { transform: scale(0.97); }
  .card-btn:disabled { opacity: 0.5; cursor: not-allowed; }

  .btn-start  { background: var(--blue-bg);  color: var(--blue-text);  border-color: var(--blue-border); }
  .btn-start:hover  { background: #b5d4f4; }
  .btn-finish { background: var(--green-bg); color: var(--green-text); border-color: var(--green-border); }
  .btn-finish:hover { background: #c0dd97; }

  .done-label {
    font-size: 12px;
    color: var(--green-text);
    display: flex;
    align-items: center;
    gap: 5px;
    justify-content: center;
  }

  /* ── EMPTY STATE ── */
  .empty-state {
    font-size: 13px;
    color: var(--text-light);
    text-align: center;
    padding: 32px 16px;
    border: 1px dashed var(--border);
    border-radius: var(--radius);
  }

  /* ── TOAST ── */
  #toast {
    position: fixed;
    bottom: 24px;
    right: 24px;
    background: #1a1d23;
    color: #fff;
    font-size: 13px;
    padding: 10px 18px;
    border-radius: var(--radius-sm);
    opacity: 0;
    transform: translateY(8px);
    transition: opacity 0.2s, transform 0.2s;
    pointer-events: none;
    z-index: 100;
  }
  #toast.show { opacity: 1; transform: translateY(0); }

  /* ── LOADER ── */
  .spinner {
    width: 36px; height: 36px;
    border: 3px solid var(--border);
    border-top-color: var(--blue-text);
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
    margin: 40px auto;
  }
  @keyframes spin { to { transform: rotate(360deg); } }

  /* ── RESPONSIVE ── */
  @media (max-width: 700px) {
    .board { grid-template-columns: 1fr; }
    .stats { flex-wrap: wrap; }
  }
</style>
</head>
<body>

<header>
  <h1>
    <span class="logo">🦷 Sbitar</span>
    Gestion des Soins Dentaires
  </h1>
  <div style="text-align:right;">
    <p><?php echo htmlspecialchars($_SESSION['username']); ?></p>
    <span id="last-update">Chargement...</span>
  </div>
</header>

<div class="stats">
  <div class="stat stat-todo">
    <div class="stat-label">À faire</div>
    <div class="stat-num" id="count-todo">–</div>
  </div>
  <div class="stat stat-prog">
    <div class="stat-label">En cours</div>
    <div class="stat-num" id="count-prog">–</div>
  </div>
  <div class="stat stat-done">
    <div class="stat-label">Terminé</div>
    <div class="stat-num" id="count-done">–</div>
  </div>
</div>

<div class="board">
  <div class="column col-todo">
    <div class="col-header">
      ⏳ À faire
      <span class="col-count" id="hdr-todo">0</span>
    </div>
    <div class="col-body" id="col-todo"><div class="spinner"></div></div>
  </div>
  <div class="column col-prog">
    <div class="col-header">
      🔄 En cours
      <span class="col-count" id="hdr-prog">0</span>
    </div>
    <div class="col-body" id="col-prog"><div class="spinner"></div></div>
  </div>
  <div class="column col-done">
    <div class="col-header">
      ✅ Terminé
      <span class="col-count" id="hdr-done">0</span>
    </div>
    <div class="col-body" id="col-done"><div class="spinner"></div></div>
  </div>
</div>

<div id="toast"></div>

<script>
const SELF = window.location.href.split('?')[0];

// ── Labels helpers ────────────────────────────────────────────────────────────
const posLabel = p => ({
  upper_left:'Sup. gauche', upper_right:'Sup. droit',
  lower_left:'Inf. gauche', lower_right:'Inf. droit'
}[p] || p);

const opLabel = o => ({extraction:'Extraction', clean:'Nettoyage', implant:'Implant'}[o] || o);
const opClass = o => ({'extraction':'op-extraction','clean':'op-clean','implant':'op-implant'}[o] || '');
const statusBadgeClass = s => ({caries:'badge-caries',fracture:'badge-fracture',implant:'badge-implant',healthy:'badge-healthy'}[s] || 'badge-caries');

// ── Fetch all teeth ───────────────────────────────────────────────────────────
async function loadTeeth() {
  try {
    const res = await fetch(SELF, {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({action:'get_teeth'})
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.error);
    renderBoard(data.teeth);
  } catch(e) {
    showToast('Erreur DB: ' + e.message);
    ['todo','prog','done'].forEach(c => {
      document.getElementById('col-' + c).innerHTML =
        `<div class="empty-state">❌ Connexion DB échouée</div>`;
    });
  }
}

// ── Render board ──────────────────────────────────────────────────────────────
function renderBoard(teeth) {
  const todo = teeth.filter(t => t.status_work === 'to_do');
  const prog = teeth.filter(t => t.status_work === 'in_progress');
  const done = teeth.filter(t => t.status_work === 'done');

  // Stats
  document.getElementById('count-todo').textContent = todo.length;
  document.getElementById('count-prog').textContent = prog.length;
  document.getElementById('count-done').textContent = done.length;
  document.getElementById('hdr-todo').textContent = todo.length;
  document.getElementById('hdr-prog').textContent = prog.length;
  document.getElementById('hdr-done').textContent = done.length;

  document.getElementById('col-todo').innerHTML = todo.length ? todo.map(cardHTML).join('') : emptyHTML();
  document.getElementById('col-prog').innerHTML = prog.length ? prog.map(cardHTML).join('') : emptyHTML();
  document.getElementById('col-done').innerHTML = done.length ? done.map(cardHTML).join('') : emptyHTML();

  document.getElementById('last-update').textContent =
    'Mis à jour : ' + new Date().toLocaleTimeString('fr-FR');
}

// ── Card HTML ─────────────────────────────────────────────────────────────────
function cardHTML(t) {
  const action = t.status_work === 'to_do'
    ? `<button class="card-btn btn-start" onclick="updateStatus(${t.id},'in_progress',this)">
         ▶ Démarrer
       </button>`
    : t.status_work === 'in_progress'
    ? `<button class="card-btn btn-finish" onclick="updateStatus(${t.id},'done',this)">
         ✓ Fin d'opération
       </button>`
    : `<div class="done-label">✔ Opération terminée</div>`;

  return `
  <div class="tooth-card" id="card-${t.id}">
    <div class="card-top">
      <span class="tooth-code">🦷 ${t.tooth_code}</span>
      <span class="badge ${statusBadgeClass(t.status_teeth)}">${t.status_teeth}</span>
    </div>
    <div class="card-meta">
      <strong>${t.type}</strong> · ${posLabel(t.position)}<br>
      Patient : <strong>${t.patient_username}</strong>
    </div>
    <div><span class="op-pill ${opClass(t.operation_name || '')}">${opLabel(t.operation_name || '')}</span></div>
    ${action}
  </div>`;
}

function emptyHTML() {
  return `<div class="empty-state">Aucune dent dans cette colonne</div>`;
}

// ── Update status via AJAX ────────────────────────────────────────────────────
async function updateStatus(id, newStatus, btn) {
  btn.disabled = true;
  btn.textContent = '...';
  try {
    const res = await fetch(SELF, {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({action:'update_status', id, status: newStatus})
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.error);

    const label = newStatus === 'in_progress' ? 'En cours' : 'Terminé';
    showToast(`✓ Dent #${id} → ${label}`);
    await loadTeeth();
  } catch(e) {
    showToast('Erreur: ' + e.message);
    btn.disabled = false;
    btn.textContent = newStatus === 'in_progress' ? '▶ Démarrer' : '✓ Fin d\'opération';
  }
}

// ── Toast ─────────────────────────────────────────────────────────────────────
function showToast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2800);
}

// ── Init ──────────────────────────────────────────────────────────────────────
loadTeeth();
</script>
</body>
</html>