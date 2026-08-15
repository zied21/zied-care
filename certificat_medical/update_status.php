<?php

session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'dentist') {
    die("Access denied ❌");
}

$id = $_GET['id'] ?? null;
$status = $_GET['status'] ?? null;

if (!$id || !$status) {
    die("Missing data");
}

/* allowed statuses */
$allowed = ['pending', 'accepted', 'rejected'];

if (!in_array($status, $allowed)) {
    die("Invalid status");
}

$stmt = $db->prepare("
    UPDATE certificate_requests
    SET status = :status
    WHERE id = :id
");

$stmt->execute([
    'status' => $status,
    'id' => $id
]);

header("Location: list_demande_certif.php");
exit;