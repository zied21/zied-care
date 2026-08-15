<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    die("Access denied ❌");
}

/* ================= FILTER ENGINE ================= */
$where = [];
$params = [];

if (!empty($_GET['search'])) {
    $where[] = "name LIKE ?";
    $params[] = "%".$_GET['search']."%";
}

if (!empty($_GET['category'])) {
    $where[] = "category = ?";
    $params[] = $_GET['category'];
}

if (!empty($_GET['status'])) {
    $where[] = "status = ?";
    $params[] = $_GET['status'];
}

$sql = "SELECT * FROM medicines";
if ($where) $sql .= " WHERE " . implode(" AND ", $where);
$sql .= " ORDER BY id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$meds = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ================= CART ================= */
$cart = $_SESSION['cart'] ?? [];
$cartCount = array_sum($cart);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicines Store</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #F7F5F0;
            --surface: #FFFFFF;
            --border: #E8E4DC;
            --border-strong: #D0CAC0;
            --text-primary: #1A1815;
            --text-secondary: #6B6560;
            --text-muted: #A09890;
            --accent: #2B6CB0;
            --accent-light: #EBF4FF;
            --accent-hover: #1E508A;
            --success: #1B6F4B;
            --success-bg: #EDFAF3;
            --warning: #92580A;
            --warning-bg: #FFF8ED;
            --danger: #9B1C1C;
            --danger-bg: #FEF2F2;
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 16px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.08), 0 2px 4px rgba(0,0,0,0.04);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text-primary);
            min-height: 100vh;
            font-size: 15px;
        }

        /* ---- HEADER ---- */
        .header {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 0 40px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand-icon {
            width: 36px;
            height: 36px;
            background: var(--accent);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .brand-name {
            font-family: 'DM Serif Display', serif;
            font-size: 20px;
            color: var(--text-primary);
            letter-spacing: -0.3px;
        }

        .cart-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s;
        }

        .cart-btn:hover { background: var(--accent-hover); }

        .cart-badge {
            background: white;
            color: var(--accent);
            border-radius: 20px;
            padding: 2px 8px;
            font-size: 12px;
            font-weight: 600;
        }

        /* ---- MAIN LAYOUT ---- */
        .main {
            max-width: 1100px;
            margin: 0 auto;
            padding: 32px 20px;
        }

        .page-title {
            font-family: 'DM Serif Display', serif;
            font-size: 30px;
            color: var(--text-primary);
            letter-spacing: -0.5px;
            margin-bottom: 6px;
        }

        .page-sub {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 28px;
        }

        /* ---- FILTER BAR ---- */
        .filter-bar {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 16px 20px;
            display: flex;
            gap: 12px;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .filter-bar input,
        .filter-bar select {
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            color: var(--text-primary);
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 8px 12px;
            outline: none;
            transition: border-color 0.15s;
        }

        .filter-bar input { flex: 1; min-width: 180px; }

        .filter-bar input:focus,
        .filter-bar select:focus {
            border-color: var(--accent);
        }

        .filter-bar input::placeholder { color: var(--text-muted); }

        .btn-filter {
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            padding: 8px 18px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-filter:hover { background: var(--accent-hover); }

        /* ---- TOOLBAR ---- */
        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .results-count {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .view-toggle {
            display: flex;
            gap: 4px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 3px;
        }

        .view-btn {
            background: none;
            border: none;
            border-radius: 4px;
            padding: 6px 12px;
            font-size: 13px;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            color: var(--text-secondary);
            transition: all 0.15s;
        }

        .view-btn.active {
            background: var(--accent);
            color: white;
        }

        /* ---- STATUS BADGE ---- */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }

        .badge.en_stock {
            background: var(--success-bg);
            color: var(--success);
        }

        .badge.en_stock::before { background: var(--success); }

        .badge.en_arrivage {
            background: var(--warning-bg);
            color: var(--warning);
        }

        .badge.en_arrivage::before { background: var(--warning); }

        .badge.out_of_stock {
            background: var(--danger-bg);
            color: var(--danger);
        }

        .badge.out_of_stock::before { background: var(--danger); }

        /* ---- TABLE VIEW ---- */
        #listView table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
        }

        #listView th {
            background: var(--bg);
            color: var(--text-secondary);
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }

        #listView td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
            font-size: 14px;
        }

        #listView tr:last-child td { border-bottom: none; }

        #listView tr:hover td { background: #FAFAF8; }

        .med-img {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
        }

        .img-placeholder {
            width: 48px;
            height: 48px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .med-name { font-weight: 500; color: var(--text-primary); }

        .price-tag {
            font-weight: 600;
            color: var(--accent);
            white-space: nowrap;
        }

        .stock-num { color: var(--text-secondary); }

        /* ---- ADD TO CART ROW ---- */
        .cart-form {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .qty-input {
            width: 56px;
            padding: 6px 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            outline: none;
            text-align: center;
            color: var(--text-primary);
        }

        .qty-input:focus { border-color: var(--accent); }

        .btn-add {
            padding: 6px 14px;
            background: var(--accent-light);
            color: var(--accent);
            border: 1px solid #BFD9F7;
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.15s;
            white-space: nowrap;
        }

        .btn-add:hover {
            background: var(--accent);
            color: white;
            border-color: var(--accent);
        }

        /* ---- CARD VIEW ---- */
        #cardView {
            display: none;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 16px;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
            transition: box-shadow 0.2s, transform 0.2s;
        }

        .card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .card-img {
            width: 100%;
            height: 160px;
            object-fit: cover;
        }

        .card-img-placeholder {
            width: 100%;
            height: 160px;
            background: var(--bg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
        }

        .card-body {
            padding: 16px;
        }

        .card-name {
            font-weight: 600;
            font-size: 15px;
            margin-bottom: 8px;
            color: var(--text-primary);
        }

        .card-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .card-price {
            font-size: 16px;
            font-weight: 700;
            color: var(--accent);
        }

        .card-stock {
            font-size: 12px;
            color: var(--text-muted);
        }

        .card-footer {
            padding: 12px 16px;
            border-top: 1px solid var(--border);
            background: var(--bg);
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .card-footer .qty-input { flex-shrink: 0; }

        .btn-add-full {
            flex: 1;
            padding: 8px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-add-full:hover { background: var(--accent-hover); }

        /* ---- EMPTY STATE ---- */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }

        .empty-state span { font-size: 40px; display: block; margin-bottom: 12px; }
        .empty-state p { font-size: 15px; }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 640px) {
            .header { padding: 0 16px; }
            .main { padding: 20px 12px; }
            .filter-bar { flex-direction: column; }
            .filter-bar input, .filter-bar select { width: 100%; }
            #cardView { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); }
        }
    </style>
</head>

<body>

<!-- HEADER -->
<header class="header">
    <div class="header-brand">
        <div class="brand-icon">💊</div>
        <span class="brand-name">Pharma<em>Store</em></span>
    </div>

    <a href="cart.php" class="cart-btn">
        🛒 Panier
        <?php if ($cartCount > 0): ?>
            <span class="cart-badge"><?= $cartCount ?></span>
        <?php endif; ?>
    </a>
</header>

<!-- MAIN -->
<div class="main">

    <h1 class="page-title">Médicaments</h1>
    <p class="page-sub">Parcourez notre catalogue et ajoutez à votre panier.</p>

    <!-- FILTER -->
    <form method="GET" class="filter-bar">
        <input type="text" name="search"
               placeholder="Rechercher un médicament…"
               value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">

        <select name="category">
            <option value="">Toutes catégories</option>
            <option value="liquide"  <?= ($_GET['category']??'')==='liquide'  ? 'selected':'' ?>>Liquide</option>
            <option value="creme"    <?= ($_GET['category']??'')==='creme'    ? 'selected':'' ?>>Crème</option>
            <option value="capsule"  <?= ($_GET['category']??'')==='capsule'  ? 'selected':'' ?>>Capsule</option>
        </select>

        <select name="status">
            <option value="">Tous les statuts</option>
            <option value="en_stock"      <?= ($_GET['status']??'')==='en_stock'      ? 'selected':'' ?>>En stock</option>
            <option value="en_arrivage"   <?= ($_GET['status']??'')==='en_arrivage'   ? 'selected':'' ?>>En arrivage</option>
            <option value="out_of_stock"  <?= ($_GET['status']??'')==='out_of_stock'  ? 'selected':'' ?>>Rupture</option>
        </select>

        <button type="submit" class="btn-filter">Filtrer</button>
    </form>

    <!-- TOOLBAR -->
    <div class="toolbar">
        <span class="results-count"><?= count($meds) ?> résultat<?= count($meds) !== 1 ? 's' : '' ?></span>

        <div class="view-toggle">
            <button class="view-btn active" id="btnList" onclick="showList()">☰ Liste</button>
            <button class="view-btn" id="btnCards" onclick="showCards()">⊞ Cartes</button>
        </div>
    </div>

    <!-- LIST VIEW -->
    <div id="listView">
        <?php if (empty($meds)): ?>
            <div class="empty-state">
                <span>🔍</span>
                <p>Aucun médicament trouvé.</p>
            </div>
        <?php else: ?>
        <table>
            <thead>
            <tr>
                <th style="width:64px"></th>
                <th>Nom</th>
                <th>Prix</th>
                <th>Stock</th>
                <th>Statut</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($meds as $m): ?>
            <tr>
                <td>
                    <?php if (!empty($m['image_path'])): ?>
                        <img src="<?= htmlspecialchars($m['image_path']) ?>" class="med-img" alt="">
                    <?php else: ?>
                        <div class="img-placeholder">💊</div>
                    <?php endif; ?>
                </td>
                <td><span class="med-name"><?= htmlspecialchars($m['name']) ?></span></td>
                <td><span class="price-tag"><?= $m['price'] ?> DT</span></td>
                <td><span class="stock-num"><?= $m['stock'] ?></span></td>
                <td>
                    <span class="badge <?= $m['status'] ?>">
                        <?php
                            $labels = [
                                'en_stock'    => 'En stock',
                                'en_arrivage' => 'En arrivage',
                                'out_of_stock'=> 'Rupture',
                            ];
                            echo $labels[$m['status']] ?? $m['status'];
                        ?>
                    </span>
                </td>
                <td>
                    <form method="POST" action="add_to_cart.php" class="cart-form">
                        <input type="hidden" name="medicine_id" value="<?= $m['id'] ?>">
                        <input type="number" name="qty" value="1" min="1" class="qty-input">
                        <button type="submit" class="btn-add">+ Ajouter</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- CARD VIEW -->
    <div id="cardView">
        <?php if (empty($meds)): ?>
            <div class="empty-state" style="grid-column:1/-1">
                <span>🔍</span>
                <p>Aucun médicament trouvé.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($meds as $m): ?>
        <div class="card">
            <?php if (!empty($m['image_path'])): ?>
                <img src="<?= htmlspecialchars($m['image_path']) ?>" class="card-img" alt="">
            <?php else: ?>
                <div class="card-img-placeholder">💊</div>
            <?php endif; ?>

            <div class="card-body">
                <div class="card-name"><?= htmlspecialchars($m['name']) ?></div>
                <div class="card-meta">
                    <span class="card-price"><?= $m['price'] ?> DT</span>
                    <span class="card-stock">Stock: <?= $m['stock'] ?></span>
                </div>
                <span class="badge <?= $m['status'] ?>">
                    <?php echo $labels[$m['status']] ?? $m['status']; ?>
                </span>
            </div>

            <div class="card-footer">
                <form method="POST" action="add_to_cart.php" style="display:flex;gap:8px;width:100%;align-items:center;">
                    <input type="hidden" name="medicine_id" value="<?= $m['id'] ?>">
                    <input type="number" name="qty" value="1" min="1" class="qty-input">
                    <button type="submit" class="btn-add-full">Ajouter au panier</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</div>

<script>
function showList() {
    document.getElementById('listView').style.display = 'block';
    document.getElementById('cardView').style.display = 'none';
    document.getElementById('btnList').classList.add('active');
    document.getElementById('btnCards').classList.remove('active');
}

function showCards() {
    document.getElementById('listView').style.display = 'none';
    document.getElementById('cardView').style.display = 'grid';
    document.getElementById('btnCards').classList.add('active');
    document.getElementById('btnList').classList.remove('active');
}

// Restore selected filter values
document.querySelectorAll('select').forEach(sel => {
    const param = new URLSearchParams(window.location.search).get(sel.name);
    if (param) sel.value = param;
});
</script>

</body>
</html>
