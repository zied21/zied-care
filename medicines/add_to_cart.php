<?php
session_start();

/* ================= SECURITY ================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    die("Access denied ❌");
}

/* ================= INIT CART ================= */
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* ================= INPUT ================= */
$medicine_id = $_POST['medicine_id'] ?? null;
$qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;

if (!$medicine_id || $qty <= 0) {
    header("Location: list_medicin_patient.php?error=1");
    exit;
}

/* ================= ADD / UPDATE CART ================= */
if (isset($_SESSION['cart'][$medicine_id])) {
    $_SESSION['cart'][$medicine_id] += $qty;
} else {
    $_SESSION['cart'][$medicine_id] = $qty;
}

/* ================= REDIRECT ================= */
header("Location: list_medicines_patient.php?added=1");
exit;