<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("Access denied ❌");
}

/* ================= FILTER ENGINE ================= */
$where = [];
$params = [];

/* SEARCH */
if (!empty($_GET['search'])) {
    $where[] = "name LIKE ?";
    $params[] = "%".$_GET['search']."%";
}

/* CATEGORY */
if (!empty($_GET['category'])) {
    $where[] = "category = ?";
    $params[] = $_GET['category'];
}

/* STATUS */
if (!empty($_GET['status'])) {
    $where[] = "status = ?";
    $params[] = $_GET['status'];
}

$sql = "SELECT * FROM medicines";

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$meds = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Medicines Admin</title>

    <style>
        body {
            font-family: Arial;
            background:#f4f4f4;
        }

        .container {
            width:1000px;
            margin:30px auto;
            background:white;
            padding:20px;
            border-radius:10px;
        }

        .topbar {
            display:flex;
            justify-content:space-between;
            margin-bottom:20px;
        }

        form.filter {
            display:flex;
            gap:10px;
            margin-bottom:15px;
        }

        input, select {
            padding:6px;
        }

        button {
            padding:8px 12px;
            border:none;
            cursor:pointer;
            border-radius:5px;
        }

        .green { background:green; color:white; }
        .blue { background:#2980b9; color:white; }
        .red { background:red; color:white; }

        table {
            width:100%;
            border-collapse:collapse;
        }

        th, td {
            border:1px solid #ddd;
            padding:10px;
            text-align:center;
        }

        .cards {
            display:none;
            grid-template-columns:repeat(3,1fr);
            gap:15px;
        }

        .card {
            border:1px solid #ddd;
            padding:15px;
            border-radius:10px;
            background:#fafafa;
        }

        .card img {
            width:100%;
            height:140px;
            object-fit:cover;
            border-radius:10px;
            margin-bottom:10px;
        }

        .status {
            font-weight:bold;
        }

        .en_stock { color:green; }
        .en_arrivage { color:orange; }
        .out_of_stock { color:red; }
    </style>
</head>

<body>

<div class="container">

<h2>💊 Medicines Admin</h2>

<!-- ================= FILTER ================= -->
<form method="GET" class="filter">

    <input type="text" name="search"
           placeholder="Search medicine..."
           value="<?= $_GET['search'] ?? '' ?>">

    <select name="category">
        <option value="">All categories</option>
        <option value="liquide">Liquide</option>
        <option value="creme">Crème</option>
        <option value="capsule">Capsule</option>
    </select>

    <select name="status">
        <option value="">All status</option>
        <option value="en_stock">En stock</option>
        <option value="en_arrivage">En arrivage</option>
        <option value="out_of_stock">Out of stock</option>
    </select>

    <button class="blue" type="submit">Filter</button>
</form>

<!-- ================= TOPBAR ================= -->
<div class="topbar">
    <div></div>

    <div>
        <button onclick="showList()" class="blue">List</button>
        <button onclick="showCards()" class="green">Cards</button>
    </div>
</div>

<!-- ================= LIST ================= -->
<div id="listView">

<table>
    <tr>
        <th>Image</th>
        <th>Name</th>
        <th>Price</th>
        <th>Stock</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>

    <?php foreach ($meds as $m) { ?>
    <tr>

        <td>
            <?php if (!empty($m['image_path'])) { ?>
                <img src="<?= $m['image_path'] ?>" width="60" height="60"
                     style="object-fit:cover;border-radius:8px;">
            <?php } else { ?>
                ❌
            <?php } ?>
        </td>

        <td><?= htmlspecialchars($m['name']) ?></td>
        <td><?= $m['price'] ?> DT</td>
        <td><?= $m['stock'] ?></td>

        <td class="status <?= $m['status'] ?>">
            <?= $m['status'] ?>
        </td>

        <td>
            <a href="edit_medicine.php?id=<?= $m['id'] ?>">
                <button class="blue">Edit</button>
            </a>

            <a href="delete_medicine.php?id=<?= $m['id'] ?>"
               onclick="return confirm('Delete this medicine?')">
                <button class="red">Delete</button>
            </a>
        </td>

    </tr>
    <?php } ?>

</table>

</div>

<!-- ================= CARDS ================= -->
<div id="cardView" class="cards">

<?php foreach ($meds as $m) { ?>
<div class="card">

    <?php if (!empty($m['image_path'])) { ?>
        <img src="<?= $m['image_path'] ?>">
    <?php } ?>

    <h3><?= htmlspecialchars($m['name']) ?></h3>

    <p><b>Price:</b> <?= $m['price'] ?> DT</p>
    <p><b>Stock:</b> <?= $m['stock'] ?></p>

    <p class="status <?= $m['status'] ?>">
        <?= $m['status'] ?>
    </p>

    <a href="edit_medicine.php?id=<?= $m['id'] ?>">
        <button class="blue">Edit</button>
    </a>

    <a href="delete_medicine.php?id=<?= $m['id'] ?>"
       onclick="return confirm('Delete this medicine?')">
        <button class="red">Delete</button>
    </a>

</div>
<?php } ?>

</div>

</div>

<script>
function showList() {
    document.getElementById("listView").style.display = "block";
    document.getElementById("cardView").style.display = "none";
}

function showCards() {
    document.getElementById("listView").style.display = "none";
    document.getElementById("cardView").style.display = "grid";
}
</script>

</body>
</html>
