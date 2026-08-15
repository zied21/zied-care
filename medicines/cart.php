<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    die("Access denied ❌");
}

$cart = $_SESSION['cart'] ?? [];

$meds = [];

$total = 0;

if (!empty($cart)) {

    $ids = array_keys($cart);
    $in  = str_repeat('?,', count($ids) - 1) . '?';

    $stmt = $db->prepare("SELECT * FROM medicines WHERE id IN ($in)");
    $stmt->execute($ids);

    $meds = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Cart</title>

    <style>
        body { font-family:Arial; background:#f4f4f4; }
        .box { width:900px; margin:30px auto; background:white; padding:20px; border-radius:10px; }

        table { width:100%; border-collapse:collapse; }
        th,td { border:1px solid #ddd; padding:10px; text-align:center; }

        .blue { background:#2980b9; color:white; padding:10px; border:none; cursor:pointer; }
        .red { background:red; color:white; padding:6px; border:none; cursor:pointer; }
    </style>
</head>

<body>

<div class="box">

<h2>🛒 My Cart</h2>

<table>
<tr>
    <th>Medicine</th>
    <th>Price</th>
    <th>Qty</th>
    <th>Subtotal</th>
    <th>Action</th>
</tr>

<?php foreach ($meds as $m) {

    $qty = $cart[$m['id']];
    $sub = $qty * $m['price'];
    $total += $sub;
?>
<tr>
    <td><?= htmlspecialchars($m['name']) ?></td>
    <td><?= $m['price'] ?> DT</td>
    <td><?= $qty ?></td>
    <td><?= $sub ?> DT</td>

    <td>
        <a href="remove_from_cart.php?id=<?= $m['id'] ?>">
            <button class="red">Remove</button>
        </a>
    </td>
</tr>
<?php } ?>

</table>

<h3>Total: <?= $total ?> DT</h3>

<br>

<a href="checkout.php">
    <button class="blue">Checkout</button>
</a>

</div>

</body>
</html>