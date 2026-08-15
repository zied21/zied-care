<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    die("Access denied ❌");
}

/* ================= HANDLE INSERT ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category = $_POST['category'];

    /* ================= STATUS AUTO ================= */
    if ($stock == 0) {
        $status = 'out_of_stock';
    } elseif ($stock < 10) {
        $status = 'en_arrivage';
    } else {
        $status = 'en_stock';
    }

    /* ================= IMAGE UPLOAD ================= */
    $image_path = null;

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

    /* ================= INSERT ================= */
    $stmt = $db->prepare("
        INSERT INTO medicines
        (name, description, price, stock, image_path, category, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $name,
        $description,
        $price,
        $stock,
        $image_path,
        $category,
        $status
    ]);

    echo "<p style='color:green;text-align:center;'>✅ Medicine added successfully</p>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Medicine</title>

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
            box-shadow:0 0 10px rgba(0,0,0,0.1);
        }

        input, textarea, select {
            width:100%;
            margin:10px 0;
            padding:10px;
        }

        button {
            width:100%;
            padding:10px;
            background:green;
            color:white;
            border:none;
            cursor:pointer;
        }

        button:hover {
            background:#0a8f3c;
        }
    </style>
</head>

<body>

<div class="box">

    <h2>💊 Add Medicine</h2>

    <form method="POST" enctype="multipart/form-data">

        <input type="text" name="name" placeholder="Medicine name" required>

        <textarea name="description" placeholder="Description" required></textarea>

        <input type="number" step="0.01" name="price" placeholder="Price (DT)" required>

        <input type="number" name="stock" placeholder="Stock quantity" required>

        <select name="category" required>
            <option value="liquide">Liquide</option>
            <option value="creme">Crème</option>
            <option value="capsule">Capsule</option>
        </select>

        <input type="file" name="image" accept="image/*">

        <button type="submit">Add Medicine</button>
        <a href="../medicines/list_medicines_admin.php"> pharmacie</a>

    </form>

</div>

</body>
</html>