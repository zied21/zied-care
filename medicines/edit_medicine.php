<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("Access denied ❌");
}

/* ================= GET ID ================= */
$id = $_GET['id'] ?? null;

if (!$id) {
    die("Invalid ID ❌");
}

/* ================= FETCH MEDICINE ================= */
$stmt = $db->prepare("SELECT * FROM medicines WHERE id = ?");
$stmt->execute([$id]);
$med = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$med) {
    die("Medicine not found ❌");
}

/* ================= UPDATE ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category = $_POST['category'];

    /* ================= AUTO STATUS ================= */
    if ($stock == 0) {
        $status = 'out_of_stock';
    } elseif ($stock < 10) {
        $status = 'en_arrivage';
    } else {
        $status = 'en_stock';
    }

    /* ================= IMAGE (optional) ================= */
    $image_path = $med['image_path'];

    if (!empty($_FILES['image']['name'])) {

        $upload_dir = "uploads/medicines/";

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $image_name = time() . "_" . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $image_name;

        move_uploaded_file($_FILES['image']['tmp_name'], $target_file);

        $image_path = $target_file;
    }

    /* ================= UPDATE DB ================= */
    $stmt = $db->prepare("
        UPDATE medicines
        SET name = ?,
            description = ?,
            price = ?,
            stock = ?,
            category = ?,
            status = ?,
            image_path = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $name,
        $description,
        $price,
        $stock,
        $category,
        $status,
        $image_path,
        $id
    ]);

    header("Location: list_medicin_admin.php?updated=1");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Medicine</title>

    <style>
        body {
            font-family: Arial;
            background:#f4f4f4;
        }

        .box {
            width:450px;
            margin:40px auto;
            background:white;
            padding:20px;
            border-radius:10px;
        }

        input, textarea, select {
            width:100%;
            margin:10px 0;
            padding:10px;
        }

        button {
            width:100%;
            padding:10px;
            background:#2980b9;
            color:white;
            border:none;
            cursor:pointer;
        }

        img {
            width:100%;
            height:150px;
            object-fit:cover;
            border-radius:10px;
            margin-bottom:10px;
        }
    </style>
</head>

<body>

<div class="box">

<h2>✏️ Edit Medicine</h2>

<?php if (!empty($med['image_path'])) { ?>
    <img src="<?= $med['image_path'] ?>">
<?php } ?>

<form method="POST" enctype="multipart/form-data">

    <input type="text" name="name" value="<?= htmlspecialchars($med['name']) ?>" required>

    <textarea name="description" required><?= htmlspecialchars($med['description']) ?></textarea>

    <input type="number" step="0.01" name="price" value="<?= $med['price'] ?>" required>

    <input type="number" name="stock" value="<?= $med['stock'] ?>" required>

    <select name="category" required>
        <option value="liquide" <?= $med['category']=='liquide'?'selected':'' ?>>Liquide</option>
        <option value="creme" <?= $med['category']=='creme'?'selected':'' ?>>Crème</option>
        <option value="capsule" <?= $med['category']=='capsule'?'selected':'' ?>>Capsule</option>
    </select>

    <input type="file" name="image" accept="image/*">

    <button type="submit">Update Medicine</button>

</form>

</div>

</body>
</html>