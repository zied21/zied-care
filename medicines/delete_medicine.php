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

/* ================= DELETE MEDICINE ================= */
$stmt = $db->prepare("DELETE FROM medicines WHERE id = ?");
$stmt->execute([$id]);

/* ================= REDIRECT ================= */
header("Location: list_medicines_admin.php?deleted=1");
exit;