<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    die("Access denied ❌");
}

$patient_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    die("Cart is empty ❌");
}

/* ================= CREATE ORDER ================= */
$stmt = $db->prepare("
    INSERT INTO orders (patient_id, total_price, created_at)
    VALUES (?, 0, CURRENT_TIMESTAMP)
    RETURNING id
");

$stmt->execute([$patient_id]);
$order_id = $stmt->fetchColumn();

$total = 0;

/* ================= ORDER ITEMS + STOCK UPDATE ================= */
foreach ($cart as $medicine_id => $qty) {

    $stmt = $db->prepare("SELECT price, stock FROM medicines WHERE id = ?");
    $stmt->execute([$medicine_id]);
    $m = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$m) continue;

    $sub = $m['price'] * $qty;
    $total += $sub;

    /* insert item */
    $stmt = $db->prepare("
        INSERT INTO order_items (order_id, medicine_id, qty, price)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$order_id, $medicine_id, $qty, $m['price']]);

    /* update stock */
    $stmt = $db->prepare("
        UPDATE medicines
        SET stock = stock - ?
        WHERE id = ?
    ");
    $stmt->execute([$qty, $medicine_id]);
}

/* ================= UPDATE ORDER TOTAL ================= */
$stmt = $db->prepare("
    UPDATE orders SET total_price = ? WHERE id = ?
");
$stmt->execute([$total, $order_id]);

/* ================= CLEAR CART ================= */
unset($_SESSION['cart']);

?>

<h2>✅ Order placed successfully!</h2>
<a href="../medicines/list_medicines_patient.php">Back to shop</a>
